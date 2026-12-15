#!/bin/sh
# Konteyner açılışı: MariaDB'yi başlat -> veritabanını kur + örnek veri -> Apache'yi başlat
set -e
APP=/var/www/html
PORT="${PORT:-10000}"

# 1) Apache'yi Render'ın verdiği porta bağla
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# 2) MariaDB (sadece konteyner içinden erişilebilir: 127.0.0.1)
mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
if [ ! -d /var/lib/mysql/mysql ]; then
  mariadb-install-db --user=mysql --datadir=/var/lib/mysql > /dev/null
fi
mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --skip-name-resolve \
         --innodb-buffer-pool-size=32M --performance-schema=OFF --character-set-server=utf8mb4 \
         --collation-server=utf8mb4_turkish_ci &
i=0
until mariadb-admin ping --silent 2>/dev/null; do
  i=$((i + 1)); [ "$i" -gt 60 ] && echo "MariaDB başlatılamadı" && exit 1; sleep 1
done
echo "MariaDB hazır"

# 3) Uygulama kullanıcısı ve rastgele şifre
DB_PASS=$(head -c 18 /dev/urandom | od -An -tx1 | tr -d ' \n')
mariadb -uroot <<SQL
CREATE DATABASE IF NOT EXISTS kampus_takas CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
CREATE USER IF NOT EXISTS 'kampus'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS 'kampus'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'kampus'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'kampus'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON kampus_takas.* TO 'kampus'@'127.0.0.1';
GRANT ALL PRIVILEGES ON kampus_takas.* TO 'kampus'@'localhost';
FLUSH PRIVILEGES;
SQL
sed "s/__DB_PASS__/${DB_PASS}/" "$APP/docker/config.docker.php" > "$APP/backend/config/config.php"
chown www-data:www-data "$APP/backend/config/config.php" && chmod 640 "$APP/backend/config/config.php"

# 4) Tablolar + örnek (sentetik) veri
php "$APP/backend/database/migrate.php" --fresh --seed

# 5) Harici API anahtarları (Hafta 9): Render paneli → Environment bölümüne yazılır.
#    Apache altında çalışan PHP her ortamda bu değişkenleri göremeyebileceği için tarayıcıya kapalı
#    backend/.env dosyasına aktarılır. Anahtarlar GitHub'da veya imajın içinde DEĞİL, sadece çalışan konteynerde.
ENV_FILE="$APP/backend/.env"
# Hafta 14: canlı ortam işareti → debug her durumda kapalı (Config::load)
echo "APP_ENV=production" > "$ENV_FILE"
for KEY in CLOUDINARY_URL BREVO_API_KEY MAIL_FROM MAIL_FROM_NAME SITE_URL GEMINI_API_KEY AI_MODEL; do
  VAL=$(printenv "$KEY" || true)
  [ -n "$VAL" ] && printf '%s=%s\n' "$KEY" "$VAL" >> "$ENV_FILE"
done
# Hafta 15: canlıda hangi commit çalışıyor (/api/health → "commit"). Render bu değişkeni kendisi verir.
[ -n "${RENDER_GIT_COMMIT:-}" ] && echo "GIT_COMMIT=${RENDER_GIT_COMMIT}" >> "$ENV_FILE"
# SITE_URL verilmediyse Render'ın kendi adresi kullanılır (e-postadaki bağlantılar için)
if ! grep -q '^SITE_URL=' "$ENV_FILE" && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
  echo "SITE_URL=${RENDER_EXTERNAL_URL}" >> "$ENV_FILE"
fi
chown www-data:www-data "$ENV_FILE" && chmod 640 "$ENV_FILE"
echo "Harici servisler: $(grep -q '^CLOUDINARY_URL=' "$ENV_FILE" && echo 'Cloudinary açık' || echo 'Cloudinary kapalı (fotoğraflar diske)'), $(grep -q '^BREVO_API_KEY=' "$ENV_FILE" && echo 'e-posta açık' || echo 'e-posta kapalı'), $(grep -q '^GEMINI_API_KEY=' "$ENV_FILE" && echo 'yapay zekâ açık' || echo 'yapay zekâ kapalı (kural tabanlı öneri)')"

# 6) Hafta 14: dağıtım öncesi kontrol (PHP eklentileri, ayarlar, migration, gizli anahtar taraması).
#    Sonuç Render → Logs'ta görünür; uyarı/hata olsa bile site açılır (kontrol sadece bilgi verir).
php "$APP/backend/scripts/kontrol.php" --uretim || echo "Dağıtım kontrolünde uyarı/hata var (yukarıya bakın)"

# 7) Web sunucusu (ön planda çalışır)
mkdir -p "$APP/backend/public/uploads/listings" && chown -R www-data:www-data "$APP/backend/public/uploads"
echo "Kampüs Takas v$(cat "$APP/VERSION" 2>/dev/null || echo ?) yayında: port ${PORT}"
exec apache2-foreground
