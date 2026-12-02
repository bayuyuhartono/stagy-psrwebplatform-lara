<?php

namespace App\Http\Controllers\Public;

use App\Features\Integrations\Services\RecaptchaVerifier;
use App\Features\Menus\Repositories\MenuRepository;
use App\Features\Themes\Services\ThemeSettings;
use App\Features\WebsiteSettings\Services\PublicWebsiteSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactPageController extends Controller
{
    public function __construct(
        private PublicWebsiteSettings $publicSettings,
        private MenuRepository $menus,
    ) {}

    /**
     * A theme with its own request-demo page (Stagy) sends the generic contact
     * page there permanently, so it is never indexed as a stray duplicate.
     */
    public function show(RecaptchaVerifier $recaptcha, ThemeSettings $themeSettings): View|RedirectResponse
    {
        $demoPageSlug = $themeSettings->get('demo_page_slug');

        if (filled($demoPageSlug)) {
            return redirect()->to(localized_route('website.pages.show', $demoPageSlug), 301);
        }

        return view('public.contact', [
            'settings' => $this->publicSettings->forCurrentLocale(),
            'menu' => $this->menus->findActiveByLocationOrNull('header'),
            'recaptchaSiteKey' => $recaptcha->siteKey(),
        ]);
    }
}
