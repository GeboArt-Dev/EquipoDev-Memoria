---
tags: [Smart Logic Solutions, qa]
---
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

# QA - Facturas API: borrado al listar y visibilidad (v2.4.7)

Worktree `agent-adc03d2520bbc0007`. Fix: [[Fix - Facturas-API-Borrado-y-Visibilidad]].

## Verificacion

| Criterio | Test asociado | Resultado |
|---|---|---|
| A1 Listar ya no borra | Revision estatica del up (sin DELETE) + `Test_FacturasApi016_*` + SQL C1 | OK |
| A2 Firma compatible antes y despues de la migracion | Revision de `CD_Api_Factura.cs` | FALLA (BUG-1) |
| B1 `Actualizar_Estado` =2 crea PENDIENTE con ESTADO=1 (Delivery y Envios), visible en `*_Consultar_H_A` | `Test_FacturasApi016_*` + SQL C2/C3 | OK (estatico; SQL pendiente de ejecutar por el dueno) |
| B2 Correccion de datos solo PENDIENTE/ESTADO=0 de FACTURA_API, misma empresa, transaccional, sin borrar | SQL C6 + revision | OK con reserva (BUG-2) |
| B3 Sin colision con `sp_Recepcion_Recibir` / asignacion / liquidacion | Revision 004/008 + SQL C5 | OK |
| C Migracion 016 up/down, `validate` | `DbMigrator validate`: 15 migraciones validas | OK |
| C2 016 vs 015 del checkout principal | Nombres y objetos | OK |
| D Notas 2.4.7 (Notas_Version.js, Tutor.js, README), tests sin fijar version | `Tests/Notas` | OK |
| E Compila + suites | MSBuild Debug sin errores; C# 114/114; JS (Etiquetas+Notas+Liquidacion) 117/117 | OK |

Detalle de B3: `sp_Recepcion_Recibir` solo actua sobre `ESTADO_TEXTO IN ('DESPACHADA','FACTURADA')`, asi que no toca las PENDIENTE de la API; pone ESTADO=1, el mismo valor que ahora nace la API. Las consultas con filtro `ESTADO=1` son solo las dos `_H_A`.

Detalle de C: 016 no choca con 015 (la 015 solo toca `sp_SLS_WhatsApp_ActualizarUbicacionEntrega` y `sp_SLS_WhatsApp_ConfirmarEntregaCliente`; 016 toca los dos `sp_Api_Factura_*`). La numeracion queda con hueco 015 en el worktree y se resuelve al fusionar. 016 empieza por `/*`, ASCII, sin BOM, como 011-015 (001-010 si llevan BOM). Los volcados de `Store Procedure` cambiaron.

## Bugs

### BUG-1 (Alta, bloqueante): `@FECHA_ACTUAL` movido al metodo equivocado
- Archivo: `CapaDatos/CD_Api_Factura.cs`. El diff agrega `parametros.Add("@FECHA_ACTUAL", ...)` en `Api_Factura_Consultar` (llama a `sp_Api_Factura_Consultar`) y lo quita de `Api_Factura_Listar_Admin`.
- `sp_Api_Factura_Consultar` solo declara `@EMPRESA_ID`, `@TOKEN_SEGURIDAD`, `@ESTADO` (volcado y ninguna migracion lo cambia). Pasarle `@FECHA_ACTUAL` produce "procedure has too many arguments": se rompe el endpoint publico de la API (`Api_FacturaController` -> `Api_Factura_Consultar`) que hoy funciona, antes y despues de la migracion.
- `Listar_Admin` sin `@FECHA_ACTUAL` antes de aplicar la 016: el SP viejo declara `@FECHA_ACTUAL DATETIME = GETDATE` (valor por defecto invalido, es un literal), por lo que el DELETE/DATEDIFF falla y la lista no abre hasta aplicar la migracion. Incumple "compatible antes y despues".
- Esperado: `@FECHA_ACTUAL` se sigue enviando en `Api_Factura_Listar_Admin` y NO se envia en `Api_Factura_Consultar`. Obtenido: al reves.
- Por que los tests no lo detectaron: `Test_FacturasApi016_*` solo comprueba que `"@FECHA_ACTUAL"` aparezca en algun lugar del archivo. Reforzar para que lo exija dentro del cuerpo de `Api_Factura_Listar_Admin` y lo prohiba en `Api_Factura_Consultar`.
- Reproducir: `git diff HEAD -- CapaDatos/CD_Api_Factura.cs`.

