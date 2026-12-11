<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The website's side of the link with HeadFord Ops (a separate app). Ops may only hand over a guide
 * as a blog DRAFT, or a factory found by the Factory Scout. A scouted factory that meets HFS's criteria
 * (decided in Ops) goes live straight away, without the Verified badge, which still needs a factory visit;
 * the others wait as pending or are rejected. Ops can only change factories the Scout itself listed and
 * that are still pending: it never touches a factory that registered itself or one Jiten already decided.
 * Locked by TEAM_REPORT_TOKEN.
 */
class OpsLinkController extends Controller
{
    private function guard(Request $request): void
    {
        $token = (string) config('importsetu.team_report_token');
        abort_if(strlen($token) < 32 || ! hash_equals($token, (string) $request->bearerToken()), 404);
    }

    public function blogDraft(Request $request)
    {
        $this->guard($request);
        $in = $request->validate([
            'title' => 'required|string|max:160',
            'slug' => 'nullable|string|max:160',
            'meta_description' => 'nullable|string|max:170',
            'body' => 'required|string|max:100000',
        ]);
        $slug = Str::slug($in['slug'] ?: $in['title']) ?: 'guide-' . Str::lower(Str::random(6));
        if (Post::where('slug', $slug)->exists() || in_array($slug, ['admin', 'login', 'register', 'supplier', 'dashboard', 'install', 'api', 'sitemap', 'robots'], true)) {
            $slug .= '-' . Str::lower(Str::random(4));
        }
        $post = Post::create(['type' => 'post', 'status' => 'draft', 'title' => strip_tags($in['title']), 'slug' => $slug,
            'meta_description' => $in['meta_description'] ?? null, 'excerpt' => $in['meta_description'] ?? null, 'body' => $in['body']]);
        ActivityLog::record('ops_blog_draft', 'Guide received from HeadFord Ops as a draft: ' . Str::limit($post->title, 80));

        return response()->json(['ok' => true, 'edit_url' => route('admin.posts.edit', $post)], 201);
    }

