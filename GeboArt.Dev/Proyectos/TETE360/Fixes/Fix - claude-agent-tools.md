---
tipo: fix
proyecto: TETE360
estado: aprobado
fecha: 2026-11-04
tags: [tete360, fix, claude-desktop, claude-code, antigravity, tools, subagentes, compatibility]
---

# Fix: Aislamiento Dual de Registries y Compatibilidad Multi-Harness (Claude Desktop & Antigravity)

## 1. Análisis de Causa Raíz (RCA)
1. **Causa raíz**: Colisión entre registries de herramientas de IA. Claude Desktop requiere la suite canónica en PascalCase (Read, Write, Edit, Bash, Glob, Grep), mientras que el registry de Google Antigravity arroja error fatal (unknown component: tool  Read not found in registry) si un agente declara herramientas foráneas no registradas en su runtime.
2. **Deficiencia previa**: La compilación compartida o la inclusión directa de herramientas en el target Antigravity rompía la carga de agentes en Antigravity, o bien privaba a Claude Desktop del paquete comprimido de subagentes con sus herramientas requeridas.
3. **Falta de target dedicado**: Claude Desktop requiere un archivo empaquetado (	ete360-claude.zip) con herramientas transformadas a PascalCase, separado del artefacto nativo de Antigravity (	ete360.zip).

## 2. Parche y Solución Implementada
- **Desacoplamiento Estricto por Target en scripts/package-tete360.mjs**:
  - Target Google Antigravity: sanitizeAgentBuffer purga de forma determinista cualquier herramienta propietaria de Claude (Read, Write, Edit, Bash, Glob, Grep, WebSearch, WebFetch) conservando exclusivamente las herramientas nativas de Antigravity (
ead_file, write_file, 
un_command, etc.).
  - Target Claude Desktop & Marketplace: 	ransformAgentForClaude y 	ransformContentTokens mapean exhaustivamente a herramientas PascalCase y resuelven tokens contextuales.
  - Generación de artefacto dedicado dist/tete360-claude.zip y su correspondiente hash criptográfico dist/tete360-claude.zip.sha256 junto a dist/tete360.zip.
- **Motor Seguro de Empaquetado en Memoria (createZip)**:
  - Creación de zips mediante buffers en memoria sin dependencias de terceros, inmune a Zip Slip y Directory Traversal gracias al confinamiento de rutas relativas ordenadas y validadas.
- **Blindaje y Pruebas de Regresión (	ests/claude-code-compatibility.test.mjs)**:
  - Nuevas pruebas de seguridad de registry para los 17 agentes en Antigravity y Claude.
  - Validación de que ningún agente en Antigravity contenga herramientas no reconocidas.
  - Validación de que 	ete360-claude.zip contenga las herramientas requeridas por Claude.

## 3. Verificación de Calidad y Pruebas
- **Auditoría de Seguridad y Código**:
  - Path traversal / Zip Slip: 0 vulnerabilidades (archivos generados en memoria con rutas normalizadas).
  - Command Injection: 0 vulnerabilidades (operaciones I/O y buffers puramente síncronos/deterministas).
  - Escaneo Zero-Secrets: 100% limpio (0 secretos expuestos).
- **Pruebas Automatizadas**: 130 tests ejecutados, 130 aprobados (100%), 0 fallos.
- **Veredicto QA**: APROBADO por qa-engineer.
- **Veredicto Code Review**: LISTO PARA MERGE por code-reviewer.

---
[[TETE360|Volver a Índice TETE360]]
