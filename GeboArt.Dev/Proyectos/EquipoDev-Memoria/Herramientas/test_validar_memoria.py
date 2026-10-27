"""Regresiones de conservación y resolución al crecer la bóveda."""
import pathlib
import tempfile
import unittest
from validar_memoria import diagnose, digest, validate


class MemoriaTests(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = pathlib.Path(self.temp.name).resolve()
        self.note = self.root / 'Inicio.md'
        self.note.write_text('# Inicio\n', encoding='utf-8')
        self.base = {'hashes': {'Inicio.md': digest(self.note)}, 'links': diagnose(self.root)}

    def test_loss_and_undeclared_change_fail(self):
        self.note.write_text('cambio', encoding='utf-8')
        self.assertTrue(validate(self.root, self.base, {})['errores'])
        self.note.unlink()
        self.assertTrue(validate(self.root, self.base, {})['errores'])

    def test_expected_hash_is_required(self):
        self.note.write_text('cambio', encoding='utf-8')
        manifest = {'Inicio.md': {'motivo': 'edición autorizada', 'sha256_final': digest(self.note)}}
        self.assertFalse(validate(self.root, self.base, manifest)['errores'])
        self.note.write_text('otro cambio', encoding='utf-8')
        self.assertTrue(validate(self.root, self.base, manifest)['errores'])

    def test_existing_defect_is_separated_from_new_defect(self):
        self.note.write_text('[[Ausente]]', encoding='utf-8')
        base = {'hashes': {'Inicio.md': digest(self.note)}, 'links': diagnose(self.root)}
        self.assertFalse(validate(self.root, base, {})['errores'])
        (self.root / 'Nueva.md').write_text('[[Otra ausente]]', encoding='utf-8')
        self.assertEqual(len(validate(self.root, base, {})['regresiones']), 1)

    def test_duplicate_names_require_path(self):
        for folder in ['A', 'B']:
            (self.root / folder).mkdir()
            (self.root / folder / 'Pendientes.md').write_text('nota', encoding='utf-8')
        self.note.write_text('[[Pendientes]]\n[[A/Pendientes]]\n', encoding='utf-8')
        self.assertEqual([r['status'] for r in diagnose(self.root)], ['ambiguo', 'resuelto'])

    def test_code_examples_are_not_links(self):
        self.note.write_text('```text\n[[Marcador]]\n```\n`[[Ejemplo]]`\n', encoding='utf-8')
        self.assertEqual(diagnose(self.root), [])


if __name__ == '__main__':
    unittest.main()
