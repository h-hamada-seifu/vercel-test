<?php
// 第12回（12/4）に向けた試験用（教員用）。
// Vercel のコンテナで「PHP が動く／pdo_pgsql がある／環境変数が届く／Supabase につながる」を1枚で確かめる。
// 秘密の値（ホスト名・ユーザー名・パスワード）は画面に出さない。失敗の詳細は Vercel のログにだけ出す。
// phpinfo() は使わない（環境変数＝接続情報がそのまま画面に出るため）。
declare(strict_types=1);

require_once __DIR__ . '/../db.php';

$startedAt = microtime(true);
$checks = [];

$checks[] = ['PHP の版', PHP_VERSION, true];
$hasPgsql = extension_loaded('pdo_pgsql');
$checks[] = ['pdo_pgsql', $hasPgsql ? '有効' : '無い', $hasPgsql];
$checks[] = ['動いている箱の名前', (string) gethostname(), true];
$region = getenv('VERCEL_REGION');
$checks[] = ['Vercel のリージョン', ($region === false || $region === '') ? '（環境変数なし）' : $region, true];

// 環境変数が届いているか（値は出さない）
foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
    $value = getenv($key);
    $isSet = $value !== false && $value !== '';
    $checks[] = ["環境変数 {$key}", $isSet ? '設定あり' : '無い', $isSet];
}

// Supabase への接続と、クエリ1回の往復時間
try {
    $connectStartedAt = microtime(true);
    $pdo = get_pdo();
    $connectMs = (int) round((microtime(true) - $connectStartedAt) * 1000);
    $checks[] = ['Supabase への接続', "成功（{$connectMs} ms）", true];

    $queryStartedAt = microtime(true);
    $serverVersion = (string) $pdo->query('SHOW server_version')->fetchColumn();
    $queryMs = (int) round((microtime(true) - $queryStartedAt) * 1000);
    $checks[] = ['クエリ1回の往復', "{$queryMs} ms（PostgreSQL {$serverVersion}）", true];

    try {
        $workCount = (int) $pdo->query('SELECT COUNT(*) FROM works')->fetchColumn();
        $checks[] = ['works の件数', (string) $workCount, true];
    } catch (PDOException $e) {
        error_log('[vercel-test] works の件数を取れない: ' . $e->getMessage());
        $checks[] = ['works の件数', 'テーブルが無い（接続先のプロジェクトを確認）', false];
    }
} catch (Throwable $e) {
    // メッセージに接続先が含まれることがあるので、画面には出さずログにだけ残す
    error_log('[vercel-test] Supabase への接続に失敗: ' . get_class($e) . ': ' . $e->getMessage());
    $checks[] = ['Supabase への接続', '失敗（詳細は Vercel の Logs）', false];
}

$totalMs = (int) round((microtime(true) - $startedAt) * 1000);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vercel コンテナの確認</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <h1>Vercel コンテナの確認</h1>
  <table>
    <?php foreach ($checks as [$label, $result, $isOk]): ?>
      <tr class="<?= $isOk ? 'ok' : 'ng' ?>">
        <th><?= h($label) ?></th>
        <td><?= $isOk ? '✅' : '❌' ?> <?= h($result) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <p>このページを作るのにかかった時間：<?= $totalMs ?> ms</p>
  <p class="note">CSS が当たっていれば、静的ファイル（style.css）も箱の Apache から返っています。</p>
</body>
</html>
