<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\LandedCost;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public static function calcSettings(): array
    {
        $keys = ['india_extra_tariff', 'china_extra_tariff', 'mpf_rate', 'mpf_min', 'mpf_max', 'hmf_rate', 'insurance_rate', 'freight_rate', 'broker_fee', 'service_fee_rate', 'min_service_fee'];

        return collect($keys)->mapWithKeys(fn ($k) => [$k => (float) Setting::get($k)])->all();
    }

    public function home()
    {
        $cats = Category::active()->get();
        $first = $cats->first();
        $india = LandedCost::calculate(['origin' => 'india', 'unit_price_usd' => 6, 'quantity' => 1000, 'mfn_rate' => $first->us_mfn_rate ?? 8]);
        $china = LandedCost::calculate(['origin' => 'china', 'unit_price_usd' => 6, 'quantity' => 1000, 'mfn_rate' => $first->us_mfn_rate ?? 8, 'china_list_rate' => $first->china_list_rate ?? 7.5]);

        return view('pages.home', [
            'categories' => $cats,
            'example' => ['category' => $first, 'india' => $india, 'china' => $china],
            'products' => Product::visible()->with(['supplier.category', 'category'])->latest()->take(8)->get(),
            'factoryCount' => Supplier::where('approval', 'approved')->where('is_public', true)->where('is_verified', true)->count(),
        ]);
    }

    public function calculator()
    {
        return view('pages.calculator', ['categories' => Category::active()->get(), 'settings' => self::calcSettings()]);
    }

    // JSON version of the calculator, for checking the formula server-side.
    public function calculate(Request $request)
    {
        $data = $request->validate([
            'origin' => 'required|in:india,china',
            'unit_price_usd' => 'required|numeric|min:0|max:100000',
            'quantity' => 'required|integer|min:1|max:10000000',
            'mode' => 'required|in:sea,air',
            'mfn_rate' => 'required|numeric|min:0|max:100',
            'china_list_rate' => 'nullable|numeric|min:0|max:100',
            'freight_usd' => 'nullable|numeric|min:0',
            'broker_usd' => 'nullable|numeric|min:0',
            'inland_usd' => 'nullable|numeric|min:0',
            'include_fee' => 'nullable|boolean',
        ]);

        return response()->json(LandedCost::calculate($data));
    }

    public function products(Request $request)
    {
        $products = Product::visible()->with(['supplier.category', 'category'])
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->category)))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%' . $request->q . '%')->orWhere('description', 'like', '%' . $request->q . '%')))
            ->latest()->paginate(16)->withQueryString();

        $categories = Category::active()->get();

        return view('pages.products', ['products' => $products, 'categories' => $categories, 'current' => $request->filled('category') ? $categories->firstWhere('slug', $request->category) : null]);
    }

    public function factories(Request $request)
    {
        $factories = Supplier::with('category')->withCount(['products' => fn ($p) => $p->where('is_active', true)->where('flagged', false)])
            ->where('is_public', true)->where('approval', 'approved')
            ->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->category)))
            ->orderByDesc('is_verified')->orderByDesc('field_score')->paginate(12)->withQueryString();

        $categories = Category::active()->get();

        return view('pages.factories', ['factories' => $factories, 'categories' => $categories, 'current' => $request->filled('category') ? $categories->firstWhere('slug', $request->category) : null]);
    }

    public function howItWorks()
    {
        return view('pages.how-it-works', ['settings' => self::calcSettings(), 'inspectionFee' => (float) Setting::get('inspection_fee'), 'minOrder' => (float) Setting::get('min_order_usd')]);
    }

    public function importRules()
    {
        return view('pages.import-rules', ['categories' => Category::active()->get(), 'tariffNote' => Setting::get('tariff_note')]);
    }

    public function legal(string $page)
    {
        $map = ['terms' => ['legal.terms', 'Buyer terms'], 'supplier-terms' => ['legal.supplier_terms', 'Supplier terms'], 'privacy' => ['legal.privacy', 'Privacy policy']];
        abort_unless(isset($map[$page]), 404);

        return view('legal.show', ['key' => $map[$page][0], 'title' => $map[$page][1], 'version' => $page === 'privacy' ? null : \App\Support\Cms::termsVersion()]);
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function storeEnquiry(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'company' => 'nullable|string|max:150',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:30',
            'message' => 'required|string|max:2000',
            'company_url' => 'prohibited', // honeypot
        ]);
        unset($data['company_url']);
        if (! AuthController::captchaOk($request)) {
            return back()->withErrors(['name' => 'Please complete the security check.'])->withInput();
        }
        Enquiry::create($data + ['source' => 'contact']);
        // Autopilot: instant "we got your message" email (switch off in Admin > Autopilot).
        if (\App\Models\Setting::get('enquiry_autoreply') !== '0') {
            try {
                \Illuminate\Support\Facades\Mail::raw(cms('email.enquiry_ack_line') . "\n\n" . cms('email.signature'), fn ($m) => $m->to($data['email'])->subject(cms('email.enquiry_ack_subject')));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('ok', cms('contact.thanks'));
    }

    public function blog()
    {
        return view('pages.blog', ['posts' => Post::live()->where('type', 'post')->latest('published_at')->paginate(12)]);
    }

    public function post(Request $request, string $slug)
    {
        return $this->showPost($request, $slug, 'post');
    }

    public function page(Request $request, string $slug)
    {
        return $this->showPost($request, $slug, 'page');
    }

    // Drafts and scheduled posts are hidden from everyone except a logged-in admin (shown with a "preview" banner).
    private function showPost(Request $request, string $slug, string $type)
    {
        $post = Post::where('type', $type)->where('slug', $slug)->firstOrFail();
        $preview = ! $post->isLive();
        abort_if($preview && ! $request->user()?->isAdmin(), 404);
        $more = $type === 'post' ? Post::live()->where('type', 'post')->where('id', '!=', $post->id)->latest('published_at')->take(3)->get() : collect();

        return response()->view('pages.post', ['post' => $post, 'preview' => $preview, 'more' => $more])
            ->header('X-Robots-Tag', $preview ? 'noindex' : 'all');
    }

    public function sitemap()
    {
        $contentDate = optional(\App\Models\ContentBlock::max('updated_at'), fn ($d) => \Illuminate\Support\Carbon::parse($d)->toAtomString());
        $urls = collect([route('home'), route('how'), route('products'), route('factories'), route('calculator'), route('rules'), route('blog'), route('contact'), route('register'), route('vendor.register'),
            route('legal', 'terms'), route('legal', 'supplier-terms'), route('legal', 'privacy')])->map(fn ($u) => ['loc' => $u, 'lastmod' => $contentDate]);
        foreach (Category::active()->get(['slug', 'updated_at']) as $c) {
            $urls->push(['loc' => route('products', ['category' => $c->slug]), 'lastmod' => $c->updated_at?->toAtomString()]);
        }
        foreach (Post::live()->latest('published_at')->get(['type', 'slug', 'updated_at']) as $p) {
            $urls->push(['loc' => $p->url(), 'lastmod' => $p->updated_at->toAtomString()]);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>' . e($u['loc']) . '</loc>' . ($u['lastmod'] ? '<lastmod>' . $u['lastmod'] . '</lastmod>' : '') . '</url>';
        }

        return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function feed()
    {
        $posts = Post::live()->where('type', 'post')->latest('published_at')->take(20)->get();
        $x = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>'
            . '<title>' . e(Setting::get('site_name') . ': ' . cms('blog.title')) . '</title><link>' . e(route('blog')) . '</link>'
            . '<atom:link href="' . e(route('blog.feed')) . '" rel="self" type="application/rss+xml"/>'
            . '<description>' . e(cms('seo.blog.description')) . '</description><language>en-us</language>';
        foreach ($posts as $p) {
            $x .= '<item><title>' . e($p->title) . '</title><link>' . e($p->url()) . '</link><guid>' . e($p->url()) . '</guid>'
                . '<pubDate>' . $p->published_at->toRfc2822String() . '</pubDate><description>' . e($p->excerpt ?: $p->meta_description ?: '') . '</description></item>';
        }

        return response($x . '</channel></rss>', 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function robots()
    {
        if (config('importsetu.staging_password') !== '') {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
        }
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /supplier/\nDisallow: /dashboard\nDisallow: /requests\nDisallow: /orders\nDisallow: /account\nDisallow: /install\nDisallow: /team-report\nDisallow: /deploy\nAllow: /supplier/register\n\nSitemap: " . route('sitemap') . "\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
