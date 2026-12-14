import hashlib
import json
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import unittest
import zipfile

ROOT = Path(__file__).resolve().parents[1]


class PackagingTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name) / "pack"
        shutil.copytree(ROOT, self.root, ignore=shutil.ignore_patterns(".git", "dist", "__pycache__"))

    def build(self, *args):
        return subprocess.run(
            [sys.executable, str(self.root / "tools/build-release.py"), *args],
            capture_output=True, text=True,
        )

    def check_pack(self, args, expected, composer):
        result = self.build(*args)
        self.assertEqual(result.returncode, 0, result.stderr)
        archive = Path(result.stdout.strip())
        version = (self.root / "VERSION").read_text().strip()
        self.assertTrue(archive.name.startswith(f"php-plugins-v{version}"), archive.name)
        self.assertEqual(archive.with_suffix(".zip.sha256").read_text().split()[0],
                         hashlib.sha256(archive.read_bytes()).hexdigest())
        with zipfile.ZipFile(archive) as pack:
            self.assertIsNone(pack.testzip())
            names = pack.namelist()
            manifest = json.loads(pack.read("modules.json"))
            self.assertEqual(manifest["version"], version)
            self.assertEqual({module["id"] for module in manifest["modules"]}, expected)
            self.assertEqual(manifest["composer"], composer)
            self.assertEqual({name.split("/")[1] for name in names if name.startswith("modules/")}, expected)
            self.assertIn("installer/Modules.php", names)
            self.assertFalse(any(name.startswith("auth/") for name in names))

    def test_all(self):
        self.check_pack([], {"smtp", "pwa", "web-push"},
                        {"phpmailer/phpmailer": "^7.4", "minishlink/web-push": "^9.0"})

    def test_smtp_only(self):
        self.check_pack(["--modules", "smtp"], {"smtp"}, {"phpmailer/phpmailer": "^7.4"})

    def test_push_with_pwa(self):
        self.check_pack(["--modules", "pwa,web-push"], {"pwa", "web-push"}, {"minishlink/web-push": "^9.0"})

    def test_invalid_selection(self):
        for selection in ("web-push", "unknown", "none"):
            with self.subTest(selection=selection):
                self.assertNotEqual(self.build("--modules", selection).returncode, 0)
        self.assertFalse((self.root / "dist").exists())


if __name__ == "__main__":
    unittest.main()
