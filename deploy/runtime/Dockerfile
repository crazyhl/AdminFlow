# syntax=docker/dockerfile:1
# 固定运行环境镜像：仅在 PHP、扩展或系统依赖变化时重建；日常业务发布不需要重建。
FROM dunglas/frankenphp:1.14.2-php8.5.14-trixie

RUN install-php-extensions \
    pdo_mysql \
    intl \
    zip \
    gd \
    bcmath \
    exif

COPY php.ini /usr/local/etc/php/conf.d/zz-adminflow.ini
COPY Caddyfile /etc/frankenphp/Caddyfile

RUN mkdir -p /data/caddy /config/caddy \
    && chown -R www-data:www-data /data /config
USER www-data

WORKDIR /opt/adminflow/current/app
EXPOSE 8080
