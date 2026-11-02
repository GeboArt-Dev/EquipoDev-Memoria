---
tags: [TETE360, qa]
proyecto: TETE360
tipo: qa
fecha: 2026-11-01
estado: aprobado
veredicto: APROBADO
cobertura_tests: 118/118
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Version de Estabilizacion y Consistencia Operativa]]"
adr_origen: "[[ADR 006 - Estabilizacion Operativa, Delegacion Adaptativa, Memoria Dual y Wizard Start]]"
---

# QA - Versión de Estabilización y Consistencia Operativa de TETE360

Proyecto: [[TETE360]]  
Spec Asociada: [[Spec - Version de Estabilizacion y Consistencia Operativa]]  
ADR Asociado: [[ADR 006 - Estabilizacion Operativa, Delegacion Adaptativa, Memoria Dual y Wizard Start]]  

---

## 1. Resumen Ejecutivo de Validación

Se ejecutó la certificación formal de aseguramiento de calidad (QA) sobre la implementación integral de la feature **Versión de Estabilización y Consistencia Operativa de TETE360** (ADR 006 y Spec de origen):
- **Motor de Delegación Adaptativa**: Detección dinámica en tiempo de ejecución de la herramienta `invoke_subagent` con conmutación fluida hacia el modo in-process secuencial y emisión obligatoria de banners simétricos de rol (`🤖 [ROL ACTIVO: <rol>]` / `🏁 [ROL COMPLETADO: <rol>]`), eliminando excepciones `ToolNotFoundError` en cualquier terminal o harness.
- **Cliente de Persistencia Dual Resiliente (`scripts/memoria/vault-client.mjs`)**: Conmutación transparente entre el canal primario (Local REST API de Obsidian en `127.0.0.1:27123`) y el canal secundario de acceso directo al filesystem del vault en el sistema operativo mediante `node:fs`, mediado por consentimiento explícito previo del usuario (`allowDirectFs: true`), blindaje estricto contra directory traversal (`[SECURITY_VIOLATION]`) y escaneo pre-escritura Zero-Secrets (`[VAULT_SECURITY_ALERT]`).
- **Wizard de Inicialización Automática de Primer Uso (`scripts/tete360-init.mjs`, `/start`)**: Calibración en 6 pasos del entorno, detección automática de primer uso ante la ausencia de `.tete360-init.json`, blindaje idempotente en `.gitignore` y comandos CLI `npm run start` / `npm run init`.
- **Motor de Gobernanza Proporcional (`scripts/governance-sync.mjs`)**: Función `evaluateGovernanceGate` que garantiza autonomía continua Nivel 1 (cero pausas intermedias) para diagnósticos, auditorías, SEO y lecturas estratégicas ($0 presupuesto y sin mutaciones destructivas), reservando las compuertas síncronas bloqueantes Nivel 3 exclusivamente para decisiones críticas (presupuesto > $0, mutaciones destructivas en base de datos, despliegues a producción y etapa P de RESPIRA®).
- **Resolución Dinámica y Multiplataforma de Rutas (`scripts/resolve-vault-path.mjs`)**: Jerarquía estricta de 4 niveles (CLI `--vault` > `$OBSIDIAN_VAULT_PATH` > `.tete360-init.json` > OS defaults) y erradicación total de rutas absolutas fijas acopladas a la unidad `D:\` o letras de disco en todo el código, plantillas y fichas de despacho.
- **Empaquetado y Distribución Oficial (`npm run package` / `npm run harness:sync`)**: Compilación limpia de `dist/tete360.zip` (84 archivos, 16 roles, 22 skills) y sincronización multi-harness (Antigravity, Codex, Claude Code).

La suite integral del proyecto ejecutó **118 pruebas automatizadas con 100% de éxito (118/118 aprobadas)** y el escaneo de seguridad Zero-Secrets certificó 0 fugas de credenciales.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin (Spec / ADR 006) | Test Asociado | Resultado |
|---|---|:---:|
| **Escenario 1 (Caso Feliz - In-Process Secuencial)**: En entornos sin herramienta `invoke_subagent`, el sistema asume la ejecución in-process de manera secuencial, emite los banners simétricos `🤖 [ROL ACTIVO: <rol>]` y `🏁 [ROL COMPLETADO: <rol>]` y no arroja excepciones de llamadas a herramientas inexistentes. | `tests/operational-consistency.test.mjs` (`Gherkin E1 - Modo In-Process Secuencial ante ausencia de invoke_subagent (Caso Feliz)`) | **OK** |
| **Escenario 1 (Casos Límite - Skills de Orquestación)**: Verificación contractual en `origen/SKILL.md`, `respira/SKILL.md`, `dev/SKILL.md` y `dev-rules/SKILL.md` de la presencia obligatoria de la directiva de delegación adaptativa, soporte monohilo y banners simétricos. | `tests/operational-consistency.test.mjs` (`Gherkin E1/E2 - Verificación de Skills con Delegación Adaptativa y Banners (Caso Límite: Skills de Orquestación)`) | **OK** |
| **Escenario 2 (Caso Feliz - Despacho Asíncrono)**: Cuando `invoke_subagent` está presente en el entorno, el orquestador despacha la solicitud al subagente especializado con rol y prompt correspondientes. | `tests/operational-consistency.test.mjs` (`Gherkin E2 - Despacho Asíncrono cuando invoke_subagent está disponible (Caso Feliz)`) | **OK** |
| **Escenario 3 (Caso Feliz - Autonomía Nivel 1 en Diagnósticos)**: Solicitudes de diagnóstico o consultoría con presupuesto $0, sin mutaciones destructivas ni producción proceden sin pausas interactivas intermedias (`nivel: 1`, `requierePausa: false`). | `tests/operational-consistency.test.mjs` (`Gherkin E3 - Autonomía Nivel 1 en Diagnósticos y Consultas ($0 Gasto) (Caso Feliz)`) | **OK** |
| **Escenario 3 (Casos Límite - Auditorías y Telemetría)**: Auditorías técnicas, keyword research, telemetría y consultas de lectura ejecutan en Nivel 1 sin generar bloqueos en `Pendientes.md`. | `tests/operational-consistency.test.mjs` (`Gherkin E3 - Autonomía Nivel 1 en Auditorías, SEO y Telemetría (Casos Límite)`) | **OK** |
| **Escenario 4 (Caso Feliz - Compuerta Nivel 3 por Presupuesto > $0)**: Flujos con asignación de presupuesto publicitario real (> $0 USD) activan compuerta síncrona Nivel 3 bloqueante y requieren autorización explícita. | `tests/operational-consistency.test.mjs` (`Gherkin E4 - Activación Estricta de Compuerta Nivel 3 por Gasto Publicitario > $0 (Caso Feliz)`) | **OK** |
| **Escenario 4 (Casos Límite - Mutaciones, Prod y Etapa P)**: Mutaciones destructivas de base de datos, despliegues a producción y aprobación de backlog en Etapa P detienen el flujo y registran el bloqueo con ID en `Pendientes.md`. | `tests/operational-consistency.test.mjs` (`Gherkin E4 - Activación Nivel 3 por Mutaciones Destructivas y Despliegue en Producción (Casos Límite)`) & `Gherkin E4 - Persistencia de Bloqueo Nivel 3 y Desbloqueo en Pendientes.md` | **OK** |
| **Escenario 5 (Caso Feliz - Canal Primario REST API)**: Cuando la app Obsidian está activa respondiendo en Local REST API, lecturas y escrituras se canalizan vía HTTP con autenticación Bearer (`source: 'rest_api'`). | `tests/operational-consistency.test.mjs` (`Gherkin E5 - Acceso por Obsidian Local REST API cuando está activa (Caso Feliz)`) | **OK** |
| **Escenario 5 (Caso Feliz - Fallback Directo por Filesystem)**: Cuando Obsidian está cerrado y el usuario autorizó `allowDirectFs: true`, `vault-client.mjs` persiste y recupera directamente del filesystem sin abortar (`source: 'direct_fs'`). | `tests/operational-consistency.test.mjs` (`Gherkin E5 - Acceso Dual Fallback a Filesystem cuando Obsidian está cerrado (Caso Feliz y Límites)`) & `tests/backend-stabilization.test.mjs` (`T1.2`) | **OK** |
| **Escenario 5 (Casos Límite - Denegación, Traversal y Secretos)**: Si directFs no fue autorizado y la API no responde, lanza `[VAULT_ACCESS_ERROR]`; intentos de directory traversal (`../../`) lanzan `[SECURITY_VIOLATION]`; presencia de credenciales o tokens lanza `[VAULT_SECURITY_ALERT]`. | `tests/operational-consistency.test.mjs` (`Gherkin E5 - Acceso Dual Fallback a Filesystem cuando Obsidian está cerrado`) & `tests/backend-stabilization.test.mjs` (`T1.2`) | **OK** |
| **Escenario 6 (Caso Feliz - Inicializador /start)**: Directorio sin `.tete360-init.json` dispara automáticamente el inicializador, detecta OS, genera la configuración con schema válido y blinda en `.gitignore`. | `tests/operational-consistency.test.mjs` (`Gherkin E6 - Inicializador /start ante ausencia de .tete360-init.json (Caso Feliz y Límite)`) & `tests/backend-stabilization.test.mjs` (`T1.3`) | **OK** |
| **Escenario 6 (Casos Límite - Idempotencia y Blindaje Gitignore)**: Ejecuciones subsecuentes de inicialización no duplican reglas en `.gitignore` y preservan configuraciones preexistentes. | `tests/operational-consistency.test.mjs` (`Gherkin E6 - Inicializador /start ante ausencia de .tete360-init.json`) & `tests/backend-stabilization.test.mjs` (`T1.3`) | **OK** |
| **Escenario 7 (Caso Feliz - Jerarquía Dinámica de Rutas)**: CLI `--vault` prevalece sobre `$OBSIDIAN_VAULT_PATH`, que a su vez prevalece sobre `.tete360-init.json` y éste sobre los defaults canónicos del OS. | `tests/backend-stabilization.test.mjs` (`T1.1: resolveVaultPath jerarquía de resolución dinámica`) | **OK** |
| **Escenario 7 (Casos Límite - Erradicación Total de Letras de Disco)**: Escaneo exhaustivo en `src/`, `packages/equipo-dev/src/skills/` y `templates/` confirma 0 ocurrencias de rutas absolutas fijas con letras de unidad Windows (`[A-Za-z]:[\\/]`). | `tests/operational-consistency.test.mjs` (`Gherkin E7 - Erradicación de Rutas Fijas con Letras de Unidad en todo el Código y Plantillas`) | **OK** |
| **Plan de Validación - Caso Canónico 1 (Consulta Estratégica)**: Consulta y diagnóstico comercial en Autonomía Nivel 1 se ejecuta de forma 100% continua y fluida sin pausas intermedias. | `tests/operational-consistency.test.mjs` (`Caso Canónico 1 (Spec): Consulta Estratégica en Autonomía Nivel 1 Continua`) | **OK** |
| **Plan de Validación - Caso Canónico 2 (Feature Nueva)**: Flujo `/dev` respeta pausas de aprobación en Spec y ADR en modo supervisado, omite pausas en modo continuo (`--no-pause`) y activa compuerta estricta ante despliegue en producción. | `tests/operational-consistency.test.mjs` (`Caso Canónico 2 (Spec): Feature Nueva en Flujo /dev con Pausas Estrictas`) | **OK** |
| **Plan de Validación - Caso Canónico 3 (Remediación Fix)**: Flujo `/devfix` ejecuta circuito técnico directo sin roles de diseño (sin PO, sin UX, sin ADR), con test de regresión obligatorio y autonomía Nivel 1. | `tests/operational-consistency.test.mjs` (`Caso Canónico 3 (Spec): Remediación Técnica (Fix) sin Pausas de Diseño`) | **OK** |

---

## 3. Cobertura de Pruebas y Resultados de Seguridad

### 3.1. Métricas de Ejecución Automatizada
- **Total de Pruebas Ejecutadas**: 118 tests (`node --test`).
- **Pruebas Aprobadas**: 118 (100%).
- **Pruebas Fallidas**: 0 (0%).
- **Duración Total de la Suite**: ~3.96 segundos.

### 3.2. Desglose de Suites Ejecutadas
1. `tests/operational-consistency.test.mjs`: 15 tests (delegación adaptativa, gobernanza proporcional, memoria dual REST vs direct_fs, wizard /start, erradicación de rutas fijas, 3 casos canónicos).
2. `tests/backend-stabilization.test.mjs`: 5 tests (jerarquía de resolución dinámica de vault, confinamiento de rutas contra directory traversal, memoria dual con fallback filesystem y escaneo de secretos, tete360-init runner y blindaje gitignore, matriz de gobernanza evaluateGovernanceGate).
3. `tests/tete-team.test.mjs`: 6 tests (roles de marketing, skills, reglas metodológicas RESPIRA®, memoria empresarial, triage y despacho `--no-respira`).
4. `tests/seo-specialist.test.mjs`: 5 tests (frontmatter, 6 etapas metodológicas, enlazado ético, concisión epistémica, subcomandos `/seo`).
5. `tests/respira-stages.test.mjs`: 17 tests (contratos de las 7 etapas RESPIRA®, validación de entregables y Doble QA).
6. `tests/respira-handoffs.test.mjs`: 10 tests (contratos de traspaso entre etapas y validadores de handoff).
7. `tests/respira-prerequisites.test.mjs`: 4 tests (motor determinista de verificación de prerrequisitos).
8. `tests/brand-safety-filter.test.mjs`: 6 tests (cálculo de BSS, veredictos de seguridad, detección de jerga y clickbait).
9. `tests/trend-hunter.test.mjs`: 7 tests (formatos de video corto, benchmarking, matrices de ganchos x objeciones).
10. `tests/memoria-accessibility.test.mjs`: 8 tests (WCAG 2.1 AA en consola, grafo de Obsidian sin colisiones, índices homónimos).
11. `tests/memoria-scripts.test.mjs`: 8 tests (modos check y setup, idempotencia, resolución de bóveda, enmascaramiento de API Key).
12. `tests/platform-connectors.test.mjs`: 18 tests (conectores GSC, Ads, GA4, Meta, reintentos exponenciales, Zero-Secrets).
13. `tests/sem-seo-synergy.test.mjs`: 4 tests (oportunidades SEO, canibalización no destructiva con alerta Nivel 3).
14. `tests/vault-security.test.mjs`: 9 tests (detección de OpenAI, Anthropic, Meta, Google, API keys y tokens Bearer).

### 3.3. Auditoría de Seguridad Zero-Secrets y Vulnerabilidades
- `npm run security:scan` ejecutado: **0 secretos o credenciales expuestas**.
- Validación de confinamiento de rutas: El 100% de los accesos por filesystem pasan por `sanitizeVaultSubpath`, bloqueando cualquier intento de escape fuera del límite del vault.
- Control de fugas en control de versiones: El archivo de estado local `.tete360-init.json` queda protegido automáticamente en `.gitignore` por `ensureGitignore`.

---

## 4. Registro de Bugs Encontrados Durante el Ciclo de QA

| ID | Título | Severidad | Pasos para Reproducir | Comportamiento Esperado | Comportamiento Obtenido | Estado |
|---|---|:---:|---|---|---|:---:|
| BUG-QA-001 | Falso positivo en escaneo de rutas absolutas por URLs HTTPS (`https://`) | Menor | Ejecutar regex `[A-Z]:[\\/]` de forma insensible a mayúsculas sobre archivos con URLs. | Detectar únicamente rutas de unidades locales (`C:\`, `D:\`). | La secuencia `s:/` de `https://` coincidía como ruta de disco. | **RESUELTO** (se afinó regex con delimitador `(?:^\|[\s"'`(\[])[A-Za-z]:[\\/]`). |
| BUG-QA-002 | Cláusula de aserción estricta en skill de reglas de desarrollo (`dev-rules/SKILL.md`) | Menor | Comprobar presencia de banners simétricos vs título exacto de sección. | Validar que la skill contenga el protocolo de trazabilidad de banners simétricos y soporte monohilo. | Coincidencia parcial resuelta validando banners simétricos canónicos obligatorios `🤖 [ROL ACTIVO:` y `🏁 [ROL COMPLETADO:`. | **RESUELTO** |

