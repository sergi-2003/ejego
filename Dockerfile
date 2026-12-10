
FROM dunglas/frankenphp:1-php8.4-bookworm

ENV ACCEPT_EULA=Y \
    DEBIAN_FRONTEND=noninteractive

# Dependencias y Microsoft ODBC Driver 18
RUN apt-get update && apt-get install -y --no-install-recommends \
    curl ca-certificates git unzip \
    unixodbc unixodbc-dev \
    gcc g++ make autoconf libc-dev pkg-config \
    libgssapi-krb5-2 \
    && curl -fsSLO https://packages.microsoft.com/config/debian/12/packages-microsoft-prod.deb \
    && dpkg -i packages-microsoft-prod.deb \
    && rm packages-microsoft-prod.deb \
    && apt-get update \
    && ACCEPT_EULA=Y apt-get install -y msodbcsql18 \
    && rm -rf /var/lib/apt/lists/*

# Instalar PHP Installer for Extensions (PIE)
RUN curl -fL https://github.com/php/pie/releases/latest/download/pie.phar \
    -o /usr/local/bin/pie \
    && chmod +x /usr/local/bin/pie

# Instalar controladores oficiales de Microsoft
RUN pie install microsoft/sqlsrv:5.14.0 \
    && pie install microsoft/pdo_sqlsrv:5.14.0 \
    && php --ri sqlsrv \
    && php --ri pdo_sqlsrv

# Extensiones habituales de Laravel
RUN install-php-extensions intl zip bcmath pcntl opcache

# Preparar Laravel
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

COPY . .

RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && mkdir -p storage/framework/cache \
       storage/framework/sessions \
       storage/framework/views \
       storage/logs \
       bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache
Add-Content -Path Dockerfile -Encoding ascii -Value @'

# Limites de subida para documentos de conductores
RUN printf "upload_max_filesize=20M\npost_max_size=25M\nmax_file_uploads=20\nmemory_limit=256M\n" > "$PHP_INI_DIR/conf.d/zz-uploads.ini"
'@
# Iniciar FrankenPHP sin ejecutar migraciones
CMD ["sh", "-c", "SERVER_NAME=:${PORT:-8080} exec frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile"]
