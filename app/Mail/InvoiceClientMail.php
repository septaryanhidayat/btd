<?php

namespace App\Mail;

use App\Helpers\InvoiceLocaleHelper;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceClientMail extends Mailable
{
    use Queueable, SerializesModels;

    public $invoice;
    public $settings;
    public string $lang;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
        $this->settings = Setting::all()->keyBy('key')->map(fn($s) => $s->value);
        $this->lang = InvoiceLocaleHelper::resolveLanguage($invoice);
    }

    public function envelope(): Envelope
    {
        $companyName = $this->settings['company_name'] ?? 'CV. Beranda Teknologi Digital';
        $statusMeta = InvoiceLocaleHelper::statusMeta((string) $this->invoice->status, $this->lang);
        $statusText = $statusMeta['mail_subject_tag'];

        $configuredFrom = config('mail.from.address');
        $fromEmail = (!empty($configuredFrom) && $configuredFrom !== 'hello@example.com')
            ? $configuredFrom
            : ($this->settings['contact_email'] ?? 'info@berandadigital.net');

        return new Envelope(
            from: new \Illuminate\Mail\Mailables\Address($fromEmail, $companyName),
            replyTo: [
                new \Illuminate\Mail\Mailables\Address($fromEmail, $companyName)
            ],
            subject: "[$statusText] Invoice #{$this->invoice->invoice_number} - {$companyName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice_notification',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
