#!/bin/bash
set -e

# 数据卷（storage）跨容器重建保留文件所有权：旧版 entrypoint 以 root 跑 artisan
# 会在 storage/framework/cache、bootstrap/cache 留下 root 所有的目录，导致
# Apache(www-data) 写缓存失败 → 后台 500。启动时兜底纠正一次（root 可 chown）。
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ ! -f .env ]; then
    cp .env.example .env
    # key:generate 以 www-data 运行，.env 必须对其可写（root cp 出来默认 644 写不进）
    chown www-data:www-data .env
    chmod 664 .env
    # 以 www-data 运行 artisan，避免 root 写出不可写的缓存/配置目录
    su -s /bin/sh www-data -c "php artisan key:generate --force"
fi

# Only cache config if already installed (install wizard writes .env and needs fresh config)
if [ -f storage/app/installed ]; then
    su -s /bin/sh www-data -c "php artisan config:cache"
fi

apache2-foreground