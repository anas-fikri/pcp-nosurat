# NoSurat v4.0 - Deployment & Infrastructure Guide

## Infrastructure Architecture

### Production Environment Architecture

```mermaid
graph TB
    subgraph "Load Balancer Layer"
        LB[Nginx Load Balancer<br/>SSL Termination]
    end

    subgraph "Application Layer"
        APP1[NoSurat v4.0<br/>App Server 1<br/>Laravel + PHP-FPM]
        APP2[NoSurat v4.0<br/>App Server 2<br/>Laravel + PHP-FPM]
    end

    subgraph "Database Layer"
        MYSQL[MySQL 8.0<br/>Primary Database]
        MYSQL_SLAVE[MySQL 8.0<br/>Read Replica]
    end

    subgraph "Cache Layer"
        REDIS[Redis Cluster<br/>Session & Cache]
    end

    subgraph "File Storage"
        STORAGE[Shared Storage<br/>NFS/S3 Compatible]
    end

    subgraph "Monitoring"
        MONITOR[Monitoring Stack<br/>Prometheus + Grafana]
    end

    LB --> APP1
    LB --> APP2
    APP1 --> MYSQL
    APP2 --> MYSQL
    APP1 --> MYSQL_SLAVE
    APP2 --> MYSQL_SLAVE
    APP1 --> REDIS
    APP2 --> REDIS
    APP1 --> STORAGE
    APP2 --> STORAGE
    MONITOR --> APP1
    MONITOR --> APP2
    MONITOR --> MYSQL
    MONITOR --> REDIS
```

### Server Requirements

#### Minimum Hardware Specifications

| Component | Production | Staging | Development |
|-----------|------------|---------|-------------|
| **CPU** | 8 cores, 2.4GHz | 4 cores, 2.0GHz | 2 cores, 2.0GHz |
| **RAM** | 16 GB | 8 GB | 4 GB |
| **Storage** | 500 GB SSD | 200 GB SSD | 100 GB SSD |
| **Network** | 1 Gbps | 100 Mbps | 10 Mbps |

#### Software Requirements

```yaml
# Operating System
OS: Ubuntu 22.04 LTS Server

# Web Server
nginx: 1.22+

# Application Runtime
php: 8.2+
php-fpm: 8.2+

# Database
mysql: 8.0+

# Cache & Queue
redis: 7.0+

# Process Manager
supervisor: 4.2+

# Monitoring
node_exporter: 1.6+
```

## Container-Based Deployment

### Production Docker Configuration

#### Main Application Container
```dockerfile
# Dockerfile.prod
FROM php:8.2-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    nginx \
    supervisor \
    mysql-client \
    imagemagick \
    imagemagick-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    libxml2-dev \
    zip \
    unzip \
    git \
    curl

# Install PHP extensions
RUN docker-php-ext-configure gd --with-jpeg=/usr/include/ \
    && docker-php-ext-install \
    pdo \
    pdo_mysql \
    gd \
    xml \
    zip \
    bcmath \
    opcache \
    exif

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy application code
COPY . .

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Install Node.js and npm
RUN apk add --no-cache nodejs npm

# Build frontend assets
RUN npm ci && npm run build

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

# Copy configuration files
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/php/php.ini /usr/local/etc/php/php.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/supervisord.conf

# Expose port
EXPOSE 80

# Start supervisor
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/supervisord.conf"]
```

