---
tipo: fix
proyecto: TETE360
estado: aprobado
fecha: 2026-11-01
tags: [tete360, fix, scripts, packaging, start, claude-desktop, claude-code]
---

# Fix: Empaquetado Fisico de Scripts de Inicializacion y Runtime en Plugin

## 1. Analisis de Causa Raiz (RCA)
1. **Causa raiz**: El empaquetador oficial (scripts/package-tete360.mjs) mantenia una lista blanca estricta de scripts en la que se omitian scripts criticos de runtime (tete360-init.mjs, resolve-vault-path.mjs, governance-sync.mjs y claude-agent-transform.mjs).
2. **Deficiencia previa**: En entornos Claude Desktop y Claude Code, al invocar el comando o skill /start, la ejecucion fallaba al buscar scripts/tete360-init.mjs, ya que solo se distribuian scripts de memoria y validadores aislados.
3. **Falta de resolucion canonica en skill**: start/SKILL.md asumia rutas relativas locales fijas sin considerar variables de entorno del plugin como ${CLAUDE_PLUGIN_ROOT} ni mecanismos de fallback mediante busqueda Glob.

## 2. Parche y Solucion Implementada
- **Inclusion fisica en empaquetado (scripts/package-tete360.mjs)**:
  - Se agregaron a la lista blanca de distribucion: tete360-init.mjs, resolve-vault-path.mjs, governance-sync.mjs, claude-agent-transform.mjs y frontmatter.mjs.
  - Los scripts se empaquetan de forma determinista e identica tanto en dist/tete360/scripts/ (Antigravity) como en dist/marketplace/plugins/tete360/scripts/ (Claude Code Marketplace) y en el archivo ZIP distribuible.
- **Sincronizacion multi-entorno (scripts/update-plugin-local.mjs)**:
  - Se garantiza la copia integra de la carpeta de scripts hacia ~/.claude/plugins/tete360/scripts/ durante la sincronizacion y actualizacion local.
- **Resolucion canonica en src/marketing/skills/start/SKILL.md**:
  - Se documento el orden de precedencia canonico: 1) variable de entorno ${CLAUDE_PLUGIN_ROOT}, 2) fallback mediante busqueda Glob en ~/.claude/plugins/**/scripts/tete360-init.mjs, 3) ejecucion desde workspace local.
- **Pruebas automatizadas de regresion (tests/claude-code-compatibility.test.mjs)**:
  - Se incorporaron 2 pruebas automatizadas dedicadas que verifican la presencia fisica de todos los scripts criticos en dist/tete360/scripts/ y dist/marketplace/plugins/tete360/scripts/, asi como la referencia canonica en el markdown de la skill.
- **Documentacion general (README.md)**:
  - Se actualizaron las secciones descriptivas y tabla de scripts de runtime con las nuevas capacidades y empaquetado.

## 3. Verificacion de Calidad y Pruebas
- **Test de Regresion**: tests/claude-code-compatibility.test.mjs (8 pruebas unitarias y de integracion aprobadas al 100%).
- **Resultado de la Suite Integral**: 126 tests ejecutados (npm test), 126 aprobados (100%), 0 fallos, 0 regresiones.
- **Auditoria de Seguridad y Secretos**: npm run security:scan completado sin hallazgos de secretos o credenciales expuestas (Zero-Secrets estricto).
- **Veredicto QA**: APROBADO por qa-engineer (Certificado: [[QA - Empaquetado Scripts de Inicializacion y Runtime en Plugin]]).
- **Veredicto Code Review**: LISTO PARA MERGE por code-reviewer.

---
[[TETE360|Volver a Indice TETE360]]
