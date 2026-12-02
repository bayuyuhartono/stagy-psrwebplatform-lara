<?php

namespace Database\Seeders;

use App\Features\Posts\Enums\PostStatus;
use App\Features\Posts\Enums\PostType;
use App\Features\Seo\Services\SeoService;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * The four blog categories and seven articles from the mockup, in Indonesian.
 * Article bodies and their SEO come from the Markdown files in
 * content/stagy/blog/ (front matter: meta_title, meta_description,
 * focus_keyword). A post still carrying the old placeholder body is filled
 * in, and so is one still carrying the seeded body from before the articles
 * linked to the product pages; a post the team rewrote in the CMS is left alone.
 */
class StagyBlogSeeder extends Seeder
{
    private const PLACEHOLDER_MARKERS = ['[Isi artikel lengkap dari tim Stagy.]', 'Satu titik scan untuk setiap [X] tamu'];

    public function run(SeoService $seo): void
    {
        $categories = collect(['panduan' => 'Panduan', 'tips-eo' => 'Tips EO', 'teknologi' => 'Teknologi', 'laporan' => 'Laporan'])
            ->map(fn (string $name, string $slug): Category => Category::query()->firstOrCreate(
                ['slug' => $slug, 'locale' => 'id'],
                [...Category::translationDefaults('id'), 'name' => $name],
            ));

        foreach ($this->articles() as [$date, $category, $title, $slug, $excerpt, $featured]) {
            ['body' => $body, 'seo' => $metadata] = $this->article($slug);
            $blocks = [['type' => 'rich_text', 'data' => ['content' => $body]]];

            $post = Post::query()->firstOrCreate(
                ['slug' => $slug, 'locale' => 'id'],
                [
                    ...Post::translationDefaults('id'),
                    'title' => $title,
                    'type' => PostType::Blog,
                    'status' => PostStatus::Published,
                    'excerpt' => $excerpt,
                    'is_featured' => $featured,
                    'blocks' => $blocks,
                    'published_at' => Carbon::parse($date.' 09:00:00'),
                ],
            );

            if (! $post->wasRecentlyCreated && ($this->hasPlaceholderBody($post) || $this->hasSeededBodyWithoutLinks($post, $body))) {
                $post->update(['blocks' => $blocks]);
            }

            if ($metadata !== [] && ! $post->seo()->exists()) {
                $seo->updateForContent($post, [...$metadata, 'robots_index' => true, 'robots_follow' => true, 'twitter_card' => 'summary_large_image']);
            }

            $post->categories()->syncWithoutDetaching([$categories[$category]->getKey()]);
        }
    }

    private function hasPlaceholderBody(Post $post): bool
    {
        $content = (string) data_get($post->blocks, '0.data.content', '');

        return collect(self::PLACEHOLDER_MARKERS)->contains(fn (string $marker): bool => str_contains($content, $marker));
    }

    /**
     * The body seeded before the articles linked to the product pages: the
     * current Markdown with its internal links reduced to their text. A post
     * the team has edited no longer matches and is left alone.
     */
    private function hasSeededBodyWithoutLinks(Post $post, string $body): bool
    {
        $withoutLinks = (string) preg_replace('/\[([^\]]+)\]\((\/[^)]*)\)/', '$1', $body);

        return $withoutLinks !== $body && data_get($post->blocks, '0.data.content') === $withoutLinks;
    }

    /**
     * The article body (front matter and the H1 removed; the page shows the
     * title itself) and its SEO fields.
     *
     * @return array{body: string, seo: array<string, string>}
     */
    private function article(string $slug): array
    {
        $raw = (string) file_get_contents(__DIR__."/content/stagy/blog/{$slug}.md");
        $seo = [];

        if (preg_match('/\A---\R(.*?)\R---\R/s', $raw, $frontMatter)) {
            $raw = substr($raw, strlen($frontMatter[0]));

            foreach (['meta_title', 'meta_description', 'focus_keyword'] as $key) {
                if (preg_match('/^'.$key.':\s*"?(.*?)"?\s*$/m', $frontMatter[1], $value)) {
                    $seo[$key] = $value[1];
                }
            }
        }

        return ['body' => trim((string) preg_replace('/\A\s*#\s.*\R/', '', $raw)), 'seo' => $seo];
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: bool}>
     */
    private function articles(): array
    {
        return [
            ['2026-11-03', 'panduan', 'Cara membuat buku tamu digital untuk event korporat', 'cara-membuat-buku-tamu-digital-untuk-event-korporat', 'Dari daftar Excel klien sampai tamu check-in pakai QR, langkah demi langkah.', true],
            ['2026-10-27', 'tips-eo', '7 penyebab antrean registrasi dan cara mengatasinya', '7-penyebab-antrean-registrasi-dan-cara-mengatasinya', 'Antrean panjang di meja tamu biasanya berawal dari hal yang bisa dicegah.', false],
            ['2026-10-20', 'teknologi', 'QR code vs RFID: mana yang cocok untuk event Anda?', 'qr-code-vs-rfid-mana-yang-cocok-untuk-event-anda', 'Perbandingan dua cara check-in berdasarkan jumlah tamu, venue, dan anggaran.', false],
            ['2026-10-13', 'tips-eo', 'Checklist H-7 untuk tim registrasi sebelum hari-H', 'checklist-h-7-untuk-tim-registrasi-sebelum-hari-h', 'Hal-hal yang wajib dicek seminggu sebelum acara agar antrean di pintu masuk tidak macet.', false],
            ['2026-10-06', 'panduan', 'Kirim undangan WhatsApp massal yang rapi dan personal', 'kirim-undangan-whatsapp-massal-yang-rapi-dan-personal', 'Tips menyusun pesan undangan, waktu kirim, dan cara memantau RSVP.', false],
            ['2026-09-29', 'laporan', 'Laporan kehadiran yang membuat klien puas', 'laporan-kehadiran-yang-membuat-klien-puas', 'Data apa saja yang perlu ada di laporan pasca-event untuk klien korporat.', false],
            ['2026-09-22', 'teknologi', 'Door prize digital: membuat momen undian lebih seru', 'door-prize-digital-membuat-momen-undian-lebih-seru', 'Undian di layar besar yang adil, cepat, dan langsung memberi kabar ke pemenang.', false],
        ];
    }
}