### BUG-2 (Media, decision de negocio): la correccion de datos puede des-ocultar facturas ocultadas a proposito
`sp_Factura_Delivery_Estado` / `sp_Factura_Envios_Estado` alternan ESTADO 1/0 como visibilidad. Una factura de la API PENDIENTE que un usuario oculto a proposito (ESTADO=0) es indistinguible de una creada oculta por el bug y el up la vuelve a mostrar. Tambien afecta a una manual PENDIENTE/0 cuyo NFACTURA+EMPRESA coincida con un FACTURA_API. No toca FACTURADA/0 (cubierto en SQL C6). Recomendado: que el dueno revise el conteo con un SELECT previo en development/produccion antes de aplicar.

### Observaciones (sin bloquear)
- Pendiente de negocio ya declarado: plazo de limpieza; `FACTURA_API` crece sin limite.
- El `.down` restaura `@FECHA_ACTUAL DATETIME = GETDATE` tal cual el original (defecto invalido pre-existente).

## Script SQL para development
`mssql_database/tests/016_facturas_api_casos.sql` (BEGIN TRAN/ROLLBACK, `SET XACT_ABORT ON`, `THROW 51016`, ASCII sin BOM). Casos C1-C6. No se pudo ejecutar aqui (sin BD); lo ejecuta el dueno con la 016 aplicada. Su C3 toma las columnas de las `_H_A` con `sys.dm_exec_describe_first_result_set_for_object` y asume NFACTURA en la columna 5 del resultado.

## Veredicto
**RECHAZADO** en la primera pasada (BUG-1). Ver Revalidacion: veredicto vigente APROBADO.

## Revalidacion
- BUG-1 corregido: `@FECHA_ACTUAL` solo se envia en `Api_Factura_Listar_Admin`; `Api_Factura_Consultar` ya no lo lleva (diff de CD_Api_Factura.cs solo cambia comentario). Los tests extraen el cuerpo de cada metodo (`CuerpoMetodoCs`) y exigen presencia en Listar y ausencia en Consultar. OK.
- BUG-2 corregido: la 016 up/down solo cambia SP (sin UPDATE/DELETE/INSERT de datos). `mssql_database/scripts/016_facturas_api_reactivar_ocultas.sql`: ASCII sin BOM, vista previa SELECT + conteos, UPDATE comentado en transaccion con las mismas condiciones (PENDIENTE/ESTADO=0, existe en FACTURA_API misma empresa), sin DELETE. OK. El caso C6 de `tests/016_facturas_api_casos.sql` ahora valida las sentencias de ese script.
- Criterios A-E: sin cambios respecto a la primera pasada, todos OK. `DbMigrator validate`: 15 migraciones validas. MSBuild Debug sin errores. Suite C# 114/114. JS 117/117.
- Pendiente fuera de QA: el dueno ejecuta `tests/016_facturas_api_casos.sql` en development (no hay BD aqui).

## Veredicto tras Revalidacion 1
APROBADO (superado por Revalidacion 2).

