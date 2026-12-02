#!/usr/bin/env python3
"""Build a deterministic runtime-only ZIP. Never publishes or includes local fixtures."""
import argparse
import json
from pathlib import Path
import re
import subprocess
import sys
import zipfile

ROOT = Path(__file__).resolve().parents[1]
subprocess.run([sys.executable, str(ROOT / 'bin/check-dashes.py')], check=True)
subprocess.run([sys.executable, str(ROOT / 'bin/translation-coverage.py')], check=True)
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--output', type=Path)
args = parser.parse_args()
bootstrap = (ROOT / 'aquila-admin-theme.php').read_text()
version = re.search(r'\* Version:\s*(\S+)', bootstrap).group(1)
stable = re.search(r'^Stable tag:\s*(\S+)', (ROOT / 'readme.txt').read_text(), re.M).group(1)
lock = json.loads((ROOT / 'package-lock.json').read_text())
constant = re.search(r"define\( 'AQUILA_ADMIN_THEME_VERSION', '([^']+)' \)", bootstrap).group(1)
if any(value != version for value in (stable, constant, json.loads((ROOT / 'package.json').read_text())['version'], lock['version'], lock['packages']['']['version'])):
    raise SystemExit('Bootstrap, constant, readme and package/lock versions must agree.')
def version_tuple(value):
    return tuple((list(map(int, value.split('.'))) + [0, 0, 0])[:3])
for heading in re.findall(r'^= (\d+\.\d+(?:\.\d+)?)', (ROOT / 'readme.txt').read_text(), re.M):
    if version_tuple(heading) > version_tuple(version):
        raise SystemExit('Readme contains an unreleased newer-version heading: ' + heading)

files = [ROOT / name for name in ('aquila-admin-theme.php', 'readme.txt', 'README.md')]
for directory, suffixes in [('includes', {'.php'}), ('assets', {'.css', '.js', '.svg'}), ('lang', {'.pot', '.po', '.mo'}), ('images', {'.png', '.jpg', '.jpeg', '.svg', '.webp'})]:
    files += [p for p in (ROOT / directory).rglob('*') if p.is_file() and p.suffix in suffixes]
files += [p for p in ROOT.glob('LICENSE*') if p.is_file()]
for dependency in re.findall(r"require_once __DIR__ \. '(/[^']+)'", bootstrap):
    if ROOT / dependency.lstrip('/') not in files:
        raise SystemExit('Missing bootstrap dependency: ' + dependency)
output = args.output or ROOT / 'build' / ('aquila-admin-theme-' + version + '.zip')
output.parent.mkdir(parents=True, exist_ok=True)
with zipfile.ZipFile(output, 'w', compression=zipfile.ZIP_DEFLATED) as archive:
    for source in sorted(set(files)):
        if source.is_symlink() or not source.resolve().is_relative_to(ROOT):
            raise SystemExit('Refusing an external or symlinked runtime file: ' + str(source))
        item = zipfile.ZipInfo('aquila-admin-theme/' + source.relative_to(ROOT).as_posix(), date_time=(1980, 1, 1, 0, 0, 0))
        item.compress_type = zipfile.ZIP_DEFLATED
        item.external_attr = 0o100644 << 16
        archive.writestr(item, source.read_bytes())
print(f'Built {output} ({len(set(files))} runtime files, version {version}).')
