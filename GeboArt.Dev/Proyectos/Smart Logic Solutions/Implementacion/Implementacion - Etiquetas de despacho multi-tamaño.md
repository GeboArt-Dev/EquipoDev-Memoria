---
tags: [SLS, implementacion]
tipo: implementacion
fecha: 2026-12-04
estado: implementado-pendiente-QA
---

# Implementación - Etiquetas de despacho multi-tamaño

Proyecto: [[SLS]] · ADR: [[ADR 003 - Etiquetas de despacho multi-tamaño|ADR 003]] · Spec: [[Spec - Etiquetas de despacho multi-tamaño|Spec]] · UX: [[UX - Etiquetas de despacho multi-tamaño|UX]]

Tareas F-01 a F-10 implementadas en `development` (sin commit). Sin cambios de BD ni C#.

## Archivos
Creados (`CapaPresentacionAdmin/`): `Js/Etiquetas/Etiqueta_Despacho_Modelo.js`, `Js/Etiquetas/Etiqueta_Despacho.js`, `CSS/Etiqueta_Despacho.css`, `Views/Home_Empresas/_Etiqueta_Despacho.cshtml`. Tests: `Tests/Etiquetas/etiqueta-despacho-modelo.test.js`.
Modificados: `Js/Home_E/Home_Empresas.js` (las dos funciones `Factura_*_Etiqueta_Imprimir` pasan a delegar en `EtiquetaDespacho.Abrir`; firmas y limpieza de modal/backdrop intactas), `Views/Home_Empresas/Home_Empresas.cshtml` (CSS + 2 JS), `Views/Shared/_ConfiguracionRutas.cshtml` (clave `etiqueta_despacho.modal`; se quitan `modal_E_F_D`/`modal_E_F_E`), `Js/Global.js` (se elimina `imprimirEtiqueta`; grep en todo el repo sin Publish-Test: solo la llamaban los 2 parciales borrados), `CapaPresentacionAdmin.csproj` (+4 Content, -2).
Eliminados (git rm, sin commit): `_Etiqueta_Factura_Delivery.cshtml`, `_Etiqueta_Factura_Envios.cshtml`.

