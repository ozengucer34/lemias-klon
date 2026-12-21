"""Functional and security checks against an isolated local instance."""

import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get("YEAHMUR_TEST_PHP", "php")
PANEL = "/gizlipanel_oyeah"
TOTP = PANEL + "/iki-adimli"


class DoNotRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, new_url):
        return None


class Browser:
    def __init__(self, base):
        self.base = base
        self.cookies = http.cookiejar.CookieJar()
        self.http = urllib.request.build_opener(
            urllib.request.ProxyHandler({}),
            urllib.request.HTTPCookieProcessor(self.cookies),
            DoNotRedirect(),
        )

    def request(self, path, status=200, fields=None, body=None, headers=None, method=None):
        headers = dict(headers or {})
        if fields is not None:
            body = urllib.parse.urlencode(fields).encode()
            headers["Content-Type"] = "application/x-www-form-urlencoded"
        request = urllib.request.Request(self.base + path, data=body, headers=headers, method=method)
        try:
            response = self.http.open(request, timeout=5)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            result = response.read()
            assert response.code == status, f"{request.get_method()} {path}: {response.code}, expected {status}"
            return response.headers, result

    def page(self, path, **options):
        return self.request(path, **options)[1].decode("utf-8")

    def form(self, path, **options):
        page = self.page(path, **options)
        token = re.search(r'name="csrf" value="([a-f0-9]{64})"', page)
        assert token, f"No CSRF token at {path}"
        return token.group(1), page

    def post(self, path, csrf, status=303, **fields):
        return self.request(path, status, fields={"csrf": csrf, **fields})

    def session_id(self):
        return next(cookie.value for cookie in self.cookies if cookie.name == "yeahmur_dev")


def authenticator_code(secret, timestamp):
    return subprocess.check_output(
        [PHP, "-r", 'require "app/bootstrap.php"; echo admin_authenticator()->getCode(trim(fgets(STDIN)), (int) $argv[1]);', str(timestamp)],
        input=secret + "\n", text=True, cwd=ROOT,
    )


def open_port():
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        return sock.getsockname()[1]


def upload(client, token, name, mime_type, data, status=303):
    boundary = "yeahmur-" + secrets.token_hex(12)
    parts = [
        f'--{boundary}\r\nContent-Disposition: form-data; name="csrf"\r\n\r\n{token}\r\n'.encode(),
        f'--{boundary}\r\nContent-Disposition: form-data; name="label"\r\n\r\n{name}\r\n'.encode(),
        (f'--{boundary}\r\nContent-Disposition: form-data; name="image"; filename="cover.webp"\r\n'
         f'Content-Type: {mime_type}\r\n\r\n').encode() + data + b"\r\n",
        f"--{boundary}--\r\n".encode(),
    ]
    client.request(PANEL + "/medya", status, body=b"".join(parts), headers={
        "Content-Type": "multipart/form-data; boundary=" + boundary,
    })


