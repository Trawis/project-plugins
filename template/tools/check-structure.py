"""Compare an app with the common template: files, folders and document headings."""
import argparse
import json
from pathlib import Path
import re
import subprocess

TEMPLATE = Path(__file__).resolve().parents[1]
RULES = json.loads((Path(__file__).parent / "structure.json").read_text(encoding="utf-8"))


def headings(path):
    text = re.sub(r"(?ms)^```.*?^```", "", path.read_text(encoding="utf-8"))
    return re.findall(r"(?m)^## (.+?)\s*$", text)


def problems(app, docs_only):
    for name in RULES["files"]:
        if not (app / name).is_file():
            yield f"missing document: {name}"
            continue
        wanted, found = headings(TEMPLATE / name), headings(app / name)
        if name == "CHANGELOG.md":
            wrong = [h for h in found if not re.fullmatch(r"\[\d+\.\d+\.\d+(?:-rc\.\d+)?\]\(docs/releases/v[^)]+\.md\)|\[X\.Y\.Z\]\(.*\)|Earlier versions", h)]
            if wrong:
                yield f"version headings without a link to the release notes: {len(wrong)}, for example {wrong[0]}"
            continue
        if wanted != found:
            missing = [h for h in wanted if h not in found]
            extra = [h for h in found if h not in wanted]
            yield f"different headings: {name}" + (f"; missing {missing}" if missing else "") + (f"; extra {extra}" if extra else "") + ("" if missing or extra else "; wrong order")
    tracked = subprocess.run(["git", "-C", str(app), "ls-files", "docs"], capture_output=True, text=True, check=False).stdout.splitlines()
    for name in tracked:
        if name.endswith(".md") and name not in RULES["files"] and not name.startswith(tuple(RULES["free_docs"])):
            yield f"document outside the template: {name}"
    if docs_only:
        return
    for name in RULES["source"]:
        if not (app / name).exists():
            yield f"missing in the source: {name}"


parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("app", type=Path)
parser.add_argument("--docs-only", action="store_true")
arguments = parser.parse_args()
found = list(problems(arguments.app.resolve(), arguments.docs_only))
print("\n".join(found) if found else "The app follows the common template.")
raise SystemExit(1 if found else 0)
