FROM php:8.2-apache

# Verify cURL extension is present (built into php:8.2-apache)
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'Missing curl extension' . PHP_EOL); exit(1); }"

# Enable required Apache modules, proxy-safe canonical redirects, and allow .htaccess overrides
RUN a2enmod rewrite headers setenvif \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf 'UseCanonicalName Off\nUseCanonicalPhysicalPort Off\nSetEnvIf X-Forwarded-Proto "^https$" HTTPS=on\n<Directory /var/www/html>\n    Options -Indexes +FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/tms-security.conf \
    && a2enconf tms-security

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure upload directory and editable HTML content files are writable
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/about.html /var/www/html/privacy_policy.html \
    && chmod -R 775 /var/www/html/uploads \
    && chmod 664 /var/www/html/about.html /var/www/html/privacy_policy.html

EXPOSE 80

CMD ["sh", "-c", "PORT=${PORT:-80}; sed -ri \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -ri \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
