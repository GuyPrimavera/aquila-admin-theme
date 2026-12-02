#!/usr/bin/env python3
"""Reject em dashes in plugin-owned text; leave dependencies and Git history alone."""
import gettext
import os
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[1]
SKIP = {'.git', 'node_modules', 'vendor', 'build', '__pycache__'}
codepoint = 8212
slash = chr(92)
patterns = [
    re.escape(chr(codepoint)),
    re.escape('&' + 'mdash;'),
    r'&#0*' + str(codepoint) + ';',
    r'&#x0*' + format(codepoint, 'x') + ';',
    re.escape(slash + 'u' + format(codepoint, '04x')),
    re.escape(slash + 'u{') + '0*' + format(codepoint, 'x') + r'\}',
    re.escape(slash + 'U' + format(codepoint, '08x')),
    re.escape(slash) + '0{0,2}' + format(codepoint, 'x') + r'(?:\s|(?=[^0-9a-f])|$)',
    re.escape(''.join(slash + 'x' + format(b, '02x') for b in chr(codepoint).encode())),
]
pattern = re.compile('|'.join(patterns), re.IGNORECASE)
def scan(root):
    failures = []
    checked = 0
    compiled = 0
    for directory, dirs, files in os.walk(root):
        dirs[:] = sorted(name for name in dirs if name not in SKIP)
        for name in sorted(files):
            path = Path(directory) / name
            if path.is_symlink():
                continue
            if path.suffix == '.mo':
                with path.open('rb') as stream:
                    catalogue = gettext.GNUTranslations(stream)
                for key, value in catalogue._catalog.items():
                    parts = (key if isinstance(key, tuple) else (key,)) + (value,)
                    if any(pattern.search(part) for part in parts if isinstance(part, str)):
                        failures.append(f'{path.relative_to(root)}:compiled-message')
                compiled += 1
                continue
            try:
                source = path.read_bytes().decode('utf-8')
            except UnicodeDecodeError:
                continue
            checked += 1
            for number, line in enumerate(source.splitlines(), 1):
                if pattern.search(line):
                    failures.append(f'{path.relative_to(root)}:{number}')
    return failures, checked, compiled


def main():
    failures, checked, compiled = scan(ROOT)
    if failures:
        print('Replace em dashes with a normal hyphen in:', file=sys.stderr)
        print('\n'.join(failures), file=sys.stderr)
        return 1
    print(f'No em dashes found in {checked} plugin-owned text files and {compiled} compiled catalogues.')
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
