<?php

namespace App\Features\Seo\Services;

class RobotsService
{
    public function content(): string
    {
        return implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /api/',
            'Disallow: /cms',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ]);
    }
}
