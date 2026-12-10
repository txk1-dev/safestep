<?php
require __DIR__ . '/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SafeStep 利用状況レポート</title>
<link rel="stylesheet" href="assets/dashboard.css">
</head>
<body>
<main class="shell">
<header class="topbar">
    <div>
        <h1>利用状況レポート</h1>
        <p class="meta">期間を指定して、階段の利用状況と逆走状況を集計します。</p>
    </div>
    <nav class="nav" aria-label="メニュー">
        <a href="index.php">ダッシュボード</a>
        <a href="admin.php">端末管理</a>
        <a href="logout.php">ログアウト</a>
    </nav>
</header>

<section class="panel pad filter" aria-label="集計期間">
    <form id="filter-form" class="filter-form">
        <div class="field-inline">
            <label for="from">開始日時</label>
            <input id="from" type="datetime-local" required>
        </div>
        <div class="field-inline">
            <label for="to">終了日時（この時刻は含みません）</label>
            <input id="to" type="datetime-local" required>
        </div>
        <div class="field-inline">
            <label for="bucket">時間帯の粒度</label>
            <select id="bucket">
                <option value="10m">10分</option>
                <option value="30m" selected>30分</option>
                <option value="1h">1時間</option>
            </select>
        </div>
        <button type="submit">集計する</button>
    </form>
    <div class="preset-row" role="group" aria-label="期間のショートカット">
        <span class="preset-label">ショートカット:</span>
        <button type="button" class="secondary small" data-preset="today">今日</button>
        <button type="button" class="secondary small" data-preset="yesterday">昨日</button>
        <button type="button" class="secondary small" data-preset="7">直近7日</button>
        <button type="button" class="secondary small" data-preset="30">直近30日</button>
    </div>
    <p class="hint">時刻は端末が記録した現地時刻で集計します。検知は設定された時間帯（例: 12:45〜13:15）のみ動作するため、時間帯別グラフはその範囲に集まります。</p>
</section>

<p class="error" id="error" role="alert" hidden></p>
<p class="chart-status" id="status" role="status"></p>

<div id="result" hidden>
<nav class="anchors" aria-label="セクション"><a href="#usage">利用状況</a><a href="#reverse">逆走状況</a></nav>

<section id="usage">
    <div class="section-head">
        <h2>利用状況</h2>
        <span class="section-note" id="period-note"></span>
    </div>
    <div class="metrics wide" aria-label="利用状況の概要">
        <div class="metric"><span class="metric-label">総通過数</span><strong class="metric-value" id="k-total">0</strong><div class="metric-note">仮想ラインの通過イベント数</div></div>
        <div class="metric"><span class="metric-label">上り (UP)</span><strong class="metric-value" id="k-up">0</strong><div class="metric-note">画面上方向への通過</div></div>
        <div class="metric"><span class="metric-label">下り (DOWN)</span><strong class="metric-value" id="k-down">0</strong><div class="metric-note">画面下方向への通過</div></div>
        <div class="metric"><span class="metric-label">推定人数（参考）</span><strong class="metric-value" id="k-people">0</strong><div class="metric-note">日・端末・Track IDの重複を除外</div></div>
    </div>

    <div class="charts">
        <div class="chart-panel">
            <h3>時間帯別の通過数（端末別）</h3>
            <div class="chart-wrap"><canvas id="c-time" role="img" aria-label="時間帯別の通過数"></canvas></div>
        </div>
        <div class="chart-panel">
            <h3>上り・下りの通過数（端末別）</h3>
            <div class="chart-wrap"><canvas id="c-updown" role="img" aria-label="端末別の上りと下りの通過数"></canvas></div>
        </div>
    </div>
    <div class="chart-panel chart-full" id="day-panel">
        <h3>日別の推移</h3>
        <div class="chart-wrap"><canvas id="c-day" role="img" aria-label="日別の通過数と逆走件数"></canvas></div>
    </div>

    <div class="section-head sub"><h3>端末ごとの利用状況</h3></div>
    <div class="panel scroll">
    <table>
        <thead><tr><th>端末</th><th>総通過数</th><th>上り</th><th>下り</th><th>推定人数（参考）</th></tr></thead>
        <tbody id="t-usage"></tbody>
    </table>
    </div>
</section>

<section id="reverse">
    <div class="section-head">
        <h2>逆走状況</h2>
        <span class="section-note">逆走率 = 逆走件数 ÷ 総通過数（総通過数が0のときは「—」）</span>
    </div>
    <div class="metrics wide" aria-label="逆走状況の概要">
        <div class="metric alert"><span class="metric-label">逆走検知件数</span><strong class="metric-value" id="r-count">0</strong><div class="metric-note">期間内の合計</div></div>
        <div class="metric alert"><span class="metric-label">逆走率</span><strong class="metric-value" id="r-rate">—</strong><div class="metric-note">逆走件数 ÷ 総通過数</div></div>
        <div class="metric"><span class="metric-label">通常通行</span><strong class="metric-value" id="r-normal">0</strong><div class="metric-note">総通過数 − 逆走件数</div></div>
    </div>

    <div class="charts">
        <div class="chart-panel">
            <h3>時間帯別の逆走件数（端末別）と逆走率</h3>
            <div class="chart-wrap"><canvas id="c-rtime" role="img" aria-label="時間帯別の逆走件数と逆走率"></canvas></div>
        </div>
        <div class="chart-panel chart-panel-doughnut">
            <h3>通常通行と逆走の割合</h3>
            <div class="chart-wrap"><canvas id="c-ratio" role="img" aria-label="通常通行と逆走の割合"></canvas></div>
        </div>
    </div>
    <div class="chart-panel chart-full">
        <h3>端末別の通常通行と逆走の比較</h3>
        <div class="chart-wrap short"><canvas id="c-rdev" role="img" aria-label="端末別の通常通行と逆走の件数"></canvas></div>
    </div>

    <div class="section-head sub"><h3>端末ごとの逆走状況</h3><span class="section-note">バーは各端末の逆走率</span></div>
    <div class="panel scroll">
    <table>
        <thead><tr><th>端末</th><th>総通過数</th><th>逆走件数</th><th>逆走率</th></tr></thead>
        <tbody id="t-reverse"></tbody>
    </table>
    </div>
</section>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js" defer></script>
<script src="assets/report.js" defer></script>
</body>
</html>
