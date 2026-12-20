# yeni.yeahmur1.com kurulumu

Bu rehber tek uygulama çalıştıran Ubuntu VPS içindir. Apache2 yalnızca `127.0.0.1:8180` adresinde dinler ve Cloudflare Tunnel bu adrese bağlanır. PHP-FPM, 1 GB RAM için en fazla üç işçi açar. SQLite ve yüklemeler `/var/lib/yeahmur` altında kalır.

## 1. Origin kurulumu

Vultr web konsoluna erişimi doğrulayın. Kurulum süresince Vultr Firewall’da web portlarını kapalı tutabilirsiniz. SSH gerekiyorsa geçici olarak yalnızca yönetim IP’nizden 22 numaralı porta izin verin.

Dağıtım paketini sunucuda açıp içinden çalıştırın.

```bash
sudo bash deploy/install-ubuntu.sh
```

Kurulum, Ubuntu’nun imzalı depolarından Apache2, PHP-FPM ve çalışma zamanı bağımlılıklarını alır. Yalnızca `public/` web kökü olarak kullanılır. `mod_php`, `mod_status` ve `mod_info` devreden çıkarılır. Apache sürüm numarası ve PHP tanıtım başlıkları gizlenir. PHP-FPM’de `session.upload_progress.enabled`, `session.use_trans_sid` ve `cgi.fix_pathinfo` kapalıdır. Bu ayarların yanında dağıtımın güvenlik güncellemelerini uygulayın.

Origin’i doğrulayın.

```bash
curl --fail --header 'Host: yeni.yeahmur1.com' http://127.0.0.1:8180/hazirlik
sudo ss -ltnp
sudo apache2ctl -M
```

`/hazirlik` yanıtı `ok` olmalı. Çıktıda Apache yalnızca loopback portunda dinlemeli. `php_module`, `status_module` ve `info_module` görünmemeli.

## 2. Yönetici ve Google Authenticator

Vultr konsolundan veya güvenli bir yönetim oturumundan benzersiz bir yönetici parolası belirleyin.

```bash
sudo -v
read -r -s -p 'Yönetici parolası ' yeahmur_admin_password
printf '\n'
printf '%s\n' "$yeahmur_admin_password" | sudo -u yeahmur YEAHMUR_DATA_DIR=/var/lib/yeahmur   php /srv/yeahmur/current/bin/console admin:create siteyoneticisi
unset yeahmur_admin_password
sudo -u yeahmur YEAHMUR_DATA_DIR=/var/lib/yeahmur   php /srv/yeahmur/current/bin/console admin:2fa-enroll siteyoneticisi
```

Son komutun gösterdiği kurulum kodunu kendinize saklayın. HTTPS üzerinden `/giris` sayfasında yönetici parolasını girin. Kurulum koduyla cihaz ekleme ekranını açın, Google Authenticator ile QR kodunu tarayın ve altı haneli kodu doğrulayın. Yönetimin adresi `/gizlipanel_oyeah`. Telefon değişirse konsolda aynı kullanıcı için `admin:2fa-reset` çalıştırın. Bu işlem mevcut yönetici oturumlarını iptal eder ve yeni bir kurulum kodu verir.

## 3. Cloudflare Zero Trust

Aynı Zero Trust hesabında bu VPS için **ayrı bir cloudflared tüneli** açın ve adını `yeahmur-vultr` koyun. Mevcut tünelin tokenı aynı tünelin yeni bir bağlayıcısını başlatır. Tek tüneldeki bağlayıcılar o tünelin yayımlanmış rotalarını paylaşır. Ayrı tünel sayesinde diğer sunuculardaki `localhost:8080`, `localhost:8081` ve alan adları mevcut rotalarında çalışmaya devam eder.

