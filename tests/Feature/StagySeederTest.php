<?php

use App\Features\ContentBlocks\ContentBlockRegistry;
use App\Features\Themes\Services\ThemeManager;
use App\Models\Category;
use App\Models\FeatureFlag;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\PricingAddon;
use App\Models\PricingComparisonRow;
use App\Models\PricingPlan;
use App\Models\WebsiteSetting;
use App\Rules\ValidContentBlocks;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StagyBlogSeeder;
use Database\Seeders\StagyPricingUpgradeSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

uses(LazilyRefreshDatabase::class);

function seedStagySite(): void
{
    config(['themes.active' => 'stagy']);
    $themes = app(ThemeManager::class);
    $themes->flush();
    $themes->boot();
    view()->getFinder()->flush();

    Storage::fake(config('media.disk'));
    test()->seed(DatabaseSeeder::class);
}

test('the stagy seed creates the mockup content in Indonesian', function () {
    seedStagySite();

    expect(Page::query()->where('locale', 'id')->pluck('slug')->sort()->values()->all())
        ->toBe(['blog', 'cara-kerja', 'demo', 'faq', 'fitur', 'harga', 'home', 'kebijakan-privasi', 'syarat-ketentuan'])
        ->and(Menu::query()->where('locale', 'id')->pluck('location')->sort()->values()->all())->toBe(['footer-help', 'footer-product', 'header'])
        ->and(PricingPlan::query()->where('locale', 'id')->orderBy('position')->pluck('name')->all())->toBe(['Basic', 'Professional', 'Enterprise', 'Custom'])
        ->and(PricingComparisonRow::query()->where('locale', 'id')->count())->toBe(20)
        ->and(PricingAddon::query()->where('locale', 'id')->count())->toBe(11)
        ->and(Category::query()->count())->toBe(4)
        ->and(Post::query()->count())->toBe(7)
        ->and(Post::query()->where('is_featured', true)->value('slug'))->toBe('cara-membuat-buku-tamu-digital-untuk-event-korporat')
        ->and(WebsiteSetting::query()->where('group', 'general')->value('settings')['site_name'])->toBe('Stagy');

    $articleBodies = Post::query()->get()->map(fn (Post $post): string => $post->blocks[0]['data']['content']);
    $featureGroups = collect(Page::query()->where('slug', 'fitur')->value('blocks'))->where('type', 'feature_group');

    expect($articleBodies->filter(fn (string $body): bool => str_contains($body, '[Isi artikel lengkap'))->all())->toBe([])
        ->and($articleBodies->every(fn (string $body): bool => ! str_starts_with($body, '---') && ! str_starts_with($body, '# ')))->toBeTrue()
        ->and($articleBodies->every(fn (string $body): bool => str_contains($body, '](/')))->toBeTrue()
        ->and(Post::query()->where('slug', 'door-prize-digital-membuat-momen-undian-lebih-seru')->first()->seo->meta_title)->toBe('Door Prize Digital: Bikin Undian Event Lebih Seru')
        ->and(Post::query()->whereNull('cover_image_id')->count())->toBe(0)
        ->and($featureGroups)->toHaveCount(4)
        ->and($featureGroups->every(fn (array $block): bool => filled($block['data']['media_id'] ?? null)))->toBeTrue();

    $pageCopy = Page::query()->get()->map(fn (Page $page): string => json_encode($page->blocks, JSON_UNESCAPED_UNICODE))->implode("\n");

    foreach (['[Konfirmasi', '[Jawaban dari tim', '[Isi dari tim legal', '[To confirm', '[Answer from the team', '[Content from the legal team'] as $placeholder) {
        expect($pageCopy)->not->toContain($placeholder);
    }

    expect(Page::query()->whereNull('translation_group_id')->exists())->toBeFalse()
        ->and(PricingPlan::query()->whereNull('translation_group_id')->exists())->toBeFalse();
});

test('every seeded page passes the content block schemas', function () {
    seedStagySite();

    Page::query()->each(function (Page $page) {
        $validator = Validator::make(['blocks' => $page->blocks], ['blocks' => [new ValidContentBlocks(app(ContentBlockRegistry::class))]]);

        expect($validator->errors()->all())->toBe([], "Page [{$page->slug}] has invalid blocks.");
    });
});

