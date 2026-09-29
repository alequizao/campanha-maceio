#!/usr/bin/env bash
# =============================================================================
# Publish Resultados — instalador para Ubuntu 22 + aaPanel + Apache + PHP-FPM 7.4
# Uso: sudo bash scripts/install.sh /www/wwwroot/tse-resultados
# =============================================================================
set -euo pipefail

APP_DIR="${1:-/www/wwwroot/tse-resultados}"
APP_USER="www"

echo "==> Instalando em: $APP_DIR (usuário Apache: $APP_USER)"

# 1) Pacotes do sistema
apt-get update -y
apt-get install -y unzip git curl ca-certificates supervisor redis-server

# 2) Verificações
command -v php >/dev/null   || { echo "PHP não encontrado. Instale PHP 7.4 via aaPanel."; exit 1; }
command -v mysql >/dev/null || { echo "Aviso: cliente mysql ausente. Configure DB via aaPanel."; }

php -v | head -n1

# 3) Composer
if ! command -v composer >/dev/null; then
    echo "==> Instalando Composer…"
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

# 4) .env
cd "$APP_DIR"
[ -f .env ] || cp .env.example .env
php artisan key:generate --force || true

# 5) Permissões
chown -R "$APP_USER:$APP_USER" "$APP_DIR"
find "$APP_DIR/storage"          -type d -exec chmod 775 {} \;
find "$APP_DIR/bootstrap/cache"  -type d -exec chmod 775 {} \; 2>/dev/null || true

# 6) Composer install
sudo -u "$APP_USER" composer install --no-dev --optimize-autoloader --no-interaction

# 7) Migrate
sudo -u "$APP_USER" php artisan migrate --force
sudo -u "$APP_USER" php artisan tse:seed-defaults

# 8) Cache
sudo -u "$APP_USER" php artisan config:cache
sudo -u "$APP_USER" php artisan route:cache
sudo -u "$APP_USER" php artisan view:cache

# 9) Supervisor configs
cp -v supervisor/*.conf /etc/supervisor/conf.d/
supervisorctl reread
supervisorctl update
supervisorctl start tse-worker-totals:* tse-worker-default:* tse-websockets || true

# 10) Crontab
( crontab -u "$APP_USER" -l 2>/dev/null | grep -v 'tse-resultados' ; echo "* * * * * cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1" ) | crontab -u "$APP_USER" -

# 11) Apache vhost (mostra apenas - habilitar manual via aaPanel UI)
echo
echo "==> Próximos passos:"
echo "  1. Crie o site no aaPanel apontando para $APP_DIR/public"
echo "  2. Substitua a config do vhost por: $APP_DIR/apache/resultados.seudominio.com.br.conf"
echo "  3. Habilite SSL pelo painel"
echo "  4. Teste: curl http://localhost/api/health"
echo
echo "==> Tudo pronto."
