<?php

namespace App\Services;

use App\Mail\PaymentReceiptMail;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Builds and emails the PDF receipt for a paid payment.
 *
 * The receipt carries the full payment record: receipt number, dates,
 * product, amount category (resolved from the paid amount), card holder
 * name, masked card, customer, merchant/provider and status.
 */
class ReceiptService
{
    /** payload keys a gateway may use to report the card holder name. */
    private const CARD_HOLDER_KEYS = ['card_holder', 'cardholder', 'holder_name', 'card_holder_name'];

    /** payload keys a gateway may use to report the (masked) card number. */
    private const CARD_NUMBER_KEYS = ['card_number', 'card_masked', 'pan'];

    /**
     * Resolve the product category from the paid amount in major units
     * (whole dollars, per the price grid). `ru` labels serve the Russian
     * e-mail letter, `en` labels feed the English PDF receipt data.
     */
    public static function categoryFor(float $majorUnits, string $lang = 'ru'): string
    {
        foreach (config('payments.receipt.categories', []) as $category) {
            if ($majorUnits >= $category['min'] && $majorUnits <= $category['max']) {
                return (string) ($category['label_'.$lang] ?? $category['label']);
            }
        }

        $key = $lang === 'en' ? 'payments.receipt.fallback_category_en' : 'payments.receipt.fallback_category';

        return (string) config($key, 'Other services');
    }

    /** Human-readable receipt number, e.g. NXC-251225-A1B2C3. */
    public function number(Payment $payment): string
    {
        return sprintf(
            'NXC-%s-%s',
            ($payment->paid_at ?? $payment->created_at ?? now())->format('ymd'),
            strtoupper(substr($payment->id, 0, 6)),
        );
    }