    /** A factory found by the Factory Scout becomes a hidden, pending listing for Jiten to verify and approve. */
    public function factoryDraft(Request $request)
    {
        $this->guard($request);
        $in = $request->validate([
            'name' => 'required|string|max:160',
            'city' => 'nullable|string|max:80',
            'state' => 'nullable|string|max:80',
            'category' => 'nullable|string|max:160',
            'products' => 'nullable|string|max:500',
            'about' => 'nullable|string|max:2900',
            'gstin' => 'nullable|string|max:40',
            'public_email' => 'nullable|string|max:160',
            'source_url' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:3000',
            'score' => 'nullable|integer|min:0|max:10',
            'ops_ref' => 'nullable|integer',
            'decision' => 'nullable|in:pending,live,reject',
        ]);
        $decision = $in['decision'] ?? 'pending';
        $clean = fn ($v) => trim(strip_tags((string) $v));
        $name = $clean($in['name']);
        $city = $clean($in['city'] ?? '');
        abort_if($name === '', 422, 'Name is empty.');

        $gstin = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($in['gstin'] ?? '')));
        $gstin = preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gstin) ? $gstin : null;
        $existing = ($gstin ? Supplier::where('gstin', $gstin)->first() : null)
            ?? Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->when($city !== '', fn ($q) => $q->whereRaw('LOWER(city) = ?', [mb_strtolower($city)]))->first();
        if ($existing) {
            if ($existing->signup_source === 'factory-scout' && $existing->approval === 'pending' && $decision !== 'pending') {
                $live = $decision === 'live';
                $existing->update(['approval' => $live ? 'approved' : 'rejected', 'is_public' => $live]);
                ActivityLog::record($live ? 'ops_factory_live' : 'ops_factory_rejected', ($live ? 'Factory Scout find went live (meets HFS criteria): ' : 'Factory Scout find rejected (does not fit HFS now): ') . Str::limit($existing->name, 80));
            }

            return response()->json(['ok' => true, 'existing' => true, 'id' => $existing->id, 'state' => $existing->approval, 'edit_url' => route('admin.suppliers.edit', $existing)]);
        }
        if ($decision === 'reject') {
            return response()->json(['ok' => true, 'existing' => false, 'skipped' => true, 'state' => 'rejected', 'edit_url' => '']);
        }
        $live = $decision === 'live';

        $source = $clean($in['source_url'] ?? '');
        $email = $clean($in['public_email'] ?? '');
        $notes = implode("\n", array_filter([
            $live ? 'FOUND BY FACTORY SCOUT (AI) and put live because it meets HFS criteria. The factory has NOT registered itself yet and is NOT visited (no Verified badge).'
                : 'FOUND BY FACTORY SCOUT (AI) - the factory has NOT registered itself yet. Verify before approving.',
            isset($in['score']) ? 'Scout score: ' . $in['score'] . '/10' : null,
            $email !== '' ? 'Public email: ' . $email : null,
            preg_match('#^https?://#i', $source) ? 'Found on: ' . $source : null,
            ($in['gstin'] ?? '') !== '' && ! $gstin ? 'GSTIN as found (format not valid): ' . $clean($in['gstin']) : null,
            ($in['notes'] ?? '') !== '' ? 'Scout notes: ' . $clean($in['notes']) : null,
            isset($in['ops_ref']) ? 'HeadFord Ops item #' . $in['ops_ref'] : null,
        ]));

        $supplier = Supplier::create([
            'name' => $name, 'city' => $city ?: null, 'state' => $clean($in['state'] ?? '') ?: null, 'country' => 'India',
            'category_id' => $this->categoryFor($clean(($in['category'] ?? '') . ' ' . ($in['products'] ?? ''))),
            'products' => $clean($in['products'] ?? $in['category'] ?? '') ?: null, 'about' => $clean($in['about'] ?? '') ?: null,
            'gstin' => $gstin, 'docs_status' => 'pending', 'approval' => $live ? 'approved' : 'pending', 'is_verified' => false, 'is_public' => $live,
            'signup_source' => 'factory-scout', 'internal_notes' => mb_substr($notes, 0, 2900),
        ]);
        ActivityLog::record($live ? 'ops_factory_live' : 'ops_factory_draft', ($live ? 'Factory Scout find went live (meets HFS criteria): ' : 'Factory found by the Factory Scout, waiting for approval: ') . Str::limit($name, 80));

        return response()->json(['ok' => true, 'existing' => false, 'id' => $supplier->id, 'state' => $supplier->approval, 'edit_url' => route('admin.suppliers.edit', $supplier)], 201);
    }

    private function categoryFor(string $text): ?int
    {
        $t = mb_strtolower($text);
        $slug = match (true) {
            str_contains($t, 'belt') => 'leather-belts',
            str_contains($t, 'wallet') || str_contains($t, 'small leather') || str_contains($t, 'card holder') => 'leather-small-goods',
            str_contains($t, 'bag') || str_contains($t, 'tote') || str_contains($t, 'satchel') || str_contains($t, 'leather') => 'leather-bags',
            str_contains($t, 'table') || str_contains($t, 'napkin') || str_contains($t, 'kitchen') || str_contains($t, 'placemat') => 'table-kitchen-linen',
            str_contains($t, 'cushion') || str_contains($t, 'throw') || str_contains($t, 'quilt') || str_contains($t, 'bedspread') || str_contains($t, 'block print') || str_contains($t, 'textile') || str_contains($t, 'linen') => 'cushion-covers-throws',
            str_contains($t, 'decor') || str_contains($t, 'brass') || str_contains($t, 'marble') => 'home-decor',
            default => null,
        };

        return $slug ? Category::where('slug', $slug)->value('id') : null;
    }

    /* ---------- SEO team: search titles and descriptions only ---------- */

    /** Every field the SEO team may change: CMS search titles/descriptions and category SEO. */
    private function seoFields(): array
    {
        $out = [];
        foreach (\App\Support\ContentRegistry::fields() as $key => $f) {
            if ($key === 'seo.default_description' || preg_match('/^seo\.[a-z_]+\.(title|description)$/', $key)) {
                $out[$key] = ['label' => $f['label'], 'kind' => str_ends_with($key, 'title') ? 'title' : 'description', 'value' => \App\Support\Cms::t($key)];
            }
        }
        foreach (Category::orderBy('sort_order')->orderBy('id')->get() as $c) {
            $out["category.{$c->slug}.title"] = ['label' => "Category {$c->name}: search title", 'kind' => 'title', 'value' => (string) $c->seo_title];
            $out["category.{$c->slug}.description"] = ['label' => "Category {$c->name}: search description", 'kind' => 'description', 'value' => (string) $c->seo_description];
        }

        return $out;
    }

    public function seoList(Request $request)
    {
        $this->guard($request);

        return response()->json(['ok' => true, 'rules' => ['title' => '10-60 characters (page title adds " | HeadFord Sourcing")', 'description' => '70-160 characters'], 'fields' => $this->seoFields()]);
    }

    /** One change at a time. old_value must match what is live now, so Jiten's own edits are never overwritten blindly. */
    public function seoChange(Request $request)
    {
        $this->guard($request);
        $in = $request->validate(['key' => 'required|string|max:120', 'value' => 'required|string|max:400', 'old_value' => 'present|nullable|string|max:400', 'reason' => 'nullable|string|max:300']);
        $fields = $this->seoFields();
        abort_unless(isset($fields[$in['key']]), 422, 'This field is not one the SEO team may change.');
        $f = $fields[$in['key']];
        $value = trim(preg_replace('/\s+/', ' ', strip_tags($in['value'])));
        [$min, $max] = $f['kind'] === 'title' ? [10, 60] : [70, 160];
        $len = mb_strlen($value);
        if ($len < $min || $len > $max) {
            return response()->json(['ok' => false, 'message' => "Length {$len}: a {$f['kind']} must be {$min}-{$max} characters."], 422);
        }
        if (trim((string) $in['old_value']) !== trim($f['value'])) {
            return response()->json(['ok' => false, 'message' => 'The live value changed since you read it (maybe Jiten edited it). Read the fields again.', 'live_value' => $f['value']], 409);
        }
        if ($value === $f['value']) {
            return response()->json(['ok' => true, 'changed' => false]);
        }
        if (str_starts_with($in['key'], 'category.')) {
            [, $slug, $kind] = explode('.', $in['key']);
            Category::where('slug', $slug)->update([$kind === 'title' ? 'seo_title' : 'seo_description' => $value]);
        } else {
            \App\Support\Cms::save($in['key'], $value, null);
        }
        ActivityLog::record('ops_seo_change', 'SEO team changed ' . $f['label'] . (isset($in['reason']) ? ': ' . Str::limit(strip_tags($in['reason']), 150) : ''));

        return response()->json(['ok' => true, 'changed' => true, 'key' => $in['key'], 'old_value' => $f['value'], 'value' => $value]);
    }
}
