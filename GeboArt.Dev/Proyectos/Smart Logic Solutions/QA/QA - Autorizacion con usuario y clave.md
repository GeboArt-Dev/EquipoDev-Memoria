---
tags: [Smart Logic Solutions, qa]
tipo: qa
issue: "#134"
version: 2.12.2
fecha: 2026-12-12
---
# QA - Autorización con usuario y clave (issue #134, v2.12.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Fix: [[Fix - Autorizacion con usuario y clave]]. Rama `fix/134-autorizacion-usuario-clave` (worktree `SLS-wt-134`, sin commit) contra `origin/development` (v2.12.1).

## Veredicto: APROBADO

Sin hallazgos Bloqueantes ni Altos. Quedan 1 hallazgo Medio (verificación visual en navegador real, no ejecutable aquí) y 2 Bajos informativos.

## Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Modal principal solo con resumen, avisos, casilla, motivo y botones; sin «¿Quién autoriza?» | `cierre-caja-estatico.test.js` (estructura del modal, ausencia del texto, sin scroll) y `cierre-caja-pantalla.test.js` | OK |
| 1. «Autorizar y guardar» abre paso de credenciales; usuario prellenado con el login conectado y editable; contraseña vacía | `cierre-caja-reglas.test.js` (`campoInicialCredenciales`, `validarPrincipal`, `validarCredenciales`) + `data-usuario` en vistas | OK |
| 1. Sin desplazamiento a 1366x768 | Prueba estática (sin zona scroll, encabezado compacto). No hay render en navegador real | OK parcial (ver M-1) |
| 2. El usuario escrito define quién autoriza (propia / otra persona) | `esAutorizacionPropia`, `armarAutorizacionPorUsuario` (JS). En SP, `AUTORIZACION_PROPIA = (UID = EJECUTOR_ID)` calculado en servidor, no por el cliente | OK |
| 2. La auditoría registra a la persona correcta | LocalDB: Guardar/Rehacer/Anular reales con autorizador = ejecutor (propia) registran ORIGEN APP con el autorizador correcto | OK |
| 3. Errores de credenciales en el paso de credenciales, sin perder el motivo | `esErrorDeCredenciales` y flujo del modal (estático + reglas) | OK |
| 4. Torre: «N (M con faltante)», con M = 0 texto igual | `Test_Cierre032_Torre_Faltante` y `cierre-caja-estatico.test.js` (S9c) sobre `Dashboard.js` | OK |
| 4. `FALTANTES_AUTORIZADOS_24H` no cambia | LocalDB: valor constante en 1 durante todos los pasos; caso D3 | OK |
| 4. Migración 032 up/down; down restaura el SP de la 031 | LocalDB cadena 030→031→032, down, up (hash MD5 del SP: 031 = down; 032 = up y up repetido) | OK |
| 4. Migración 031 intacta | `git hash-object` up y `git diff` down iguales a `origin/development` (blob `96f38140…`) | OK |

## Riesgos verificados

- **Compatibilidad del ticket (4.º dato).** `SessionHelper` es el único consumidor de `UserData` (`GetUserDataReal`, `GetUserData`, índices 0-2). Los índices 0, 1 y 2 no cambian; `LeerUsuario` devuelve vacío con tickets de 3 datos (`Test_Cierre134_SessionHelper_Usuario`). «Actuar como» usa su propio texto de 3 datos y `GetUsuario` lee siempre el ticket real. Un usuario con `|` en el login se reconstruye con `Skip(3)`. Sin cambio en permisos ni tipo de usuario. OK.
- **Seguridad.** `data-usuario="@SessionHelper.GetUsuario()"` va con la codificación HTML automática de Razor. El JS lee con `.attr` (no `.data`, sin conversión de tipos) y escribe con `.val()`/`.text()`. La contraseña no se prellena ni se registra (sin `console`, `localStorage` ni `sessionStorage`; el SP lee el hash y anula el parámetro). Sin secretos en el diff. OK.
- **Vistas Razor.** `VistasRazorTests` pasa (75 vistas). `aspnet_compiler` sobre copia de `Views` + `bin` + `Web.config`: código 0, sin errores. OK.
- **Aplicación encadenada (LocalDB descartable `qa134_chain`, ya eliminada; no se tocaron `sls018_scratch`, `sls022_*` ni `sls023_vh`).** Esquema de los volcados de `development`, `031.down` y `030.down` para volver a pre-030; luego 030 up, 031 up, 032 up (repetible), casos D1-D4 en verde, 032 down (segundo down = 51394), up otra vez. Flujos reales con los SP de la 031:

  | Paso | CAMBIADOS | CAMBIADOS_FALTANTE | AUTORIZADOS |
  |---|---|---|---|
  | base (filas de los casos) | 5 | 3 | 1 |
  | Guardar fecha pasada con faltante | 6 | 4 | 1 |
  | Guardar fecha pasada sin faltante | 7 | 4 | 1 |
  | Guardar fecha pasada (base para rehacer) | 8 | 4 | 1 |
  | Rehacer con faltante | 9 | 5 | 1 |
  | Anular | 10 | 5 | 1 |
  | 032 down | 10 | columna ausente | 1 |
  | 032 up | 10 | 5 | 1 |
  OK.
- **Notas.** `Notas_Version.js` 2.12.2 con 3 puntos «mejorado» solo para Interno; clave `NOVEDADES.Interno = 2026-12-v2122`; `validar-nota.mjs validar --audiencia usuario --proyecto "Smart Logic Solutions" --version 2.12.2` → válida, 0 infracciones. README con 2078 pruebas y registro v2.12.2. `VERSION` y `AppVersion` siguen en 2.12.1 (los sube el CI). OK.
- **Compilación y suites.** MSBuild Debug de `SLS_MVC.sln`: sin errores. Suite C# (compilada con los mismos archivos que el CI): 2078 aprobados, 0 fallidos. Suite JS completa (`node --test`, incluida WhatsAppBot): 541 pasan, 0 fallan.

## Bugs encontrados

Ninguno Bloqueante, Alto ni Medio funcional.

| ID | Severidad | Descripción |
|---|---|---|
| M-1 | Medio (cobertura) | La ausencia de scroll a 1366x768, el contraste, el lector de pantalla y el gestor de contraseñas con usuario prellenado solo están comprobados con pruebas estáticas y jsdom (las del dev y las mías). Falta una pasada manual en navegador real en staging antes de producción. |
| B-1 | Bajo | `ANULACION` siempre se audita con `FALTANTE = 0`, así que anular un cierre que tenía faltante no suma al «(M con faltante)». Coincide con el diseño documentado y el caso D2; el texto del aviso debe leerse como «cambios con faltante», no «cierres con faltante». |
| B-2 | Bajo | Quien tiene la sesión abierta antes del despliegue verá el campo de usuario vacío hasta volver a entrar (documentado en el Fix). Si escribe su propio login, se envía como «otra persona», pero el servidor deduce `AUTORIZACION_PROPIA` por ID, así que la auditoría queda correcta. Además, si el usuario no tiene el permiso de autorización propia y escribe su login, verá «no válida» en el paso de credenciales (comportamiento correcto). |

## Pendiente fuera de QA

Aplicar la 032 en staging y producción después de la 031; pasada manual de M-1.
