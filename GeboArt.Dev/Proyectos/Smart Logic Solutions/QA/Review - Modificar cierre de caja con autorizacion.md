---
tags: [Smart Logic Solutions, review]
---
# Review - Modificar cierre de caja con autorizacion (issue #122, ADR 011)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Rama `fix/122-cierre-caja-unico` (worktree `SLS-wt-122`, sin commit) · Base `origin/development` v2.11.11 · Fecha 12/12/2026

## Veredicto: **APROBADO** (0 hallazgos bloqueantes)

## Verificación
- C#: 2064 aprobadas y 0 fallidas (`Tests/bin/WhatsAppUnitTests.exe`, binario posterior a los fuentes y con las mismas DLL que la app); la compilación con `csc` del conjunto de archivos del CI dio 0 errores.
- Node: 513 de 513 (las 8 carpetas del CI, incluida `Tests/CierreCaja`).
- Down de la 031: el texto de los 9 SP es igual a `Tests/Referencias/*.pre031.sql` (0 líneas de diferencia), y esas referencias coinciden con los volcados de `origin/development`.
- Volcados UTF-16 con BOM: los 17 SP coinciden con la up. Migraciones 001-030 sin cambios.
- Seguridad: acceso en el servidor (`OnActionExecuting`, Conciliación S-3, SP con el permiso en vivo); autorizador según §4.3 (ACTIVO, único, nivel según P4/P5, mismo mensaje para nombres inexistentes, bloqueo 5/15 más S-1); contraseña sin recortar, convertida en hash y borrada en C# y en el SP, y borrada de la pantalla al cerrar; SQL parametrizado; todo el HTML escapado; `ErroresUsuario` sin `ex.Message`; sin secretos. CSRF = R7 aceptado.
- Concurrencia: candado por fecha más `UPDLOCK`, índice único filtrado `UX_CIERRE_CAJA_FECHA_VALIDO`, sello recalculado dentro de la transacción, auditoría inmutable (triggers) y rechazos auditados después del ROLLBACK.
- AGENTS.md: novedades 2.12.0, clave del Tutor `2026-12-v2120`, README, tests sin versión fija y CI con los tests nuevos; el commit debe ser `feat(...)`.

## Hallazgos
- [Importante] `mssql_database/Migrations/031_cierre_caja_autorizacion.up.sql:954-956,972` - En `sp_Cierre_Caja_Anular`, el 51135 que sale al releer con bloqueo (dos anulaciones a la vez) no se registra como `RECHAZO_CONCURRENCIA`: el CATCH solo audita 51127 y 51132. | Impacto: falta un rechazo de concurrencia en la auditoría. | Solución: `IF @NUM IN (51127, 51132, 51135)` en el CATCH, más volcado, caso SQL y test C#.
- [Importante] `.github/workflows/backend-iis-deploy.yml:478` - Un push a `development` aplica la 031 automáticamente en staging; las compuertas 51303 y 51304 harán fallar el despliegue si esa base tiene otros duplicados. | Impacto: despliegue a staging bloqueado. | Solución: ejecutar C-PRE-1 y C-PRE-2 contra la base de staging antes del merge.
- [Menor] `CapaPresentacionAdmin/Views/Factura_Reporte/Factura_Reporte.cshtml:68` y `Js/Factura_Reporte/Conciliacion_Pago.js:58` - La tarjeta de Conciliación se muestra a Internos sin acceso al cierre, que reciben un 403 mostrado como error de DataTables. | Impacto: experiencia de uso (R8). | Solución: mostrar la tarjeta solo con `CIERRE_CAJA || HOME_ADMINISTRATIVO` y manejar el 403 en `ajax.error`.
- [Menor] `mssql_database/Tables/` - Falta el volcado de `fn_Cierre_Caja_Largo_Texto`. | Impacto: volcados incompletos. | Solución: añadir `dbo.fn_Cierre_Caja_Largo_Texto.UserDefinedFunction.sql` (UTF-16 con BOM).
- [Menor] `CapaNegocio/CN_Cierre_Caja.cs:43` y `031...up.sql:222` - En Guardar con fecha pasada el motivo solo lo valida el SQL, que acepta espacios Unicode (por ejemplo U+2003). | Impacto: motivo vacío posible llamando directamente a la API. | Solución: en `Cierre_Caja_Guardar`, exigir `ReglasCierre.TextoValido(Motivo)` cuando la fecha es anterior a hoy (`MOTIVO_CORTO`).
- [Menor] `Js/Cierre_Caja/Cierre_Caja_Autorizacion.js:16`, `Cierre_Caja_Detalle.js:41`, `Cierre_Caja_Impresion.js:36` - El CSS de `#ccEstilos` está repetido 3 veces. | Impacto: mantenimiento. | Solución: exportar `ESTILOS` desde `CierreCajaAutorizacion` y reutilizarlo.

## Riesgos de despliegue (aceptados en el ADR)
- R2: solo los administradores operan hasta ejecutar `031_permisos_cierre_iniciales.sql`. El script es seguro: vista previa con `@CONFIRMAR=0`, una sola transacción, sin IDs fijos ni contraseñas, y escribe `LOG_EVENTOS`.
- R9: el SP de compatibilidad `sp_Cierre_Caja_Insertar` (app anterior) permite un faltante sin autorización durante la ventana.
- R5: caché de permisos de 2 minutos por servidor.
- Rendimiento: `fn_Cierre_Caja_Totales` filtra con `TRY_CONVERT`, que no usa índices (heredado de la 030); proponer un issue para una columna calculada e indexada.

## Seguimiento
- 12/12/2026: el orquestador manda corregir el Importante 1 y los 4 Menores antes del commit (la 031 no está aplicada en ningún entorno). El Importante 2 queda como paso previo al merge (consultas C-PRE-1 y C-PRE-2 en staging).
- 12/12/2026: verificación del delta APROBADA (Importante 1 y Menores 3-6 resueltos; CHECK con WITH CHECK segura porque FALTANTE_AUTORIZADO nace en 0; volcados UTF-16 con BOM). C# 2068 y node 516 en verde. Queda el Importante 2 (C-PRE-1 y C-PRE-2 en staging) antes del merge.
- 12/12/2026: revisión del **Anexo A (duplicados históricos)** APROBADA, sin bloqueantes ni importantes. Up seguro e idempotente sobre producción (solo escribe FECHA_DIA y LEGADO; CHECK de LEGADO no puede fallar), down idéntico a la 030, concurrencia de Rehacer con legados correcta, auditoría por fila. M-1 de QA (FECHAS_DUPLICADO_LEGADO sin filtro de estado) se mantiene: es intencionado y coherente con los indicadores. Menor: 51142 fuera de la transacción frente a 51132 dentro, conforme al ADR. C# 2071 y node 533 en verde.
