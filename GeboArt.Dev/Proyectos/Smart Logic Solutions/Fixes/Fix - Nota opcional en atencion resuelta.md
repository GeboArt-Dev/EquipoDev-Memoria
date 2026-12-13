---
tags: [smart-logic-solutions, fix]
---
# Fix - Nota opcional en atencion resuelta (#169, v2.15.5)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Sintoma
Consulta > Historial de la factura, aviso "El cliente pidio ayuda": con la nota vacia, "Marcar atencion resuelta" respondia 200 `success:false` VALIDACION ("La nota es obligatoria...") y la pantalla no mostraba nada.

## RCA
- Causa de datos: `sp_SLS_WA_Atencion_Resolver` (migracion 019, linea con `@Nota IS NULL OR LEN(@Nota) = 0`) lanzaba `THROW 51204 VALIDACION:nota`; `TraductorErroresBot` (CapaDatos, caso "nota") lo convertia en el mensaje. La capa de negocio (`ValidadorNotaOpcional`) y el JS ya admitian nota vacia.
- Causa de visibilidad: el aviso de error era un SweetAlert 1.x con temporizador de 2 s lanzado al llegar la respuesta, justo mientras terminaba de cerrarse la confirmacion; el cierre lo ocultaba (el mismo patron existia en acciones de plantillas del panel de configuracion).
- Confirmacion visual: CSS global `.sweet-alert` (width 280, botones 100 px fijos con !important) desbordaba el texto "Si, marcar resuelta".

## Cambio
- Migracion nueva `037_atencion_nota_opcional` (up/down, compuertas 51200/51291): `@Nota` opcional, vacia o espacios = NULL; con nota se mantiene 500 y sin caracteres de control. La 019 no se edita.
- `WA_Traza.js`: `avisoErrorServidor` (mensaje nunca vacio) y `ESPERA_TRAS_CONFIRMAR_MS`.
- `WA_Panel.js`: error del servidor en SweetAlert persistente tras esperar el cierre; exito y fallo de red con la misma espera; `customClass: "wa-swal"` en las confirmaciones. `WA_Config_Panel.js`: misma espera en plantillas.
- `WhatsAppBot.css`: `.sweet-alert.wa-swal` ancho adaptable, centrado y botones que envuelven.
- Casos SQL: `mssql_database/tests/037_atencion_nota_opcional_casos.sql`; el caso C14 del 019 usa ahora un caracter de control (la nota vacia ya es valida).
- Novedades 2.15.5 (Notas_Version.js, Tutor.js `2026-12-v2155`) y README.

## Tests
C#: `Test_Atencion169_01/02` (nota opcional en negocio, migracion 037 y down) y suite completa 2167 OK. JS: `Tests/WhatsAppBot/wa-atencion-nota-opcional.test.js`; 637 OK.
Pendiente: aplicar la 037 en development y verificar en el navegador.
