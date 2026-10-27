import importlib.util
from pathlib import Path
import tempfile
import unittest

import adaptar_documentacion as mod
import validar_memoria as old


class AdaptacionTests(unittest.TestCase):
    def test_regex_no_es_enlace_regresion(self):
        text = "Expresión: `/^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?$/`."
        self.assertTrue(list(old.links(text)))
        self.assertEqual([], list(mod.link_spans(text)))

    def test_ruta_windows_externa_regresion(self):
        raw = '/d:/GeboArt.Dev/backend/README.md#L19'
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder).resolve()
            (root/'a.md').write_text('[repo](' + raw + ')', encoding='utf-8')
            self.assertEqual('roto', old.diagnose(root)[0]['status'])
        self.assertEqual(('externo', []), mod.resolve('a.md','markdown',raw,{'a.md'}))

    def test_metadata_preserva_estado_y_cuerpo(self):
        original = '---\ntags: [viejo]\nestado: RECHAZADO\nfecha: 2024-01-01\n---\n# Nota\nTexto histórico.\n'
        value, edit = mod.metadata(original, '', mod.AREA+'AgendyDB/QA/test.md')
        self.assertIn('estado: RECHAZADO', value)
        self.assertIn('fecha: 2024-01-01', value)
        self.assertEqual(original, mod.reverse(value,[edit]))

    def test_enlace_relativo_migrado_y_fragmento(self):
        source=mod.AREA+'AgendyDB/docs/architecture.md'
        other=mod.AREA+'AgendyDB/docs/domain-model.md'
        mapping={source:mod.AREA+'AgendyDB/Arquitectura/architecture.md',other:mod.AREA+'AgendyDB/Arquitectura/domain-model.md'}
        original='[Modelo](domain-model.md#Dominio)\n```text\n[[No tocar]]\n```\n'
        value, edits=mod.transform(original,source,mapping[source],mapping,mapping)
        self.assertIn('[Modelo](<domain-model.md#Dominio>)',value)
        self.assertIn('[[No tocar]]',value)
        self.assertEqual(original,mod.reverse(value,edits))

    def test_rutas_fuera_boveda_rechazadas(self):
        with tempfile.TemporaryDirectory() as folder:
            with self.assertRaises(ValueError): mod.safe(Path(folder),'../escape')

    def test_reversion_detecta_cambio_no_autorizado(self):
        with self.assertRaises(ValueError):
            mod.reverse('alterado',[dict(start=0,before='original',after='esperado')])

    def test_clasificacion_respeta_proposito(self):
        self.assertEqual('Fixes/Planes',mod.classify_plan('fix.md','# Fix duplicado')[0])
        self.assertEqual('Operaciones/Entregas',mod.classify_plan('release.md','# Release frontend')[0])
        self.assertEqual('Specs/Planes',mod.classify_plan('pruebas.md','# Plan de pruebas')[0])


if __name__ == '__main__':
    unittest.main()
