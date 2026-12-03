<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PricingComparisonRow;
use App\Models\PricingPlan;
use Illuminate\Database\Seeder;

/**
 * Brings pricing seeded from an older mockup up to the current one:
 *  - the comparison table drops its "extra guest price" row and its first
 *    group is renamed "Tamu & check-in" (prices live on the cards only);
 *  - a Custom plan (no price) is added per locale, every comparison row gets
 *    a Custom value, and Professional/Enterprise move to Rp8,5 / Rp12 juta
 *    while they still carry the old seeded prices.
 *  - the pricing page header is centred and, while it still has the old
 *    seeded intro, gets the intro that mentions the Custom plan.
 * Each step is safe to run repeatedly; a locale that already has a
 * custom-priced plan keeps its plans as they are.
 */
class StagyPricingUpgradeSeeder extends Seeder
{
    /** @var array<string, string> old seeded intro => new intro */
    private const PRICING_INTROS = [
        'Semua paket sudah termasuk 200 tamu, sistem, undangan WhatsApp, perangkat check-in, dan tim on-site. Tamu lebih banyak? Tinggal tambah per tamu.' => 'Paket Basic sampai Enterprise sudah termasuk 200 tamu, sistem, undangan WhatsApp, perangkat check-in, dan tim on-site. Tamu lebih banyak? Tinggal tambah per tamu. Butuh skala atau alur khusus? Pilih paket Custom.',
        'Every plan includes 200 guests, the system, WhatsApp invitations, check-in devices and an on-site team. More guests? Just add them per guest.' => 'Basic to Enterprise include 200 guests, the system, WhatsApp invitations, check-in devices and an on-site team. More guests? Just add them per guest. Need a bigger scale or a special flow? Go with Custom.',
    ];

    /** @var array<string, string> placeholder copy on the pricing and FAQ pages => the answer now known */
    private const ANSWERED_PLACEHOLDERS = [
        'Harga per event. [Konfirmasi: durasi yang termasuk & sudah/belum termasuk PPN]' => 'Harga per event, belum termasuk PPN (bila berlaku). Acara di luar Surabaya dikenakan biaya transport, akomodasi & makan tim.',
        'Bisa. Check-in bisa dipisah per ruangan dan per sesi. [Konfirmasi: biaya untuk hari tambahan]' => 'Bisa. Check-in bisa dipisah per ruangan dan per sesi. Untuk event lebih dari satu hari atau di beberapa lokasi, pilih paket Custom dan kami siapkan penawarannya.',
        'Data tamu hanya bisa dilihat admin yang berwenang. [Konfirmasi: kepatuhan UU PDP dan detail penyimpanan data]' => 'Data tamu hanya bisa dilihat admin yang berwenang. Data event bisa diunduh selama masa aktif paket dan dihapus setelah masa simpannya berakhir.',
        '[Jawaban dari tim: kebutuhan koneksi di venue]' => 'Perlu. Check-in, layar welcome, dan door prize berjalan di browser dan butuh koneksi ke server. Siapkan jaringan khusus panitia yang terpisah dari Wi-Fi tamu, lalu uji coba di titik check-in paling lambat H-1.',
        '[Jawaban dari tim: estimasi waktu setup]' => 'Persiapan dimulai setelah pembayaran pertama dan data awal tamu kami terima. Data final tamu paling lambat H-3, perubahan kecil masih bisa sampai H-1.',
        '[Jawaban dari tim: termin & metode pembayaran]' => 'Pembayaran dibagi dua: 50% saat konfirmasi dan 50% sebelum hari acara. Harga belum termasuk PPN bila berlaku.',
        'Prices per event. [To confirm: duration included & whether VAT is included]' => 'Prices per event, excluding VAT where applicable. Events outside Surabaya carry crew transport, accommodation and meal costs.',
        'Yes. Check-in can be split per room and per session. [To confirm: cost of additional days]' => 'Yes. Check-in can be split per room and per session. For events over several days or venues, choose the Custom plan and we will prepare a quote.',
        'Guest data is only visible to authorised admins. [To confirm: compliance with Indonesia’s PDP Law and data storage details]' => 'Guest data is only visible to authorised admins. Event data can be downloaded while the plan is active and is deleted once its retention period ends.',
        '[Answer from the team: connectivity requirements at the venue]' => 'Yes. Check-in, the welcome screen and the door prize run in the browser and need a connection to the server. Set up a dedicated network for the crew, separate from guest Wi-Fi, and test it at the check-in points no later than the day before.',
        '[Answer from the team: estimated setup time]' => 'Preparation starts once we receive the first payment and the initial guest data. The final guest list is due three days before the event; small changes are possible until the day before.',
        '[Answer from the team: payment terms & methods]' => 'Payment comes in two parts: 50% on confirmation and 50% before the event day. Prices exclude VAT where applicable.',
        '[Jawaban dari tim: opsi custom desain]' => 'Bisa, di semua paket. Desain undangan dan e-ticket kami sesuaikan dengan tema acara klien.',
        '[Jawaban dari tim: opsi branding EO/klien di undangan, e-ticket, dan layar welcome]' => 'Bisa, di semua paket. Logo dan warna EO atau klien bisa dipasang di undangan, e-ticket, dan layar welcome.',
        '[Answer from the team: custom design options]' => 'Yes, on every plan. We match the invitation and e-ticket design to the client’s event theme.',
        '[Answer from the team: organiser/client branding options on invitations, e-tickets and the welcome screen]' => 'Yes, on every plan. The organiser’s or client’s logo and colours can go on invitations, e-tickets and the welcome screen.',
    ];

