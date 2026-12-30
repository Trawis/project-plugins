"""The template follows its own rules, and every kind of difference in an app is found."""
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import unittest

TEMPLATE = Path(__file__).resolve().parents[1]


def check(app):
    result = subprocess.run([sys.executable, str(TEMPLATE / "tools/check-structure.py"), "--docs-only", str(app)], capture_output=True, text=True, check=False)
    return result.returncode, result.stdout


class CheckStructureTest(unittest.TestCase):
    def setUp(self):
        self.folder = tempfile.TemporaryDirectory()
        self.addCleanup(self.folder.cleanup)
        self.app = Path(self.folder.name) / "app"
        shutil.copytree(TEMPLATE, self.app)
        subprocess.run(["git", "init", "-q", str(self.app)], check=True)
        subprocess.run(["git", "-C", str(self.app), "add", "."], check=True)

    def test_the_template_follows_its_own_rules(self):
        self.assertEqual(check(self.app), (0, "The app follows the common template.\n"))

    def test_every_difference_is_found(self):
        guide = self.app / "docs/project/operations.md"
        guide.write_text(guide.read_text(encoding="utf-8").replace("## Incidents", "## Emergencies"), encoding="utf-8")
        (self.app / "docs/project/privacy.md").rename(self.app / "docs/PRIVACY.md")
        subprocess.run(["git", "-C", str(self.app), "add", "."], check=True)
        changelog = self.app / "CHANGELOG.md"
        changelog.write_text(changelog.read_text(encoding="utf-8") + "\n## 1.0\n", encoding="utf-8")
        code, found = check(self.app)
        self.assertEqual(code, 1)
        for problem in (
            "different headings: docs/project/operations.md; missing ['Incidents']; extra ['Emergencies']",
            "missing document: docs/project/privacy.md",
            "document outside the template: docs/PRIVACY.md",
            "version headings without a link to the release notes: 1, for example 1.0",
        ):
            self.assertIn(problem, found)


if __name__ == "__main__":
    unittest.main()