#### Docker Compose for Production
```yaml
# docker-compose.prod.yml
version: '3.8'

services:
  nginx:
    image: nginx:alpine
    container_name: nosurat_nginx
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./docker/nginx/conf.d:/etc/nginx/conf.d
      - ./ssl:/etc/ssl/private
      - app_static:/var/www/html/public
      - app_storage:/var/www/html/storage/app/public
    depends_on:
      - app
    restart: unless-stopped
    networks:
      - nosurat_network

  app:
    build:
      context: .
      dockerfile: Dockerfile.prod
    container_name: nosurat_app
    volumes:
      - app_storage:/var/www/html/storage
      - app_logs:/var/www/html/storage/logs
    environment:
      - APP_ENV=production
      - APP_DEBUG=false
      - APP_KEY=${APP_KEY}
      - DB_HOST=mysql
      - DB_DATABASE=${DB_DATABASE}
      - DB_USERNAME=${DB_USERNAME}
      - DB_PASSWORD=${DB_PASSWORD}
      - REDIS_HOST=redis
      - CACHE_DRIVER=redis
      - SESSION_DRIVER=redis
      - QUEUE_CONNECTION=redis
    depends_on:
      - mysql
      - redis
    restart: unless-stopped
    networks:
      - nosurat_network

  mysql:
    image: mysql:8.0
    container_name: nosurat_mysql
    environment:
      MYSQL_ROOT_PASSWORD: ${MYSQL_ROOT_PASSWORD}
      MYSQL_DATABASE: ${DB_DATABASE}
      MYSQL_USER: ${DB_USERNAME}
      MYSQL_PASSWORD: ${DB_PASSWORD}
    volumes:
      - mysql_data:/var/lib/mysql
      - ./docker/mysql/my.cnf:/etc/mysql/conf.d/my.cnf
    command: --innodb-buffer-pool-size=2G --innodb-log-file-size=512M
    restart: unless-stopped
    networks:
      - nosurat_network

  redis:
    image: redis:alpine
    container_name: nosurat_redis
    command: redis-server --appendonly yes --maxmemory 512mb --maxmemory-policy allkeys-lru
    volumes:
      - redis_data:/data
    restart: unless-stopped
    networks:
      - nosurat_network

  queue_worker:
    build:
      context: .
      dockerfile: Dockerfile.prod
    container_name: nosurat_queue_worker
    command: php artisan queue:work redis --sleep=3 --tries=3 --timeout=60
    volumes:
      - app_storage:/var/www/html/storage
      - app_logs:/var/www/html/storage/logs
    environment:
      - APP_ENV=production
      - APP_DEBUG=false
      - APP_KEY=${APP_KEY}
      - DB_HOST=mysql
      - DB_DATABASE=${DB_DATABASE}
      - DB_USERNAME=${DB_USERNAME}
      - DB_PASSWORD=${DB_PASSWORD}
      - REDIS_HOST=redis
    depends_on:
      - mysql
      - redis
    restart: unless-stopped
    networks:
      - nosurat_network

  scheduler:
    build:
      context: .
      dockerfile: Dockerfile.prod
    container_name: nosurat_scheduler
    command: >
      sh -c "while true; do
        php artisan schedule:run --verbose --no-interaction &
        sleep 60
      done"
    volumes:
      - app_storage:/var/www/html/storage
      - app_logs:/var/www/html/storage/logs
    environment:
      - APP_ENV=production
      - APP_DEBUG=false
      - APP_KEY=${APP_KEY}
      - DB_HOST=mysql
      - DB_DATABASE=${DB_DATABASE}
      - DB_USERNAME=${DB_USERNAME}
      - DB_PASSWORD=${DB_PASSWORD}
    depends_on:
      - mysql
    restart: unless-stopped
    networks:
      - nosurat_network

volumes:
  mysql_data:
  redis_data:
  app_storage:
  app_static:
  app_logs:

networks:
  nosurat_network:
    driver: bridge
```

### Configuration Files

