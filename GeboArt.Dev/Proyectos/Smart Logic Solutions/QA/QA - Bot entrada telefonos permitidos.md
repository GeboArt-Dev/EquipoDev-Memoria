---
tags: [sls, qa]
---
# QA - Bot entrada telefonos permitidos (v2.5.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama `fix/bot-entrada-telefonos-permitidos`, cambios sin commit. Alcance: `ProcesadorEntrada` aplica `WhatsApp_Bot_TelefonosPermitidos` y `WhatsApp_Bot_EsProduccion` (vía `OpcionesProcesadorOrden.TelefonoPermitido`) a los mensajes entrantes; `ArranqueBot.CrearDespachador` le pasa las opciones.

## Verificación

| Criterio | Test asociado (`Tests/WhatsAppBot/BotEntradaPermitidosTests.cs`) | Resultado |
|---|---|---|
| 1. No permitido: se registra, sin Aplicar ni Responder, `NoPermitido=true`, `Respondida=false`, traza sin teléfono ni texto | `Test_BotPermitidos_NoPermitido_Registra_Sin_Aplicar_Ni_Responder` (mensaje INBOUND con wamid; 0 eventos, transiciones, anotaciones, bajas; sin aprender BSUID; traza con wamid y sin teléfono/texto) | OK |
| 2. Permitido: igual que antes | `Test_BotPermitidos_Permitido_Mantiene_El_Comportamiento` (responde, anota; sin opciones = sin restricción) | OK |
| 3. Lista vacía + producción: responde | `Test_BotPermitidos_Lista_Vacia_Segun_Entorno` (rama producción) | OK |
| 4. Lista vacía + no producción: no responde | `Test_BotPermitidos_Lista_Vacia_Segun_Entorno` (rama staging: solo registra) | OK |
| 5. Solo BSUID sin teléfono: no responde; BSUID con teléfono permitido: responde | `Test_BotPermitidos_Solo_Bsuid_Cierra_Por_Defecto` | OK |
| 6. Idempotencia por wamid intacta | `Test_BotPermitidos_Reintento_No_Duplica` (añadida por QA: el reintento llega con el mismo wamid, no escribe nada más que el registro; en permitido las claves de evento `in:<wamid>:...` se repiten idénticas). La deduplicación real vive en los SP (`sp_SLS_WA_Entrante_Registrar` / `sp_SLS_WA_Mensaje_Registrar`), sin cambios en el diff | OK |
| 7. Opciones reales de `OpcionesBot` llegan a `ProcesadorEntrada` en el arranque | `Test_BotPermitidos_OpcionesBot_Pasa_La_Regla` (`OpcionesBot.Desde(...).ParaProcesador()` restringe de verdad + comprobación de texto `new ProcesadorEntrada(repo, libre, po)` en `CN_WhatsAppBot.cs`) | OK |
| 8. Respuestas a la encuesta bajo la misma regla | `Test_BotPermitidos_Encuesta_Misma_Regla` (añadida por QA: botón NPS de no permitido solo se registra, sin E18/anotación/gracias; de permitido se aplica y agradece) | OK |
| 9. Sin regresiones | Compilación Debug y suite completa del CI (ver abajo) | OK |

## Pruebas añadidas por QA (solo tests, sin tocar producción)
- `Test_BotPermitidos_Encuesta_Misma_Regla` (2 aserciones) y `Test_BotPermitidos_Reintento_No_Duplica` (2 aserciones), registradas en `EjecutarPruebasBotEntradaPermitidos()`. El archivo ya estaba en la lista de compilación del YAML y en `Tests/WhatsAppUnitTests.cs`.
- Limitación conocida: el repositorio es un doble, así que la deduplicación por wamid en SQL no se ejecuta aquí; se verifica que el procesador no la altera (ningún cambio en SP/CapaDatos en el diff).

## Comandos y conteos
- `MSBuild.exe SLS_MVC.sln /p:Configuration=Debug`: exit 0, 0 errores (CapaEntidad, CapaDatos, CapaNegocio, CapaPresentacionAdmin, DbMigrator).
- Bloque de compilación y ejecución del CI (extraído literalmente de `.github/workflows/backend-iis-deploy.yml`, csc de Roslyn → `Tests/bin/WhatsAppUnitTests.exe`): **RESULTADOS QA: 1223 APROBADOS, 0 FALLIDOS**, exit 0. Una primera corrida con mi prueba de reintento dio 1 fallo por una aserción mal planteada de la propia prueba (claves de evento repetidas por diseño); corregida, no era defecto de producción.
- `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot`: tests 259, pass 259, fail 0.

## Coherencia de documentación y versión
- README: entrada v2.5.1 presente; conteo de C# actualizado de 1219 a **1223** (3 sitios: descripción de la suite, paso del CI y sección QA); JS sigue en 259.
- `Notas_Version.js`: nota 2.5.1 (Mejorado, para Interno, con "Dónde:"). El punto mide 146 caracteres (otras notas existentes llegan a 458; el test de 120 caracteres solo aplica a la nota del bot 2.5.0, y se corrigió para ubicarla por contenido, no por posición).
- Los tests no fijan el número de versión: sin referencias a "2.5.x" en `Tests/`. `VERSION` y `Web.config` siguen en 2.5.0 (los sube el CI).
- `_secrets/appSettings.secrets.example.config` modificado (comentario del ajuste), sin secretos.

## Bugs encontrados
Ninguno bloqueante.

Observaciones menores (no bloquean):
1. La novedad 2.5.1 no toca la clave `NOVEDADES` de `Js/Tutor.js`; es coherente si el aviso no cambia de texto, pero conviene que el dueño confirme que no quiere reabrir el aviso.
2. El punto de novedad supera 120 caracteres por línea (146 en una línea lógica); validar con `validar-nota.mjs` del skill `release-notes` si se considera nota de usuario final (es solo Interno).

## Veredicto: **APROBADO**
