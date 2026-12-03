<x-mail::message>
@php
    $who = filled($contactMessage->company) ? $contactMessage->company : null;
    $details = collect([$eventDateLabel, $guestLabel ? ($isEnglish ? 'about ' : 'sekitar ').$guestLabel : null])->filter()->implode(', ');
    $hours = filled($contact['business_hours']) ? ' ('.$contact['business_hours'].')' : '';
    $forWho = $who ? ($isEnglish ? ' for ' : ' untuk ').$who : '';
    $inDetail = $details !== '' ? ' ('.$details.')' : '';
@endphp
@if ($isEnglish)
# Hi {{ $contactMessage->name }},

Thanks for getting in touch with {{ config('app.name') }}. We have received your demo request{{ $forWho }}{{ $inDetail }}.

**What happens next**

1. Our team will reach you on WhatsApp at {{ $contactMessage->whatsapp }} within one business day{{ $hours }}.
2. We will schedule a short online demo built around your event's flow.
3. After the demo you will receive a quote that fits your plan and guest count.

While you wait, you can [compare the plans]({{ $pricingUrl }}) or see [how it works]({{ $howItWorksUrl }}).
@else
# Halo {{ $contactMessage->name }},

Terima kasih sudah menghubungi {{ config('app.name') }}. Permintaan demo Anda{{ $forWho }} sudah kami terima{{ $inDetail }}.

**Langkah berikutnya**

1. Tim kami akan menghubungi Anda lewat WhatsApp di {{ $contactMessage->whatsapp }} dalam 1×24 jam kerja{{ $hours }}.
2. Kami jadwalkan demo online singkat, disesuaikan dengan alur acara Anda.
3. Setelah demo, Anda menerima penawaran sesuai paket dan jumlah tamu.

Sambil menunggu, Anda bisa melihat [perbandingan paket]({{ $pricingUrl }}) atau [cara kerja Stagy]({{ $howItWorksUrl }}).
@endif

@if (filled($extraNote))
{{ $extraNote }}

@endif
@if (filled($contact['whatsapp_url']))
<x-mail::button :url="$contact['whatsapp_url']" color="success">
{{ $isEnglish ? 'Chat with us on WhatsApp' : 'Chat kami di WhatsApp' }}
</x-mail::button>
@endif

{{ $isEnglish ? 'Best regards,' : 'Salam,' }}<br>
{{ $isEnglish ? 'The '.config('app.name').' team' : 'Tim '.config('app.name') }}
@if (filled($contact['address']))
<br><small>{{ $contact['address'] }}</small>
@endif
</x-mail::message>
