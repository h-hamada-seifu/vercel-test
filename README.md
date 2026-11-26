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
└── public/
    ├── index.php    ← 確認ページ（PHP の版・pdo_pgsql・環境変数の有無・接続・往復時間）
    └── style.css    ← 静的ファイルも箱から返るかの確認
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
2. **Framework Preset が自動で決まるか**を見る（ルートに `Dockerfile` があり、他のフレームワークが無ければコンテナとして扱われる、とドキュメントにある）
   - コンテナとして扱われない場合：`Dockerfile` を **`Dockerfile.vercel`** に名前を変えて push し直す
3. **Environment Variables** に5つ入れる（値は Supabase の **Connect → Session pooler**。**教員の試験用プロジェクトか、教員の `portfolio-app` 用プロジェクト**）

| 名前 | 値 |
|---|---|
| `DB_HOST` | `<YOUR_POOLER_HOST>` |
| `DB_PORT` | `5432` |
| `DB_NAME` | `postgres` |
| `DB_USER` | `postgres.<YOUR_PROJECT_REF>` |
| `DB_PASS` | `<YOUR_DB_PASSWORD>` |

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
| 11 | **ビルドに失敗したときのログの見え方**（`Dockerfile` の1行をわざと壊して push） | | 12/4 の「動かして直す」の題材 |

**試し終わったら：**試験用リポジトリと Vercel のプロジェクトは残しておいてよい（12/4 の投影に使える）。**環境変数に入れた接続情報は、試験用 Supabase プロジェクトのものなら使い終わったらパスワードを変える。**
