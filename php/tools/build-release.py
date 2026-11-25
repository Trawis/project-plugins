"""Build a selective plugin source pack with the Python standard library."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import zipfile
root=Path(__file__).resolve().parents[1]
parser=argparse.ArgumentParser(description=__doc__)
parser.add_argument("--modules",default="smtp,pwa,web-push",help="Comma-separated module IDs; Web Push requires PWA")
args=parser.parse_args()
selected=set(args.modules.split(","))
known={p.parent.name:json.loads(p.read_text(encoding="utf-8")) for p in (root/"modules").glob("*/module.json")}
if not selected<=known.keys(): parser.error("Unknown module")
for name in selected:
    if not set(known[name]["requires"])<=selected: parser.error(name+" requires "+", ".join(known[name]["requires"]))
version=(root/"VERSION").read_text().strip()
if not re.fullmatch(r"\d+\.\d+\.\d+",version): raise SystemExit("Invalid version")
out=root/"dist"
out.mkdir(exist_ok=True)
suffix="" if selected==known.keys() else "-"+"-".join(sorted(selected))
archive=out/f"php-plugins-v{version}{suffix}.zip"
paths=[root/p for p in ("README.md","LICENSE","VERSION","CHANGELOG.md","SECURITY.md","docs/INTEGRATION.md")]
for folder in [root/"installer",*(root/"modules"/n for n in sorted(selected))]:
    paths.extend(p for p in folder.rglob("*") if p.is_file())
requirements={}
for name in sorted(selected):
    for package,constraint in known[name]["composer"].items():
        if package in requirements and requirements[package]!=constraint: raise SystemExit("Conflicting requirements")
        requirements[package]=constraint
with zipfile.ZipFile(archive,"w",zipfile.ZIP_DEFLATED) as z:
    for p in sorted(paths):
        if p.is_symlink(): raise SystemExit("Symlink not allowed")
        z.write(p,p.relative_to(root).as_posix())
    z.writestr("modules.json",json.dumps({"version":version,"modules":[known[n] for n in sorted(selected)],"composer":requirements},indent=2)+"\n")
with zipfile.ZipFile(archive) as z:
    if z.testzip() is not None: raise SystemExit("Invalid ZIP")
archive.with_suffix(".zip.sha256").write_text(hashlib.sha256(archive.read_bytes()).hexdigest()+"  "+archive.name+"\n")
print(archive)
