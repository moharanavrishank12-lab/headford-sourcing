<?php

namespace App\Support;

use App\Models\MenuLink;

class Menus
{
    // Used until the admin adds links of their own, and by the seeder.
    public static function defaults(): array
    {
        return [
            'header' => [['How it works', '/how-it-works'], ['Products', '/products'], ['Factories', '/factories'], ['Landed cost', '/landed-cost-calculator'], ['Guides', '/blog'], ['Contact', '/contact']],
            'footer_brands' => [['How it works', '/how-it-works'], ['India vs China landed cost', '/landed-cost-calculator'], ['US import rules', '/us-import-rules'], ['Guides', '/blog'], ['Get factory quotes', '/register']],
            'footer_company' => [['Factories: join as a supplier', '/supplier/register'], ['Contact', '/contact'], ['Buyer terms', '/legal/terms'], ['Supplier terms', '/legal/supplier-terms'], ['Privacy', '/legal/privacy']],
        ];
    }

    public static function get(string $location)
    {
        $links = MenuLink::for($location);
        if ($links->isNotEmpty() || MenuLink::where('location', $location)->exists()) {
            return $links->map(fn ($l) => ['label' => $l->label, 'url' => $l->url, 'new_tab' => $l->new_tab])->all();
        }

        return array_map(fn ($l) => ['label' => $l[0], 'url' => $l[1], 'new_tab' => false], self::defaults()[$location] ?? []);
    }

    public static function isActive(string $url): bool
    {
        if (! str_starts_with($url, '/') || $url === '/') {
            return $url === '/' && request()->is('/');
        }
        $path = trim(parse_url($url, PHP_URL_PATH) ?? '', '/');

        return $path !== '' && (request()->is($path) || request()->is($path . '/*'));
    }
}
