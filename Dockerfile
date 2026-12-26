# --- Stage 1: build frontend assets con Vite ---
FROM node:20-alpine AS node-builder
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources/ ./resources/
COPY public/ ./public/
RUN npm run build

# --- Stage 2: dipendenze PHP con Composer ---
# Stessa immagine PHP dello stage finale: "composer:2" porta un PHP proprio, che può cambiare versione
# senza preavviso e non soddisfare più il composer.lock. Composer viene copiato come binario.
FROM php:8.2-fpm-alpine AS composer-builder
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev

# --- Stage 3: logo e icone del sito ---
# Il logo è la cornice Hexmire (scaricata da LOGO_URL) con dentro il simbolo del sito.
# Se il download fallisce o la risposta non è una cornice valida si usa la copia di
# riserva docker/icons/main-logo.svg. LOGO_CACHEBUST: cambiando il valore si forza un
# nuovo download anche con la cache dei layer attiva.
# .env-overrides: cambiando a ogni release fa rifare il download.
FROM debian:bookworm-slim AS icon-builder
RUN apt-get update \
    && apt-get install -y --no-install-recommends librsvg2-bin imagemagick python3 curl ca-certificates \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /work
COPY docker/icons/generate-icons.sh docker/icons/compose-logo.py /usr/local/bin/
COPY docker/icons/main-logo.svg /work/main-logo-fallback.svg
COPY public/icon.svg /work/symbol.svg
COPY .env-overrides /work/.env-overrides
ARG LOGO_URL=https://mandich.dev/main-logo.svg
ARG LOGO_CACHEBUST=0
RUN sed -i 's/\r$//' /usr/local/bin/generate-icons.sh /usr/local/bin/compose-logo.py \
    && if curl -fsSL --max-time 20 "$LOGO_URL" -o frame.svg \
          && python3 /usr/local/bin/compose-logo.py frame.svg symbol.svg logo.svg; then \
        echo "Cornice scaricata da $LOGO_URL"; \
    else \
        echo "ATTENZIONE: cornice non disponibile, uso la copia di riserva" >&2; \
        python3 /usr/local/bin/compose-logo.py main-logo-fallback.svg symbol.svg logo.svg; \
    fi \
    && sh /usr/local/bin/generate-icons.sh logo.svg /out/icons \
    && cp logo.svg /out/icons/logo.svg

# --- Stage 4: immagine finale PHP-FPM ---
FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
    libpng-dev libzip-dev libxml2-dev oniguruma-dev \
    && docker-php-ext-install pdo_mysql mbstring bcmath xml gd zip

WORKDIR /var/www/html

COPY --from=composer-builder /app /var/www/html
# La build Vite va fuori da public/build: quella cartella e' un volume condiviso con nginx,
# popolato dall'entrypoint a ogni avvio (vedi docker/entrypoint.sh)
COPY --from=node-builder /app/public/build /opt/build-seed
COPY --from=icon-builder /out/icons /opt/build-seed/icons

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
EXPOSE 9000
CMD ["php-fpm"]
