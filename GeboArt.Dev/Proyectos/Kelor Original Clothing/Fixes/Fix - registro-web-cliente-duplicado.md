---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: el registro web de un cliente existente duplicaba la fila en CLIENTE

- **Fecha**: 2026-10-25
- **Tipo**: Remediación Rápida (Bugfix) — versión 1.1.2
- **Estado**: Resuelto y Verificado (QA APROBADO y code-reviewer APROBADO, ronda 3)
- **Rama**: `fix/riesgos-seguridad-registro` (backend, frontend, DataBaseMs)
- **PR**: backend #228, frontend #228 (versión), DataBaseMs #13 (fusionado en `master`)
- **Contrato**: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 009 - checkout-registro-cliente-existente-estado]]

## 1. Diagnóstico y Causa Raíz (RCA)
`CLIENTE_INSERTAR_TIENDA_WEB` decidía "cliente existente" con `CLIENTE_CONSULTA_ACTIVO_WEB`, que filtra `ACTIVO=1` y hace 3 INNER JOIN (comprobante fiscal, vendedor, nivel de precio). Un cliente inactivo (caso `18492019391`: CODIGO_ID 15769 inactiva) o uno al que le faltaba un join no se veía → `NO_ENCONTRADO` → INSERT de una segunda fila (15771). La segunda defensa (`ClienteConflictoIdentidadExiste` y el `NOT EXISTS` del SP) compara cadenas crudas y no detecta formatos distintos de teléfono.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `DataBaseMs/migrations/2026-10-29_cliente_consulta_identidad_web.sql` (+ rollback, SP y `tests/cliente_consulta_identidad_web.sql`): SP de solo lectura `CLIENTE_CONSULTA_IDENTIDAD_WEB` (activos e inactivos no anulados, sin joins, incluye `DIRECCION`).
  - `backend/CapaDatos/CD_Clientes.cs`, `CapaNegocio/CN_Clientes.cs`: nueva consulta; lanza la excepción en lugar de tragarla.
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs`:
    - `ClassifyRegistroIdentidad` usa todas las filas y prefiere la activa; un inactivo → `VALIDACION_ASESOR_REQUERIDA` (registro: `ACTIVAR_CUENTA_EXISTENTE`, sin INSERT); un inactivo nunca habilita OTP ni `CUENTA_WEB_EXISTENTE`; exacto inactivo + otra fila activa → asesor sobre la fila activa.
    - OTP verificar/confirmar (`FindClienteByCorreoCelular` → `FindActiveExacto`) usan la misma fuente: se elimina el bucle OTP → "crear cuenta" → registro.
    - Falla cerrado ante error de BD (mensaje genérico en JSON, `Trace.TraceError` sin datos personales).
    - La búsqueda anónima previa al OTP ya no devuelve `DIRECCION`.
    - Seam de pruebas `RegistroIdentidadesProvider` `internal` (`InternalsVisibleTo("KelorMVC.Tests")` en `Properties/AssemblyInfo.cs`).

## 3. Test de Regresión Obligatorio
- **Archivos de prueba**: `tests/KelorMVC.Tests/Services/RegistroClienteExistenteTests.cs`, `tests/KelorMVC.Tests/Services/RegistroFailClosedQaTests.cs`
- **Comprobación**: cliente inactivo → `ACTIVAR_CUENTA_EXISTENTE` sin INSERT; empate real 15769 inactiva / 15771 activa → `OTP_REQUERIDO`; cliente activo sin joins completa la búsqueda OTP; exacto inactivo + teléfono o correo activo → asesor sobre la fila activa; fallo de BD en registro, OTP y confirmar → JSON genérico sin INSERT. QA verificó que fallan con el código previo (5 tests con el filtro `ACTIVO`, 1 con la búsqueda OTP antigua, 4 con la lógica de la ronda 2).

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultado**: APROBADO (363/363, 0 fallos; antes 346)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (3 rondas). Informe: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-registro-cliente-duplicado]].
- **Despliegue (H-1)**: aplicar la migración 2026-10-29 en cada entorno **antes** del backend; si no, el registro web falla cerrado para todos.
- Pendientes derivados en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]] (sección "Registro de clientes").

Proyecto: [[KOC]]