## Revalidacion 2 (archivado de antiguas)
Verificado OK: particion bandeja/archivadas con corte rodante `GETDATE()-N dias` (bandeja = ESTADO=1 o FECHA_REGISTRO >= corte; archivadas = ESTADO<>1 y FECHA_REGISTRO < corte; disjuntas y complementarias salvo BUG-3); limite de N (clave 1..3650, 7 por defecto; `FacturasApi_DiasRecientes=7` sin secretos; AppVersion intacto en 2.4.6); rango Hasta inclusivo (`< Hasta+1`); el DELETE no existe; `DbMigrator validate` 15 OK; MSBuild Debug sin errores; C# 118/118; JS 117/117; 016 y script de casos ASCII sin BOM; precondicion "Aplique primero la migracion 016" presente; Notas 2.4.7 e `Interno: v247` correctos; sin tocar VERSION/Web.config AppVersion; API publica (`sp_Api_Factura_Consultar`) sin cambios.

### BUG-3 (Media): facturas no pendientes con FECHA_REGISTRO NULL quedan inaccesibles
`FACTURA_API.FECHA_REGISTRO` es NULL-able (el DEFAULT getdate() no protege filas antiguas ni inserts con NULL). Con `@DIAS_RECIENTES` informado, una fila con ESTADO<>1 y FECHA_REGISTRO NULL no cumple ni `FECHA_REGISTRO >= corte` ni `FECHA_REGISTRO < corte` (NULL): no sale en bandeja ni en archivadas. Incumple "bandeja + archivadas = todas". Correccion: tratar NULL como antigua (`ISNULL(FA.FECHA_REGISTRO, '19000101')` en ambas ramas) y anadir caso C1b.

### BUG-4 (Baja): fechas Desde/Hasta sin validacion
`ParsearFechaApi` ignora en silencio un formato invalido (devuelve sin filtro) y Desde > Hasta devuelve lista vacia sin aviso; ni el controlador ni el JS validan ni informan (Factura_API.js solo copia los valores). Esperado: rechazar con mensaje (Desde > Hasta, formato distinto de yyyy-MM-dd) o corregir el rango.

### BUG-5 (Baja, documentacion): README desfasado
README declara 115 pruebas (dos lugares); la suite real es 118. AGENTS.md exige el numero de pruebas correcto en el README.

### Observacion: compatibilidad con SP antiguo
`CD_Api_Factura.Api_Factura_Listar_Admin` ahora envia 4 parametros nuevos; con el SP antiguo (sin 016 aplicada) la lista falla con "too many arguments". Antes de la 016 el codigo ya no es compatible; aceptable solo si la migracion se aplica antes de activar el nuevo binario (el flujo de deploy empaqueta DbMigrator, orden no verificado aqui). La API publica no se ve afectada.

## Veredicto tras Revalidacion 2
RECHAZADO (superado por Revalidacion 3) (BUG-3 bloquea el criterio "ninguna factura inaccesible"; BUG-4 y BUG-5 a corregir en la misma vuelta).

## Revalidacion 3
- BUG-3 corregido: `ISNULL(FA.FECHA_REGISTRO,'19000101')` en ambas ramas, en la 016 up y en el volcado de `Store Procedure`; el caso C1b agrega una fila no pendiente con FECHA_REGISTRO NULL que debe salir en archivadas (3 de 3). Bandeja + archivadas = todas. OK.
- BUG-4 corregido: `ValidarRangoFechasApi` (formato yyyy-MM-dd y Desde <= Hasta) devuelve `success=false` + mensaje sin consultar; el JS avisa con `Global.notificar_warning` (SweetAlert) si Desde > Hasta y no pide la lista. OK.
- BUG-5 corregido: README declara 119 pruebas; la suite real es 119/119. OK.
- Despliegue verificado en `.github/workflows/backend-iis-deploy.yml`: `DbMigrator up` (staging l. 384-402, produccion l. 725-743) precede a "Deploy package with Web Deploy" (l. 404 y 745) y falla el job si la migracion falla. La observacion de compatibilidad con SP antiguo queda cerrada para el flujo CI.
- Regresion: `DbMigrator validate` 15 OK; MSBuild Debug sin errores; C# 119/119; JS 117/117; 016 y script de casos ASCII sin BOM. El script SQL sigue sin ejecutarse aqui (lo corre el dueno en development).

## Veredicto vigente
**APROBADO**
