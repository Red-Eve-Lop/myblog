<?php

namespace App\Http\Controllers;

use App\Models\Analytics;
use App\Models\Category;
use App\Models\DragonDialogue;
use App\Models\Post;
use App\Support\PostContent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

class PublicPostController extends Controller
{
    public function index(PostContent $content): View
    {
        $posts = Post::where('status', 'published')
            ->with(['categories', 'featuredImage'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (Post $post) use ($content) {
                $text = html_entity_decode(strip_tags($content->clean($post->content ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return [
                    'id' => $post->id,
                    'title' => $post->title,
                    'description' => Str::limit(preg_replace('/\s+/u', ' ', trim($text)), 100),
                    'categories' => $post->categories->map->only(['id', 'name']),
                    'url' => route('posts.show', $post, false),
                    'image' => $post->featuredImage ? route('post-images.show', $post->featuredImage, false) : null,
                    'date' => $post->published_at?->format('Y.m.d'),
                ];
            });

        return view('welcome', [
            'categories' => Category::orderBy('id')->get(['id', 'name', 'sample_key']),
            'posts' => $posts,
            'dialogues' => DragonDialogue::orderBy('id')->pluck('text'),
        ]);
    }

    public function show(Request $request, Post $post, PostContent $content): View|Response
    {
        $isPrivate = $post->status === 'private';
        abort_unless($post->status === 'published' || ($isPrivate && $request->user()?->can('access-admin')), 404);
        $post->load(['categories', 'featuredImage', 'images']);

        // 公開記事の場合のみアナリティクスを記録
        if ($post->status === 'published') {
            $this->recordAnalytics($post, $request);
        }

        $galleryImages = $post->images;

        if ($post->featuredImage) {
            $galleryImages = $galleryImages
                ->reject(fn($image) => $image->is($post->featuredImage))
                ->prepend($post->featuredImage)
                ->values();
        }

        $data = ['post' => $post, 'content' => $content->clean($post->content ?? ''), 'galleryImages' => $galleryImages];

        if ($isPrivate) {
            return response()->view('posts.show', $data)->header('Cache-Control', 'private, no-store');
        }

        return view('posts.show', $data);
    }

    private function recordAnalytics(Post $post, Request $request): void
    {
        try {
            $today = now()->toDateString();

            // 今日のレコードを探す
            $analytics = Analytics::where('post_id', $post->id)
                ->where('user_id', $request->user()?->id)
                ->where('date', $today)
                ->first();

            if ($analytics) {
                $analytics->increment('page_views');
            } else {
                Log::debug("testtsettsetse");
                Analytics::create([
                    'post_id' => $post->id,
                    'user_id' => $request->user()?->id,
                    'page_views' => 1,
                    'date' => $today,
                ]);
            }
        } catch (\Exception $e) {
            report($e);
        }
    }
}