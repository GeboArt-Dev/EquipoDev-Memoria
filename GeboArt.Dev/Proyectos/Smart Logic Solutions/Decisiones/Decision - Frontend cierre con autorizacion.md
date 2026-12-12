---
tags: [Smart Logic Solutions, decision]
---
# Decision - Frontend cierre con autorizacion (ADR 011, issue 122)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `fix/122-cierre-caja-unico` (worktree `SLS-wt-122`), sin commit.

## Que se hizo
- Cinco modulos JS nuevos en `Js/Cierre_Caja/` (UMD, probables con `node --test`): Reglas, Ticket, Autorizacion, Impresion y Detalle. `Cierre_Caja.js` e `Historial.js` reescritos.
- `Cierre_Caja.cshtml`: aviso de cierre existente (Ver, Rehacer, Anular, Reimprimir), valores guardados sin ceros, modo Rehacer con "antes/ahora", bloque de dias anteriores con una linea por fecha y lista desplegable, faltante con observacion obligatoria, id de observaciones corregido (`txtObservaciones_Cierre_Caja`), `fechaGenerada` de la 030 conservado.
- Modal unico de autorizacion (Bootstrap 5): motivo de 10 o mas caracteres con contador, "Autorizo yo" o "Autoriza otra persona", clave sin recortar, borrada al fallar y al cerrar, nunca a consola ni almacenamiento, errores por codigo (incluido bloqueo de 15 minutos y concurrencia), Escape bloqueado solo al enviar y foco devuelto al disparador.
- Historial: insignias Valido, Cerrado y Anulado con enlace de reemplazo, filtro Mostrar (Validos por defecto), indicadores solo de cierres validos con nota, pestana de auditoria antes/despues, colores AA (`*-emphasis`).
- Ticket: un solo generador (se eliminan `_Cierre_Caja_Imprimir.cshtml` y la copia de `Conciliacion_Pago.js`); marcas ANULADO y MODIFICADO, FALTANTE AUTORIZADO, numero de cierre, firmas con nombre (mismo nombre en autorizacion propia), dias anteriores por fecha, selector "Solo resumen" (defecto) o "Resumen con detalle de facturas".
- Conciliacion, Torre de control (avisos de 24 h) y pantalla de permisos (las dos casillas solo para administradores, Autorizar exige Cierre de caja).
- Novedades 2.12.0 en `Notas_Version.js` (validadas con el validador del skill release-notes), clave `2026-12-v2120` en `Tutor.js`, README (version, registro de cambios, seccion 15, nota de despliegue con C-PRE-1 a C-PRE-4 y el script 031 de permisos iniciales), registro de `Tests/CierreCaja` en el CI.

## Desviaciones del ADR y del UX
1. Modales y ticket se construyen desde JS, no con los parciales `_Cierre_Caja_Autorizacion.cshtml` y `_Cierre_Caja_Imprimir_Opciones.cshtml` del ADR: evita duplicar marcado en tres vistas cargadas por AJAX.
2. Cierre antiguo sin lista guardada: se oculta la opcion y se muestra un aviso con un unico boton "Imprimir resumen" (ADR 2.6), en lugar de la opcion deshabilitada que pedia el encargo.
3. Un solo modal Bootstrap a la vez: Detalle se cierra antes de abrir Anular, Rehacer o Reimprimir (el UX pedia Anular encima del detalle).
4. Guardar y Rehacer muestran un aviso en linea (no un swal) para no solaparse con el dialogo de impresion; el texto es "Cierre N.º X guardado." y la impresion se ofrece despues.
5. Rehacer desde el Historial pasa por `window.SLS_CierreRehacerPendiente` y `SLS_Abrir_Modulo`.
6. En el reporte impreso de Conciliacion se conservan las clases `text-info` y `text-warning` pero con colores AA (#055160 y #664d03).

## Pruebas
- Node: 512 en verde (56 nuevas en `Tests/CierreCaja`; se reescribieron `cierre-fecha-recepcion` y `recibo-pago-parcial`, que cargaban el JS antiguo).
- C#: 2058 en verde, 0 fallidos. MSBuild Debug de `SLS_MVC.sln` sin errores.
- Una correccion: `Usuario.js` no puede usar jQuery al cargar (prueba `carga-jquery-diferida`), por eso el enlace de permisos usa un `change` nativo.

## Sin probar (hace falta navegador)
Foco atrapado, Escape y retorno de foco reales de Bootstrap; interaccion de swal con los modales; bloqueador de ventanas emergentes en la impresion asincrona; maquetacion y vista movil; impresion termica de 80 mm; `maxDate` del datepicker; orden de carga de scripts con F5 directo; el parcial de permisos con un usuario no administrador.
