"""Validate the reviewed source inventory and installed release contents."""
import json
from pathlib import PurePosixPath
import stat


SLUG = 'aquila-admin-theme'
REQUIRED = {'aquila-admin-theme.php', 'readme.txt', 'LICENSE'}
OPTIONAL_ROOT = {'changelog.txt'}
RUNTIME_DIRECTORIES = {
    'includes': {'.php'},
    'assets': {'.css', '.js', '.svg'},
    'lang': {'.pot', '.po', '.mo'},
    'images': {'.png', '.jpg', '.jpeg', '.svg', '.webp'},
}


def canonical_path(name):
    """Reject ambiguous paths before reading source or archive members."""
    path = PurePosixPath(name)
    if (not name or path.is_absolute() or path.as_posix() != name
            or any(part in {'.', '..'} for part in path.parts)
            or '\\' in name or ':' in name or any(ord(char) < 32 for char in name)):
        raise ValueError('Unsafe release path: ' + repr(name))
    return path


def check_unique(names):
    """Also reject case collisions on case-insensitive WordPress installations."""
    if len(names) != len(set(names)) or len(names) != len({name.casefold() for name in names}):
        raise ValueError('Duplicate or case-colliding release paths.')


def source_file(root, name):
    """Require a regular source file with no symlinked path components."""
    relative = canonical_path(name)
    path = root.joinpath(*relative.parts)
    current = root
    for part in relative.parts:
        current = current / part
        if current.is_symlink():
            raise ValueError('Symlinked release source: ' + name)
    if not path.is_file() or not path.resolve().is_relative_to(root.resolve()):
        raise ValueError('Missing or external release source: ' + name)
    return path


def approved_files(root):
    """Fail if new runtime files have not been explicitly reviewed for release."""
    manifest = json.loads((root / 'bin/release-files.json').read_text())
    names = manifest.get('files')
    if (manifest.get('format') != 1 or not isinstance(names, list)
            or not names or not all(isinstance(name, str) for name in names)):
        raise ValueError('Invalid release inventory.')
    check_unique(names)
    if not REQUIRED.issubset(names):
        raise ValueError('Release inventory must include the bootstrap, readme and license.')
    for name in names:
        relative = canonical_path(name)
        allowed = name in REQUIRED | OPTIONAL_ROOT or (
            len(relative.parts) > 1
            and relative.parts[0] in RUNTIME_DIRECTORIES
            and relative.suffix in RUNTIME_DIRECTORIES[relative.parts[0]]
        )
        if not allowed:
            raise ValueError('Non-runtime release entry: ' + name)
        source_file(root, name)
    candidates = set(REQUIRED) | {name for name in OPTIONAL_ROOT if (root / name).exists()}
    for directory, suffixes in RUNTIME_DIRECTORIES.items():
        for path in (root / directory).rglob('*'):
            relative = path.relative_to(root).as_posix()
            if path.is_symlink():
                raise ValueError('Symlinked runtime source: ' + relative)
            if path.is_file() and path.suffix in suffixes:
                candidates.add(relative)
    unreviewed = sorted(candidates - set(names))
    if unreviewed:
        raise ValueError('Unreviewed runtime files; review and update bin/release-files.json: '
                         + ', '.join(unreviewed))
    return [source_file(root, name) for name in sorted(names)]


def archive_files(archive):
    """Read only unique, regular files under the expected plugin directory."""
    members = {}
    names = []
    for item in archive.infolist():
        # Directory entries are optional; they still need safe, canonical paths.
        name = item.filename[:-1] if item.is_dir() else item.filename
        relative = canonical_path(name)
        if relative.parts[0] != SLUG or (len(relative.parts) < 2 and not item.is_dir()):
            raise ValueError('Unexpected archive root: ' + item.filename)
        names.append(name)
        mode = stat.S_IFMT(item.external_attr >> 16)
        if mode not in {0, stat.S_IFREG, stat.S_IFDIR} or (mode == stat.S_IFDIR and not item.is_dir()):
            raise ValueError('Non-regular archive entry: ' + item.filename)
        if item.is_dir():
            continue
        if item.flag_bits & 1:
            raise ValueError('Encrypted archive entry: ' + item.filename)
        members[PurePosixPath(*relative.parts[1:]).as_posix()] = archive.read(item)
    check_unique(names)
    if not REQUIRED.issubset(members):
        raise ValueError('Archive is missing required plugin files.')
    return members


def verify_installed(archive, plugin):
    """Reject stale files, symlinks, missing files and byte differences."""
    members = archive_files(archive)
    if plugin.is_symlink() or not plugin.is_dir():
        raise ValueError('Installed plugin must be a real directory.')
    installed = set()
    for path in plugin.rglob('*'):
        name = path.relative_to(plugin).as_posix()
        if path.is_symlink():
            raise ValueError('Symlink in installed plugin: ' + name)
        if path.is_file():
            installed.add(name)
        elif not path.is_dir():
            raise ValueError('Non-regular installed entry: ' + name)
    if installed != set(members):
        raise ValueError('Installed file inventory differs. Extra: '
                         + ', '.join(sorted(installed - set(members)))
                         + '; missing: ' + ', '.join(sorted(set(members) - installed)))
    for name, contents in members.items():
        if source_file(plugin, name).read_bytes() != contents:
            raise ValueError('Installed runtime differs: ' + name)
    return len(members)
