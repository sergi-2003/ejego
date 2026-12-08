#!/bin/bash
set -eux

install -d -m 755 /etc/apt/keyrings

curl -fsSL https://packages.microsoft.com/keys/microsoft-2025.asc \
  | gpg --dearmor --yes -o /etc/apt/keyrings/microsoft.gpg

echo "deb [arch=amd64 signed-by=/etc/apt/keyrings/microsoft.gpg] https://packages.microsoft.com/debian/13/prod trixie main" \
  > /etc/apt/sources.list.d/microsoft-prod.list

apt-get update
ACCEPT_EULA=Y apt-get install -y msodbcsql18 unixodbc-dev

curl -fL \
  https://github.com/php/pie/releases/latest/download/pie.phar \
  -o /usr/local/bin/pie

chmod +x /usr/local/bin/pie

pie install microsoft/sqlsrv
pie install microsoft/pdo_sqlsrv

php --ri sqlsrv
php --ri pdo_sqlsrv
