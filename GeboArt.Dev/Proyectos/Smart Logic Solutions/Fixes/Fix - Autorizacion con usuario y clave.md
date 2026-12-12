---
tags: [Smart Logic Solutions, fix]
tipo: fix
issue: "#134"
rama: fix/134-autorizacion-usuario-clave
version: 2.12.2
fecha: 2026-12-12
---
# Fix - Autorización con usuario y clave (issue #134, v2.12.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Antecedentes: ADR 011 (#122), [[Decisiones/Decision - Frontend cierre con autorizacion]]. Worktree `SLS-wt-134`, sin commit (el commit será `fix:`).

## Causa
Al probar la 2.12.0 en staging (cierre del 10/12) el dueño vio que en el modal de autorización había que desplazarse para llegar a la contraseña y que preguntaba «¿Quién autoriza?» (Autorizo yo / Autoriza otra persona). Además pidió (opción B) que el aviso de la Torre de control «Cierres de caja modificados o anulados» diga cuántos de esos cierres tienen faltante.

## Cambio
**Modal de autorización (dos pasos, un solo modal Bootstrap)**
- Ventana principal: resumen antes/después, avisos (faltante, día anterior), casilla «también se anularán los cierres N.º…», motivo, Cancelar y «Autorizar y guardar». Se quitó el «¿Quién autoriza?» y el encabezado es compacto (icono y título en una fila) sin zona con scroll, para 1366x768.
- «Autorizar y guardar» valida motivo y casilla y muestra, dentro del mismo modal, la ventana pequeña de credenciales (`.cc-cred`, 420 px): Usuario (login del conectado, editable), Contraseña (foco inicial, botón Mostrar), Cancelar, Autorizar y una línea con la regla de quién autoriza y el bloqueo de 5 fallos. Se eligió un solo modal con dos paneles y no dos modales apilados, porque Bootstrap 5 no soporta modales apilados (los dos focus trap se pelean).
- Cancelar y Escape en la ventana pequeña vuelven a la principal sin perder motivo ni casilla; Escape en la principal cierra. Enter envía en cada paso. Foco atrapado por Bootstrap y devuelto al disparador al cerrar. `aria-labelledby` y `aria-describedby` cambian con el panel.
- **Quién autoriza lo define el usuario escrito:** si coincide con el conectado (trim y sin distinguir mayúsculas) se envía `{ propia: true, clave }`; si no, `{ propia: false, usuario, clave }`. Es el contrato de la 031 sin cambios.
- Errores de credenciales (`AUTORIZACION_NO_VALIDA`, `AUTORIZACION_BLOQUEADA`, `SIN_PERMISO`/403, red): en la ventana pequeña, junto a la contraseña, en una región `role="alert" aria-live="assertive"`; la contraseña se borra y el foco vuelve a ella (al usuario si es bloqueo). Los demás errores (concurrencia, datos cambiados, motivo, faltante, duplicado) vuelven a la ventana principal como antes.

**Login del usuario conectado**
- No había un login en la sesión: el ticket de acceso solo llevaba `ID|Tipo|Empresa` y `Identity.Name` es el nombre completo. `AccesoController` guarda ahora el usuario escrito al entrar como cuarto dato del ticket cifrado (`SessionHelper.ArmarUserData` / `LeerUsuario` / `GetUsuario`) y las vistas Cierre_Caja e Historial lo exponen en `data-usuario`. Los tickets emitidos antes del despliegue dan vacío: el usuario se escribe a mano (y se envía como «otra persona» aunque sea el propio) hasta que la persona vuelva a entrar. No se escribe ninguna contraseña en ningún sitio.

**Backend de cierres: sin cambios.** El SP `sp_Cierre_Caja_Autorizacion_Verificar` y el controlador ya aceptaban `propia` o `usuario`; deducir la autorización propia en el cliente evita tocar la 031 (ya aplicada en staging).

