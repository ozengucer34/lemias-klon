"""Connect a Yeahmur bot to the production login webhook."""

import argparse
import getpass
import grp
import json
import os
from pathlib import Path
import re
import secrets
import tempfile
import urllib.error
import urllib.request


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--host", default="yeni.yeahmur1.com")
    parser.add_argument("--data-dir", type=Path, default=Path("/var/lib/yeahmur"))
    args = parser.parse_args()
    if os.geteuid() != 0:
        raise SystemExit("Bu komut sunucuda root olarak çalıştırılır.")
    if not re.fullmatch(r"[a-z0-9.-]+\.[a-z]{2,63}", args.host):
        raise SystemExit("Alan adı geçersiz.")
    if not (args.data_dir / "yeahmur.sqlite").is_file():
        raise SystemExit("Uygulama veri dizini bulunamadı.")
    token = getpass.getpass("BotFather tokeni: ").strip()
    if not re.fullmatch(r"[0-9]{4,16}:[A-Za-z0-9_-]{20,100}", token):
        raise SystemExit("Token biçimi geçersiz.")
    opener = urllib.request.build_opener(NoRedirect())

    def call(method, **params):
        request = urllib.request.Request(
            f"https://api.telegram.org/bot{token}/{method}",
            data=json.dumps(params).encode(),
            headers={"Content-Type": "application/json"},
        )
        try:
            with opener.open(request, timeout=15) as result:
                data = json.loads(result.read(65536))
        except (urllib.error.URLError, ValueError):
            raise SystemExit(f"Telegram {method} isteği başarısız.") from None
        if data.get("ok") is not True:
            raise SystemExit(f"Telegram {method} isteği reddedildi.")
        return data["result"]

    bot = call("getMe").get("username", "")
    if not re.fullmatch(r"[A-Za-z][A-Za-z0-9_]{3,30}bot", bot, re.I):
        raise SystemExit("Telegram bot adı doğrulanamadı.")
    hook = f"https://{args.host}/telegram/guncelleme"
    previous = call("getWebhookInfo").get("url")
    if previous and previous != hook:
        raise SystemExit("Botun başka bir serviste webhook'u var. Yeahmur için ayrı bir bot kullan.")

    dest = args.data_dir / "telegram.json"
    old = json.loads(dest.read_text()) if dest.is_file() and not dest.is_symlink() else {}
    secret = old.get("secret") if old.get("bot") == bot else None
    if not isinstance(secret, str) or not re.fullmatch(r"[A-Za-z0-9_-]{32,128}", secret):
        secret = secrets.token_urlsafe(48)
    fd, temp = tempfile.mkstemp(prefix=".telegram-", dir=args.data_dir)
    try:
        with os.fdopen(fd, "w") as config:
            os.fchown(config.fileno(), 0, grp.getgrnam("yeahmur").gr_gid)
            os.fchmod(config.fileno(), 0o640)
            json.dump({"bot": bot, "secret": secret}, config)
            config.flush()
            os.fsync(config.fileno())
        call("setWebhook", url=hook, allowed_updates=["message", "callback_query"], secret_token=secret)
        os.replace(temp, dest)
    finally:
        Path(temp).unlink(missing_ok=True)
    print(f"@{bot} hazır. Yeahmur giriş sayfasında Telegram ile devam et.")


if __name__ == "__main__":
    main()
