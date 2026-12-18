"""Выкладывает ../site на тестовый стенд vasil.crazytest.ru/vitafon.ru по SFTP.

Доступы читаются из файла CrazyAssistant вне проекта, в коде их нет.
Заливает только новые и изменившиеся по размеру файлы. Папку .claude не трогает (её в site и нет).
"""
import os, stat, sys
from pathlib import Path
import paramiko

ENV = Path(os.environ["LOCALAPPDATA"]) / "CrazyAssistant/creds/card-729.env"
REMOTE = "/home/o/office5c/vasil.crazytest.ru/public_html/vitafon.ru"
SITE = Path(__file__).parent.parent / "site"

env = dict(l.strip().split("=", 1) for l in ENV.read_text(encoding="utf-8").splitlines() if "=" in l and not l.startswith("#"))
import socket
try:
    host = socket.gethostbyname(env["SFTP_HOST"])
except OSError:
    # местный DNS иногда не отвечает: спрашиваем публичный
    import subprocess, re as _re
    out = subprocess.run(["nslookup", env["SFTP_HOST"], "8.8.8.8"], capture_output=True, text=True, errors="ignore").stdout
    host = _re.findall(r"(\d+\.\d+\.\d+\.\d+)", out.split(env["SFTP_HOST"], 1)[-1])[0]
t = paramiko.Transport((host, int(env.get("SFTP_PORT", 22))))
t.connect(username=env["SFTP_USER"], password=env["SFTP_PASSWORD"])
sftp = paramiko.SFTPClient.from_transport(t)

remote = {}
def walk(d):
    for a in sftp.listdir_attr(d):
        p = f"{d}/{a.filename}"
        if stat.S_ISDIR(a.st_mode):
            remote[p] = "dir"; walk(p)
        else:
            remote[p] = a.st_size
walk(REMOTE)

sent = 0
for f in sorted(SITE.rglob("*")):
    rel = f.relative_to(SITE).as_posix()
    rp = f"{REMOTE}/{rel}"
    if f.is_dir():
        if rp not in remote:
            sftp.mkdir(rp); remote[rp] = "dir"
        continue
    if remote.get(rp) == f.stat().st_size:
        continue
    sftp.put(str(f), rp)
    sent += 1
    if sent % 200 == 0:
        print("sent", sent, flush=True)
print("uploaded", sent, "of", sum(1 for x in SITE.rglob("*") if x.is_file()))
sftp.close(); t.close()
