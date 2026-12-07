"""Test the compiled application using a disposable database and HTTP server."""
import base64
import os
from pathlib import Path
import secrets
import socket
import subprocess
import sys
import tempfile
import time
from urllib.error import URLError
from urllib.request import ProxyHandler, build_opener

ROOT = Path(__file__).resolve().parents[1]
PHP = sys.argv[1] if len(sys.argv) > 1 else "php"
router = ROOT / "vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"


def main():
    with tempfile.TemporaryDirectory(prefix="poetry-smoke-") as tmp:
        directory = Path(tmp)
        database = directory / "demo.sqlite"
        database.touch()
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        base = f"http://127.0.0.1:{port}"
        env = dict(os.environ, APP_ENV="testing", APP_DEBUG="false", APP_URL=base,
                   APP_KEY="base64:" + base64.b64encode(secrets.token_bytes(32)).decode(),
                   APP_CONFIG_CACHE=str(directory / "config.php"), DB_URL="",
                   DB_CONNECTION="sqlite", DB_DATABASE=str(database),
                   CACHE_STORE="array", SESSION_DRIVER="array", SESSION_SECURE_COOKIE="false")
        for command in ["migrate", "garden:seed"]:
            subprocess.run([PHP, "artisan", command, "--no-interaction"], cwd=ROOT, env=env, check=True)
        client = build_opener(ProxyHandler({}))
        with (directory / "http.log").open("w+b") as log:
            server = subprocess.Popen([PHP, "-S", f"127.0.0.1:{port}", str(router)],
                                      cwd=ROOT / "public", env=env, stdout=log, stderr=log)
            try:
                for _ in range(100):
                    if server.poll() is not None:
                        raise RuntimeError("De testserver is gestopt.")
                    try:
                        with client.open(base + "/up", timeout=1):
                            break
                    except URLError:
                        time.sleep(0.1)
                else:
                    raise RuntimeError("De testserver reageert niet.")
                subprocess.run([sys.executable, str(ROOT / "tests/smoke.py"), base], check=True)
            finally:
                server.terminate()
                server.wait(timeout=10)


if __name__ == "__main__":
    main()
