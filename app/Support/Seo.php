<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Search-engine helpers: which pages Google may index, the canonical address of each page,
 * and structured data (JSON-LD) that helps Google show rich results.
 */
class Seo
{
    // Public pages that should appear in Google. Everything else (logins, dashboards, admin) is noindex.
    public const INDEXABLE = ['home', 'how', 'calculator', 'products', 'factories', 'rules', 'contact', 'legal', 'blog', 'blog.show', 'page.show', 'register', 'vendor.register'];

    // Query parameters that make a different, useful page. Anything else is dropped from the canonical address.
    private const KEEP_PARAMS = ['category', 'page'];

    private static array $extra = [];

    // Pages add their own structured data (FAQ, article, tool) here; the layout prints it once.
    public static function add(?array $node): void
    {
        if ($node) {
            self::$extra[] = $node;
        }
    }

    public static function extra(): array
    {
        return self::$extra;
    }

    public static function indexable(): bool
    {
        $r = request();
        if (! in_array($r->route()?->getName(), self::INDEXABLE, true)) {
            return false;
        }
        // Search results and odd parameters are thin/duplicate pages: let Google follow links, but not index them.
        foreach (array_keys($r->query()) as $k) {
            if (! in_array($k, self::KEEP_PARAMS, true)) {
                return false;
            }
        }

        return true;
    }

    public static function robots(): string
    {
        if (config('importsetu.staging_password') !== '') {
            return 'noindex,nofollow';
        }

        return self::indexable() ? 'index,follow,max-image-preview:large,max-snippet:-1' : 'noindex,follow';
    }

    public static function canonical(): string
    {
        $q = collect(request()->query())->only(self::KEEP_PARAMS)->filter(fn ($v, $k) => is_string($v) && $v !== '' && ! ($k === 'page' && (int) $v <= 1));
        $q = $q->map(fn ($v, $k) => $k === 'page' ? (string) (int) $v : $v)->sortKeys();

        return url()->current() . ($q->isNotEmpty() ? '?' . http_build_query($q->all()) : '');
    }

    public static function shareImage(): string
    {
        return Cms::image('seo.share_image') ?? asset('images/og-default.png');
    }

    public static function jsonLd(array $data): HtmlString
    {
        // JSON_HEX_TAG turns < and > into </>, so text can never close the script tag.
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

        return new HtmlString('<script type="application/ld+json">' . $json . '</script>');
    }

    public static function organization(): array
    {
        $org = [
            '@type' => 'Organization',
            '@id' => url('/') . '#organization',
            'name' => \App\Models\Setting::get('site_name'),
            'url' => url('/'),
            'logo' => Cms::image('site.logo') ?? asset('images/logo-mark.png'),
            'description' => Cms::t('seo.default_description'),
            'parentOrganization' => ['@type' => 'Organization', 'name' => 'HeadFord Interactive', 'url' => 'https://headfordinteractive.com'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => Cms::t('seo.org_street'), 'addressLocality' => Cms::t('seo.org_city'), 'addressRegion' => Cms::t('seo.org_region'), 'postalCode' => Cms::t('seo.org_postal'), 'addressCountry' => 'US'],
            'areaServed' => 'US',
        ];
        if ($e = Cms::t('seo.org_email')) {
            $org['email'] = $e;
        }
        if ($p = Cms::t('seo.org_phone')) {
            $org['telephone'] = $p;
        }
        if ($same = array_values(array_filter(Cms::lines('seo.org_same_as'), fn ($u) => preg_match('#^https://[^\s<>"]+$#', $u)))) {
            $org['sameAs'] = $same;
        }

        return $org;
    }

    public static function website(): array
    {
        return ['@type' => 'WebSite', '@id' => url('/') . '#website', 'url' => url('/'), 'name' => \App\Models\Setting::get('site_name'), 'publisher' => ['@id' => url('/') . '#organization'], 'inLanguage' => 'en-US'];
    }

    public static function breadcrumbs(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $i => [$name, $url]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
        }

        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    public static function faqPage($faqs): ?array
    {
        if ($faqs->isEmpty()) {
            return null;
        }

        return ['@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($f) => [
            '@type' => 'Question',
            'name' => Cms::fill($f->question),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags((string) Cms::markdown($f->answer)))],
        ])->values()->all()];
    }

    public static function graph(array $nodes): HtmlString
    {
        return self::jsonLd(['@context' => 'https://schema.org', '@graph' => array_values(array_filter($nodes))]);
    }
}
