FROM php:8.5-apache-trixie

# Dependencias del sistema: pdo_pgsql (Neon) y gd (requerido por FPDF para el PDF del FUEC)
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    unzip \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql gd \
    && rm -rf /var/lib/apt/lists/*

# Habilitar mod_rewrite para el enrutador
RUN a2enmod rewrite \
    && printf 'ServerName localhost\n' > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Configuración PHP de producción: no mostrar errores al público, enviarlos al log
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { echo 'display_errors=Off'; echo 'log_errors=On'; echo 'expose_php=Off'; } > "$PHP_INI_DIR/conf.d/zz-app.ini"

# Instalar Composer
COPY --from=composer:2.11 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copiar archivos de dependencias primero para caché de Docker
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader

# Copiar el resto de la aplicación y generar el autoloader con las clases ya presentes
COPY . .
RUN composer dump-autoload --no-dev --optimize

# Servir el favicon estándar solicitado por los navegadores.
RUN ln -s img/favicon/favicon.ico /var/www/html/public/favicon.ico

# Configurar Apache para usar public/ como DocumentRoot
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s|/var/www/html|/var/www/html/public|' /etc/apache2/apache2.conf

# Permisos
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]
