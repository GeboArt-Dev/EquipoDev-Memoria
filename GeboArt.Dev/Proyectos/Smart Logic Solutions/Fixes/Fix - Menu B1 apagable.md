---
tags: [smart-logic-solutions, fix]
---
# Fix - Menu B1 apagable (issue #158, v2.15.3)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Problema
El bot enviaba el menu libre B1 (`TextosBot.B1`, disparado por `MaquinaBot.MenuONada`) a cualquier texto que no manejaba. Solo existia `MENU_INTERVALO_MIN`; no habia interruptor.

## Solucion (parche minimo)
- Migracion nueva `036_menu_b1_apagable` (up/down): `SLS_WA_CONFIG.MENU_ACTIVO BIT NOT NULL DEFAULT 0` (apagado, tambien para la fila existente); `Config_Obtener` devuelve la columna; `Config_Guardar(@MenuActivo BIT = NULL)` audita en `SLS_WA_CONFIG_HIST` (campo `MENU_ACTIVO`). Cuerpos partidos de la 028; la 028 no se toca. Down restaura los cuerpos de la 028 y quita columna y default.
- `BotConfig.MenuActivo` (bool?, null = columna ausente = encendido, comportamiento previo), `ContextoBot.MenuActivo` (true por defecto), `ProcesadorEntrada` lo lee de la config; `ConfigPeticion`/`BotConfigGuardar`/`LlamadasBot` lo guardan; `Configuracion` lo expone como `MenuActivo`.
- `MenuONada`: con el menu apagado devuelve false sin responder ni marcar el menu enviado; el E13 sin etiqueta del llamador pasa a `MENU_APAGADO` y, si no habia, se agrega un E13 `MENU_APAGADO` por orden. Decision para el llamador `default:` de `Decidir`: como las etiquetas ya no son null, no se relabela `SIN_RESPUESTA_INTERVALO` y no cae en otra respuesta; pin, baja, botones y B9 no cambian.
- UI: seccion "Menu de opciones" con el interruptor "Enviar el menu de opciones cuando el cliente escribe un texto" (WA_Config.js, WA_Config_Panel.js), mismo guardado, historial "Menu de opciones al texto libre: apagado -> encendido". WA_Traza.js: E13 MENU_APAGADO = "Sin respuesta automatica (menu apagado en la configuracion)".
- Novedad interna 2.15.3 (Notas_Version.js), clave NOVEDADES Interno `2026-12-v2153`, README.

## Pruebas
C# 2149 en verde (nuevas: Menu158 en BotMaquinaTests y BotPrimerAvisoRapidoTests; BotCapaDatosTests incluye la 036 en la verificacion de parametros del SP); JS 628 en verde (nuevo wa-menu-b1-apagable.test.js; fixture del contrato con MenuActivo). `DbMigrator validate` OK con la 036.

## Riesgos
- Al aplicar la 036 el menu queda APAGADO en todos los ambientes (es lo pedido). Para volver a encenderlo: interruptor en la configuracion.
- Ramas con cambios en `MaquinaBot.cs` (#154 sticker) pueden requerir resolver conflictos menores; ambas usaron 2.15.2/2.15.3 en Notas_Version/README.
- Sin migracion aplicada en la base, el codigo nuevo trata el menu como encendido y el guardado de `@MenuActivo` fallaria: aplicar la 036 antes de desplegar.
