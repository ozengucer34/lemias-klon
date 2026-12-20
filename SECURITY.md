# Uygulama güvenliği

| Alan | Uygulanan kontrol |
| --- | --- |
| Erişim denetimi | Panelin her isteğinde yönetici rolü sunucuda kontrol edilir. Profil işlemleri oturumdaki hesaba bağlanır. Üyelik formu ayrıcalıklı rol veremez. |
| Kimlik doğrulama | Argon2id parola özetleri, girişte oturum kimliği rotasyonu, boşta kalma ve toplam oturum süresi sınırları kullanılır. Yöneticiler için Google Authenticator doğrulaması zorunludur. Kurulum kodu sunucu konsolunda üretilir. TOTP anahtarı şifreli saklanır ve doğrulama kodu ikinci kez kullanılamaz. Parola değişikliği ve oturum iptali önceki oturumları geçersiz kılar. |
| Oturum ve CSRF | Üretim çerezi Secure, HttpOnly ve SameSite=Lax ayarlarıyla oluşturulur. Tüm POST işlemlerinde CSRF belirteci doğrulanır. |
| Girdi ve çıktı | Parametreli SQLite sorguları, tür ve uzunluk kontrolleri, HTML kaçışlama, güvenli bağlantı şemaları ve kısıtlayıcı CSP uygulanır. |
| Dosyalar ve istekler | PHP-FPM’de oturum tabanlı yükleme ilerlemesi kapalıdır. Medya boyutları ve biçimleri doğrulanır. Dosyalar sunucuda WebP’ye kodlanır ve web kökü dışında rastgele adla saklanır. Uygulama, girilen bağlantıları sunucudan istemez. |
| Zorlamaya karşı sınırlar | Giriş IP ve hesap bazında, üyelik IP bazında, parola değişikliği ve yükleme hesap bazında sınırlandırılır. |
| Yönetim ve hatalar | İçerik ve hesap değişiklikleri işlem geçmişine kaydedilir. Beklenmeyen hatalarda ziyaretçiye yalnızca genel bir mesaj ve hata kodu gösterilir. |
| Altyapı ve tedarik | TOTP ve yerel QR oluşturma kütüphaneleri Composer kilit dosyasına sabitlenir. CI, paket güvenlik duyurularını kontrol eder ve checkout eylemini sabit bir commit üzerinden çalıştırır. Apache’de yalnızca `public/` web köküdür. |

Yerel kontroller uygulamanın beklenen güvenlik davranışlarını doğrular. Canlıya almadan önce gerçek Tunnel, HTTPS, Cloudflare Access MFA, origin erişimi, yedekler ve alarm kuralları [kurulum rehberine](deploy/README.md) göre doğrulanmalı. Üretim güvenliği için bağımsız inceleme ve güncelleme takibi gerekir.
