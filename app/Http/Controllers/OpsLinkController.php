<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The website's side of the link with HeadFord Ops (a separate app). Ops may only hand over a guide
 * as a blog DRAFT; it can never publish, edit or delete anything. Locked by TEAM_REPORT_TOKEN.
 */
class OpsLinkController extends Controller
{
    public function blogDraft(Request $request)
    {
        $token = (string) config('importsetu.team_report_token');
        abort_if(strlen($token) < 32 || ! hash_equals($token, (string) $request->bearerToken()), 404);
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
}
