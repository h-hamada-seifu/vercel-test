# 第12回（12/4）に向けた試験用（教員用）。
# portfolio-app と同じ形（db.php ＋ public/）の PHP アプリを、Vercel のコンテナで動かす。
# 第11回の Dockerfile（FROM と COPY の2行）に、次の3つを足したもの。
#   1. pdo_pgsql を入れる（第11回 演習⑥で「箱の中に無い」と確かめたもの）
#   2. ブラウザに見せるフォルダを public/ にする
#   3. 待ち受けるポートを、環境変数 PORT に合わせる
FROM php:8.3-apache

# 1. Supabase（PostgreSQL）につなぐための拡張。前期に php.ini で ;extension=pdo_pgsql の ; を外したことにあたる
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# 2. ブラウザに見せるのは public/ だけ。db.php は public/ の外に置く（第7回と同じ）
#    （PHP 公式イメージの説明にある書き換え方）
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# 3. Vercel のコンテナは、既定で 80 番で待ち受ける。プロジェクトの環境変数 PORT で変えられるので、
#    Apache の設定を ${PORT} にしておく（Apache は起動時に環境変数を埋め込む）
ENV PORT=80
RUN sed -ri -e 's!^Listen 80$!Listen ${PORT}!' /etc/apache2/ports.conf \
    && sed -ri -e 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!' /etc/apache2/sites-available/000-default.conf

# アプリを箱に入れる。.env は入れない（.dockerignore に書いてある）。接続情報は Vercel の環境変数で渡す
COPY db.php /var/www/html/db.php
COPY public/ /var/www/html/public/