def exercise_telegram(base, database, member_password, admin_password):
    config = database.parent / "telegram.json"
    secret = secrets.token_urlsafe(36)
    config.write_text(json.dumps({"bot": "YeahmurTestBot", "secret": secret}))
    bot = Browser(base)

    def webhook(value, authorized=True):
        headers = {"Content-Type": "application/json"}
        if authorized:
            headers["X-Telegram-Bot-Api-Secret-Token"] = secret
        _, result = bot.request("/telegram/guncelleme", 200 if authorized else 403,
                                body=json.dumps(value).encode(), headers=headers)
        return json.loads(result) if authorized else None

    def approve(client, telegram_id, purpose="login"):
        csrf, _ = client.form("/uye-ol" if purpose == "register" else "/giris")
        _, response = client.post("/telegram/baslat", csrf, 200, purpose=purpose, adult=1)
        challenge = json.loads(response)
        token = urllib.parse.parse_qs(urllib.parse.urlsplit(challenge["url"]).query)["start"][0]
        person = {"id": telegram_id, "is_bot": False, "first_name": "Test Telegram"}
        chat = {"id": telegram_id, "type": "private"}
        update = {"message": {"from": person, "chat": chat, "text": "/start " + token}}
        webhook(update, authorized=False)
        assert poll(client, csrf) == {"status": "waiting"}
        prompt = webhook(update)
        assert prompt["method"] == "sendMessage" and challenge["code"] in prompt["text"]
        callback = {"callback_query": {"id": "test-approval", "from": person,
                    "message": {"chat": chat}, "data": prompt["reply_markup"]["inline_keyboard"][0][0]["callback_data"]}}
        assert webhook(callback)["method"] == "answerCallbackQuery"
        return csrf

    def poll(client, csrf):
        return json.loads(client.post("/telegram/durum", csrf, 200)[1])

    try:
        # Keep the explicit Telegram registration path available.
        registered = Browser(base)
        csrf = approve(registered, 800001, "register")
        previous = registered.session_id()
        assert poll(registered, csrf) == {"status": "approved", "url": "/profil"}
        assert registered.session_id() != previous and "Telegram hesabın bağlı." in registered.page("/profil")

        # A first login offers a choice only in the browser that started the approval.
        guest = Browser(base)
        csrf = approve(guest, 800002)
        assert poll(guest, csrf) == {"status": "choose_account", "url": "/telegram/hesap"}
        stranger = Browser(base)
        other_csrf, _ = stranger.form("/giris")
        assert poll(stranger, other_csrf) == {"status": "expired"}
        assert stranger.post("/telegram/hesap", other_csrf, telegram_action="register", adult=1)[0]["Location"] == "/giris"
        csrf, setup = guest.form("/telegram/hesap")
        assert "Mevcut hesabı bağla" in setup and "Telegram ile yeni hesap aç" in setup
        guest.post("/telegram/hesap", csrf, 422, telegram_action="register")

        # Linking must verify the member's password and preserve administrator 2FA.
        guest.post("/telegram/hesap", csrf, 422, telegram_action="link", username="test_admin", password=admin_password)
        guest.post("/telegram/hesap", csrf, 422, telegram_action="link", username="deneme_uye", password="gecersiz-parola")
        with sqlite3.connect(database) as db:
            assert db.execute("SELECT id FROM users WHERE username = 'deneme_uye'").fetchone()
            assert not db.execute("SELECT 1 FROM telegram_accounts WHERE telegram_id = '800002'").fetchone()
        previous = guest.session_id()
        assert guest.post("/telegram/hesap", csrf, telegram_action="link", username="deneme_uye",
                          password=member_password)[0]["Location"] == "/profil"
        profile = guest.page("/profil")
        assert guest.session_id() != previous and "@deneme_uye" in profile and "Telegram hesabın bağlı." in profile

        returning = Browser(base)
        csrf = approve(returning, 800002)
        assert poll(returning, csrf) == {"status": "approved", "url": "/profil"}
        assert "@deneme_uye" in returning.page("/profil")

        fresh = Browser(base)
        csrf = approve(fresh, 800003)
        assert poll(fresh, csrf) == {"status": "choose_account", "url": "/telegram/hesap"}
        assert fresh.post("/telegram/hesap", csrf, telegram_action="register", adult=1)[0]["Location"] == "/profil"
        assert "Telegram hesabın bağlı." in fresh.page("/profil")
    finally:
        config.unlink()


