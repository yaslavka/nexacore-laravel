<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "Payment received" letter with the PDF receipt attached.
 */
class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $data  ReceiptService::data() payload
     */
    public function __construct(public array $data, public string $pdf, public string $filename) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // amountText is always in KGS (ReceiptService converts USD).
            subject: sprintf(
                'Payment receipt %s — %s',
                $this->data['number'],
                $this->data['amountText'],
            ),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-receipt', with: ['data' => $this->data]);
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        $attachments = [
            Attachment::fromData(fn () => $this->pdf)
                ->as($this->filename)
                ->withMime('application/pdf'),
        ];

        // Optional per-service data archive (uploaded in the admin panel).
        $zip = $this->data['zip'] ?? null;

        if ($zip) {
            $attachments[] = Attachment::fromStorageDisk('local', $zip['path'])
                ->as($zip['name'])
                ->withMime('application/zip');
        }

        return $attachments;
    }
}
