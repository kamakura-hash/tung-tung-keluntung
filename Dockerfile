FROM php:8.2-apache

# Install MySQLi & PDO MySQL extensions and enable Apache mod_rewrite
RUN docker-php-ext-install mysqli pdo pdo_mysql \
    && a2enmod rewrite

# Configure Apache to listen on unprivileged port 8080 (required for non-root containers on Altare)
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# Copy application files owned by www-data
COPY --chown=www-data:www-data . /var/www/html/

# Ensure uploads directory exists and is writable
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

USER www-data

EXPOSE 8080

CMD ["apache2-foreground"]
