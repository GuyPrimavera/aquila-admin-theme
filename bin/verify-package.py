#!/usr/bin/env python3
"""Compare installed runtime bytes against the tested ZIP; no writes or publishing."""
import argparse
import hashlib
from pathlib import Path
import zipfile

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('archive', type=Path)
parser.add_argument('plugin', type=Path)
args = parser.parse_args()
count = 0
with zipfile.ZipFile(args.archive) as archive:
    for name in archive.namelist():
        relative = Path(name).relative_to('aquila-admin-theme')
        if '..' in relative.parts or relative.is_absolute():
            raise SystemExit('Unsafe archive entry')
        installed = args.plugin / relative
        if not installed.is_file() or installed.read_bytes() != archive.read(name):
            raise SystemExit('Installed runtime differs: ' + str(relative))
        count += 1
print(str(count) + ' installed files match ZIP sha256=' + hashlib.sha256(args.archive.read_bytes()).hexdigest())
