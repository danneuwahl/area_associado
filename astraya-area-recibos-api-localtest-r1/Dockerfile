FROM php:8.3-fpm-alpine AS php-build

RUN apk add --no-cache --virtual .php-build-deps $PHPIZE_DEPS oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql opcache mbstring \
    && apk del .php-build-deps

FROM php:8.3-fpm-alpine AS runtime

RUN apk add --no-cache oniguruma \
    && rm -f /usr/local/etc/php-fpm.d/www.conf

ENV APP_ENV=local \
    APP_BASE_PATH=/area_associado \
    PHP_INI_SCAN_DIR=/usr/local/etc/php/conf.d

COPY --from=php-build /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=php-build /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY docker/php/zz-app.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/zz-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html
COPY --chown=82:82 . /var/www/html

RUN mkdir -p /var/www/html/storage/logs /var/www/html/storage/private \
    && chown -R 82:82 /var/www/html/storage \
    && chmod 0750 /var/www/html/storage /var/www/html/storage/logs /var/www/html/storage/private

USER 82:82
EXPOSE 9000

HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD php-fpm -t >/dev/null 2>&1 || exit 1

CMD ["php-fpm", "-F"]