def exercise(base, database, admin_password, grant):
    visitor = Browser(base)
    headers, home = visitor.request("/")
    assert b"Kick" in home and b"yeahm7r" in home and b"yeahhm8r" in home
    assert b"/assets/portal/yeahmur-banner.webp" in home
    assert b'class="portal-side"' in home and b'class="portal-chat"' in home
    feed = json.loads(visitor.page("/sohbet/mesajlar"))
    assert feed and all(item["type"] == "event" for item in feed)
    assert b"Yeahmur - Kick Yay\xc4\xb1nc\xc4\xb1s\xc4\xb1" in home
    assert "<title>Çekilişler - Yeahmur</title>" in visitor.page("/cekilisler")
    assert "/assets/portal/favicon.png" in visitor.page("/giris")
    assert "Telegram ile devam et" in visitor.page("/giris")
    assert "/assets/portal/kick-yeahmur-profile.webp" in visitor.page("/yayincilar")
    assert "/assets/catalog/clip-" in visitor.page("/yayincilar")
    assert "/sitemap.xml" in visitor.page("/robots.txt")
    assert "<loc>https://yeni.yeahmur1.com/sponsors</loc>" in visitor.page("/sitemap.xml")
    for path in ("/sponsors", "/cekilisler", "/biletler", "/store", "/oyunlar", "/duello", "/bonus-hunt", "/deneme-bonuslari", "/vip", "/sizden-gelenler"):
        page = visitor.page(path)
        assert not any(symbol in page for symbol in "·–—âî")
    assert "no-store" in headers["Cache-Control"]
    assert "frame-ancestors 'none'" in headers["Content-Security-Policy"]
    assert headers["X-Content-Type-Options"] == "nosniff"
    assert "HttpOnly" in headers["Set-Cookie"] and "SameSite=Lax" in headers["Set-Cookie"]
    assert visitor.request(PANEL, status=303)[0]["Location"] == "/giris"
    visitor.request("/admin", status=404)
    visitor.request(TOTP + "/qr", status=404)
    visitor.request("/cikis", status=405)
    visitor.request("/.env", status=404)
    visitor.request("/var/yeahmur.sqlite", status=404)

    token, register = visitor.form("/uye-ol")
    avatar_ids = re.findall(r'name="avatar_id" value="([0-9]+)"', register)
    assert len(avatar_ids) == 26
    assert re.search(r'value="random" aria-label="Rastgele seç" checked', register)
    password = secrets.token_urlsafe(24)
    fields = {
        "username": "deneme_uye",
        "email": "deneme@example.test",
        "password": password,
        "confirm_password": password,
        "adult": 1,
    }
    visitor.request("/uye-ol", 403, fields=fields)
    visitor.request("/uye-ol", 403, fields={"csrf": token, **fields}, headers={"Sec-Fetch-Site": "cross-site"})
    before = visitor.session_id()
    visitor.post("/uye-ol", token, **fields)
    assert before != visitor.session_id()
    visitor.request(PANEL, status=403)
    token, profile = visitor.form("/profil")
    assert "@deneme_uye" in profile
    with sqlite3.connect(database) as db:
        assigned = db.execute("SELECT avatar_id FROM users WHERE username = 'deneme_uye'").fetchone()[0]
        assert str(assigned) in avatar_ids
    visitor.post("/profil", token, operation="profile", display_name="Örnek <Yayıncı>", avatar_id=avatar_ids[1])
    assert "Örnek &lt;Yayıncı&gt;" in visitor.page("/profil")

    other = Browser(base)
    login, _ = other.form("/giris")
    other.post("/giris", login, username="deneme@example.test", password=password)
    change, _ = visitor.form("/profil")
    new_password = secrets.token_urlsafe(25)
    visitor.post("/profil", change, operation="password", current_password=password, password=new_password, confirm_password=new_password)
    assert other.request("/profil", status=303)[0]["Location"] == "/giris"

    member_token, _ = visitor.form("/")
    visitor.request("/sohbet", 403, fields={"message": "Eksik CSRF"})
    visitor.post("/sohbet", member_token, message="Merhaba <topluluk>")
    messages = [row for row in json.loads(Browser(base).page("/sohbet/mesajlar")) if row["type"] == "chat"]
    assert len(messages) == 1 and messages[0]["message"] == "Merhaba <topluluk>"
    assert "Merhaba &lt;topluluk&gt;" in visitor.page("/")

    admin = Browser(base)
    token, _ = admin.form("/giris")
    assert admin.post("/giris", token, username="test_admin", password=admin_password)[0]["Location"] == TOTP
    assert admin.request(PANEL, status=303)[0]["Location"] == "/giris"
    admin.request(TOTP + "/qr", status=404)
    token, _ = admin.form(TOTP)
    admin.post(TOTP, token, status=422, operation="enroll", grant="0" * 48)
    admin.post(TOTP, token, operation="enroll", grant=grant)
    token, setup = admin.form(TOTP)
    totp_secret = re.search(r'id="totp-secret">([A-Z2-7]{32})<', setup).group(1)
    qr_headers, qr = admin.request(TOTP + "/qr")
    assert qr_headers["Content-Type"] == "image/png" and qr_headers["Cache-Control"] == "no-store"
    assert qr.startswith(bytes.fromhex("89504e470d0a1a0a"))
    timestamp = int(time.time())
    code = authenticator_code(totp_secret, timestamp)
    assert admin.post(TOTP, token, code=code)[0]["Location"] == PANEL
    assert "Yönetim Paneli" in admin.page(PANEL)
    with sqlite3.connect(database) as db:
        sealed, enrollment = db.execute(
            "SELECT totp_secret, totp_enroll_hash FROM users WHERE username = 'test_admin'"
        ).fetchone()
        assert sealed and totp_secret not in sealed and enrollment is None

    second_admin = Browser(base)
    token, _ = second_admin.form("/giris")
    second_admin.post("/giris", token, username="test_admin", password=admin_password)
    second_admin.request(PANEL, status=303)
    token, challenge = second_admin.form(TOTP)
    assert totp_secret not in challenge
    second_admin.post(TOTP, token, status=422, code=code)
    next_code = authenticator_code(totp_secret, timestamp + 30)
    assert second_admin.post(TOTP, token, code=next_code)[0]["Location"] == PANEL

    token, _ = admin.form(PANEL + "/medya")
    cover = (ROOT / "public/assets/yayin-studyo.webp").read_bytes()
    upload(admin, token, "Deneme Kapak", "image/webp", cover)
    upload(admin, token, "Geçersiz Dosya", "image/webp", b"ordinary text", 422)
    with sqlite3.connect(database) as db:
        media_id, image_path = db.execute("SELECT id, path FROM media WHERE label = 'Deneme Kapak'").fetchone()
        member_id, password_hash = db.execute("SELECT id, password_hash FROM users WHERE username = 'deneme_uye'").fetchone()
    assert password_hash.startswith("$argon2id$")
    cover_headers, image = visitor.request(image_path)
    assert cover_headers["Content-Type"] == "image/webp"
    assert image[:4] == b"RIFF" and image[8:12] == b"WEBP"
    assert "immutable" in cover_headers["Cache-Control"]

    token, _ = admin.form(PANEL + "/icerik?tip=streamer")
    playlist = {"slug": "yeni-yayinci", "title": "Yeni Yayıncı", "url": "https://kick.com/yeni", "sort_order": 5, "visible": 1, "media_id": media_id}
    admin.post(PANEL + "/icerik?tip=streamer", token, status=422, **(playlist | {"url": "ftp://example.com/channel"}))
    admin.post(PANEL + "/icerik?tip=streamer", token, **playlist)
    listing = visitor.page("/yayincilar")
    assert "Yeni Yayıncı" in listing and image_path in listing
    assert "Yeni Yayıncı" in visitor.page("/ara?" + urllib.parse.urlencode({"q": "Yeni Yayıncı"}))
    with sqlite3.connect(database) as db:
        item_id = db.execute("SELECT id FROM content WHERE slug = 'yeni-yayinci'").fetchone()[0]
        settings = dict(db.execute("SELECT name, value FROM settings WHERE name != 'dummy_hash'"))
    admin.post(f"{PANEL}/icerik?tip=streamer&id={item_id}", token, **(playlist | {"visible": 0}))
    assert "Yeni Yayıncı" not in visitor.page("/yayincilar")

    admin.post(PANEL + "/sohbet", token, id=messages[0]["id"], visible=0)
    assert all(row["type"] == "event" for row in json.loads(visitor.page("/sohbet/mesajlar")))

    admin.post(PANEL + "/kodlar", token, label="Deneme Kodu", code="DENEME-40", points=40, max_uses=2, active=1)
    visitor.post("/kod-kullan", member_token, code="deneme-40")
    visitor.post("/kod-kullan", member_token, status=409, code="DENEME-40")
    assert "40 puan" in visitor.page("/profil")

    admin.post(PANEL + "/icerik?tip=raffle", token, slug="deneme-cekilisi", title="Deneme Çekilişi", sort_order=1, visible=1)
    with sqlite3.connect(database) as db:
        event_id = db.execute("SELECT id FROM content WHERE slug = 'deneme-cekilisi'").fetchone()[0]
        assert db.execute("SELECT points FROM users WHERE id = ?", (member_id,)).fetchone() == (40,)
    visitor.post("/etkinlige-katil", member_token, id=event_id)
    visitor.post("/etkinlige-katil", member_token, id=event_id)
    raffle = visitor.page("/cekilisler")
    assert "Deneme Çekilişi" in raffle and "Katılımcı <b>1</b>" in raffle and "Katıldın" in raffle

    admin.post(f"{PANEL}/icerik?tip=raffle&id={event_id}", token, operation="delete")
    visitor.request("/etkinlik/raffle/deneme-cekilisi", status=404)
    assert "Deneme Çekilişi" not in visitor.page("/cekilisler")
    assert "Deneme Çekilişi" not in admin.page(PANEL + "/icerik?tip=raffle")

    admin.post(PANEL + "/icerik?tip=store", token, slug="deneme-odulu", title="Deneme Ödülü", sort_order=1, visible=1,
               detail_state="open", detail_price=25, detail_stock=2, detail_capacity=2)
    admin.post(PANEL + "/icerik?tip=ticket", token, slug="deneme-bileti", title="Deneme Bileti", sort_order=1, visible=1,
               detail_state="open", detail_ticket_price=100, detail_capacity=3)
    with sqlite3.connect(database) as db:
        product = db.execute("SELECT id FROM content WHERE slug = 'deneme-odulu'").fetchone()[0]
        ticket = db.execute("SELECT id FROM content WHERE slug = 'deneme-bileti'").fetchone()[0]
    visitor.post("/store/talep", member_token, id=product)
    visitor.post("/store/talep", member_token, status=409, id=product)
    assert "15 puan" in visitor.page("/profil")
    visitor.post("/biletler/talep", member_token, id=ticket, amount=200, sponsor_account="testaccount")
    with sqlite3.connect(database) as db:
        order = db.execute("SELECT id FROM store_orders WHERE content_id = ?", (product,)).fetchone()[0]
        claim = db.execute("SELECT id FROM ticket_claims WHERE content_id = ?", (ticket,)).fetchone()[0]
    admin.post(PANEL + "/odul-talepleri", token, id=order, decision="rejected")
    admin.post(PANEL + "/odul-talepleri", token, status=409, id=order, decision="rejected")
    admin.post(PANEL + "/bilet-talepleri", token, id=claim, decision="approved")
    profile = visitor.page("/profil")
    assert "40 puan" in profile and "2 bilet - Onaylandı, 1-2" in profile
    visitor.post("/cark/cevir", member_token)
    visitor.post("/cark/cevir", member_token, status=409)
    with sqlite3.connect(database) as db:
        mines = db.execute("SELECT id FROM content WHERE kind = 'game' AND slug = 'mayin'").fetchone()[0]
    visitor.post("/oyun/tur", member_token, id=mines, action="start", bet=10)
    visitor.post("/oyun/tur", member_token, status=409, id=mines, action="start", bet=10)
    board = visitor.page("/oyun/mayin")
    assert board.count('aria-label="25 numaralı kare"') == 1 and "9.990" in board
    step = re.search(r'name="step" type="hidden" value="([0-9]+)"', board).group(1)
    visitor.post("/oyun/tur", member_token, id=mines, step=step, action="reveal", cell=7)
    visitor.post("/oyun/tur", member_token, status=409, id=mines, step=step, action="reveal", cell=8)
    exercise_telegram(base, database, new_password, admin_password)

    admin.post(PANEL + "/ayarlar", token, **(settings | {"hero_title": "Yeni başlık", "registration_open": 0}))
    assert "Yeni başlık" in visitor.page("/")
    Browser(base).request("/uye-ol", status=403)

    admin.post(PANEL + "/uyeler", token, operation="disable", id=member_id)
    visitor.request("/profil", status=303)
    audit = admin.page(PANEL + "/islemler")
    assert "Üye hesabı kapatıldı" in audit and "Görsel yüklendi" in audit

    throttled = Browser(base)
    token, _ = throttled.form("/giris")
    for _ in range(8):
        throttled.post("/giris", token, 422, username="olmayan_uye", password="gecersiz-parola")
    response_headers, _ = throttled.post("/giris", token, 429, username="olmayan_uye", password="gecersiz-parola")
    assert int(response_headers["Retry-After"]) > 0


