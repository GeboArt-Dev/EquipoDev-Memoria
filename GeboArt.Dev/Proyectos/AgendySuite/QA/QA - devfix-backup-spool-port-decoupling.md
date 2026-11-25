---
tags: [AgendySuite, qa]
feature: devfix-backup-spool-port-decoupling
fecha: 2026-11-23
veredicto: APROBADO
---

# QA - Remediación de Directorio Spool en Windows y Desacoplamiento de Puertos

Proyecto: [[AgendySuite]]
Referencia Técnica: `backend/internal/backup/spool.go`, `backend/internal/backup/orchestrator.go`, `backend/cmd/api/main.go`, `Script/development/dev-start.ps1`, `.env`, `.env.example`

---

## 1. Resumen Ejecutivo de Verificación

Se realizó la validación de aseguramiento de calidad sobre la remediación técnica enfocada en resolver dos incidencias críticas de ejecución en entornos locales Windows:
1. **Error de creación de spool por comillas en `BACKUP_TEMP_DIR`**: Rutas delimitadas con comillas simples o dobles y parsing de duraciones fraccionarias en `BACKUP_INTERVAL_HOURS` (ej. `0.2` = 12 minutos).
2. **Desacoplamiento de puertos entre Go Backend (8089) y Next.js Frontend (3000)**: Eliminación del conflicto cuando Next.js consume `PORT=3000`, asegurando que el backend Go respete `BACKEND_PORT=8089` y `LISTEN_ADDR=0.0.0.0:8089` de forma determinista.

### Resultados de Ejecución
- **Backend Go (`backend/`)**:
  - `go test -v -count=1 ./internal/backup ./cmd/api`: **100% PASS** (18 tests individuales de unidad y regresión).
  - `go test ./...`: **100% PASS** (0 regresiones en todo el backend Go).
  - `go build ./cmd/api`: **100% OK** (Compilación limpia sin advertencias).
- **Frontend Next.js (`frontend/`)**:
  - `node --test src/__tests__/*.test.mjs`: **29/29 PASS** (100% pruebas de frontend en verde).
- **Configuraciones de Entorno**:
  - `.env` y `.env.example`: Verificados con `PORT=3000`, `BACKEND_PORT=8089` y `LISTEN_ADDR=0.0.0.0:8089`.
  - `Script/development/dev-start.ps1`: Pasa correctamente `-p 3000` a `npm run dev`.

---

## 2. Matriz de Cobertura y Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
| :--- | :--- | :--- |
| **[CA1 - Spool Windows 1]** Sanitización de rutas con comillas dobles y simples en `NewSpoolManager` sin fallar en `os.MkdirAll` | `backend/internal/backup/backup_test.go:TestSpoolManagerSanitizeDir` & `backend/internal/backup/backup_remediation_test.go:TestQA_SpoolManager_QuotedWindowsPaths` | **OK** |
| **[CA1 - Spool Windows 2]** Normalización de ruta por defecto ante valores vacíos o de espacios en `BACKUP_TEMP_DIR` | `backend/internal/backup/backup_remediation_test.go:TestQA_SpoolManager_QuotedWindowsPaths/Ruta_vacía` | **OK** |
| **[CA1 - Spool Windows 3]** `InitOrchestrator` absorbe rutas de spool con comillas sin lanzar excepción | `backend/internal/backup/backup_remediation_test.go:TestQA_InitOrchestrator_IntervalAndQuotedTempDir` | **OK** |
| **[CA1 - Spool Windows 4]** Parsing de `BACKUP_INTERVAL_HOURS=0.2` a intervalo exacto de 12 minutos (720s) | `backend/internal/backup/backup_remediation_test.go:TestQA_InitOrchestrator_IntervalAndQuotedTempDir/Fraccionario_0.2_horas` | **OK** |
| **[CA1 - Spool Windows 5]** Parsing de intervalo fraccionario con comillas (`"0.2"`) o espacios adicionales | `backend/internal/backup/backup_remediation_test.go:TestQA_InitOrchestrator_IntervalAndQuotedTempDir/Fraccionario_0.2_horas_envuelto_en_comillas_dobles` | **OK** |
| **[CA2 - Puertos 1]** Coexistencia `PORT=3000` y `BACKEND_PORT=8089` prioriza `BACKEND_PORT` en `resolveListenAddr` | `backend/cmd/api/server_remediation_test.go:TestQA_ResolveListenAddr_PortDecoupling/Coexistencia_PORT=3000_y_BACKEND_PORT=8089` | **OK** |
| **[CA2 - Puertos 2]** Prioridad máxima de `LISTEN_ADDR` explícito (ej: `127.0.0.1:8090`) sobre `BACKEND_PORT` y `PORT` | `backend/cmd/api/server_remediation_test.go:TestQA_ResolveListenAddr_PortDecoupling/LISTEN_ADDR_explícito_tiene_prioridad_máxima` | **OK** |
| **[CA2 - Puertos 3]** Fallback a `PORT` cuando `BACKEND_PORT` no está definido en entornos legados | `backend/cmd/api/server_remediation_test.go:TestQA_ResolveListenAddr_PortDecoupling/Sin_BACKEND_PORT,_utiliza_fallback_a_PORT` | **OK** |
| **[CA2 - Puertos 4]** Fallback por defecto a `8089` ante ausencia total de variables de puerto | `backend/cmd/api/server_remediation_test.go:TestQA_ResolveListenAddr_PortDecoupling/Sin_BACKEND_PORT_ni_PORT,_utiliza_fallback_por_defecto_8089` | **OK** |
| **[CA2 - Puertos 5]** Configuración alineada en plantillas de entorno (`PORT=3000`, `BACKEND_PORT=8089`) | Verificación estática de `.env` y `.env.example` | **OK** |
| **[CA2 - Puertos 6]** Orquestador de arranque local pasa `-p 3000` a `npm run dev` en modo estándar y LAN | Verificación estática de `Script/development/dev-start.ps1` (Línea 139) | **OK** |

---

## 3. Bugs Encontrados

No se identificaron defectos ni regresiones durante la ronda de aseguramiento de calidad. La sanitización de caracteres delimita correctamente los casos borde de rutas de Windows, la lógica matemática de conversión de intervalos fraccionarios es exacta y la jerarquía de precedencia en `resolveListenAddr` desacopla completamente el frontend y backend.

---

## 4. Veredicto Final

**APROBADO**