test('the stagy seed switches off services and portfolio but keeps the contact API for the demo form', function () {
    seedStagySite();

    expect(FeatureFlag::query()->where('name', 'services')->value('enabled'))->toBeFalse()
        ->and(FeatureFlag::query()->where('name', 'portfolio')->value('enabled'))->toBeFalse()
        ->and(FeatureFlag::query()->where('name', 'contact-messages')->value('enabled'))->toBeTrue()
        ->and(FeatureFlag::query()->where('name', 'pricing')->value('enabled'))->toBeTrue();
});

test('running the seed again changes nothing and keeps editors\' changes', function () {
    seedStagySite();
    Page::query()->where('slug', 'harga')->update(['title' => 'Harga (diedit)']);
    WebsiteSetting::query()->where('group', 'general')->first()->update(['settings' => ['site_name' => 'Stagy ID', 'tagline' => 'Tagline sendiri']]);

    test()->seed(DatabaseSeeder::class);

    expect(Page::query()->count())->toBe(17)
        ->and(Page::query()->where('slug', 'harga')->value('title'))->toBe('Harga (diedit)')
        ->and(PricingPlan::query()->count())->toBe(8)
        ->and(PricingComparisonRow::query()->count())->toBe(40)
        ->and(Post::query()->count())->toBe(7)
        ->and(Menu::query()->count())->toBe(6)
        ->and(WebsiteSetting::query()->where('group', 'general')->value('settings'))->toMatchArray(['site_name' => 'Stagy ID', 'tagline' => 'Tagline sendiri']);
});

test('pricing seeded from the older mockup is upgraded once, in every language', function () {
    $basic = PricingPlan::factory()->create(['locale' => 'id', 'name' => 'Basic', 'price' => 4_000_000, 'position' => 0]);
    $pro = PricingPlan::factory()->create(['locale' => 'id', 'name' => 'Professional', 'price' => 8_100_000, 'position' => 1]);
    $enPro = PricingPlan::factory()->create(['locale' => 'en', 'name' => 'Professional', 'price' => 8_100_000, 'position' => 0, 'translation_group_id' => $pro->translation_group_id]);
    $row = PricingComparisonRow::factory()->create(['locale' => 'id', 'label' => 'Tamu termasuk', 'values' => [$basic->id => '200', $pro->id => '200']]);
    $enRow = PricingComparisonRow::factory()->create(['locale' => 'en', 'label' => 'Guests included', 'translation_group_id' => $row->translation_group_id, 'values' => [$enPro->id => '200']]);
    $checkRow = PricingComparisonRow::factory()->create(['locale' => 'id', 'label' => 'Export Excel', 'values' => [$basic->id => true, $pro->id => true]]);
    $extraGuestRow = PricingComparisonRow::factory()->create(['locale' => 'id', 'group_name' => 'Tamu & harga', 'label' => 'Tambahan per tamu', 'values' => [$basic->id => 'Rp2.500', $pro->id => 'Rp17.500']]);
    $row->update(['group_name' => 'Tamu & harga']);
    $pricingPage = Page::factory()->create(['locale' => 'id', 'slug' => 'harga', 'blocks' => [
        ['type' => 'page_header', 'data' => ['heading' => 'Harga', 'intro' => 'Semua paket sudah termasuk 200 tamu, sistem, undangan WhatsApp, perangkat check-in, dan tim on-site. Tamu lebih banyak? Tinggal tambah per tamu.']],
    ]]);

    $this->seed(StagyPricingUpgradeSeeder::class);
    $this->seed(StagyPricingUpgradeSeeder::class);

    $custom = PricingPlan::query()->where('locale', 'id')->whereNull('price')->sole();
    $enCustom = PricingPlan::query()->where('locale', 'en')->whereNull('price')->sole();

    expect($custom->only('name', 'position'))->toBe(['name' => 'Custom', 'position' => 2])
        ->and($enCustom->translation_group_id)->toBe($custom->translation_group_id)
        ->and($pro->fresh()->price)->toBe(8_500_000)
        ->and($basic->fresh()->price)->toBe(4_000_000)
        ->and($row->fresh()->values[$custom->id])->toBe('Sesuai kebutuhan')
        ->and($enRow->fresh()->values[$enCustom->id])->toBe('As needed')
        ->and($checkRow->fresh()->values[$custom->id])->toBeTrue()
        ->and($extraGuestRow->fresh()->trashed())->toBeTrue()
        ->and($row->fresh()->group_name)->toBe('Tamu & check-in')
        ->and($pricingPage->fresh()->blocks[0]['data'])->toMatchArray(['align' => 'center', 'intro' => 'Paket Basic sampai Enterprise sudah termasuk 200 tamu, sistem, undangan WhatsApp, perangkat check-in, dan tim on-site. Tamu lebih banyak? Tinggal tambah per tamu. Butuh skala atau alur khusus? Pilih paket Custom.']);
});

