# yeahmur

Yayıncı ve klip listesi, topluluk duyuruları, avatar seçmeli üyelik ve içerik yönetim paneli. Uygulama PHP 8.3 ve üzeri sürümlerde çalışır. SQLite veritabanı ve medya dosyaları web kökünün dışında tutulur.

## Yerel geliştirme

PHP CLI, PDO SQLite, GD WebP, mbstring, fileinfo ve Argon2id desteği gerekir. Debian ve Ubuntu’da PHP paketleri desteklenen dağıtım sürümüne göre kurulur.

```bash
sudo apt-get update
sudo apt-get install php-cli php-sqlite3 php-gd php-mbstring
php bin/console init
YEAHMUR_ENV=development php -S 127.0.0.1:3000 -t public dev/router.php
```

Ana sayfa `/`, yayıncılar `/yayincilar`, üyelik `/uye-ol`, giriş `/giris` ve panel `/admin` adresindedir. Geliştirme sunucusu yalnızca yerel test içindir.

Yönetici oluşturmak için en az 16 karakterli, benzersiz bir parola belirleyip aşağıdaki komutları Bash’te çalıştırın. `siteyoneticisi` örnek kullanıcı adıdır.

```bash
read -r -s -p 'Yönetici parolası ' yeahmur_admin_password
printf '\n'
printf '%s\n' "$yeahmur_admin_password" | php bin/console admin:create siteyoneticisi
unset yeahmur_admin_password
```

Yönetici, site metinlerini, Noel temasını, logoyu, ana sayfa görselini ve sosyal profilleri **Site ayarları** bölümünden düzenleyebilir. **İçerikler** bölümü yayıncıları, klipleri, duyuruları, sayfaları ve menü bağlantılarını yönetir. Yeni yayın kapakları önce **Medya kitaplığı** bölümüne yüklenir. **Avatarlar** ekranı kayıt ve profil seçimini, **Üyeler** ekranı hesap durumunu ve oturum iptalini yönetir.

Varsayılan yayıncı yeahmur, varsayılan kanallar `kick.com/yeahm7r` ve `instagram.com/yeahhm8r` adresleridir. Yayıncı kartındaki stüdyo görseli başlangıç kapağıdır ve panelden değiştirilebilir. İlk kurulum, deponun avatar dizinindeki görsellerden hazırlanan 26 avatarı ekler. `init` mevcut panel ayarlarına dokunmadan tekrar çalıştırılabilir.

## Kontroller

```bash
find app views public dev -type f -name '*.php' -print0 | xargs -0 -n 1 php -l
php -l bin/console
python3 tests/smoke.py
```

Test kendi geçici veritabanında ve yerel portunda çalışır. Kurulum, kayıt, giriş, oturum iptali, rol ayrımı, CSRF, profil, panelden içerik yayını, görsel yükleme, deneme sınırı ve tekrar kurulum kontrol edilir.

## Kullanıma alma

Apache2, PHP-FPM ve Cloudflare Tunnel ayarları [kurulum rehberinde](deploy/README.md) yer alır. Uygulama içi kontroller ve yayın öncesi doğrulamalar için [güvenlik notlarına](SECURITY.md) bakın.
