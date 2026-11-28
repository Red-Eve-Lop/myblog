<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Analytics;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $totalViews = Analytics::sum('page_views');
        $totalRecords = Analytics::count();

        // 人気記事 TOP 10
        $popularPosts = Post::withSum('analytics', 'page_views')
            ->orderByDesc('analytics_sum_page_views')
            ->limit(10)
            ->get();

        // ユーザーアクティビティ（ユーザー別ページビュー）
        $userActivity = Analytics::select('user_id', DB::raw('COUNT(*) as view_count'))
            ->with('user')
            ->groupBy('user_id')
            ->orderByDesc('view_count')
            ->limit(10)
            ->get();

        // 日別トレンド（過去30日）
        $dailyTrend = Analytics::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(page_views) as total_views')
        )
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // カテゴリー別
        $categoryBreakdown = Category::select('categories.id', 'categories.name')
            ->withSum(
                'posts as total_views',
                DB::raw('(SELECT SUM(page_views) FROM analytics WHERE analytics.post_id = posts.id)')
            )
            ->orderByDesc('total_views')
            ->get();

        return view('admin.analytics', compact(
            'totalViews',
            'totalRecords',
            'popularPosts',
            'userActivity',
            'dailyTrend',
            'categoryBreakdown'
        ));
    }
}