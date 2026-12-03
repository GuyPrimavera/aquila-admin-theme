"""Exercise release inventory and installation failures, including hostile ZIP paths."""
import io
import json
from pathlib import Path
import stat
import sys
import tempfile
import unittest
import warnings
import zipfile

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / 'bin'))
from release_files import approved_files, archive_files, verify_installed


class ReleasePackageTests(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        (self.root / 'bin').mkdir()
        self.contents = {'aquila-admin-theme.php': b'<?php // Plugin bootstrap.\n',
                         'LICENSE': b'License\n', 'readme.txt': b'Plugin readme\n'}
        for name, value in self.contents.items():
            (self.root / name).write_bytes(value)
        self.manifest(list(self.contents))

    def manifest(self, names):
        (self.root / 'bin/release-files.json').write_text(json.dumps({'format': 1, 'files': names}))

    def archive(self, additions=()):
        stream = io.BytesIO()
        with zipfile.ZipFile(stream, 'w') as archive:
            for name, value in self.contents.items():
                archive.writestr('aquila-admin-theme/' + name, value)
            for name, value in additions:
                with warnings.catch_warnings():
                    warnings.simplefilter('ignore', UserWarning)
                    archive.writestr(name, value)
        stream.seek(0)
        archive = zipfile.ZipFile(stream)
        self.addCleanup(archive.close)
        return archive

    def test_only_approved_runtime_is_selected(self):
        (self.root / 'README.md').write_text('Development instructions')
        (self.root / '.fixture.json').write_text('Private fixture')
        self.assertEqual({p.name for p in approved_files(self.root)}, set(self.contents))

    def test_unreviewed_scripts_and_php_fail_the_build_inventory(self):
        for name in ['assets/new-module.js', 'includes/new-module.php']:
            with self.subTest(name=name):
                path = self.root / name
                path.parent.mkdir(exist_ok=True)
                path.write_text('Unreviewed code')
                with self.assertRaisesRegex(ValueError, 'Unreviewed runtime files'):
                    approved_files(self.root)
                path.unlink()

    def test_missing_approved_file_fails(self):
        (self.root / 'LICENSE').unlink()
        with self.assertRaisesRegex(ValueError, 'Missing or external'):
            approved_files(self.root)

    def test_release_history_requires_explicit_approval(self):
        (self.root / 'changelog.txt').write_text('Release history')
        with self.assertRaisesRegex(ValueError, 'Unreviewed runtime files'):
            approved_files(self.root)
        self.manifest(list(self.contents) + ['changelog.txt'])
        self.assertIn(self.root / 'changelog.txt', approved_files(self.root))

    def test_unsafe_duplicate_and_development_manifest_entries_fail(self):
        for name in ['../LICENSE', '/LICENSE', 'assets/../LICENSE', 'assets\\new.js',
                     'assets//new.js', 'assets/C:new.js', 'README.md', 'LICENSE']:
            with self.subTest(name=name):
                self.manifest(list(self.contents) + [name])
                with self.assertRaises(ValueError):
                    approved_files(self.root)

    def test_symlinked_source_file_and_parent_fail(self):
        assets = self.root / 'assets'
        assets.mkdir()
        (assets / 'copy.js').symlink_to(self.root / 'LICENSE')
        self.manifest(list(self.contents) + ['assets/copy.js'])
        with self.assertRaisesRegex(ValueError, 'Symlinked'):
            approved_files(self.root)
        (assets / 'copy.js').unlink()
        (self.root / 'target.js').write_text('Reviewed target contents')
        (assets / 'linked').symlink_to(self.root, target_is_directory=True)
        self.manifest(list(self.contents) + ['assets/linked/target.js'])
        with self.assertRaisesRegex(ValueError, 'Symlinked'):
            approved_files(self.root)

    def test_regular_archive_and_explicit_directories_are_valid(self):
        archive = self.archive([('aquila-admin-theme/', b'')])
        self.assertEqual(archive_files(archive), self.contents)
        self.assertEqual(verify_installed(archive, self.root_for_install()), 3)

    def root_for_install(self):
        plugin = self.root / 'installed'
        plugin.mkdir()
        for name, contents in self.contents.items():
            (plugin / name).write_bytes(contents)
        return plugin

    def test_unsafe_roots_traversal_and_duplicate_zip_members_fail(self):
        for name in ['other-plugin/new.php', 'aquila-admin-theme/../new.php',
                     '/aquila-admin-theme/new.php', 'aquila-admin-theme\\new.php',
                     'aquila-admin-theme//new.php', 'aquila-admin-theme/LICENSE',
                     'aquila-admin-theme/license']:
            with self.subTest(name=name):
                with self.assertRaises(ValueError):
                    archive_files(self.archive([(name, b'Unexpected')]))

    def test_archive_symlinks_fail(self):
        entry = zipfile.ZipInfo('aquila-admin-theme/link.php')
        entry.create_system = 3
        entry.external_attr = (stat.S_IFLNK | 0o777) << 16
        with self.assertRaisesRegex(ValueError, 'Non-regular archive'):
            archive_files(self.archive([(entry, b'LICENSE')]))

    def test_obsolete_installed_files_fail(self):
        plugin = self.root_for_install()
        (plugin / 'obsolete.php').write_text('<?php // Left over from an older release.')
        with self.assertRaisesRegex(ValueError, 'Extra: obsolete.php'):
            verify_installed(self.archive(), plugin)

    def test_missing_and_modified_installed_files_fail(self):
        plugin = self.root_for_install()
        (plugin / 'LICENSE').unlink()
        with self.assertRaisesRegex(ValueError, 'missing: LICENSE'):
            verify_installed(self.archive(), plugin)
        (plugin / 'LICENSE').write_text('Changed')
        with self.assertRaisesRegex(ValueError, 'Installed runtime differs: LICENSE'):
            verify_installed(self.archive(), plugin)

    def test_installed_symlink_is_rejected_even_with_matching_bytes(self):
        plugin = self.root_for_install()
        (plugin / 'LICENSE').unlink()
        (plugin / 'LICENSE').symlink_to(self.root / 'LICENSE')
        with self.assertRaisesRegex(ValueError, 'Symlink in installed plugin'):
            verify_installed(self.archive(), plugin)


if __name__ == '__main__':
    unittest.main()
