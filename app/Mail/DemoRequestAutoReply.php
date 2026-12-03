<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The confirmation a visitor gets after requesting a demo, in the language
 * they used on the form: what was received, what happens next, and how to
 * reach the team. The CMS auto-reply text, if any, is added as a closing note.
 */
class DemoRequestAutoReply extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array{whatsapp_url: ?string, whatsapp: ?string, business_hours: ?string, address: ?string}  $contact
     */
    public function __construct(
        public ContactMessage $contactMessage,
        public array $contact,
        public ?string $extraNote,
        public ?string $fromAddress,
        public ?string $fromName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->fromAddress ? new Address($this->fromAddress, $this->fromName) : null,
            subject: $this->isEnglish()
                ? 'We have received your demo request · '.config('app.name')
                : 'Permintaan demo Anda sudah kami terima · '.config('app.name'),
        );
    }

    public function content(): Content
    {
        $message = $this->contactMessage;
        $isEnglish = $this->isEnglish();

        return new Content(
            markdown: 'mail.demo-request-auto-reply',
            with: [
                'isEnglish' => $isEnglish,
                'eventDateLabel' => $message->event_date?->copy()->locale($isEnglish ? 'en' : 'id')->translatedFormat('j F Y'),
                'guestLabel' => $message->guest_estimate?->label($isEnglish ? 'en' : 'id'),
                'pricingUrl' => url($isEnglish ? '/en/pricing' : '/harga'),
                'howItWorksUrl' => url($isEnglish ? '/en/how-it-works' : '/cara-kerja'),
            ],
        );
    }

    private function isEnglish(): bool
    {
        return $this->contactMessage->locale === 'en';
    }
}
