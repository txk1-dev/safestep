<?php
require __DIR__ . '/auth.php';
require_login();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
<title>SafeStep 端末管理</title>
<link rel="stylesheet" href="assets/dashboard.css">
</head>
<body>
<main class="shell">
<header class="topbar">
    <div>
        <h1>端末管理</h1>
        <p class="meta" id="meta">端末の状態を読み込んでいます。（5秒ごとに自動更新）</p>
    </div>
    <nav class="nav" aria-label="メニュー">
        <a href="index.php">ダッシュボード</a>
        <a href="report.php">利用状況レポート</a>
        <a href="logout.php">ログアウト</a>
    </nav>
</header>

<p class="error" id="error" role="alert" hidden></p>

<section>
    <div class="section-head">
        <h2>端末の状況</h2>
        <span class="section-note">音声アナウンスをOFFにしても、人物検知・方向判定・イベント記録は続きます</span>
    </div>
    <div class="device-grid" id="devices" aria-live="polite"></div>
</section>

<section>
    <div class="section-head">
        <h2>端末の登録</h2>
        <span class="section-note">端末ごとに専用トークンを発行します</span>
    </div>
    <div class="panel pad">
        <form class="inline-form" id="register-form">
            <label for="new-device">端末名（英数字・_・-、64文字まで）</label>
            <input id="new-device" name="device_name" type="text" maxlength="64"
                   pattern="[A-Za-z0-9_\-]{1,64}" required autocomplete="off" placeholder="pi-01">
            <button type="submit">登録してトークンを発行</button>
        </form>
        <div class="token-box" id="token-box" hidden>
            <p class="token-title" id="token-title"></p>
            <p class="token-warn">このトークンは今回だけ表示されます。閉じると再表示できません（紛失時は再発行します）。</p>
            <code id="token-value"></code>
            <div class="token-actions">
                <button type="button" id="token-copy">コピー</button>
                <button type="button" class="secondary" id="token-close">閉じる</button>
            </div>
            <p class="token-help">Raspberry Piで <code>./start_safestep.sh</code> を実行し、「Device token」にこの値を入力します。</p>
        </div>
    </div>
</section>
</main>
<script src="assets/admin.js" defer></script>
</body>
</html>
