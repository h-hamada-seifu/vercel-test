# vercel-test — Vercel のコンテナで PHP＋Supabase が動くかの試験（教員用・配布しない）

**目的：**12/4 の回の公開先を Cloud Run から **Vercel（Hobby・Container Runtime）**に変えられるかを、授業の前に教員のアカウントで確かめる。
（2026-11-26 決定。理由は `../../docs/course_plan_2026H2.md` 第0-3節）

```
vercel-test/
├── Dockerfile       ← 第11回の2行に「pdo_pgsql」「public/ を見せる」「PORT に合わせる」を足したもの
├── .dockerignore    ← .env を箱に入れない
├── .gitignore       ← .env を Git に載せない
├── .env.example     ← 第9回の雛形と同じ（名前だけ）
├── db.php           ← 第9回の雛形と同じ（環境変数を優先して読む。手を入れていない）
├── lib/
│   └── admin_auth.php ← 第12回 演習④の Basic 認証（../model/lib/ と同じもの。2026-12-03 追加）
└── public/
    ├── index.php    ← 確認ページ（PHP の版・pdo_pgsql・環境変数の有無・接続・往復時間）
    ├── style.css    ← 静的ファイルも箱から返るかの確認
    └── admin/
        └── index.php ← Basic 認証が Vercel 越しに効くかの確認（2026-12-03 追加）
```

**`db.php` は学生の `portfolio-app` と同じもの。**ここで動けば、学生のアプリも同じ Dockerfile で動く見込みが立つ。
**確認ページは秘密の値を出さない**（`phpinfo()` も使わない）。接続に失敗したときの詳細は **Vercel の Logs にだけ**出る。

## 手元で確認済み（2026-11-26、macOS の Docker Desktop）

| 確かめたこと | 結果 |
|---|---|
| `docker build` | 通る。イメージは **535MB** |
| PHP の版 | 8.3.37 |
| `pdo_pgsql` | 有効 |
| `docker run -e DB_HOST=…` の値が PHP の `getenv()` に届くか | **届く**（Apache＋mod_php でも可） |
| `/style.css` | 200（Apache が返す） |
| `/db.php` | **404**（`public/` の外なので見えない） |
| `-e PORT=3000` で待ち受けを変えられるか | 変えられる |
| 接続に失敗したとき | 画面は「失敗（詳細は Vercel の Logs）」だけ。詳細はログに出る |

**Supabase への実際の接続は未確認**（ダミーの接続先で試した）。下の手順で確かめる。

## Vercel で確認済み（2026-11-26、教員の Hobby アカウント・リポジトリ `h-hamada-seifu/vercel-test`）

| 確かめたこと | 結果 |
|---|---|
| Hobby でコンテナのビルド・デプロイ | ✅ **ビルド 27秒**。カード登録・プラン変更は求められなかった |
| PHP の実行 | ✅ `X-Powered-By: PHP/8.3.37`。`pdo_pgsql` 有効 |
| `public/` だけを見せる | ✅ `/style.css` は 200、`/db.php` は 404 |
| リージョン | **`iad1`（米国東部）が既定**。応答は約 0.4秒（日本から。エッジは `kix1`） |
| 環境変数・Supabase への接続 | **未確認**（環境変数をまだ登録していない） |

**⚠️ 12/4 の教材に必ず入れること（試験で踏んだ2つ）**

1. **ルートに `Dockerfile` を置くだけでは、コンテナとして扱われなかった。**
   Import 後のプロジェクトのフレームワークが空（`null`）のままで、**静的サイトとして置かれ、`index.php` がソースのまま配信された**（`Content-Type: application/x-httpd-php`。第10回の `hello.php` と同じ状態）。
   `Dockerfile.vercel` に名前を変えても同じだった。**プロジェクトのフレームワークを Container にして再デプロイしたら、コンテナとしてビルドされた**（CLI では `vercel project update --framework container --yes`）。
   → **学生には Import の画面で Framework Preset を「Container」に選ばせる**（画面で選べるかは要確認）。選び忘れたときの症状（PHP のソースが見える）を、**秘密を書いていない `index.php` で起きた事故**として扱える
2. **コミットの作者のメールアドレスが Vercel のアカウント（GitHub の h-hamada-seifu）と結びついていないと、デプロイが `Blocked` になる。**
   理由は「The deployment was blocked because the commit author doesn't have permission to create deployments for this project.」。
   試験では、作業コピーが個人用のメールアドレスでコミットしたため起きた。**正しい作者で空のコミットを積んで push し直して解決**（main への force push はしない）。
   → **自宅の PC など、別のメールアドレスで `git config` している学生が踏む。**12/4 の冒頭で `git config user.email` を確かめさせる

**設定画面の場所（2026-11-26 時点）：**環境変数は **Settings → Environments → Production（の行をクリック）** の中にある。第6回の別紙 `handouts/vercel_setup.md` を書いた時点から画面が変わっている。

---

## Vercel で試す手順

### 1. 試験用のリポジトリを作る

1. GitHub に**新しいリポジトリ**を作る（例：`vercel-php-test`。**private でよい**）
2. このフォルダの中身を、**`.env` を除いて**そのリポジトリのルートに置いて push する

