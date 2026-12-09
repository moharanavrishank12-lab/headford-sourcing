<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContentBlock;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\Media;
use App\Models\MenuLink;
use App\Models\Post;
use App\Models\Setting;
use App\Services\ImageSanitizer;
use App\Support\Cms;
use App\Support\ContentRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    // Fields that end up inside page code (meta tags, structured data) get strict formats.
    private const EXTRA_RULES = [
        'seo.google_verification' => ['regex:/^[A-Za-z0-9_\-]*$/'],
        'seo.bing_verification' => ['regex:/^[A-Za-z0-9_\-]*$/'],
        'seo.org_email' => ['nullable', 'email'],
        'seo.org_phone' => ['regex:/^[0-9+()\-. ]*$/'],
        'seo.org_same_as' => ['regex:/^\s*(https:\/\/[^\s<>"]+\s*)*$/'],
    ];

    private const LIMITS = ['text' => 300, 'textarea' => 3000, 'lines' => 6000, 'markdown' => 60000, 'image' => 300];

    /* ---------- Page texts ---------- */

    public function index()
    {
        $custom = array_keys(Cms::all());
        $groups = collect(ContentRegistry::groups())->map(fn ($g) => [
            'label' => $g['label'],
            'count' => count($g['fields']),
            'edited' => count(array_intersect(array_keys($g['fields']), $custom)),
        ]);

        return view('admin.content.index', ['groups' => $groups]);
    }

    public function edit(string $group)
    {
        $groups = ContentRegistry::groups();
        abort_unless(isset($groups[$group]), 404);

        return view('admin.content.edit', [
            'group' => $group,
            'label' => $groups[$group]['label'],
            'fields' => collect($groups[$group]['fields'])->map(fn ($f, $k) => ['label' => $f[0], 'type' => $f[1], 'default' => $f[2], 'value' => Cms::raw($k), 'custom' => Cms::isCustom($k)]),
            'media' => Media::latest()->get(),
            'placeholders' => array_keys(Cms::placeholderValues()),
        ]);
    }

    public function update(Request $request, string $group)
    {
        $groups = ContentRegistry::groups();
        abort_unless(isset($groups[$group]), 404);
        $mediaPaths = Media::pluck('path')->all();

        $rules = [];
        foreach ($groups[$group]['fields'] as $key => $f) {
            $name = str_replace('.', '__', $key);
            $rules[$name] = $f[1] === 'image'
                ? ['nullable', 'string', Rule::in(array_merge([''], $mediaPaths))]
                : ['nullable', 'string', 'max:' . self::LIMITS[$f[1]]];
            if ($f[1] === 'text' && str_starts_with($key, 'seo.') && str_ends_with($key, '.title')) {
                $rules[$name][] = 'max:70';
            }
            if (str_starts_with($key, 'seo.') && str_ends_with($key, '.description')) {
                $rules[$name][] = 'max:170';
            }
            $rules[$name] = array_merge($rules[$name], self::EXTRA_RULES[$key] ?? []);
        }
        $data = $request->validate($rules, ['*.in' => 'Pick an image from the Media library.', '*.regex' => 'This has a character that is not allowed here. Check the hint above the box.']);

        $changed = 0;
        foreach ($groups[$group]['fields'] as $key => $f) {
            $name = str_replace('.', '__', $key);
            if (array_key_exists($name, $data) || $request->has($name)) {
                $changed += Cms::save($key, (string) ($data[$name] ?? ''), $request->user()->id) ? 1 : 0;
            }
        }
        if ($changed) {
            ActivityLog::record('content_saved', "{$groups[$group]['label']}: {$changed} field(s)");
        }

        return back()->with('ok', $changed ? "Saved. {$changed} text(s) updated on the website." : 'Nothing changed.');
    }

    public function history(string $key)
    {
        $fields = ContentRegistry::fields();
        abort_unless(isset($fields[$key]), 404);

        return view('admin.content.history', [
            'key' => $key,
            'field' => $fields[$key],
            'current' => Cms::raw($key),
            'revisions' => ContentRevision::with('user')->where('key', $key)->latest('id')->take(30)->get(),
            'group' => collect(ContentRegistry::groups())->search(fn ($g) => isset($g['fields'][$key])),
        ]);
    }

    public function restore(Request $request, ContentRevision $revision)
    {
        Cms::save($revision->key, $revision->value, $request->user()->id);
        ActivityLog::record('content_restored', $revision->key . ' to version of ' . $revision->created_at);

        return back()->with('ok', 'Restored. The website shows that version again (the replaced text is kept in history).');
    }

    public function reset(Request $request, string $key)
    {
        abort_unless(isset(ContentRegistry::fields()[$key]), 404);
        Cms::reset($key, $request->user()->id);
        ActivityLog::record('content_reset', $key);

        return back()->with('ok', 'Back to the original text.');
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['text' => 'nullable|string|max:60000']);

        return response()->json(['html' => (string) Cms::markdown($data['text'] ?? '')]);
    }

    /* ---------- FAQs ---------- */

    public function faqs()
    {
        return view('admin.content.faqs', ['faqs' => Faq::orderBy('page')->orderBy('sort_order')->orderBy('id')->get()->groupBy('page')]);
    }

    public function saveFaq(Request $request, ?Faq $faq = null)
    {
        $data = $request->validate([
            'page' => ['required', Rule::in(array_keys(Faq::PAGES))],
            'question' => 'required|string|max:300',
            'answer' => 'required|string|max:3000',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] ??= 0;
        $faq?->exists ? $faq->update($data) : Faq::create($data);
        self::flushFaqs();
        ActivityLog::record('faq_saved', Str::limit($data['question'], 80));

        return back()->with('ok', 'FAQ saved.');
    }

    public function deleteFaq(Faq $faq)
    {
        ActivityLog::record('faq_deleted', Str::limit($faq->question, 80));
        $faq->delete();
        self::flushFaqs();

        return back()->with('ok', 'FAQ deleted.');
    }

    public static function flushFaqs(): void
    {
        foreach (array_keys(Faq::PAGES) as $p) {
            \Illuminate\Support\Facades\Cache::forget('faqs.' . $p);
        }
    }

    /* ---------- Blog posts and custom pages ---------- */

    public function posts(Request $request)
    {
        $type = $request->query('type') === 'page' ? 'page' : 'post';

        return view('admin.content.posts', ['type' => $type, 'posts' => Post::where('type', $type)->latest('updated_at')->paginate(30)->withQueryString()]);
    }

    public function postForm(Request $request, ?Post $post = null)
    {
        $post = $post?->exists ? $post : new Post(['type' => $request->query('type') === 'page' ? 'page' : 'post', 'status' => 'draft']);

        return view('admin.content.post-form', ['post' => $post, 'media' => Media::latest()->get()]);
    }

    public function savePost(Request $request, ?Post $post = null)
    {
        $reserved = ['admin', 'login', 'register', 'supplier', 'dashboard', 'install', 'api', 'sitemap', 'robots'];
        $data = $request->validate([
            'type' => 'required|in:post,page',
            'title' => 'required|string|max:160',
            'slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn($reserved), Rule::unique('posts', 'slug')->ignore($post?->id)],
            'excerpt' => 'nullable|string|max:400',
            'body' => 'nullable|string|max:100000',
            'cover_image' => ['nullable', 'string', Rule::in(Media::pluck('path')->all())],
            'meta_title' => 'nullable|string|max:70',
            'meta_description' => 'nullable|string|max:170',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date',
        ], ['slug.regex' => 'Use small letters, numbers and dashes only, e.g. leather-wallet-costs.']);

        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug(Str::limit(strip_tags($data['title']), 80, ''));
        if ($data['slug'] === '') {
            $data['slug'] = ($data['type'] === 'page' ? 'page-' : 'post-') . strtolower(Str::random(6));
        }
        if (in_array($data['slug'], $reserved, true) || Post::where('slug', $data['slug'])->where('id', '!=', $post?->id)->exists()) {
            $data['slug'] .= '-' . strtolower(Str::random(4));
        }
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $post?->published_at ?? now();
        }

        if ($post?->exists) {
            $post->update($data);
        } else {
            $post = Post::create($data + ['author_id' => $request->user()->id]);
        }
        ActivityLog::record('post_saved', "{$post->type}: {$post->title} ({$post->status})");

        $msg = $post->isLive() ? 'Saved and live.' : ($post->status === 'published' ? 'Saved. It goes live on ' . $post->published_at->format('d M Y, h:i A') . ' (UTC).' : 'Saved as draft (not visible on the website).');

        return redirect()->route('admin.posts.edit', $post)->with('ok', $msg);
    }

    public function deletePost(Post $post)
    {
        ActivityLog::record('post_deleted', "{$post->type}: {$post->title}");
        $type = $post->type;
        $post->delete();

        return redirect()->route('admin.posts', ['type' => $type])->with('ok', 'Deleted.');
    }

    /* ---------- Media library ---------- */

    public function media()
    {
        return view('admin.content.media', ['media' => Media::latest()->paginate(48)]);
    }

    public function uploadMedia(Request $request)
    {
        $request->validate(['files' => 'required|array|max:20', 'files.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192', 'alt' => 'nullable|string|max:200']);
        $saved = 0;
        $bad = [];
        foreach ($request->file('files') as $file) {
            $path = ImageSanitizer::store($file, 'media', 2000, true);
            if (! $path) {
                $bad[] = $file->getClientOriginalName();
                continue;
            }
            Media::create(['path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 180, ''), 'alt' => $request->input('alt'), 'uploaded_by' => $request->user()->id] + (ImageSanitizer::$last ?? []));
            $saved++;
        }
        ActivityLog::record('media_uploaded', "{$saved} image(s)");

        return back()->with('ok', "{$saved} image(s) uploaded." . ($bad ? ' Could not read: ' . implode(', ', $bad) : ''));
    }

    public function updateMedia(Request $request, Media $media)
    {
        $media->update($request->validate(['alt' => 'nullable|string|max:200']));

        return back()->with('ok', 'Description saved.');
    }

    public function deleteMedia(Media $media)
    {
        $inUse = ContentBlock::where('value', 'like', '%' . $media->path . '%')->exists()
            || Faq::where('answer', 'like', '%' . $media->path . '%')->exists()
            || Post::where('cover_image', $media->path)->orWhere('body', 'like', '%' . $media->path . '%')->exists();
        if ($inUse) {
            return back()->withErrors(['media' => 'This image is used on the website (a page text, a post or a cover). Remove it there first.']);
        }
        @unlink(public_path('uploads/' . $media->path));
        ActivityLog::record('media_deleted', $media->original_name);
        $media->delete();

        return back()->with('ok', 'Image deleted.');
    }

    /* ---------- Menus ---------- */

    public function menus()
    {
        return view('admin.content.menus', ['links' => MenuLink::orderBy('location')->orderBy('sort_order')->orderBy('id')->get()->groupBy('location')]);
    }

    public function saveMenu(Request $request, ?MenuLink $link = null)
    {
        $data = $request->validate([
            'location' => ['required', Rule::in(array_keys(MenuLink::LOCATIONS))],
            'label' => 'required|string|max:60',
            'url' => ['required', 'string', 'max:300', fn ($a, $v, $fail) => MenuLink::safeUrl($v) ? null : $fail('Use a site path like /blog or a full https:// link.')],
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);
        $data['url'] = trim($data['url']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['new_tab'] = $request->boolean('new_tab');
        $data['sort_order'] ??= 0;
        $link?->exists ? $link->update($data) : MenuLink::create($data);
        MenuLink::flush();
        ActivityLog::record('menu_saved', "{$data['location']}: {$data['label']}");

        return back()->with('ok', 'Menu saved.');
    }

    public function deleteMenu(MenuLink $link)
    {
        $link->delete();
        MenuLink::flush();

        return back()->with('ok', 'Link removed.');
    }

    /* ---------- Appearance ---------- */

    public const COLORS = [
        'color_accent' => ['Buttons and highlights', '#ffc59e'],
        'color_soft' => ['Soft background bands', '#bcd6ec'],
        'color_dark' => ['Dark bands, footer, admin menu', '#3b3e48'],
        'color_page' => ['Page background', '#fbfaf7'],
    ];

    public function appearance()
    {
        return view('admin.content.appearance', [
            'colors' => collect(self::COLORS)->map(fn ($c, $k) => ['label' => $c[0], 'default' => $c[1], 'value' => Setting::get($k) ?: $c[1]]),
            'media' => Media::latest()->get(),
            'logo' => Cms::raw('site.logo'),
        ]);
    }

    public function saveAppearance(Request $request)
    {
        $rules = collect(self::COLORS)->mapWithKeys(fn ($c, $k) => [$k => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']])->all();
        $rules['logo'] = ['nullable', 'string', Rule::in(array_merge([''], Media::pluck('path')->all()))];
        $data = $request->validate($rules, ['*.regex' => 'Colors must look like #ffc59e.']);
        foreach (array_keys(self::COLORS) as $k) {
            Setting::put($k, $request->boolean('reset') ? self::COLORS[$k][1] : strtolower($data[$k]));
        }
        Cms::save('site.logo', $data['logo'] ?? '', $request->user()->id);
        ActivityLog::record('appearance_saved', $request->boolean('reset') ? 'colors reset' : implode(', ', array_map(fn ($k) => $data[$k], array_keys(self::COLORS))));

        return back()->with('ok', 'Appearance saved.');
    }
}