**Torre de control (opción B del dueño)**
- Migración nueva **032_cierre_caja_torre_faltante** (comprobado: no existe ninguna 032 en las ramas remotas; la 032 estaba reservada para el retiro parcial #130, que no está implementado: si #130 llega después deberá usar la 033). Es solo `CREATE OR ALTER` de `sp_Dashboard_Administrativo` y añade `CIERRES_CAMBIADOS_FALTANTE_24H`: filas de `CIERRE_CAJA_AUDITORIA` de las últimas 24 h con `FALTANTE = 1` y acción `MODIFICACION`, `ANULACION` o `CREACION_FECHA_PASADA` (las mismas que `CIERRES_CAMBIADOS_24H`, sin la migración). `FALTANTES_AUTORIZADOS_24H` no cambia. La 031 no se tocó. Compuertas 51305 (up) y 51394 (down); el down restaura exactamente el SP de la 031.
- `Dashboard.js` muestra «Cierres de caja modificados o anulados: 3 (2 con faltante)» y, con 0 con faltante, el texto de siempre. El procesamiento por Dapper no necesitó cambios en `CD_Dashboard` (mapea por nombre a `Dashboard_Atencion.CIERRES_CAMBIADOS_FALTANTE_24H`).

## Archivos
- JS: `Js/Cierre_Caja/Cierre_Caja_Autorizacion.js`, `Cierre_Caja_Reglas.js`, `Cierre_Caja.js`, `Cierre_Caja_Historial.js`, `Js/Dashboard/Dashboard.js`, `Js/Notas_Version.js`, `Js/Tutor.js` (clave `2026-12-v2122` para Interno).
- C# y vistas: `Filters/SessionHelper.cs`, `Controllers/AccesoController.cs`, `Views/Cierre_Caja/Cierre_Caja.cshtml` y `Historial.cshtml` (atributo `data-usuario`), `CapaEntidad/Dashboard_Administrativo.cs`.
- SQL: `Migrations/032_cierre_caja_torre_faltante.up.sql` y `.down.sql`, volcado UTF-16 `Store Procedure/dbo.sp_Dashboard_Administrativo.StoredProcedure.sql`, `tests/032_cierre_caja_torre_faltante_casos.sql`.
- `README.md` (registro de cambios v2.12.2, 2078 pruebas).

## Pruebas
- Node (`Tests/CierreCaja`): reglas nuevas (`esAutorizacionPropia`, `armarAutorizacionPorUsuario`, `validarPrincipal`, `validarCredenciales`, `esErrorDeCredenciales`, `campoInicial*`), estructura del modal (sin «¿Quién autoriza?», ventana pequeña, `aria-live`, `autofocus`, sin scroll), flujo del JS, `data-usuario` y el texto del aviso de la Torre (S9c). 541 de JS en verde (la suite completa del CI).
- C#: `Test_Cierre032_Torre_Faltante` (la 032 solo añade la columna, down = 031, compuertas, sin tocar tablas, entidad y JS) y `Test_Cierre134_SessionHelper_Usuario`; el test de volcados compara el SP del dashboard con la 032. 2078 en verde; MSBuild Debug de `SLS_MVC.sln` sin errores.
- Verificación adicional fuera del repositorio: el modal real (jQuery 3.7.1 y Bootstrap 5.3.8 en jsdom) con el flujo completo (abrir, validar, credenciales, Mostrar, Cancelar, Escape, propia/otra, error de credenciales, concurrencia, bloqueo, 403, éxito y foco devuelto): todo correcto. La 032 y los casos D1-D4 en una LocalDB descartable con stubs (up, up repetido, down sin aplicar = 51394, casos, down y up): correcto.

## Pendiente o sin probar
- Navegador real: maquetación en 1366x768, contraste, lector de pantalla y el gestor de contraseñas con el campo de usuario prellenado.
- Aplicar la 032 en staging y producción (después de la 031) y ejecutar los casos D1-D4 solo en una base desechable.
- Quien ya tenía sesión al desplegar debe volver a entrar para que el usuario se prellene.

## Correcciones tras revisión
Revisión APROBADA con 4 hallazgos, aplicados en el mismo worktree (sin commit).
- **I-1:** `AccesoController` guarda en el ticket `oLogin.Usuario` (el `USUARIO` que devuelve `sp_ValidarAcceso`, mapeado por nombre a `Login.Usuario`) y no el texto crudo del formulario. `SessionHelper.ArmarUserData` limita el login a 50 caracteres. Test 134 ampliado (80 caracteres se recortan a 50, 50 se conservan, el controlador usa `Login.Usuario`).
- **M-1:** `volverAPrincipal` solo pasa `ERROR` a `INICIAL`; `BLOQUEADO` se mantiene hasta que cambie el usuario, y al reabrir las credenciales se vuelve a mostrar el aviso de bloqueo. Probado en jsdom y con test estático (S2f).
- **M-2:** el texto de `#ccAutCredError` se escribe con `setTimeout` de 100 ms tras vaciarlo (con temporizador cancelable), para que el lector de pantalla anuncie un error repetido.
- **M-3:** `#ccAutClave` y `#ccAutUsuario` incluyen `ccAutCredDesc` en `aria-describedby`.
- Resultados: MSBuild Debug sin errores; C# 2078 aprobadas, 0 fallidas; JS 542 aprobadas (una prueba nueva, S2f); README actualizado (542 de JS).
