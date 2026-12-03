<?php
// 第12回の試験用（教員用）。Basic 認証（lib/admin_auth.php）が Vercel 越しに効くかを確かめるだけのページ。
// Vercel の環境変数 ADMIN_USER / ADMIN_PASS を入れてから開く。
declare(strict_types=1);

require_once __DIR__ . '/../../db.php';
require_once __DIR__ . '/../../lib/admin_auth.php';
require_admin();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <title>管理画面の鍵の確認</title>
</head>
<body>
  <p>✅ ユーザー名とパスワードが一致しました（Basic 認証が Vercel 越しに効いています）。</p>
</body>
</html>
