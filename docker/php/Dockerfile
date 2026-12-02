
FROM php:8.5-fpm-trixie

ARG UID=1000
ARG GID=1000

# 安裝系統套件及 PHP 擴充套件編譯所需依賴。
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    zip \
    libzip-dev \
    libicu-dev \
    libxml2-dev \
    libonig-dev \
    && docker-php-ext-install \
        bcmath \
        intl \
        mbstring \
        pcntl \
        pdo_mysql \
        xml \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# 安裝 Composer。
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 建立符合主機 UID/GID 的應用程式使用者。
# 如果 UID 或 GID 已存在，則沿用數字識別值，不修改既有系統帳號。
RUN set -eux; \
    if ! getent group "${GID}" > /dev/null; then \
        groupadd --gid "${GID}" app; \
    fi; \
    if ! getent passwd "${UID}" > /dev/null; then \
        useradd \
            --uid "${UID}" \
            --gid "${GID}" \
            --create-home \
            --shell /bin/bash \
            app; \
    fi; \
    mkdir -p /var/www/.config/psysh /var/www/.cache/psysh; \
    chown -R "${UID}:${GID}" /var/www

# 設定應用程式使用者環境。
ENV HOME=/var/www

WORKDIR /var/www/html

# 後續指令預設使用主機對應的 UID/GID 執行。
USER ${UID}:${GID}
