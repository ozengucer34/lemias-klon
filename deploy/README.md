# Apache2, PHP-FPM ve Cloudflare Tunnel

Örnekler tek sunucuda SQLite kullanan bir kurulum içindir. `yeahmur.example` değerini gerçek alan adıyla aynı şekilde Apache, PHP-FPM ve Tunnel ayarlarında değiştirin. Örnek origin portu `8180` yalnızca loopback arayüzünde dinler.

## Origin sunucusu

1. Desteklenen Debian veya Ubuntu sürümünde Apache2, PHP-FPM, PHP CLI, SQLite, GD ve mbstring paketlerini kurun.

   ```bash
   sudo apt-get update
   sudo apt-get install apache2 php-fpm php-cli php-sqlite3 php-gd php-mbstring sqlite3
   sudo a2enmod proxy proxy_fcgi headers remoteip reqtimeout
   ```

2. Uygulamayı `/srv/yeahmur/current` altında bir sürüm dizinine alın. Apache ve FPM kullanıcılarına kodu okuma izni verin. Kod dizinini bu servis kullanıcıları için yazılabilir yapmayın. Apache `DocumentRoot` değeri `/srv/yeahmur/current/public` olmalı.

3. PHP işlemleri için giriş kabuğu olmayan ayrı bir servis hesabı açın ve ona yalnızca veri dizinini yazma izni verin.

   ```bash
   sudo useradd --system --user-group --home-dir /var/lib/yeahmur --no-create-home --shell /usr/sbin/nologin yeahmur
   sudo install -d -o yeahmur -g yeahmur -m 0700 /var/lib/yeahmur /var/lib/yeahmur/upload-tmp
   sudo -u yeahmur YEAHMUR_DATA_DIR=/var/lib/yeahmur php /srv/yeahmur/current/bin/console init
   ```

4. Yönetici hesabını SSH oturumunda oluşturun. Benzersiz parolayı parola yöneticisinde saklayın.

   ```bash
   sudo -v
   read -r -s -p 'Yönetici parolası ' yeahmur_admin_password
   printf '\n'
   printf '%s\n' "$yeahmur_admin_password" | sudo -u yeahmur YEAHMUR_DATA_DIR=/var/lib/yeahmur php /srv/yeahmur/current/bin/console admin:create siteyoneticisi
   unset yeahmur_admin_password
   ```

5. [PHP-FPM havuzunu](php-fpm.conf) kurulu PHP sürümünün `/etc/php/<sürüm>/fpm/pool.d/yeahmur.conf` yoluna kopyalayın. [Apache site dosyasını](apache2.conf) `/etc/apache2/sites-available/yeahmur.conf` olarak kopyalayın ve etkinleştirin. Aynı loopback portu zaten tanımlıysa Apache’de tek bir `Listen` satırı bırakın.

   ```bash
   sudo a2ensite yeahmur
   sudo apache2ctl configtest
   ```

   Örneğin PHP 8.4 için `sudo php-fpm8.4 -t` ile havuzu kontrol edin. Ardından ilgili `php8.4-fpm` hizmetini yeniden yükleyip Apache’yi yeniden yükleyin. Sürüm numarasını sunucunuzdaki pakete göre seçin.

6. Origin’in yalnızca loopback’te dinlediğini ve doğru Host başlığına yanıt verdiğini doğrulayın.

   ```bash
   curl --fail --header 'Host: yeahmur.example' http://127.0.0.1:8180/hazirlik
   ```

## Cloudflare

- Tunnel’da gerçek uygulama alan adını `http://127.0.0.1:8180` servisine bağlayın. **HTTP Host Header** değeri uygulamanın gerçek alan adıyla aynı olsun. Yerel yönetilen Tunnel için [örnek yapılandırma](cloudflared.yml) kullanılabilir. Kayıt veya kimlik bilgisi dosyasını Git’e koymayın.
- Origin portunu dışarıya açmayın. Apache yalnızca loopback’ten gelen Tunnel bağlantısı için `CF-Connecting-IP` başlığını işler. Uygulama istemci IP’sini Apache’nin `REMOTE_ADDR` değerinden alır.
- Cloudflare’da **Always Use HTTPS** özelliğini açın. Tarayıcı Cloudflare’a HTTPS ile bağlanır. `cloudflared` ile Apache arasındaki HTTP bağlantısı aynı makinenin loopback arayüzündedir.
- Cloudflare Access’te `/admin` ve `/admin/*` yollarını yönetici kimlikleriyle sınırlandırın. Kimlik sağlayıcıda MFA uygulayın. Uygulamanın kendi yönetici girişi de etkin kalır. `/giris` ve `/uye-ol` topluluk üyelerine açık kalabilir.
- Planınız destekliyorsa WAF yönetilen kurallarını ve `POST /giris`, `POST /uye-ol` için makul hız sınırlarını etkinleştirin. İlk aşamada meşru girişleri engellemediğini doğrulayın.
- HTML sayfaları için Cache Everything kullanmayın. Özellikle üyelik, profil ve yönetim yollarının önbelleğe alınmadığını kontrol edin. Görsel dosyaları bağımsız önbelleğe alınabilir.

## Yayın öncesi ve bakım

- Gerçek alan adında HTTP yönlendirmesini, HTTPS sertifikasını, Secure oturum çerezini, Cloudflare Access MFA kuralını, bir kayıt ve bir panel işlemini kontrol edin.
- Genellikle veri boyutu küçükken SQLite uygundur. Veritabanını yerel diskte tutun ve birden fazla origin arasında aynı dosyayı paylaşmayın.
- Özel bir yedek dizinine SQLite `.backup` komutuyla tutarlı bir kopya alın ve `/var/lib/yeahmur/uploads` dosyalarını koruyun. Veritabanı ve medya için düzenli geri yükleme testi yapın. Oturum dosyalarını geri yüklemeye dahil etmeyin.
- Apache günlüklerini döndürün ve başarısız giriş, 429 ve 5xx artışları için izleme kurun. PHP, Apache, SQLite ve cloudflared güvenlik güncellemelerini uygulayın.
- Uygulama hizmeti hesabında `bin/console account:password <kullanıcı>` komutuna yeni parolayı yönetici oluşturmadaki gibi standart girişten vererek parola sıfırlayabilirsiniz. Mevcut oturumlar iptal edilir.
- Gizlilik sayfasını işletim politikanıza göre panelden güncelleyin.
