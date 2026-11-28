<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>アナリティクス | ふわふわのブログ</title>
    @vite('resources/css/admin.css')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .analytics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 25px; }
        .metric-card { padding: 24px; background: #fffefa; border: 1px solid #e2e8de; }
        .metric-label { color: #b17c58; font: 700 10px Arial, sans-serif; letter-spacing: .16em; margin-bottom: 8px; }
        .metric-value { font-size: 32px; font-weight: 700; color: #344f3f; margin-bottom: 8px; }
        .metric-desc { color: #849186; font-size: 12px; }
        .chart-container { position: relative; height: 300px; margin-top: 20px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th { text-align: left; padding: 12px; border-bottom: 2px solid #e2e8de; background: #edf2eb; font-weight: 700; font-size: 12px; }
        .data-table td { padding: 12px; border-bottom: 1px solid #e2e8de; }
        .data-table tr:hover { background: #f7f6ef; }
        .section-box { margin-top: 40px; padding: 24px; background: #fffefa; border: 1px solid #e2e8de; }
        .section-box h2 { margin: 0 0 20px; font-size: 18px; }
    </style>
</head>
<body class="dashboard-page">
    <header class="dashboard-header">
        <a class="brand" href="{{ route('admin.dashboard') }}"><span class="brand-mark">f.</span><span>ふわふわのブログ<small>ADMINISTRATION</small></span></a>
        <div class="header-actions">
            <a href="{{ url('/') }}">ブログを見る ↗</a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="logout">ログアウト</button>
            </form>
        </div>
    </header>
    <main class="dashboard-main">
        <a href="{{ route('admin.dashboard') }}" class="back-link">← 管理画面に戻る</a>
        <p class="eyebrow">ANALYTICS</p>
        <h1>アナリティクス</h1>
        <p class="greeting">ブログの統計情報をご覧ください。</p>

        <!-- 主要指標 -->
        <div class="analytics-grid">
            <div class="metric-card">
                <p class="metric-label">総ページビュー数</p>
                <p class="metric-value">{{ $totalViews }}</p>
                <p class="metric-desc">すべての記事の累計ビュー数</p>
            </div>
            <div class="metric-card">
                <p class="metric-label">アナリティクス記録数</p>
                <p class="metric-value">{{ $totalRecords }}</p>
                <p class="metric-desc">記録されたビューイベント数</p>
            </div>
            <div class="metric-card">
                <p class="metric-label">平均ページビュー</p>
                <p class="metric-value">{{ $totalRecords > 0 ? round($totalViews / $totalRecords, 1) : 0 }}</p>
                <p class="metric-desc">レコード1件あたりの平均</p>
            </div>
        </div>

        <!-- 人気記事 -->
        <div class="section-box">
            <h2>人気記事 TOP 10</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>記事タイトル</th>
                        <th>ページビュー数</th>
                        <th>公開日</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($popularPosts as $post)
                        <tr>
                            <td>
                                <a href="{{ route('admin.posts.edit', $post) }}" style="color: #527d65; text-decoration: underline;">
                                    {{ $post->title }}
                                </a>
                            </td>
                            <td>{{ $post->analytics_sum_page_views ?? 0 }}</td>
                            <td>{{ $post->published_at?->format('Y-m-d') ?? '未公開' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="text-align: center; color: #849186;">データがありません</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- ユーザーアクティビティ -->
        <div class="section-box">
            <h2>ユーザーアクティビティ TOP 10</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ユーザー名</th>
                        <th>ビューイベント数</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($userActivity as $activity)
                        <tr>
                            <td>{{ $activity->user?->name ?? 'ゲスト' }}</td>
                            <td>{{ $activity->view_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="text-align: center; color: #849186;">データがありません</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 日別トレンド -->
        <div class="section-box">
            <h2>日別トレンド（過去30日）</h2>
            <div class="chart-container">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>

        <!-- カテゴリー別 -->
        <div class="section-box">
            <h2>カテゴリー別ページビュー</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>カテゴリー名</th>
                        <th>総ページビュー数</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categoryBreakdown as $category)
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td>{{ $category->total_views ?? 0 }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="text-align: center; color: #849186;">データがありません</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
    <footer class="dashboard-footer">ふわふわのブログ <span>／</span> ADMINISTRATION</footer>

    <script>
        // 日別トレンドグラフ
        const dailyData = @json($dailyTrend);
        const labels = dailyData.map(d => d.date);
        const data = dailyData.map(d => d.total_views);

        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'ページビュー数',
                    data: data,
                    borderColor: '#527d65',
                    backgroundColor: 'rgba(82, 125, 101, 0.1)',
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    </script>
</body>
</html>