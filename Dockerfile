# Image de production : une seule image sert l'application (FrankenPHP = PHP + Caddy, HTTPS automatique)
# et exécute aussi le worker de file d'attente (même image, autre commande).
#
# Construire et essayer en local :
#   docker build -t mini-jira-prod .

# ---------- Base commune : PHP 8.4 + extensions ----------
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN install-php-extensions pdo_mysql redis-6.3.0 intl zip pcntl bcmath opcache
WORKDIR /app

# ---------- Construction : dépendances PHP + assets front ----------
FROM base AS build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && apt-get update && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
# Wayfinder appelle PHP pendant le build Vite : il lui faut une application qui démarre (clé factice, jamais conservée).
RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
    && APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= npm run build \
    && rm -rf node_modules resources/js/actions resources/js/routes resources/js/wayfinder \
    && rm -rf storage/logs/*

# ---------- Production ----------
FROM base AS production

RUN apt-get update && apt-get install -y --no-install-recommends libcap2-bin curl \
    && rm -rf /var/lib/apt/lists/* \
    # Certificats de RDS : permettent de chiffrer la connexion à la base (MYSQL_ATTR_SSL_CA).
    && curl -fsSL -o /etc/ssl/certs/rds-global-bundle.pem https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem \
    # Écouter sur les ports 80/443 sans être root.
    && setcap CAP_NET_BIND_SERVICE=+ep /usr/local/bin/frankenphp

COPY docker/prod/php.ini $PHP_INI_DIR/conf.d/99-minijira.ini
COPY docker/prod/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/prod/entrypoint.sh /usr/local/bin/entrypoint.sh

COPY --from=build --chown=www-data:www-data /app /app

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /data /config

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

USER www-data
EXPOSE 80 443 443/udp

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
