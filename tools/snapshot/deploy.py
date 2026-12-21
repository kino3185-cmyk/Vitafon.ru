"""Выкладывает ../site на тестовый стенд vasil.crazytest.ru/vitafon.ru.

Сайт пакуется в один архив, архив заливается по SFTP и распаковывается на сервере
поверх папки стенда. Так в разы быстрее, чем по файлу, и не зависит от того,
совпал ли размер изменённого файла. Доступы читаются из файла CrazyAssistant вне проекта.
"""
import os, re, socket, subprocess, sys, tarfile, time
from pathlib import Path
import paramiko

ENV = Path(os.environ["LOCALAPPDATA"]) / "CrazyAssistant/creds/card-729.env"
# DEPLOY_SRC: какая папка проекта уходит на стенд (www — каркас на PHP, site — старый снимок)
# DEPLOY_DIR: папка на стенде (vitafon.ru — та, что видит заказчик)
REMOTE = "/home/o/office5c/vasil.crazytest.ru/public_html/" + os.environ.get("DEPLOY_DIR", "vitafon.ru")
SITE = Path(__file__).parent.parent / os.environ.get("DEPLOY_SRC", "www")
ARCH = Path(os.environ.get("TEMP", ".")) / "vitafon-site.tar.gz"

env = dict(l.strip().split("=", 1) for l in ENV.read_text(encoding="utf-8").splitlines() if "=" in l and not l.startswith("#"))


def host_ip():
    try:
        return socket.gethostbyname(env["SFTP_HOST"])
    except OSError:  # местный DNS иногда не отвечает: спрашиваем публичный
        out = subprocess.run(["nslookup", env["SFTP_HOST"], "8.8.8.8"], capture_output=True, text=True, errors="ignore").stdout
        return re.findall(r"(\d+\.\d+\.\d+\.\d+)", out.split(env["SFTP_HOST"], 1)[-1])[0]


def connect():
    c = paramiko.SSHClient()
    c.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    c.connect(host_ip(), int(env.get("SFTP_PORT", 22)), env["SFTP_USER"], env["SFTP_PASSWORD"], timeout=30)
    c.get_transport().set_keepalive(15)
    return c


def run(c, cmd):
    _, o, e = c.exec_command(cmd, timeout=600)
    code = o.channel.recv_exit_status()
    return code, o.read().decode(errors="ignore"), e.read().decode(errors="ignore")


# python deploy.py [список.txt] [--no-pdf|--only-pdf]: залить только файлы из списка (пути от site/)
args = [a for a in sys.argv[1:] if not a.startswith("--")]
files = [SITE / l.strip() for l in Path(args[0]).read_text(encoding="utf-8").splitlines() if l.strip()] if args else sorted(SITE.rglob("*"))
if "--no-pdf" in sys.argv:
    files = [f for f in files if f.suffix.lower() not in (".pdf", ".doc", ".docx")]
if "--only-pdf" in sys.argv:
    files = [f for f in files if f.suffix.lower() in (".pdf", ".doc", ".docx")]
print("packing", len(files), "files", flush=True)
with tarfile.open(ARCH, "w:gz", compresslevel=5) as t:
    for f in files:
        if f.is_file():
            t.add(f, arcname=f.relative_to(SITE).as_posix())
size = ARCH.stat().st_size
print(f"archive {size // 1024 // 1024} MB", flush=True)

remote_arch = f"{REMOTE}.deploy.tar.gz"
for attempt in range(1, 6):
    try:
        c = connect()
        sftp = c.open_sftp()
        sftp.put(str(ARCH), remote_arch, callback=lambda done, total: None)
        if sftp.stat(remote_arch).st_size != size:
            raise IOError("размер архива на сервере не совпал")
        sftp.close()
        break
    except Exception as e:
        print(f"upload attempt {attempt} failed: {e}", flush=True)
        time.sleep(5)
else:
    raise SystemExit("не удалось залить архив")

code, out, err = run(c, f"mkdir -p {REMOTE} && tar -xzf {remote_arch} -C {REMOTE} && rm -f {remote_arch} && find {REMOTE} -type f | wc -l")
print("extract exit", code, "files on stand:", out.strip(), err.strip()[:300])
c.close()
ARCH.unlink()
