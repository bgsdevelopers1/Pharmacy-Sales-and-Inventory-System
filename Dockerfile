FROM php:8.2-apache

# Enable Apache rewrite & headers modules (curl is built into php:8.2-apache)
RUN a2enmod rewrite headers \
    && php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'Missing curl extension\n'); exit(1); }"

# Allow .htaccess overrides and suppress directory listing
RUN printf '<Directory /var/www/html>\n\tOptions -Indexes +FollowSymLinks\n\tAllowOverride All\n\tRequire all granted\n</Directory>\nServerTokens Prod\nServerSignature Off\n' \
    > /etc/apache2/conf-available/app-security.conf \
    && a2enconf app-security

# Production PHP hardening defaults
RUN printf 'display_errors=Off\nlog_errors=On\nerror_reporting=E_ALL & ~E_DEPRECATED\nexpose_php=Off\nsession.use_strict_mode=1\nsession.cookie_httponly=1\nsession.cookie_samesite=Lax\nupload_max_filesize=4M\npost_max_size=8M\n' \
    > /usr/local/etc/php/conf.d/app-production.ini

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure uploads directory exists and is writable by Apache
RUN mkdir -p /var/www/html/assets/uploads \
    && chown -R www-data:www-data /var/www/html/assets/uploads \
    && chmod 755 /var/www/html/assets/uploads

ENV PORT=10000
EXPOSE 10000

# Inline $PORT binding avoids Windows CRLF/chmod issues with shell entrypoint scripts
CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT:-10000}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT:-10000}/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
