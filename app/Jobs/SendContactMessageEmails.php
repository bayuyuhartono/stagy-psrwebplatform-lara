<?php

namespace App\Jobs;

use App\Features\ContactMessages\Enums\ContactFormType;
use App\Features\EmailSettings\Repositories\EmailSettingRepository;
use App\Features\EmailSettings\Services\EmailConfigurationService;
use App\Features\WebsiteSettings\Enums\WebsiteSettingGroup;
use App\Features\WebsiteSettings\Repositories\WebsiteSettingRepository;
use App\Features\WebsiteSettings\Services\PublicWebsiteSettings;
use App\Features\WebsiteSettings\Services\WhatsAppLink;
use App\Mail\ContactMessageAutoReply;
use App\Mail\ContactMessageNotification;
use App\Mail\DemoRequestAutoReply;
use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendContactMessageEmails implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    /**
     * Create a new job instance.
     */
    public function __construct(public ContactMessage $contactMessage)
    {
        $this->afterCommit();
    }

    /**
     * Execute the job.
     */
    public function handle(
        EmailSettingRepository $emailSettings,
        EmailConfigurationService $emailConfiguration,
    ): void {
        $settings = $emailSettings->get();

        if (! $settings->enabled) {
            return;
        }

        $emailConfiguration->configure($settings);
        $mailer = Mail::mailer('cms-smtp');

        if (filled($settings->notification_to)) {
            $mailer->to($settings->notification_to)->send(new ContactMessageNotification(
                contactMessage: $this->contactMessage,
                fromAddress: $settings->from_address,
                fromName: $settings->from_name,
            ));
        }

        // Demo requests may leave only a WhatsApp number; there is no one to auto-reply to then.
        if ($settings->auto_reply_enabled && filled($this->contactMessage->email) && $this->contactMessage->form_type === ContactFormType::Demo) {
            $mailer->to($this->contactMessage->email)->send(new DemoRequestAutoReply(
                contactMessage: $this->contactMessage,
                contact: $this->publicContact($this->contactMessage->locale ?? 'id'),
                // The CMS auto-reply text, if the team wrote one, closes the demo confirmation.
                extraNote: filled($settings->auto_reply_body) ? (string) $settings->auto_reply_body : null,
                fromAddress: $settings->from_address,
                fromName: $settings->from_name,
            ));
        } elseif ($settings->auto_reply_enabled && filled($this->contactMessage->email)) {
            $mailer->to($this->contactMessage->email)->send(new ContactMessageAutoReply(
                recipientName: $this->contactMessage->name,
                replyBody: (string) $settings->auto_reply_body,
                replySubject: (string) $settings->auto_reply_subject,
                fromAddress: $settings->from_address,
                fromName: $settings->from_name,
            ));
        }
    }

    /**
     * The site's public contact details in the visitor's language, for the demo confirmation.
     *
     * @return array{whatsapp_url: ?string, whatsapp: ?string, business_hours: ?string, address: ?string}
     */
    private function publicContact(string $locale): array
    {
        $setting = app(WebsiteSettingRepository::class)->public()
            ->first(fn ($setting): bool => $setting->group === WebsiteSettingGroup::Contact);
        $contact = $setting ? app(PublicWebsiteSettings::class)->localize($setting, $locale) : [];
        $number = $contact['whatsapp'] ?? $contact['phone'] ?? null;

        return [
            'whatsapp_url' => app(WhatsAppLink::class)->url($number),
            'whatsapp' => $number,
            'business_hours' => $contact['business_hours'] ?? null,
            'address' => $contact['address'] ?? null,
        ];
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Contact message email delivery failed.', [
            'contact_message_id' => $this->contactMessage->getKey(),
            'error' => $exception?->getMessage(),
        ]);
    }
}