## Decisiones tomadas
- La preparación del DOM se separa en `pintar()` (contenido, antes de mostrar el modal) y `medir()` (ajuste de fuentes, desborde y escala, en `shown.bs.modal`), porque no se puede medir con el modal oculto.
- Alto disponible de la vista previa = `innerHeight` menos cabecera, barra de selector, footer, paddings y margen del diálogo (sumados explícitamente, no por diferencia con `modal-content`, que en pantallas < 576 px es 100 % del alto). En 1366x768 la 4x6 se escala; el factor real depende del alto de ventana del navegador (la estimación de UX de 450 px útiles es optimista, esperable ~55-65 %).
- Cuando falta la fecha de la factura la celda queda vacía (nunca se usa `#txtFecha`).
- Nombre de la hoja de impresión: alto - 0,3 mm, tal como el ADR; la hoja en pantalla lleva la misma altura.
- Respaldo de QR (si `_oQRCode` no existiera) usa la imagen/canvas de la librería a 12 px/mm.
- URL del CSS en el iframe se toma del `<link>` de la página (misma versión `?v=`) y solo se acepta si es del mismo origen.
- Escape cierra el modal (sin `data-bs-keyboard="false"`); el backdrop sigue `static`.
- Los parciales eliminados se quitaron con `git rm` (quedan staged); `Publish-Test/` y `docs/paquete/PAQUETE_DE_CAMBIOS_SLS.md` (texto histórico) no se tocaron.
- Los tests de las funciones puras (Q-01) se escribieron aquí por petición del orquestador; Q-02 (estructurales C#) queda para QA.

## Resultado de pruebas
`node --test Tests/Etiquetas/`: 18 pass, 0 fail (calcularPago, construir nacional/domicilio/vacíos/NCHAR/Procesar=Reimpresión, normalizarFecha, normalizarTamano, dimensiones, normalizarLogoUrl, calcularEscala, siguienteTamanoFuente, qrSvgPath). `node --check` OK en los 3 JS tocados.

## Build
`MSBuild.exe SLS_MVC.sln -p:Configuration=Debug`: compilación correcta, 0 errores (solo advertencias CS0168 preexistentes en CapaDatos). Nota: desde Git Bash los switches deben ir con `-` (`-p:`), no `/p:`.

## Pendiente (QA / otros roles)
Verificación visual y de impresión real (checklist ADR 8.3, Chrome y Edge, PDF por tamaño), B-01 (CI), Q-02, Q-03, README/versión 2.2.0, revisión de código. No verificado en navegador: render real, medición de desborde y escala.

## Correcciones post-review (2026-12-04)
- **B-01 (Mayor)**: `CSS/Etiqueta_Despacho.css:299` añade `.etq-hoja.etq--3x4 .etq-pago__monto { white-space: normal; overflow-wrap: normal; }` (mínimo 14 pt intacto); `Etiqueta_Despacho.js:207-216` añade `hayDesbordeHorizontal` (`scrollWidth > clientWidth + 0.5` sobre `[data-etq-min-pt]`) dentro de `hayDesborde`, que alimenta la escalera y el aviso de `resolverDesborde`. Test estructural en `Tests/WhatsAppUnitTests.cs:1447-1450` (dentro de `Test_Etiquetas003_Css_...`).
- **M-01**: `Etiqueta_Despacho.js:364-371` espera `load`/`error` del `<link rel=stylesheet>` del iframe tras `doc.close()`, con tope `MS_ESPERA_MAX`.
- **M-02**: `Etiqueta_Despacho.js:377-379` `quitar` solo limpia si `estado.iframe === iframe`.
- **Nits**: escape CSS `.replace(/</g, "\3C ")` (:320); `<link>` omitido si `hrefCss()` vacío (:331); `extras` fuera de la cabecera (:7).
- **Verificación**: node 28/28; MSBuild Debug 0 errores; tests C# (csc como en CI) 51 aprobados, 0 fallidos. Pendiente: QA re-ejecuta `dom-max-cod` y `dom-monto-6cifras` en 3x4 en navegador (no verificado visualmente).


## Ajuste de diseño del dueño (2026-12-04)

- Espaciado: `.etq-datos` usa `justify-content: space-between` (el espacio libre se reparte entre campos y desaparece el hueco antes de la banda). Se añade `--aire-rot: 0.4mm` entre rótulo y valor en la zona de datos y se descuenta del gap mínimo (`--gap - --aire-rot`), de modo que con campos al máximo el alto total no supera al anterior. `space-between` (no `space-evenly`) para que el desborde siga detectable por `scrollHeight`.
- Pie: «¡Gracias por tu compra!» en todas las etiquetas (modelo `pieGracias: true`, sin `hidden` en el parcial), debajo de la banda, negro, negrita 800, centrado, mayúsculas, una línea; `--fs-pie` 6.5 / 7 / 8 pt (3x4 / 4x4 / 4x6), menor que los datos y >= 6 pt.
- Desborde: la escalera pasa a `etq-red-pie`, `etq-red-notas`, `etq-red-contenido`, `etq-red-direccion`; el pie se oculta antes de truncar cualquier dato.
- Tests: modelo (`pieGracias` true en domicilio), `Test_Etiquetas003_Parcial_*` (pie visible una vez) y `Test_Etiquetas003_Css_*` (fuentes del pie, `etq-red-pie`, reparto de datos). Resultado: 28 node en verde, build Debug OK, WhatsAppUnitTests OK.
- Pendiente: validación visual con impresión real en 3x4 con todos los campos al máximo.

## Aviso de novedades
- Vive en `CapaPresentacionAdmin/Js/Tutor.js` (modal "Hicimos cambios en SLS", diccionario `CAMBIOS` por tipo de usuario: Cliente, Delivery, Interno).
- Se dispara al cargar el layout (`#layoutSidenav`): consulta `API_URLS.ayuda.recorrido` con la clave `novedades-<NOVEDADES>-<tipo>`; si `veces === 0` muestra el modal y al cerrarlo marca la clave como vista (tabla RECORRIDO_PROGRESO, por usuario). Sin BD nueva: cambiar la constante `NOVEDADES` reactiva el aviso a todos.
- v2.2.0: `NOVEDADES` pasó de `2026-12` a `2026-12-v220`; se antepusieron 4 puntos (3 tamaños 3x4/4x4/4x6 recordado, campos nuevos, un solo bloque de cobro/QR grande, ruta de acceso) a Cliente e Interno (los que imprimen etiquetas). Test `Test_Etiquetas003_AvisoNovedades_V220` en `Tests/WhatsAppUnitTests.cs`.
- Corrección (review): `NOVEDADES` ahora es versión por tipo `{ Cliente: '2026-12-v220', Interno: '2026-12-v220', Delivery: '2026-12' }` y la clave es `'novedades-' + (NOVEDADES[t] || '') + '-' + t`, así Delivery no vuelve a ver un aviso sin cambios. El test verifica esa forma.
