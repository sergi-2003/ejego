
#!/bin/bash
set -eux

# Repositorio oficial Microsoft para Debian 13
install -d -m 755 /etc/apt/keyrings

curl -fsSL https://packages.microsoft.com/keys/microsoft.asc \
  | gpg --dearmor --yes -o /etc/apt/keyrings/microsoft.gpg

echo "deb [arch=amd64 signed-by=/etc/apt/keyrings/microsoft.gpg] https://packages.microsoft.com/debian/13/prod trixie main" \
  > /etc/apt/sources.list.d/microsoft-prod.list

apt-get update

ACCEPT_EULA=Y apt-get install -y msodbcsql18

# Instalar PIE
curl -fL \
  https://github.com/php/pie/releases/latest/download/pie.phar \
  -o /usr/local/bin/pie

chmod +x /usr/local/bin/pie

# Instalar los controladores oficiales
pie install microsoft/sqlsrv
pie install microsoft/pdo_sqlsrv

# Comprobar instalación
php --ri sqlsrv
php --ri pdo_sqlsrv
