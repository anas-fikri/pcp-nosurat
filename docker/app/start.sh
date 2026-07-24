#!/bin/sh
set -eu

export DEBIAN_FRONTEND=noninteractive

PHP_CONF_DIR="/usr/local/etc/php/conf.d"
MEMORY_INI="$PHP_CONF_DIR/uploads.ini"

mkdir -p "$PHP_CONF_DIR"

if ! php -m | grep -qi '^pdo_mysql$'; then
    apt-get update
    apt-get install -y \
        git \
        curl \
        libpng-dev \
        libonig-dev \
        libxml2-dev \
        libzip-dev \
        zip \
        unzip
    docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip
    apt-get clean
    rm -rf /var/lib/apt/lists/*
fi

cat > "$MEMORY_INI" <<'EOF'
upload_max_filesize = 64M
post_max_size = 64M
memory_limit = 1024M
EOF

if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

git config --global --add safe.directory /var/www || true

if [ ! -f /var/www/vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

chmod -R 777 storage bootstrap/cache

exec php-fpm -F