1. Zero Trust’ta **Networks → Connectors → Cloudflare Tunnels** altında bir **Cloudflared** tüneli oluşturun.
2. Yeni tünelde **Published application routes** bölümünde yalnızca `yeni.yeahmur1.com` için bir rota ekleyin. Hizmet türü **HTTP**, hedef `127.0.0.1:8180`, **HTTP Host Header** değeri `yeni.yeahmur1.com` olsun.
3. Yeni tünelin Linux kurulum ekranındaki komuttan yalnızca tünel tokenını kopyalayın. Tokenı sunucuda aşağıdaki gizli girişle kaydedin. Tokenı sohbete, GitHub’a veya komut satırı argümanlarına koymayın.
4. Cloudflare’ın resmi APT deposundan `cloudflared` kurun. Servis dosyası tokenı systemd kimlik bilgisi olarak okur. [Cloudflare paket deposu](https://pkg.cloudflare.com/)

```bash
sudo install -d -m 0755 /usr/share/keyrings
sudo curl --fail --silent --show-error --location   https://pkg.cloudflare.com/cloudflare-main.gpg   --output /usr/share/keyrings/cloudflare-main.gpg
printf '%s\n' 'deb [signed-by=/usr/share/keyrings/cloudflare-main.gpg] https://pkg.cloudflare.com/cloudflared any main'   | sudo tee /etc/apt/sources.list.d/cloudflared.list >/dev/null
sudo apt-get update
sudo apt-get install cloudflared
sudo install -d -m 0700 /etc/cloudflared
sudo -v
read -r -s -p 'Yeni tünelin tokenı ' yeahmur_tunnel_token
printf '\n'
printf '%s\n' "$yeahmur_tunnel_token"   | sudo sh -c 'umask 077; cat > /etc/cloudflared/yeahmur.tunnel.token'
unset yeahmur_tunnel_token
sudo chmod 0600 /etc/cloudflared/yeahmur.tunnel.token
sudo install -m 0644 deploy/cloudflared-yeahmur.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now cloudflared-yeahmur
sudo systemctl status cloudflared-yeahmur --no-pager
```

Cloudflare panelinde bağlayıcının **Healthy** olduğunu ve `https://yeni.yeahmur1.com/` adresinin yanıt verdiğini doğrulayın. Tünel için dışarıya 7844 bağlantısına izin verin. Dışarıdan origin portu açmayın. **Always Use HTTPS** ve oturumlu sayfalar için önbellek atlama kuralları ekleyin. İsterseniz Cloudflare Access’i `/gizlipanel_oyeah` ve `/gizlipanel_oyeah/*` yollarına ek bir katman olarak uygulayın.

## 4. Gelen trafiği kapatma

Vultr web konsolunda yeniden komut çalıştırabildiğinizi ve tünelin HTTPS üzerinden çalıştığını doğrulayın. UFW’de önceden tanımlı gelen trafik izinlerini inceleyin. Varsayılan politika mevcut izinlerin üzerine yazmaz.

```bash
sudo ufw default reject incoming
sudo ufw default allow outgoing
sudo ufw --force enable
sudo ufw status numbered
sudo ufw status verbose
```

Dışarıdan hiç bağlantı istemiyorsanız mevcut `ALLOW IN` kurallarını inceleyip kaldırın. Kurulumda geçici SSH izin kuralı açtıysanız bu adımı web konsolundan tamamlayın. Cloudflare Tunnel giden bağlantı kurduğu için çalışmaya devam eder. Bundan sonra yönetimi Vultr konsolundan veya önceden doğrulanmış özel yönetim bağlantısından yapın.

## Bakım

- Sunucu ve telefon saatini otomatik eşitleyin. Yeni 2FA kodları 30 saniyede bir üretilir.
- SQLite’ı yerel diskte tutun ve `.backup` ile yedekleyin. Yüklemeleri ve `/var/lib/yeahmur/totp.key` dosyasını da ayrı, erişimi kısıtlı yedeklere alın. Bu anahtar yönetici 2FA kayıtlarını geri yüklemek için gereklidir.
- Apache günlüklerinde başarısız girişleri, 429 ve 5xx artışlarını izleyin. PHP, Apache, SQLite ve cloudflared güvenlik güncellemelerini düzenli uygulayın.
