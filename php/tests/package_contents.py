"""The Composer package must hold only run-time files: Git builds it with the rules in .gitattributes."""
import io
import json
from pathlib import Path
import subprocess
import zipfile

root = Path(__file__).resolve().parents[2]
archive = subprocess.check_output(["git", "-C", str(root), "archive", "--format=zip", "HEAD"])
with zipfile.ZipFile(io.BytesIO(archive)) as package:
    names = [name for name in package.namelist() if not name.endswith("/")]
    composer = json.loads(package.read("composer.json"))
allowed = ("php/config/", "php/database/", "php/lang/", "php/resources/", "php/src/")
unexpected = [name for name in names if name not in ("composer.json", "php/LICENSE") and not name.startswith(allowed)]
assert not unexpected, unexpected
assert "php/src/BaseServiceProvider.php" in names and "php/config/base.php" in names
assert composer["name"] == "trawis/php-base" and "version" not in composer
print(f"The package holds {len(names)} run-time files.")