    /** @var list<string> */
    private const REMOVED_ROWS = ['Tambahan per tamu', 'Per extra guest'];

    /** @var array<string, string> */
    private const RENAMED_GROUPS = ['Tamu & harga' => 'Tamu & check-in', 'Guests & pricing' => 'Guests & check-in'];

    /** @var array<int, int> old seeded price => new price */
    private const PRICE_UPDATES = [8_100_000 => 8_500_000, 11_600_000 => 12_000_000];

    /** @var array<string, string|bool> Indonesian row label => Custom value; unlisted rows are ✓ */
    private const CUSTOM_VALUES = [
        'Tamu termasuk' => 'Sesuai kebutuhan',
        'Cara check-in' => 'QR / ID card / gate',
        'Undangan WhatsApp' => 'Sesuai kebutuhan',
        'QR scanner' => 'Sesuai kebutuhan',
        'Alat tap kartu' => 'Sesuai kebutuhan',
        'Gate otomatis (tamu lewat tanpa berhenti)' => 'Opsional',
        'ID card + lanyard' => 'Sesuai kebutuhan',
        'Tim on-site saat hari-H' => 'Sesuai kebutuhan',
    ];

    /** @var array<string, string> */
    private const ENGLISH_VALUES = ['Sesuai kebutuhan' => 'As needed', 'Opsional' => 'Optional'];

