"""Exercise the packaging text gate, including encoded and compiled messages."""
import importlib.util
from pathlib import Path
import struct
import tempfile
import unittest

spec = importlib.util.spec_from_file_location('dashes', Path(__file__).resolve().parents[1] / 'bin/check-dashes.py')
dashes = importlib.util.module_from_spec(spec)
spec.loader.exec_module(dashes)


class DashGateTests(unittest.TestCase):
    def test_literal_and_encodings(self):
        code = 8212
        slash = chr(92)
        samples = [
            chr(code),
            '&' + 'mdash;',
            '&#' + str(code) + ';',
            '&#x' + format(code, 'x') + ';',
            slash + 'u' + format(code, '04x'),
            slash + 'u{' + format(code, 'x') + '}',
            slash + 'U' + format(code, '08x'),
            slash + format(code, 'x') + ' ',
            ''.join(slash + 'x' + format(b, '02x') for b in chr(code).encode()),
        ]
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            for sample in samples:
                with self.subTest(sample=sample):
                    (root / 'sample.txt').write_text(sample)
                    self.assertEqual(len(dashes.scan(root)[0]), 1)

    def test_plain_text_and_dependencies(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            (root / 'sample.txt').write_text('A normal hyphen - and an ellipsis ' + chr(8230))
            for excluded in dashes.SKIP:
                (root / excluded).mkdir()
                (root / excluded / 'third-party.txt').write_text(chr(8212))
            self.assertEqual(dashes.scan(root), ([], 1, 0))

    def test_compiled_translation(self):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            originals = [b'', b'Example']
            translations = [b'Content-Type: text/plain; charset=UTF-8\n', ('Example ' + chr(8212)).encode()]
            header = struct.pack('<7I', 0x950412de, 0, 2, 28, 44, 0, 0)
            data = b''
            tables = b''
            for value in originals + translations:
                tables += struct.pack('<2I', len(value), 60 + len(data))
                data += value + bytes(1)
            (root / 'sample.mo').write_bytes(header + tables + data)
            failures, checked, compiled = dashes.scan(root)
            self.assertEqual((checked, compiled), (0, 1))
            self.assertEqual(failures, ['sample.mo:compiled-message'])


if __name__ == '__main__':
    unittest.main()
