#!/bin/bash

# エラーが発生したら即座に停止する
set -e

echo "Starting deployment..."

# 1. 最新のコードをGitから取得
git pull origin main

# 2. 本番用パッケージのインストール（開発用依存関係を除く）
composer install --no-dev --optimize-autoloader --no-interaction

# 3. データベースのマイグレーション適用
php artisan migrate --force

# 4. 設定やルート、ビューのキャッシュクリア＆再構築
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Deployment completed successfully!"
