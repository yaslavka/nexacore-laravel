<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentProvider;
use App\Models\Service;
use App\Services\ReceiptService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Test delivery of the automatic payment receipt: creates a paid test
 * payment (marked as such), renders the PDF receipt and emails it.
 *
 *   php artisan payments:send-test-receipt
 *   php artisan payments:send-test-receipt --to=me@example.com --amount=75
 */
class SendTestReceiptCommand extends Command
{
    protected $signature = 'payments:send-test-receipt
        {--to=obrubinskii@gmail.com : Recipient of the test e-mail}
        {--amount=150 : Amount in major units (dollars)}
        {--currency=USD : Currency code shown on the receipt}
        {--holder=IVAN IVANOV : Card holder name printed on the receipt}
        {--product= : Product title (defaults to the resolved category)}
        {--service= : Service id to link the order to; its ZIP archive is attached to the e-mail}
        {--save-only : Only generate and store the PDF, do not send}';

    protected $description = 'Render the PDF receipt for a simulated paid payment and send it to a test address';

    public function handle(ReceiptService $receipts): int
    {
        $to = trim((string) $this->option('to'));
        $amountMajor = (float) $this->option('amount');

        // English labels: the receipt PDF is an English document.
        $category = ReceiptService::categoryFor($amountMajor, 'en');

        $serviceId = trim((string) $this->option('service'));
        $service = null;

        if ($serviceId !== '' && ($service = Service::query()->find($serviceId)) === null) {
            $this->error("Service [{$serviceId}] not found.");

            return self::FAILURE;
        }

        // A linked service supplies its own title, exactly like the real
        // web-checkout flow (order.service_title becomes the product).
        $product = trim((string) $this->option('product'))
            ?: ($service?->title ?: $category);

        $payment = $this->createTestPayment($amountMajor, $product, $serviceId ?: null);

        $data = $receipts->data($payment);

        // Always store a copy so the document can be inspected locally.
        $filename = $receipts->filename($payment);
        Storage::disk('local')->put('receipts/'.$filename, $receipts->buildPdf($payment));

        $this->info('Чек сформирован: № '.$data['number']);
        $this->line('  Продукт:            '.$data['product']);
        $this->line('  Категория:          '.$data['category']);
        $this->line('  Держатель карты:    '.$data['cardHolder']);
        $this->line('  Сумма:              '.$data['amountText']);
        $this->line('  Архив услуги:       '.($data['zip']['name'] ?? '—'));
        $this->line('  PDF сохранён:       '.Storage::disk('local')->path('receipts/'.$filename));

        if ($this->option('save-only')) {
            return self::SUCCESS;
        }

        $this->line('  Mailer:             '.config('mail.default'));

        try {
            $receipts->send($payment, $to);
        } catch (\Throwable $e) {
            $this->error('Отправка не удалась: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Письмо отправлено на {$to}.");

        if (config('mail.default') === 'log') {
            $this->warn('MAIL_MAILER=log: письмо записано в storage/logs/laravel.log, а не в реальный почтовый ящик.');
            $this->line('Для реальной отправки задайте SMTP-настройки в .env (MAIL_MAILER=smtp, MAIL_HOST, ...).');
        }

        return self::SUCCESS;
    }

    /** A paid payment with full test data, clearly marked as a test. */
    private function createTestPayment(float $amountMajor, string $product, ?string $serviceId = null): Payment
    {
        $email = 'test-receipt@nexa-core-technologies.com';

        $provider = PaymentProvider::query()->orderBy('sort_order')->first();

        return DB::transaction(function () use ($amountMajor, $product, $email, $provider, $serviceId): Payment {
            $order = Order::query()->create([
                'id' => (string) Str::uuid(),
                'reference' => sprintf('TEST-%s', strtoupper(bin2hex(random_bytes(4)))),
                'service_id' => $serviceId ?: 'manual',
                'service_title' => $product,
                'package_name' => null,
                'name' => 'Test Customer',
                'email' => $email,
                'company' => null,
                'message' => 'Test payment for receipt delivery (payments:send-test-receipt).',
                'consent' => true,
                'consent_at' => now(),
                'status' => 'completed',
                'payment_status' => 'paid',
            ]);

            return Payment::query()->create([
                'id' => bin2hex(random_bytes(32)),
                'order_id' => $order->id,
                'payment_provider_id' => $provider?->id,
                'customer_id' => null,
                'amount' => (int) round($amountMajor * 100),
                'currency' => strtoupper(substr(trim((string) $this->option('currency')) ?: 'USD', 0, 3)),
                'status' => Payment::STATUS_PAID,
                'mode' => 'sandbox',
                'payload' => [
                    'product' => $product,
                    'lang' => 'ru',
                    'source' => 'test-command',
                    'card_holder' => strtoupper(trim((string) $this->option('holder'))),
                    'card_number' => '524347xxxxxx6480',
                    'card_bank' => 'AKBANK TAS',
                    'auth_code' => '246813',
                    'reference' => '030299887766',
                ],
                'paid_at' => now(),
            ]);
        });
    }
}
