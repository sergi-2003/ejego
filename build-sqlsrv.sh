#!/bin/bash
set -eux

curl -fsSL -o /tmp/packages-microsoft-prod.deb \
  https://packages.microsoft.com/config/debian/13/packages-microsoft-prod.deb
dpkg -i /tmp/packages-microsoft-prod.deb
rm -f /tmp/packages-microsoft-prod.deb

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