    /** Name printed on the paid card (gateway data first, customer as fallback). */
    public function cardHolder(Payment $payment): string
    {
        $payload = $payment->payload ?? [];

        foreach (self::CARD_HOLDER_KEYS as $key) {
            $value = trim((string) ($payload[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }

            // Some gateways nest card data inside the raw status response.
            $raw = $payload['last_status_raw'][$key] ?? null;
            $value = trim((string) (is_array($raw) ? ($raw[$key] ?? '') : $raw));
            if ($value !== '') {
                return $value;
            }
        }

        return $this->personName($payment);
    }

    /** Masked card number as reported by the gateway, when available. */
    public function maskedCard(Payment $payment): ?string
    {
        $payload = $payment->payload ?? [];

        foreach (self::CARD_NUMBER_KEYS as $key) {
            $value = trim((string) ($payload[$key] ?? ''));
            if ($value !== '') {
                return $this->maskPan($value);
            }
        }

        return null;
    }

    /** Never print a full PAN: mask everything longer than a short BIN. */
    private function maskPan(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value);

        if ($digits !== '' && strlen($digits) >= 12 && strlen($digits) === strlen(trim($value))) {
            return substr($digits, 0, 6).'xxxxxx'.substr($digits, -4);
        }

        return $value;
    }

    /** Card issuing bank as reported by the gateway, when available. */
    public function cardBank(Payment $payment): ?string
    {
        $payload = $payment->payload ?? [];
        $raw = $payload['last_status_raw'] ?? null;

        foreach (['card_bank', 'bank', 'bank_name', 'issuer'] as $key) {
            foreach ([$payload, is_array($raw) ? $raw : []] as $source) {
                $value = trim((string) ($source[$key] ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /** Authorization code of the charged operation, when the gateway reports it. */
    public function authCode(Payment $payment): ?string
    {
        $payload = $payment->payload ?? [];
        $raw = $payload['last_status_raw'] ?? null;

        foreach (['auth_code', 'authorization_code', 'approval_code', 'code'] as $key) {
            foreach ([$payload, is_array($raw) ? $raw : []] as $source) {
                $value = trim((string) ($source[$key] ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /** Gateway reference of the operation (RRN and similar), when reported. */
    public function gatewayReference(Payment $payment): ?string
    {
        $payload = $payment->payload ?? [];
        $raw = $payload['last_status_raw'] ?? null;

        foreach (['reference', 'reference_number', 'rrn', 'ref_num'] as $key) {
            foreach ([$payload, is_array($raw) ? $raw : []] as $source) {
                $value = trim((string) ($source[$key] ?? ''));
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /** Product/service title paid for. */
    public function product(Payment $payment): string
    {
        $payload = $payment->payload ?? [];

        return trim((string) ($payload['product'] ?? ''))
            ?: (string) $payment->order?->service_title
            ?: 'NexaCore Services';
    }

    /**
     * Data archive attached to the service: uploaded per service in the
     * admin panel and sent as a second attachment of the receipt e-mail.
     * Returns its disk path and the original file name, or null when the
     * order is not linked to a service that has an archive on disk.
     *
     * @return array{path: string, name: string}|null
     */
    public function serviceZip(Payment $payment): ?array
    {
        $serviceId = $payment->order?->service_id;

        if (! $serviceId) {
            return null;
        }

        $service = Service::query()->find($serviceId);

        if (! $service?->zip_path) {
            return null;
        }

        if (! Storage::disk('local')->exists($service->zip_path)) {
            logger()->warning('Receipt: service archive is missing on disk.', [
                'payment' => $payment->id,
                'service' => $serviceId,
                'zip_path' => $service->zip_path,
            ]);

            return null;
        }

        return [
            'path' => $service->zip_path,
            'name' => (string) ($service->zip_name ?: basename($service->zip_path)),
        ];
    }

    /**
     * Amount figure only, ALWAYS in KGS: payments recorded in another
     * currency are converted with the configured rate (PAYMENTS_KGS_RATE,
     * KGS per 1 currency unit).
     */
    public function amountNumber(Payment $payment): string
    {
        $major = ((int) $payment->amount) / 100;

        if (strtoupper((string) ($payment->currency ?: 'USD')) !== 'KGS') {
            $major *= self::kgsRate();
        }

        return number_format($major, 2, '.', '');
    }

    /** "13125.00 KGS" — amount figure + currency in one string. */
    public function amountText(Payment $payment): string
    {
        return $this->amountNumber($payment).' KGS';
    }

    /** KGS per 1 unit of the payment currency. */
    public static function kgsRate(): float
    {
        return max(0.0001, (float) config('payments.receipt.kgs_rate', 87.5));
    }

    /**
     * Brand logo for the PDF header as a data URI: keeps the document
     * self-contained, no network access needed at render time (works on
     * shared hosting). Falls back to null when the file is missing.
     */
    public function logoUri(): ?string
    {
        $path = public_path('nexacore-logo.png');

        if (! is_file($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }

    /** "12/7/2026 3:14:51 PM (GMT+03:00)" — receipt display format. */
    public function dateText(Payment $payment): string
    {
        $timezone = config('payments.receipt.timezone', 'Asia/Bishkek');
        $date = ($payment->paid_at ?? now())->copy()->setTimezone($timezone);

        return $date->format('n/j/Y g:i:s A').' (GMT'.$date->format('P').')';
    }

    /** Human operation status; receipts are only sent for paid payments. */
    public function statusText(Payment $payment): string
    {
        return match ($payment->status) {
            Payment::STATUS_PAID => 'Completed',
            'completed' => 'Completed',
            'refunded' => 'Refunded',
            'reversed' => 'Reversed',
            default => ucfirst($payment->status),
        };
    }

    /** Everything the PDF and the email letter need, in one place. */
    public function data(Payment $payment): array
    {
        $major = ((int) $payment->amount) / 100;
        $customer = $payment->customer;
        $order = $payment->order;

        return [
            'payment' => $payment,
            'number' => $this->number($payment),
            'product' => $this->product($payment),
            'category' => self::categoryFor($major),
            'cardHolder' => $this->cardHolder($payment),
            'cardMasked' => $this->maskedCard($payment),
            'cardBank' => $this->cardBank($payment),
            'authCode' => $this->authCode($payment),
            'gatewayReference' => $this->gatewayReference($payment),
            'customerName' => $this->personName($payment),
            'customerEmail' => $customer?->email ?: $order?->email ?: $payment->payload['email'] ?? null,
            'providerName' => $payment->provider?->name,
            'merchantName' => $payment->merchant?->name,
            'orderReference' => $order?->reference,
            'amountMajor' => number_format($major, 2, '.', ' '),
            'amountText' => $this->amountText($payment),
            'amountNumber' => $this->amountNumber($payment),
            'receiptCurrency' => 'KGS',
            'currency' => (string) ($payment->currency ?: 'USD'),
            'paidAt' => $payment->paid_at ?? now(),
            'dateText' => $this->dateText($payment),
            'statusText' => $this->statusText($payment),
            'company' => Setting::current(),
            'brand' => (string) config('payments.receipt.brand', 'NexaCore'),
            'logoUri' => $this->logoUri(),
            'logoUrl' => (string) config('payments.receipt.logo_url',
                'https://img.mailinblue.com/13198892/images/content_library/original/6b2e701fd81a09aadc74ae0c.png'),
            'support' => array_merge([
                'team' => 'NexaCore Support Team',
                'email' => 'nexacore.tech.support@gmail.com',
                'phone' => '+996 501 750 774',
            ], (array) config('payments.receipt.support', [])),
            'zip' => $this->serviceZip($payment),
        ];
    }

    /** Render the receipt to raw PDF bytes. */
    public function buildPdf(Payment $payment): string
    {
        return Pdf::loadView('payments.receipt-pdf', ['data' => $this->data($payment)])->output();
    }

    /** PDF file name kept ASCII-safe for mail clients. */
    public function filename(Payment $payment): string
    {
        return sprintf('nexacore-receipt-%s.pdf', $this->number($payment));
    }

    /**
     * Build the receipt and email it. `$to` overrides the recipient
     * (used by the test command); by default it goes to the customer.
     */
    public function send(Payment $payment, ?string $to = null): void
    {
        $data = $this->data($payment);

        $recipient = $to ?: $data['customerEmail'];

        if (! $recipient) {
            throw new \RuntimeException('Receipt has no recipient e-mail.');
        }

        Mail::to($recipient)
            ->send(new PaymentReceiptMail($data, $this->buildPdf($payment), $this->filename($payment)));
    }

    /** A display name that is not just an e-mail address, when possible. */
    private function personName(Payment $payment): string
    {
        $candidates = [
            $payment->customer?->name,
            $payment->order?->name,
        ];

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '' && ! str_contains($candidate, '@')) {
                return $candidate;
            }
        }

        return trim((string) ($candidates[0] ?? '')); // last resort: the e-mail itself
    }
}
