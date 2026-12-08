
#!/bin/bash
set -eux

# Repositorio oficial de Microsoft para Debian 13
curl -fsSL https://packages.microsoft.com/keys/microsoft.asc \
  | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg

echo "deb [arch=amd64 signed-by=/usr/share/keyrings/microsoft-prod.gpg] https://packages.microsoft.com/debian/13/prod trixie main" \
  > /etc/apt/sources.list.d/microsoft-prod.list

apt-get update
ACCEPT_EULA=Y apt-get install -y msodbcsql18 unixodbc-dev

# Instalar extensiones compatibles con PHP 8.4
pecl install sqlsrv
pecl install pdo_sqlsrv

echo "extension=sqlsrv.so" > /usr/local/etc/php/conf.d/20-sqlsrv.ini
echo "extension=pdo_sqlsrv.so" >> /usr/local/etc/php/conf.d/20-sqlsrv.ini