def main():
    scratch = ROOT / "var"
    scratch.mkdir(mode=0o700, exist_ok=True)
    with tempfile.TemporaryDirectory(prefix="smoke-", dir=scratch) as run:
        storage = Path(run) / "data"
        env = os.environ | {"YEAHMUR_ENV": "development", "YEAHMUR_DATA_DIR": str(storage)}
        subprocess.run([PHP, "bin/console", "init"], env=env, cwd=ROOT, check=True, stdout=subprocess.DEVNULL)
        password = secrets.token_urlsafe(24)
        subprocess.run(
            [PHP, "bin/console", "admin:create", "test_admin"],
            input=password + "\n", text=True, env=env, cwd=ROOT, check=True, stdout=subprocess.DEVNULL,
        )
        grant = subprocess.check_output(
            [PHP, "bin/console", "admin:2fa-enroll", "test_admin"],
            env=env, cwd=ROOT, text=True,
        ).strip()
        port = open_port()
        base = f"http://127.0.0.1:{port}"
        with open(Path(run) / "server.log", "w+", encoding="utf-8") as log:
            server = subprocess.Popen(
                [PHP, "-S", f"127.0.0.1:{port}", "-t", "public", "dev/router.php"],
                env=env, cwd=ROOT, stdout=log, stderr=log,
            )
            try:
                for _ in range(60):
                    assert server.poll() is None, "PHP development server exited"
                    try:
                        assert Browser(base).request("/hazirlik")[1] == b"ok\n"
                        break
                    except urllib.error.URLError:
                        time.sleep(0.05)
                else:
                    raise RuntimeError("The readiness endpoint never responded")
                exercise(base, storage / "yeahmur.sqlite", password, grant)
                subprocess.run([PHP, "bin/console", "init"], env=env, cwd=ROOT, check=True, stdout=subprocess.DEVNULL)
                assert "Yeni başlık" in Browser(base).page("/")
            except Exception:
                log.seek(0)
                print(log.read())
                raise
            finally:
                server.terminate()
                server.wait(timeout=5)
    print("PASS: page catalog, SEO, activity feed, content deletion, ticket and reward requests, daily wheel, Telegram authorization, admin 2FA, and prior security checks")


if __name__ == "__main__":
    main()
