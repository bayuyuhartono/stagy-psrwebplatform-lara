<?php

namespace App\Mail;

use App\Features\ContactMessages\Enums\ContactFormType;
use App\Features\WebsiteSettings\Services\WhatsAppLink;
use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactMessageNotification extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public ContactMessage $contactMessage,
        public ?string $fromAddress,
        public ?string $fromName,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: $this->fromAddress ? new Address($this->fromAddress, $this->fromName) : null,
            // Demo requests may come with only a WhatsApp number.
            replyTo: filled($this->contactMessage->email) ? [new Address($this->contactMessage->email, $this->contactMessage->name)] : [],
            subject: $this->isDemo() ? $this->demoSubject() : 'New contact message: '.$this->contactMessage->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.contact-message-notification',
            with: $this->isDemo() ? $this->demoDetails() : [],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    private function isDemo(): bool
    {
        return $this->contactMessage->form_type === ContactFormType::Demo;
    }

    /**
     * "Permintaan demo: PT Merdeka Jaya · 500–2.000 tamu · 14 Jan 2027 · Professional",
     * so the team can triage from the inbox list without opening the email.
     */
    private function demoSubject(): string
    {
        $message = $this->contactMessage;

        return 'Permintaan demo: '.collect([
            filled($message->company) ? $message->company : $message->name,
            $message->guest_estimate?->label('id'),
            $message->event_date?->locale('id')->translatedFormat('j M Y'),
            $message->interested_plan,
        ])->filter()->implode(' · ');
    }

    /**
     * @return array<string, mixed>
     */
    private function demoDetails(): array
    {
        $message = $this->contactMessage;
        $timezone = 'Asia/Jakarta';
        $receivedAt = ($message->submitted_at ?? $message->created_at)?->copy()->timezone($timezone);
        $isEnglish = $message->locale === 'en';
        $who = filled($message->company) ? $message->company : null;
        $eventDate = $message->event_date?->copy()->locale($isEnglish ? 'en' : 'id')->translatedFormat('j F Y');

        $greeting = $isEnglish
            ? "Hi {$message->name}, this is the Stagy team. Thanks for requesting a demo".($who ? " for {$who}" : '').($eventDate ? " (event on {$eventDate})" : '').'. When would be a good time for a quick chat?'
            : "Halo {$message->name}, ini dari tim Stagy. Terima kasih sudah minta demo".($who ? " untuk {$who}" : '').($eventDate ? " (acara {$eventDate})" : '').'. Kapan waktu yang pas untuk ngobrol sebentar?';

        $whatsappUrl = app(WhatsAppLink::class)->url($message->whatsapp);

        return [
            'receivedAt' => $receivedAt?->locale('id')->translatedFormat('l, j F Y \p\u\k\u\l H.i').' WIB',
            'eventDateLabel' => $message->event_date?->copy()->locale('id')->translatedFormat('j F Y'),
            'daysUntilEvent' => $message->event_date ? (int) now($timezone)->startOfDay()->diffInDays($message->event_date->copy()->startOfDay(), false) : null,
            'guestLabel' => $message->guest_estimate?->label('id'),
            'languageLabel' => $isEnglish ? 'Inggris' : 'Indonesia',
            'whatsappReplyUrl' => $whatsappUrl ? $whatsappUrl.'?text='.rawurlencode($greeting) : null,
            'cmsUrl' => url('/cms/messages'),
        ];
    }
}