#### Nginx Configuration
```nginx
# docker/nginx/conf.d/default.conf
upstream app {
    server app:9000;
}

server {
    listen 80;
    server_name nosurat.company.com;
    
    # Redirect HTTP to HTTPS
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name nosurat.company.com;
    root /var/www/html/public;
    index index.php index.html;

    # SSL Configuration
    ssl_certificate /etc/ssl/private/nosurat.crt;
    ssl_certificate_key /etc/ssl/private/nosurat.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512:ECDHE-RSA-AES256-GCM-SHA384:DHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;
    add_header Content-Security-Policy "default-src 'self' http: https: data: blob: 'unsafe-inline'" always;

    # File upload limit
    client_max_body_size 100M;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied expired no-cache no-store private must-revalidate auth;
    gzip_types text/plain text/css text/xml text/javascript application/x-javascript application/xml+rss application/javascript application/json;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass app;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        
        # Security
        fastcgi_param HTTP_PROXY "";
        fastcgi_param SERVER_NAME $host;
        fastcgi_param HTTPS on;
    }

    # Deny access to sensitive files
    location ~ /\. {
        deny all;
    }

    location ~ ^/(storage/framework|storage/logs|bootstrap/cache) {
        deny all;
    }

    # Static files with long cache
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff|woff2|ttf|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Logging
    access_log /var/log/nginx/nosurat_access.log;
    error_log /var/log/nginx/nosurat_error.log;
}
```

#### PHP-FPM Configuration
```ini
; docker/php/www.conf
[www]
user = www-data
group = www-data
listen = 127.0.0.1:9000
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 10
pm.max_spare_servers = 20
pm.max_requests = 1000

; Performance tuning
request_terminate_timeout = 300
request_slowlog_timeout = 30s
slowlog = /var/log/php-fpm/slow.log

; Security
security.limit_extensions = .php
```

#### MySQL Configuration
```ini
# docker/mysql/my.cnf
[mysqld]
# Basic settings
server-id = 1
log-bin = mysql-bin
binlog_format = ROW

# InnoDB settings
innodb_buffer_pool_size = 2G
innodb_log_file_size = 512M
innodb_log_buffer_size = 64M
innodb_flush_log_at_trx_commit = 1
innodb_file_per_table = 1

# Query cache
query_cache_type = 1
query_cache_size = 256M
query_cache_limit = 8M

# Connection settings
max_connections = 500
max_connect_errors = 100
connect_timeout = 60
wait_timeout = 600
interactive_timeout = 600

# Buffer settings
key_buffer_size = 256M
sort_buffer_size = 4M
read_buffer_size = 2M
read_rnd_buffer_size = 8M
myisam_sort_buffer_size = 64M

# Slow query log
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow.log
long_query_time = 2

# Character set
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
```

## Deployment Process

### Zero-Downtime Deployment Script

