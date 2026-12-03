<?php
// lib/admin_auth.php
// 管理画面（public/admin/）に鍵をかける。Basic 認証（第12回 演習④）。
//
// 使い方（admin/ の各ファイルの、require_once db.php のすぐ下）:
//   require_once __DIR__ . '/../../lib/admin_auth.php';
//   require_admin();
//
// ユーザー名とパスワードは、コードに書かない。
//   手元の PC … .env の ADMIN_USER / ADMIN_PASS
//   Vercel   … プロジェクトの環境変数 ADMIN_USER / ADMIN_PASS
//
// Basic 認証のパスワードは、暗号化されずに毎回送られる。HTTPS（第10回）で守られている場所でだけ使う。

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

function require_admin(): void
{
    // 設定が無いときは、鍵を開けない（開けたまま動くより、止まるほうが安全）
    try {
        $expectedUser = env('ADMIN_USER');
        $expectedPass = env('ADMIN_PASS');
    } catch (RuntimeException $e) {
        error_log('[admin_auth.php] ' . $e->getMessage(), 4);
        http_response_code(500);
        echo '管理画面の設定が足りません（ADMIN_USER / ADMIN_PASS）。';
        exit;
    }

    // ブラウザが送ってきたユーザー名とパスワード（送ってこなければ空）
    $givenUser = $_SERVER['PHP_AUTH_USER'] ?? '';
    $givenPass = $_SERVER['PHP_AUTH_PW'] ?? '';

    // hash_equals は、どこまで一致したかで時間が変わらない比べ方（== だと推測の手がかりになる）
    $isUserOk = hash_equals($expectedUser, $givenUser);
    $isPassOk = hash_equals($expectedPass, $givenPass);

    if (!$isUserOk || !$isPassOk) {
        // 401 と WWW-Authenticate を返すと、ブラウザがユーザー名とパスワードの入力欄を出す
        header('WWW-Authenticate: Basic realm="admin", charset="UTF-8"');
        http_response_code(401);
        echo '管理画面を開くには、ユーザー名とパスワードが必要です。';
        exit;
    }
}
