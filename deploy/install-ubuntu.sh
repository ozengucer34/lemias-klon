#!/usr/bin/env bash
set -euo pipefail

if [[ $(id -u) != 0 ]]; then
    printf '%s\n' 'Kurulum root yetkisi gerektirir.' >&2
    exit 1
fi

app_source=$(cd "$(dirname "$0")/.." && pwd)
app_root=/srv/yeahmur
app_data=/var/lib/yeahmur
app_host=yeni.yeahmur1.com

if [[ ! -f "$app_source/composer.lock" || ! -f "$app_source/public/index.php" ]]; then
    printf '%s\n' 'Uygulama paketinin deploy/install-ubuntu.sh dosyasını çalıştırın.' >&2
    exit 1
fi

# This installer owns Apache on a dedicated host.
for site in /etc/apache2/sites-enabled/*.conf; do
    [[ -e "$site" ]] || continue
    case "$(basename "$site")" in
        000-default.conf|default-ssl.conf|yeahmur.conf) ;;
        *) printf 'Apache’de başka bir site etkin (%s).\n' "$(basename "$site")" >&2; exit 1 ;;
    esac
done
if [[ -e "$app_root/current" && ! -L "$app_root/current" ]]; then
    printf '%s\n' 'Mevcut sürüm dizini bir sembolik bağlantı olmalı.' >&2
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends \
    apache2 php-fpm php-cli php-sqlite3 php-gd php-mbstring \
    composer unzip curl ca-certificates ufw

php_series=$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
fpm_pool_dir="/etc/php/$php_series/fpm/pool.d"
if [[ ! -d "$fpm_pool_dir" ]] || ! php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);'; then
    printf '%s\n' 'PHP 8.3 veya üstü ve eşleşen PHP-FPM paketi gerekiyor.' >&2
    exit 1
fi
for pool in "$fpm_pool_dir"/*.conf; do
    [[ -e "$pool" ]] || continue
    case "$(basename "$pool")" in
        www.conf|yeahmur.conf) ;;
        *) printf 'Başka bir PHP-FPM havuzu var (%s).\n' "$(basename "$pool")" >&2; exit 1 ;;
    esac
done

if ! id -u yeahmur >/dev/null 2>&1; then
    useradd --system --user-group --home-dir "$app_data" --no-create-home --shell /usr/sbin/nologin yeahmur
fi
install -d -o yeahmur -g yeahmur -m 0700 "$app_data" "$app_data/upload-tmp" /var/cache/yeahmur-composer
install -d -o root -g root -m 0755 "$app_root" "$app_root/releases"
release=$(mktemp -d "$app_root/releases/release.XXXXXXXX")
chmod 0755 "$release"
cp -R "$app_source"/app "$app_source"/bin "$app_source"/database "$app_source"/public "$app_source"/views \
    "$app_source"/composer.json "$app_source"/composer.lock "$release/"
chown -R yeahmur:yeahmur "$release"
runuser -u yeahmur -- env COMPOSER_HOME=/var/cache/yeahmur-composer \
    composer --working-dir="$release" install --no-dev --no-interaction --no-plugins --no-scripts --prefer-dist --optimize-autoloader
chown -R root:root "$release"
chmod -R u=rwX,go=rX "$release"
runuser -u yeahmur -- env YEAHMUR_DATA_DIR="$app_data" php "$release/bin/console" init
candidate="$app_root/.current-$(basename "$release")"
ln -s "$release" "$candidate"
mv -T "$candidate" "$app_root/current"

# Keep files replaced by the dedicated origin configuration available for recovery.
if [[ ! -f /etc/apache2/ports.conf.before-yeahmur ]]; then
    cp -p /etc/apache2/ports.conf /etc/apache2/ports.conf.before-yeahmur
fi
printf '# The dedicated loopback listener is defined in sites-available/yeahmur.conf.\n' > /etc/apache2/ports.conf
if [[ -f "$fpm_pool_dir/www.conf" ]]; then
    [[ ! -e "$fpm_pool_dir/www.conf.before-yeahmur" ]]
    mv "$fpm_pool_dir/www.conf" "$fpm_pool_dir/www.conf.before-yeahmur"
fi
install -m 0644 "$app_source/deploy/php-fpm.conf" "$fpm_pool_dir/yeahmur.conf"
install -m 0644 "$app_source/deploy/apache2.conf" /etc/apache2/sites-available/yeahmur.conf

for site in 000-default default-ssl; do
    if [[ -L "/etc/apache2/sites-enabled/$site.conf" ]]; then a2dissite "$site"; fi
done
for module in /etc/apache2/mods-enabled/php*.load; do
    if [[ -L "$module" ]]; then a2dismod "$(basename "$module" .load)"; fi
done
for module in status info mpm_prefork mpm_worker; do
    if [[ -L "/etc/apache2/mods-enabled/$module.load" ]]; then a2dismod "$module"; fi
done
a2enmod mpm_event proxy proxy_fcgi headers remoteip reqtimeout
a2ensite yeahmur
"php-fpm$php_series" -t
apache2ctl configtest
systemctl enable --now "php$php_series-fpm" apache2
systemctl reload "php$php_series-fpm"
# The MPM or listener may have changed.
systemctl restart apache2

curl --fail --silent --show-error --header "Host: $app_host" http://127.0.0.1:8180/hazirlik
printf '\n%s\n' 'Origin hazır. Kurulum rehberindeki yönetici, Tunnel ve UFW adımlarını tamamlayın.'
