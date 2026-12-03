<x-mail::message>
@if ($contactMessage->form_type === \App\Features\ContactMessages\Enums\ContactFormType::Demo)
# Permintaan demo baru

Masuk {{ $receivedAt }}

<x-mail::panel>
@php
    $countdown = $daysUntilEvent !== null && $daysUntilEvent >= 0 ? ' ('.($daysUntilEvent === 0 ? 'hari ini' : $daysUntilEvent.' hari lagi').')' : '';
@endphp
**{{ filled($contactMessage->company) ? $contactMessage->company : $contactMessage->name }}**{{ filled($contactMessage->company) ? ' ('.$contactMessage->name.')' : '' }}

**WhatsApp:** {{ $contactMessage->whatsapp }}<br>
@if (filled($contactMessage->email))
**Email:** {{ $contactMessage->email }}<br>
@endif
**Tamu:** {{ $guestLabel ?? '—' }}<br>
**Tanggal acara:** {{ $eventDateLabel ?? '—' }}{{ $countdown }}<br>
**Paket:** {{ $contactMessage->interested_plan ?? '—' }}<br>
**Bahasa:** {{ $languageLabel }}
</x-mail::panel>

@if (filled($contactMessage->message))
**Catatan dari klien:**

> {{ $contactMessage->message }}

@endif
@if ($whatsappReplyUrl)
<x-mail::button :url="$whatsappReplyUrl" color="success">
Balas via WhatsApp
</x-mail::button>
@endif

<x-mail::button :url="$cmsUrl">
Buka di CMS
</x-mail::button>

Target: hubungi dalam 1×24 jam kerja.
@else
# New contact message

**From:** {{ $contactMessage->name }} ({{ $contactMessage->email }})

**Subject:** {{ $contactMessage->subject }}

{{ $contactMessage->message }}
@endif
</x-mail::message>