test('re-seeding links an untouched article to the product pages but leaves edited ones alone', function () {
    seedStagySite();
    $slug = 'door-prize-digital-membuat-momen-undian-lebih-seru';
    $linked = Post::query()->where('slug', $slug)->value('blocks')[0]['data']['content'];
    $unlinked = preg_replace('/\[([^\]]+)\]\((\/[^)]*)\)/', '$1', $linked);
    // Simulate production data, which was seeded as markdown (DatabaseSeeder runs
    // without model events), so skip the rich-text normalizer here.
    Post::withoutEvents(function () use ($slug, $unlinked): void {
        Post::query()->where('slug', $slug)->first()->update(['blocks' => [['type' => 'rich_text', 'data' => ['content' => $unlinked]]]]);
        Post::query()->where('slug', 'laporan-kehadiran-yang-membuat-klien-puas')->first()->update(['blocks' => [['type' => 'rich_text', 'data' => ['content' => 'Ditulis ulang di CMS.']]]]);
    });

    $this->seed(StagyBlogSeeder::class);

    $content = Post::query()->where('slug', $slug)->value('blocks')[0]['data']['content'];

    expect($content)->not->toBe($unlinked)
        ->and(preg_match('/href="\/|\]\(\//', $content))->toBe(1)
        ->and(Post::query()->where('slug', 'laporan-kehadiran-yang-membuat-klien-puas')->value('blocks')[0]['data']['content'])->toBe('Ditulis ulang di CMS.');
});

test('every seeded page renders', function (string $path, string $expected) {
    seedStagySite();

    $this->get($path)->assertSuccessful()->assertSee($expected, false);
})->with([
    'home' => ['/', 'Aplikasi registrasi &amp; check-in event klien Anda'],
    'features' => ['/fitur', 'Tamu terdata, undangan terkirim'],
    'how it works' => ['/cara-kerja', 'Tim on-site · 3 alat tap ID card'],
    'pricing' => ['/harga', 'Rp12 juta'],
    'faq' => ['/faq', 'Bisakah check-in memakai HP?'],
    'demo' => ['/demo', 'data-demo-form'],
    'terms' => ['/syarat-ketentuan', 'Pemesanan &amp; pembayaran'],
    'privacy' => ['/kebijakan-privasi', 'Data yang kami kumpulkan'],
    'blog' => ['/blog', 'Cara membuat buku tamu digital untuk event korporat'],
    'article' => ['/blog/cara-membuat-buku-tamu-digital-untuk-event-korporat', 'Mulai dari daftar tamu yang rapi'],
]);

test('the header and footer menus link to the seeded pages', function () {
    seedStagySite();

    $this->get('/')
        ->assertSuccessful()
        ->assertSee('href="/cara-kerja"', false)
        ->assertSee('href="/blog"', false)
        ->assertSee('href="/kebijakan-privasi"', false);
});

test('the default theme seed gives its content translation groups', function () {
    test()->seed(DatabaseSeeder::class);

    expect(Page::query()->count())->toBeGreaterThan(0)
        ->and(Page::query()->whereNull('translation_group_id')->exists())->toBeFalse()
        ->and(Menu::query()->whereNull('translation_group_id')->exists())->toBeFalse()
        ->and(Post::query()->whereNull('translation_group_id')->exists())->toBeFalse();
});