```bash
#!/bin/bash
# deploy.sh - Zero-downtime deployment script

set -e

# Configuration
APP_NAME="nosurat-v4"
DEPLOY_USER="deploy"
REPO_URL="https://github.com/company/nosurat-v4.git"
DEPLOY_PATH="/var/www/nosurat-v4"
SHARED_PATH="$DEPLOY_PATH/shared"
RELEASES_PATH="$DEPLOY_PATH/releases"
CURRENT_PATH="$DEPLOY_PATH/current"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Functions
log() {
    echo -e "${GREEN}[$(date +'%Y-%m-%d %H:%M:%S')] $1${NC}"
}

warn() {
    echo -e "${YELLOW}[$(date +'%Y-%m-%d %H:%M:%S')] WARNING: $1${NC}"
}

error() {
    echo -e "${RED}[$(date +'%Y-%m-%d %H:%M:%S')] ERROR: $1${NC}"
    exit 1
}

# Deployment steps
deploy() {
    local RELEASE_DIR="$RELEASES_PATH/$(date +%Y%m%d%H%M%S)"
    local BRANCH="${1:-main}"
    
    log "🚀 Starting deployment to $RELEASE_DIR"
    
    # Step 1: Prepare release directory
    log "📁 Creating release directory"
    mkdir -p "$RELEASE_DIR"
    cd "$RELEASE_DIR"
    
    # Step 2: Clone repository
    log "📥 Cloning repository (branch: $BRANCH)"
    git clone --branch "$BRANCH" --depth 1 "$REPO_URL" .
    
    # Step 3: Install PHP dependencies
    log "📦 Installing PHP dependencies"
    composer install --no-dev --optimize-autoloader --no-interaction
    
    # Step 4: Install Node.js dependencies and build assets
    log "🏗️ Building frontend assets"
    npm ci --production=false
    npm run build
    
    # Step 5: Link shared files and directories
    log "🔗 Linking shared resources"
    link_shared_files "$RELEASE_DIR"
    
    # Step 6: Set permissions
    log "🔒 Setting file permissions"
    set_permissions "$RELEASE_DIR"
    
    # Step 7: Run database migrations
    log "🗄️ Running database migrations"
    cd "$RELEASE_DIR"
    php artisan migrate --force --no-interaction
    
    # Step 8: Clear and optimize caches
    log "🧹 Optimizing application"
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    php artisan queue:restart
    
    # Step 9: Health check
    log "🏥 Running health check"
    if ! health_check "$RELEASE_DIR"; then
        error "Health check failed, aborting deployment"
    fi
    
    # Step 10: Switch to new release
    log "🔄 Switching to new release"
    switch_release "$RELEASE_DIR"
    
    # Step 11: Restart services
    log "♻️ Restarting services"
    restart_services
    
    # Step 12: Final health check
    log "✅ Final health check"
    if ! final_health_check; then
        error "Final health check failed, consider rollback"
    fi
    
    # Step 13: Cleanup old releases
    log "🧹 Cleaning up old releases"
    cleanup_old_releases
    
    log "🎉 Deployment completed successfully!"
}

link_shared_files() {
    local release_dir="$1"
    
    # Create shared directories if they don't exist
    mkdir -p "$SHARED_PATH"/{storage,uploads}
    
    # Link .env file
    ln -nfs "$SHARED_PATH/.env" "$release_dir/.env"
    
    # Link storage directories
    rm -rf "$release_dir/storage"
    ln -nfs "$SHARED_PATH/storage" "$release_dir/storage"
    
    # Link uploads directory
    ln -nfs "$SHARED_PATH/uploads" "$release_dir/public/uploads"
}

set_permissions() {
    local release_dir="$1"
    
    chown -R www-data:www-data "$release_dir"
    chmod -R 755 "$release_dir"
    chmod -R 775 "$SHARED_PATH/storage"
    chmod 644 "$SHARED_PATH/.env"
}

health_check() {
    local release_dir="$1"
    
    # Check if artisan commands work
    cd "$release_dir"
    if ! php artisan --version > /dev/null 2>&1; then
        return 1
    fi
    
    # Check database connection
    if ! php artisan migrate:status > /dev/null 2>&1; then
        return 1
    fi
    
    return 0
}

switch_release() {
    local release_dir="$1"
    
    # Atomic switch using symlink
    ln -nfs "$release_dir" "$CURRENT_PATH"
}

restart_services() {
    # Restart PHP-FPM
    if command -v systemctl > /dev/null 2>&1; then
        sudo systemctl reload php8.2-fpm
        sudo systemctl reload nginx
    elif command -v docker > /dev/null 2>&1; then
        docker-compose -f docker-compose.prod.yml restart app
        docker-compose -f docker-compose.prod.yml restart nginx
    fi
}

final_health_check() {
    # HTTP health check
    if command -v curl > /dev/null 2>&1; then
        if curl -f -s http://localhost/health-check > /dev/null; then
            return 0
        fi
    fi
    
    return 1
}

cleanup_old_releases() {
    # Keep only the latest 5 releases
    cd "$RELEASES_PATH"
    ls -t | tail -n +6 | xargs -r rm -rf
}

rollback() {
    log "🔄 Rolling back to previous release"
    
    cd "$RELEASES_PATH"
    local previous_release=$(ls -t | head -n 2 | tail -n 1)
    
    if [ -z "$previous_release" ]; then
        error "No previous release found for rollback"
    fi
    
    switch_release "$RELEASES_PATH/$previous_release"
    restart_services
    
    log "✅ Rollback completed to release: $previous_release"
}

# Main execution
case "${1:-deploy}" in
    deploy)
        deploy "${2:-main}"
        ;;
    rollback)
        rollback
        ;;
    *)
        echo "Usage: $0 {deploy|rollback} [branch]"
        exit 1
        ;;
esac
```

### Environment Configuration

