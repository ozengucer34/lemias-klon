# yeahmur

Yayıncı ve klip listesi, topluluk duyuruları, avatar seçmeli üyelik ve içerik yönetim paneli. Uygulama PHP 8.3 ve üzeri sürümlerde çalışır. SQLite veritabanı ve medya dosyaları web kökünün dışında tutulur.

## Yerel geliştirme

PHP CLI, PDO SQLite, GD WebP, mbstring, fileinfo, sodium, iconv, ctype ve Argon2id desteği gerekir. Debian ve Ubuntu’da PHP paketleri desteklenen dağıtım sürümüne göre kurulur.

```bash
sudo apt-get update
sudo apt-get install php-cli php-sqlite3 php-gd php-mbstring composer unzip
composer install --no-scripts --no-plugins
php bin/console init
YEAHMUR_ENV=development php -S 127.0.0.1:3000 -t public dev/router.php
```

Ana sayfa `/`, yayıncılar `/yayincilar`, üyelik `/uye-ol`, giriş `/giris` ve panel `/gizlipanel_oyeah` adresindedir. Geliştirme sunucusu yalnızca yerel test içindir.

Yönetici oluşturmak için en az 16 karakterli, benzersiz bir parola belirleyip aşağıdaki komutları Bash’te çalıştırın. `siteyoneticisi` örnek kullanıcı adıdır.

```bash
read -r -s -p 'Yönetici parolası ' yeahmur_admin_password
printf '\n'
printf '%s\n' "$yeahmur_admin_password" | php bin/console admin:create siteyoneticisi
unset yeahmur_admin_password
php bin/console admin:2fa-enroll siteyoneticisi
```

Son komut 30 dakika geçerli bir kurulum kodu gösterir. `/giris` üzerinden parolayla giriş yaptıktan sonra bu kodu girin, Google Authenticator ile QR kodunu tarayın ve uygulamadaki altı haneli kodu doğrulayın. Yönetici girişi her seferinde Google Authenticator kodu gerektirir.

Üyelikte zar varsayılan seçenektir. Zar seçili bırakıldığında etkin avatarlar arasından rastgele atama yapılır.

Yönetici, site metinlerini, Noel temasını, logoyu, ana sayfa görselini ve sosyal profilleri **Site ayarları** bölümünden düzenleyebilir. **İçerikler** bölümü yayıncıları, klipleri, duyuruları, sayfaları ve menü bağlantılarını yönetir. Yeni yayın kapakları önce **Medya kitaplığı** bölümüne yüklenir. **Avatarlar** ekranı kayıt ve profil seçimini, **Üyeler** ekranı hesap durumunu ve oturum iptalini yönetir.

Varsayılan yayıncı yeahmur, varsayılan kanallar `kick.com/yeahm7r` ve `instagram.com/yeahhm8r` adresleridir. Yayıncı kartındaki stüdyo görseli başlangıç kapağıdır ve panelden değiştirilebilir. İlk kurulum, deponun avatar dizinindeki görsellerden hazırlanan 26 avatarı ekler. `init` mevcut panel ayarlarına dokunmadan tekrar çalıştırılabilir.

## Kontroller

```bash
find app views public dev -type f -name '*.php' -print0 | xargs -0 -n 1 php -l
php -l bin/console
python3 tests/smoke.py
```

Test kendi geçici veritabanında ve yerel portunda çalışır. Kurulum, rastgele avatar ataması, oturum iptali, rol ayrımı, CSRF, yönetici 2FA kurulumu ve TOTP kodunun yeniden kullanımının reddi, içerik yayını ve görsel yükleme kontrol edilir.

## Kullanıma alma

Apache2, PHP-FPM ve Cloudflare Tunnel ayarları [kurulum rehberinde](deploy/README.md) yer alır. Uygulama içi kontroller ve yayın öncesi doğrulamalar için [güvenlik notlarına](SECURITY.md) bakın.
