FROM php:8.3-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libcurl4-openssl-dev libonig-dev ca-certificates \
 && docker-php-ext-install curl mbstring \
 && rm -rf /var/lib/apt/lists/*
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf
COPY index.html style.css script.js submit.php /var/www/html/
RUN php -l /var/www/html/submit.php && php -r 'exit(extension_loaded("curl") && extension_loaded("mbstring") ? 0 : 1);'