#### Production Environment Variables
```bash
# .env.production
APP_NAME="NoSurat v4.0"
APP_ENV=production
APP_KEY=base64:your-32-character-secret-key-here
APP_DEBUG=false
APP_URL=https://nosurat.company.com

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=nosurat_v4_production
DB_USERNAME=nosurat_v4
DB_PASSWORD=your-secure-database-password

BROADCAST_DRIVER=log
CACHE_DRIVER=redis
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120

REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.company.com
MAIL_PORT=587
MAIL_USERNAME=nosurat@company.com
MAIL_PASSWORD=your-email-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=nosurat@company.com
MAIL_FROM_NAME="${APP_NAME}"

# Security settings
SANCTUM_STATEFUL_DOMAINS=nosurat.company.com
SESSION_DOMAIN=.company.com
SESSION_SECURE_COOKIE=true

# File upload settings
MAX_UPLOAD_SIZE=50M
ALLOWED_FILE_TYPES=pdf,doc,docx,xls,xlsx,jpg,jpeg,png

# Backup settings
BACKUP_ENABLED=true
BACKUP_RETENTION_DAYS=30
BACKUP_NOTIFICATION_EMAIL=admin@company.com

# Monitoring
TELESCOPE_ENABLED=false
SENTRY_LARAVEL_DSN=your-sentry-dsn
```

## SSL/TLS Configuration

### SSL Certificate Setup

```bash
#!/bin/bash
# setup_ssl.sh

# Using Let's Encrypt with Certbot
install_certbot() {
    apt update
    apt install -y certbot python3-certbot-nginx
}

generate_certificate() {
    local domain="$1"
    
    certbot --nginx \
        --email admin@company.com \
        --agree-tos \
        --no-eff-email \
        --domains "$domain"
}

setup_auto_renewal() {
    # Add cron job for automatic renewal
    echo "0 12 * * * /usr/bin/certbot renew --quiet" | crontab -
}

# Execute SSL setup
install_certbot
generate_certificate "nosurat.company.com"
setup_auto_renewal
```

## Monitoring & Alerting

### Application Monitoring

```php
<?php
// app/Http/Middleware/MonitoringMiddleware.php

class MonitoringMiddleware
{
    public function handle($request, Closure $next)
    {
        $startTime = microtime(true);
        
        $response = $next($request);
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        
        // Log performance metrics
        Log::info('Request processed', [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'execution_time' => $executionTime,
            'memory_usage' => memory_get_peak_usage(true),
            'status_code' => $response->status(),
            'user_id' => auth()->id(),
        ]);
        
        // Alert on slow requests
        if ($executionTime > 5000) { // 5 seconds
            Log::warning('Slow request detected', [
                'url' => $request->fullUrl(),
                'execution_time' => $executionTime,
            ]);
        }
        
        return $response;
    }
}
```

### System Health Monitoring

```bash
#!/bin/bash
# health_monitor.sh

check_application() {
    local url="https://nosurat.company.com/health-check"
    
    if ! curl -f -s "$url" > /dev/null; then
        send_alert "Application health check failed"
        return 1
    fi
    
    return 0
}

check_database() {
    if ! mysql -u monitoring -p"$DB_MONITOR_PASSWORD" -e "SELECT 1" > /dev/null 2>&1; then
        send_alert "Database connection failed"
        return 1
    fi
    
    return 0
}

check_disk_space() {
    local threshold=80
    local usage=$(df / | awk 'NR==2 {print $5}' | sed 's/%//')
    
    if [ "$usage" -gt "$threshold" ]; then
        send_alert "Disk space usage is ${usage}% (threshold: ${threshold}%)"
        return 1
    fi
    
    return 0
}

send_alert() {
    local message="$1"
    
    # Send email alert
    echo "$message" | mail -s "NoSurat Alert" admin@company.com
    
    # Log alert
    logger "NoSurat Alert: $message"
}

# Run checks
check_application
check_database
check_disk_space
```

---
**Document Version**: 1.0  
**Last Updated**: January 9, 2026  
**Deployment Status**: Ready for Production