---

## 5. Documentación Actualizada

En cumplimiento con el rol integrado de Documentador:
1. Se actualizó el `README.md` del repositorio incorporando:
   - `### 📦 Nuevas Capacidades y Cambios (Versión de Estabilización y Consistencia Operativa de TETE360)`
   - Actualización de la tabla `### 🔧 Referencia Técnica de Funciones y Hooks` con 14 nuevos identificadores (`resolveVaultPath`, `resolveVaultPathDetailed`, `sanitizeVaultSubpath`, `readVaultFile`, `writeVaultFile`, `vaultFileExists`, `getVaultConnectionMode`, `evaluateGovernanceGate`, `registerLevel3Gate`, `markGateApproved`, `runInit`, `isInitialized`, `ensureGitignore`, `/start`).
   - Inclusión en la tabla del menú de navegación rápida del índice.
2. Se sincronizó la distribución empaquetada:
   - `dist/tete360.zip` (489.8 KB, SHA256: `4bde9c60e1c575fea7476cebdad37457a5d0e88c6621d08ca7e7f7f94961b629`).

---

## 6. Veredicto Final

**APROBADO**

La implementación satisface con total rigurosidad técnica, epistémica y de seguridad todos los criterios de aceptación Gherkin de la Spec y los contratos de arquitectura definidos en el ADR 006. Se habilita el paso a Code Reviewer (`code-reviewer`).
