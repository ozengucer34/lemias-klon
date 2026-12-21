# yeahmur

Yayıncı ve klip listesi, topluluk sohbeti ve duyuruları, etkinlik katılımı, yayın kodları, avatar seçmeli üyelik ve içerik yönetim paneli. Uygulama PHP 8.3 ve üzeri sürümlerde çalışır. SQLite veritabanı ve yüklenen medya dosyaları web kökünün dışında tutulur.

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

Yönetici site metinlerini, Noel temasını, logoyu, ana afişi, sohbet durumunu ve sosyal profilleri **Site ayarları** bölümünden düzenleyebilir. **İçerikler** bölümünde menü, ek afişler, sponsorlar, etkinlikler, yayıncılar, klipler ve duyurular düzenlenir. Yeni görseller önce **Medya kitaplığı** bölümüne yüklenir. **Yayın kodları** ekranında kullanım sınırı ve puan değeri belirlenir. **Sohbet** ekranından mesajların görünürlüğü yönetilir. **Avatarlar** ekranı kayıt ve profil seçimini, **Üyeler** ekranı hesap durumunu ve oturum iptalini yönetir.

Çekiliş, bilet ve düello kayıtlarının durumunu, sonuç metnini ve sohbet akışında görünmesini **İçerikler** bölümünden düzenle. İçeriği silmek siteyi ve içerik listesini günceller. Hesap ve işlem geçmişi korunur. Üyeler **Bilet talepleri** ve **Ödül talepleri** üzerinden yapılan işlemleri profillerinden takip eder. Ödül talebi reddedilirse puan ve stok iade edilir. Oyun puanı aylık yenilenir ve topluluk puanından ayrı tutulur.

Başlangıç içerikleri referans sitenin herkese açık kayıtlarından gelir. Tarihi çekilişler ve bilet kayıtları arşiv olarak işaretlenir. Store ürünleri panelden satışa açılır. Yayıncı kartının kapağı ve 12 başlangıç klibi Yeahmur'un açık Kick kanalından alınmıştır. Her klibin görseli, adı, tarihi ve bağlantısı panelden düzenlenebilir.

Varsayılan yayıncı yeahmur, varsayılan kanallar `kick.com/yeahm7r` ve `instagram.com/yeahhm8r` adresleridir. Yayıncı kartı Kick kanalından alınmış bir yayın kapağıyla başlar. Yönetici bu kapağı panelden değiştirebilir. İlk kurulum, deponun avatar dizinindeki görsellerden hazırlanan 26 avatarı ekler. `init` mevcut veri ve ayarları koruyarak şema güncellemelerini uygular.

## Kontroller

```bash
find app views public dev -type f -name '*.php' -print0 | xargs -0 -n 1 php -l
php -l bin/console
python3 tests/smoke.py
```

Test kendi geçici veritabanında ve yerel portunda çalışır. Avatar ataması, oturum iptali, CSRF, yönetici 2FA kurulumu ve tekrar kullanım kontrolü, görsel yükleme, arama, sohbet moderasyonu, tek seferlik yayın kodu kullanımı ve etkinlik katılımı doğrulanır.

## Kullanıma alma

Apache2, PHP-FPM ve Cloudflare Tunnel ayarları [kurulum rehberinde](deploy/README.md) yer alır. Uygulama içi kontroller ve yayın öncesi doğrulamalar için [güvenlik notlarına](SECURITY.md) bakın.

## Telegram girişi

Yeahmur için BotFather'da bir bot oluştur. Yayın sunucusunda root oturumunda `python3 /srv/yeahmur/current/bin/telegram-auth.py` komutunu çalıştır ve tokeni gizli istemde gir. Komut botu doğrular ve HTTPS webhook'unu kaydeder. Bot tokeni uygulama verisine yazılmaz. Yönetici girişi Google Authenticator kullanmaya devam eder.

İlk Telegram girişinde bot onayından sonra mevcut üye hesabını şifrenle bağlayabilir veya üyelik açıksa yeni hesap oluşturabilirsin. Sonraki Telegram girişleri bağlı hesabı açar.
