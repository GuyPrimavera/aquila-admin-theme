#!/usr/bin/env python3
"""Compare installed runtime bytes against the tested ZIP; no writes or publishing."""
import argparse
import hashlib
from pathlib import Path
import zipfile
from release_files import verify_installed

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('archive', type=Path)
parser.add_argument('plugin', type=Path)
args = parser.parse_args()
try:
    with zipfile.ZipFile(args.archive) as archive:
        count = verify_installed(archive, args.plugin)
except (ValueError, zipfile.BadZipFile) as error:
    raise SystemExit(str(error)) from error
print(str(count) + ' installed files match ZIP sha256=' + hashlib.sha256(args.archive.read_bytes()).hexdigest())
