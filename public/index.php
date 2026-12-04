<?php
// index.php（★ 教員用の完成例。学生には配らない）
// 作品一覧。第7回の演習⑥で作例の works.html の形にしたものに、
// 第8回の演習⑤で「詳細ページへのリンク」を足した状態。

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

$works = [];
$hasError = false;

try {
    $pdo = get_pdo();
    $works = $pdo->query(
        'SELECT slug, title, summary, period_start, period_end, duration_weeks, team_size
         FROM works
         ORDER BY sort_order, id'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('[index.php] ' . get_class($e) . ': ' . $e->getMessage(), 4);
    $hasError = true;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>作品一覧｜作品ギャラリー</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="site-header">
    <div class="inner">
        <h1>作品ギャラリー</h1>
        <nav>
            <a href="index.php">作品</a>
        </nav>
    </div>
</header>

<main>
    <h2>作品</h2>

    <?php if ($hasError): ?>
        <p>データベースに接続できませんでした。</p>
    <?php elseif (count($works) === 0): ?>
        <p>作品がまだありません。</p>
    <?php else: ?>
        <ul class="work-list">
            <?php foreach ($works as $work): ?>
                <li class="work-card">
                    <h3><a href="detail.php?slug=<?= h(urlencode($work['slug'])) ?>"><?= h($work['title']) ?></a></h3>
                    <p class="meta"><?= h(format_period($work['period_start'], $work['period_end'], $work['duration_weeks'])) ?>／<?= h((string) $work['team_size']) ?>人で制作</p>
                    <p class="summary"><?= h($work['summary']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>

</body>
</html>