    public function run(): void
    {
        $this->upgradePricingPages();
        $this->fillAnsweredPlaceholders();
        $this->fillLegalPages();

        PricingComparisonRow::query()->whereIn('label', self::REMOVED_ROWS)->get()->each->delete();

        foreach (self::RENAMED_GROUPS as $from => $to) {
            PricingComparisonRow::query()->where('group_name', $from)->update(['group_name' => $to]);
        }

        $indonesianCustom = $this->upgrade('id', [
            'tagline' => 'Untuk event besar atau kebutuhan khusus',
            'support_summary' => 'Tim on-site · disesuaikan skala acara',
            'cta_label' => 'Konsultasi Custom',
            'cta_url' => '/demo',
            'features' => ['Jumlah tamu & titik check-in sesuai kebutuhan', 'Kombinasi scan QR, tap ID card, dan gate otomatis', 'Event multi-hari atau multi-lokasi', 'Integrasi & fitur khusus sesuai kebutuhan', 'Branding penuh untuk halaman & layar event'],
        ]);

        $this->upgrade('en', [
            'tagline' => 'For large events or special requirements',
            'support_summary' => 'On-site team · scaled to your event',
            'cta_label' => 'Talk to us about Custom',
            'cta_url' => null,
            'features' => ['Guest count & check-in points to fit your event', 'Any mix of QR scan, ID card tap and automatic gate', 'Multi-day or multi-venue events', 'Integrations & custom features as needed', 'Full branding on event pages & screens'],
        ], $indonesianCustom);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upgrade(string $locale, array $attributes, ?PricingPlan $translationOf = null): ?PricingPlan
    {
        $plans = PricingPlan::query()->where('locale', $locale)->orderBy('position')->get();

        if ($plans->isEmpty() || $plans->contains(fn (PricingPlan $plan): bool => $plan->price === null)) {
            return $plans->first(fn (PricingPlan $plan): bool => $plan->price === null);
        }

        foreach ($plans as $plan) {
            if (isset(self::PRICE_UPDATES[$plan->price])) {
                $plan->update(['price' => self::PRICE_UPDATES[$plan->price]]);
            }
        }

        $custom = PricingPlan::query()->create([
            'locale' => $locale,
            'translation_group_id' => $translationOf?->translation_group_id ?? PricingPlan::translationDefaults($locale)['translation_group_id'],
            ...$attributes,
            'name' => 'Custom',
            'price' => null,
            'extra_guest_price' => null,
            'is_highlighted' => false,
            'highlight_label' => null,
            'position' => $plans->max('position') + 1,
        ]);

        $indonesianLabels = PricingComparisonRow::query()->where('locale', 'id')->pluck('label', 'translation_group_id');

        PricingComparisonRow::query()->where('locale', $locale)->get()->each(function (PricingComparisonRow $row) use ($custom, $locale, $indonesianLabels): void {
            $value = self::CUSTOM_VALUES[$indonesianLabels[$row->translation_group_id] ?? $row->label] ?? true;

            if ($locale === 'en' && is_string($value)) {
                $value = self::ENGLISH_VALUES[$value] ?? $value;
            }

            $row->update(['values' => [...$row->values, $custom->id => $value]]);
        });

        return $custom;
    }

    private function upgradePricingPages(): void
    {
        Page::query()->where(fn ($query) => $query->where([['locale', 'id'], ['slug', 'harga']])->orWhere([['locale', 'en'], ['slug', 'pricing']]))
            ->get()
            ->each(function (Page $page): void {
                $blocks = collect($page->blocks)->map(function (array $block): array {
                    if (($block['type'] ?? null) !== 'page_header') {
                        return $block;
                    }

                    $intro = $block['data']['intro'] ?? null;
                    $block['data']['intro'] = self::PRICING_INTROS[$intro] ?? $intro;
                    $block['data']['align'] ??= 'center';

                    return $block;
                })->all();

                if ($blocks !== $page->blocks) {
                    $page->update(['blocks' => $blocks]);
                }
            });
    }

    /**
     * Swaps placeholder copy the team has since answered, only where the page
     * still carries the exact seeded placeholder.
     */
    private function fillAnsweredPlaceholders(): void
    {
        Page::query()->whereIn('slug', ['harga', 'faq', 'pricing'])->get()->each(function (Page $page): void {
            $blocks = $this->replaceStrings($page->blocks);

            if ($blocks !== $page->blocks) {
                $page->update(['blocks' => $blocks]);
            }
        });
    }

    private function replaceStrings(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->replaceStrings($item), $value);
        }

        return is_string($value) ? (self::ANSWERED_PLACEHOLDERS[$value] ?? $value) : $value;
    }

    /**
     * Fills the Terms and Privacy pages from content/stagy/legal.php while
     * they still carry the seeded "[… legal team …]" placeholders.
     */
    private function fillLegalPages(): void
    {
        $legal = require __DIR__.'/content/stagy/legal.php';
        $pages = ['syarat-ketentuan' => ['id', 'terms'], 'kebijakan-privasi' => ['id', 'privacy'], 'terms' => ['en', 'terms'], 'privacy-policy' => ['en', 'privacy']];

        Page::query()->whereIn('slug', array_keys($pages))->get()->each(function (Page $page) use ($legal, $pages): void {
            [$locale, $kind] = $pages[$page->slug];

            if ($page->locale !== $locale) {
                return;
            }

            $blocks = collect($page->blocks)->map(function (array $block) use ($legal, $locale, $kind): array {
                if (($block['type'] ?? null) !== 'legal_sections' || ! str_starts_with((string) ($block['data']['intro'] ?? ''), '[')) {
                    return $block;
                }

                $block['data'] = [...$block['data'], ...$legal[$locale][$kind]];

                return $block;
            })->all();

            if ($blocks !== $page->blocks) {
                $page->update(['blocks' => $blocks]);
            }
        });
    }
}
