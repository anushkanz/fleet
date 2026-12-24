#!/usr/bin/env python3
"""Fails on broken relative links in Markdown, or when the plan pages do not match issues.py."""
import pathlib, re, subprocess, sys

root = pathlib.Path(__file__).resolve().parents[1]
bad = []
files = subprocess.run(["git", "ls-files", "-co", "--exclude-standard", "*.md"], cwd=root, capture_output=True, text=True, check=True).stdout.split("\n")
for name in filter(None, files):
    f = root / name
    if not f.exists():
        continue
    text = re.sub(r"```.*?```", "", f.read_text(), flags=re.S)
    for link in re.findall(r"\]\(([^)#\s]+)[^)]*\)", text):
        if "://" not in link and not link.startswith("mailto:") and not (f.parent / link).exists():
            bad.append(f"{name}: broken link {link}")
plan = sorted((root / "docs/01-plan").rglob("*.md"))
before = {p: p.read_text() for p in plan}
subprocess.run([sys.executable, "-B", str(root / "scripts/github/issues.py"), "render"], check=True)
after = {p: p.read_text() for p in sorted((root / "docs/01-plan").rglob("*.md"))}
if before != after:
    bad.append("docs/01-plan is out of date: run scripts/github/issues.py render and commit")
help_check = subprocess.run([sys.executable, "-B", str(root / "scripts/check-help.py")], cwd=root, capture_output=True, text=True)
if help_check.returncode:
    bad.append(help_check.stdout.strip() or help_check.stderr.strip() or "help check failed")
deploy_check = subprocess.run([sys.executable, "-B", str(root / "scripts/check-deploy.py")], cwd=root, capture_output=True, text=True)
if deploy_check.returncode:
    bad.append(deploy_check.stdout.strip() or deploy_check.stderr.strip() or "deploy check failed")
print("\n".join(bad) or "docs ok")
sys.exit(bool(bad))
