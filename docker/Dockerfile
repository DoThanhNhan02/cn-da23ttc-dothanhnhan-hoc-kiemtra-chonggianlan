FROM php:8.3-apache

# Cài đặt các extension cơ bản và công cụ tải
RUN apt-get update && apt-get install -y \
    gnupg2 \
    curl \
    git \
    unzip \
    libzip-dev \
    libicu-dev \
    ca-certificates

# Tải và đăng ký khóa GPG chính thức của Microsoft cho kho Debian 11
RUN curl -s https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor > /usr/share/keyrings/microsoft.gpg \
    && echo "deb [arch=amd64,armhf,arm64 signed-by=/usr/share/keyrings/microsoft.gpg] https://packages.microsoft.com/debian/11/prod bullseye main" > /etc/apt/sources.list.d/mssql-release.list

# Cài đặt SQL Server ODBC Driver
RUN apt-get update && ACCEPT_EULA=Y apt-get install -y \
    msodbcsql18 \
    mssql-tools18 \
    unixodbc-dev \
    && docker-php-ext-install pdo intl zip

# Cài đặt pdo_sqlsrv qua PECL (tương thích hoàn hảo với PHP 8.3)
RUN pecl install sqlsrv pdo_sqlsrv \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv

# Bật Apache Rewrite Module
RUN a2enmod rewrite

EXPOSE 80