#!/usr/bin/env python3
"""Fail on stale, incomplete or uncompiled catalogues for supported locales."""
import argparse
import ast
import collections
import gettext
import json
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parents[1]
REQUIRED_LOCALES = {'en_US', 'en_GB', 'it_IT'}


def entries(file):
    """Read gettext fields, including contexts, plurals and fuzzy flags."""
    result, current, key, fuzzy = {}, {}, None, False
    for line in file.read_text(encoding='utf-8').splitlines() + ['']:
        if not line.strip():
            if current.get('msgid'):
                identity = (current.get('msgctxt', ''), current['msgid'], current.get('msgid_plural', ''))
                if identity in result:
                    raise ValueError(f'{file.name}: duplicate message {identity!r}')
                translations = {k: v for k, v in current.items() if k.startswith('msgstr')}
                result[identity] = (translations, fuzzy)
            current, key, fuzzy = {}, None, False
        elif line.startswith('#,'):
            fuzzy = fuzzy or 'fuzzy' in {flag.strip() for flag in line[2:].split(',')}
        elif line.startswith(('msgctxt ', 'msgid ', 'msgid_plural ', 'msgstr ', 'msgstr[')):
            key, value = line.split(' ', 1)
            current[key] = ast.literal_eval(value)
        elif line.startswith('"') and key:
            current[key] += ast.literal_eval(line)
    return result


def placeholders(text):
    # Numbered translations may reorder PHP sprintf placeholders safely.
    pattern = r'%(?:(\d+)\$)?[-+0 \x23]*\d*(?:\.\d+)?([bcdeEfFgGosuxX%])'
    values, position = [], 0
    for match in re.finditer(pattern, text):
        if match[2] == '%':
            continue
        position += 1
        values.append((int(match[1]) if match[1] else position, match[2]))
    return collections.Counter(values)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check-template', type=Path)
    args = parser.parse_args()
    expected = entries(ROOT / 'lang/aquila-admin-theme.pot')
    if args.check_template and entries(args.check_template).keys() != expected.keys():
        raise SystemExit('Translation template is stale; regenerate lang/aquila-admin-theme.pot.')
    report, errors, locales = {}, [], set()
    for file in sorted((ROOT / 'lang').glob('*.po')):
        locale = file.stem.removeprefix('aquila-admin-theme-')
        locales.add(locale)
        messages = entries(file)
        translated = {key for key, (values, fuzzy) in messages.items()
                      if values and all(values.values()) and not fuzzy}
        missing, extra = expected.keys() - translated, messages.keys() - expected.keys()
        report[file.name] = {'current_strings': len(expected), 'translated': len(expected.keys() & translated),
                             'missing': len(missing), 'obsolete': len(extra)}
        if missing or extra:
            errors.append(f'{file.name}: {len(missing)} missing/fuzzy and {len(extra)} obsolete messages')
        mo = file.with_suffix('.mo')
        if not mo.is_file():
            errors.append(f'{file.name}: compiled MO file is missing')
            continue
        with mo.open('rb') as binary:
            catalogue = gettext.GNUTranslations(binary)
        if catalogue.info().get('language') != locale:
            errors.append(f'{mo.name}: incorrect Language header')
        for (context, msgid, plural), (values, fuzzy) in messages.items():
            if (context, msgid, plural) not in expected or fuzzy:
                continue
            for index, key in enumerate(sorted(values)):
                value = values[key]
                source = plural if plural and index else msgid
                if placeholders(source) != placeholders(value):
                    errors.append(f'{file.name}: placeholder mismatch for {msgid!r}')
                if plural:
                    actual = catalogue.npgettext(context, msgid, plural, index + 1) if context else catalogue.ngettext(msgid, plural, index + 1)
                else:
                    actual = catalogue.pgettext(context, msgid) if context else catalogue.gettext(msgid)
                if actual != value:
                    errors.append(f'{mo.name}: compiled translation differs for {msgid!r}')
    if REQUIRED_LOCALES - locales:
        errors.append('Missing supported locales: ' + ', '.join(sorted(REQUIRED_LOCALES - locales)))
    print(json.dumps(report, indent=2))
    if errors:
        raise SystemExit('\n'.join(errors))


if __name__ == '__main__':
    main()
