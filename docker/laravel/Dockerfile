FROM php:8.6-cli

WORKDIR /var/www/html

# OPcache is compiled into PHP since 8.5, so it is not in the extension list below
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    libzip-dev \
    libonig-dev \
    default-mysql-client \
    && docker-php-ext-install pdo_mysql mbstring bcmath zip pcntl \
    && rm -rf /var/lib/apt/lists/*

# OPcache for the CLI web server: avoids recompiling every PHP file on each request
# (bind-mounted source on Docker Desktop is slow to read). Timestamps are still checked
# every 2s, so code edits are picked up without restarting.
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.enable_cli=1'; \
    echo 'opcache.memory_consumption=192'; \
    echo 'opcache.max_accelerated_files=20000'; \
    echo 'opcache.validate_timestamps=1'; \
    echo 'opcache.revalidate_freq=2'; \
    echo 'realpath_cache_size=4096K'; \
    echo 'realpath_cache_ttl=600'; \
    } > /usr/local/etc/php/conf.d/zz-opcache-dev.ini

COPY --from=composer:2.9 /usr/bin/composer /usr/bin/composer

COPY docker/laravel/entrypoint.development.sh /usr/local/bin/entrypoint.development.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.development.sh \
    && chmod +x /usr/local/bin/entrypoint.development.sh

EXPOSE 8000

CMD [ "bash", "/usr/local/bin/entrypoint.development.sh" ]
