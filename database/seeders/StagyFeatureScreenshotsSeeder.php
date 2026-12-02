<?php

namespace Database\Seeders;

use App\Features\Media\Services\MediaService;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Product screenshots for the four feature groups on the Features page (ID
 * and EN), from content/stagy/screenshots/. Each file goes through the media
 * library like a CMS upload, so it gets responsive variants and is reused by
 * checksum on a re-run. A group that already has a screenshot keeps it.
 * Skipped when no user exists yet to own the uploads.
 */
class StagyFeatureScreenshotsSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: string, 2: list<string>}> key => [file, alt text, anchors] */
    private const SCREENSHOTS = [
        'before' => ['sebelum-undangan.jpg', 'Daftar undangan dengan status kirim WhatsApp dan email', ['sebelum', 'before']],
        'venue' => ['venue-layar-welcome.jpg', 'Layar welcome menampilkan tamu yang sudah check-in', ['venue']],
        'highlight' => ['momen-door-prize.jpg', 'Layar undian door prize di panggung', ['highlight']],
        'after' => ['sesudah-dashboard.jpg', 'Dashboard kehadiran real-time', ['sesudah', 'after']],
    ];

    public function run(MediaService $media): void
    {
        $uploader = User::query()->where('email', 'admin@example.com')->first() ?? User::query()->oldest()->first();
        $pages = Page::query()
            ->where(fn ($query) => $query->where([['locale', 'id'], ['slug', 'fitur']])->orWhere([['locale', 'en'], ['slug', 'features']]))
            ->get();

        if ($uploader === null || $pages->isEmpty()) {
            return;
        }

        $mediaIdsByAnchor = [];

        foreach (self::SCREENSHOTS as [$file, $alt, $anchors]) {
            $path = __DIR__."/content/stagy/screenshots/{$file}";
            $uploaded = $media->upload($uploader, new UploadedFile($path, $file, 'image/jpeg', null, true), ['folder' => 'stagy', 'alt_text' => $alt]);

            foreach ($anchors as $anchor) {
                $mediaIdsByAnchor[$anchor] = $uploaded->getKey();
            }
        }

        $pages->each(function (Page $page) use ($mediaIdsByAnchor): void {
            $blocks = collect($page->blocks)->map(function (array $block) use ($mediaIdsByAnchor): array {
                $anchor = $block['data']['anchor'] ?? null;

                if (($block['type'] ?? null) !== 'feature_group' || filled($block['data']['media_id'] ?? null) || ! isset($mediaIdsByAnchor[$anchor])) {
                    return $block;
                }

                $block['data']['media_id'] = $mediaIdsByAnchor[$anchor];

                return $block;
            })->all();

            if ($blocks !== $page->blocks) {
                $page->update(['blocks' => $blocks]);
            }
        });
    }
}