```bash
# 例：このフォルダの中身を別の場所にコピーして push する
cp -R week12/vercel-test/ ~/tmp/vercel-php-test/
cd ~/tmp/vercel-php-test
git init && git add . && git commit -m "test: Vercel のコンテナで PHP を動かす試験"
git remote add origin https://github.com/<YOUR_ACCOUNT>/vercel-php-test.git
git push -u origin main
```

### 2. Vercel につなぐ

1. `vercel.com` → **Add New… → Project** → 上のリポジトリを Import
2. **Framework Preset を「Container」にする**（ドキュメントでは自動で選ばれるはずだが、2026-11-26 の試験では選ばれなかった。上の「⚠️」の1）
   - 選び忘れてデプロイした場合：**Settings → Build and Deployment** でフレームワークを Container にするか、CLI で `vercel project update --framework container --yes` を実行して再デプロイする
3. **Environment Variables** に5つ入れる（値は Supabase の **Connect → Session pooler**。**教員の試験用プロジェクトか、教員の `portfolio-app` 用プロジェクト**）

| 名前 | 値 |
|---|---|
| `DB_HOST` | `<YOUR_POOLER_HOST>` |
| `DB_PORT` | `5432` |
| `DB_NAME` | `postgres` |
| `DB_USER` | `postgres.<YOUR_PROJECT_REF>` |
| `DB_PASS` | `<YOUR_DB_PASSWORD>` |
| `ADMIN_USER` | `<YOUR_ADMIN_USER>`（演習④の確認用。何でもよい） |
| `ADMIN_PASS` | `<YOUR_ADMIN_PASSWORD>` |

4. **Deploy**

### 3. 確認ページを開く

デプロイの URL（`https://<プロジェクト名>.vercel.app/`）を開く。**全部 ✅ なら成立。**

---

## 確かめて記録すること（12/4 の教材を書く前に必要）

| # | 確かめること | 結果（記入） | なぜ要るか |
|---|---|---|---|
| 1 | **Hobby でビルドとデプロイが通るか**。かかった時間 | | 学生全員が Hobby |
| 2 | **カード登録・プランの変更を求められなかったか** | | 「カード不要」が採用の前提 |
| 3 | 確認ページが全部 ✅ か | | |
| 4 | **「クエリ1回の往復」の ms**（リージョン既定のまま） | | 既定のリージョンが米国だと、クエリのたびに太平洋を往復する |
| 5 | **Settings → Functions のリージョンを Tokyo（`hnd1`）に変えられるか**。変えて再デプロイした後の往復 ms | | Supabase のプロジェクトが東京なら大きく縮むはず。**学生にもやらせるかの判断材料** |
| 6 | **5分以上あけて開いたときの初回の時間**（`curl.exe -w "%{time_total}\n" -o NUL <URL>`。PowerShell） | | 5分アクセスが無いと箱が止まる（コールドスタート）。**学生に「遅い」と言われたときの説明**に使う |
| 7 | **Usage の画面で、何が増えたか**（関数の呼び出し回数・コンテナの保存容量など） | | 第11回 演習③の「何を数えているか」の答え合わせ。**`style.css` も1回と数えられるか** |
| 8 | **コンテナの保存容量（$0.10/GB と書かれている）が Hobby で請求対象になるか**／Usage に出るか | | ドキュメントに Hobby の扱いが書いていない。**請求が立つなら方針の再考が要る** |
| 9 | **PR を出したときに、プレビューのデプロイができるか**。プレビューは誰が見られるか | | 12/11 の回（CI/CD）の組み直しに使う |
| 10 | **Logs に `[vercel-test]` の行が出るか**（わざと `DB_PASS` を間違えて再デプロイ） | | 学生が「接続に失敗」したときに、どこを見せればよいか |
| 11 | **ビルドに失敗したときのログの見え方**（`Dockerfile` の1行をわざと壊して push）。**失敗中も前の本番が出続けるか** | | 12/4 の「動かして直す」の題材（演習⑤） |
| 12 | **`/admin/` で Basic 認証が効くか**：`curl.exe -i <URL>/admin/` が **401** で `WWW-Authenticate` 行があるか／ブラウザで入力欄が出て、正しい値で ✅ が出るか | | **演習④の前提。**Vercel の手前の仕組みが `Authorization` ヘッダを箱に渡さないと、正しい値でも 401 のままになる |
| 13 | **環境変数を足したあと、Redeploy しないと効かないか**（`ADMIN_PASS` を変えて、再デプロイの前後で比べる） | | 演習④で「入れたのに効かない」と言われたときの説明 |
| 14 | **Hobby で private リポジトリから Import できるか**（この試験用リポジトリが private なら ✅） | | 学生の `portfolio-app` は private |

**12/4 の朝までに最低限やること：**#3（Supabase への接続）と **#12（Basic 認証）**。どちらかが ✗ なら、`../README.md` の「試験の結果で変わること」に従って授業を組み替える。

**試し終わったら：**試験用リポジトリと Vercel のプロジェクトは残しておいてよい（12/4 の投影に使える）。**環境変数に入れた接続情報は、試験用 Supabase プロジェクトのものなら使い終わったらパスワードを変える。**
