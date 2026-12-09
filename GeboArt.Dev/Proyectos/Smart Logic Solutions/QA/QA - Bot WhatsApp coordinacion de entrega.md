---
tags: [smart-logic-solutions, qa]
---

# QA - Bot WhatsApp de coordinación de entrega

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

- Rama `feature/whatsapp-bot-coordinacion`, base `9e3c4d7`; commits de pruebas de QA hasta `de608b9`.
- Fuentes: Spec v4.3 (`Spec - WhatsApp-Envio-Automatico`), ADR 005 (+ Anexos B9 y O4), UX del bot, Decisiones 1-146.
- Entorno: Windows, MSBuild 2022 Debug, LocalDB descartable `qa_bot_scratch` (creada y eliminada por QA; no se tocó producción, development ni `sls018_scratch`).

## Veredicto: APROBADO CON OBSERVACIONES

Sin defectos bloqueantes ni mayores. 3 defectos menores y 3 observaciones (sección 5). El código no se modificó. Lo que depende de Meta real, de navegador o del hosting queda como pendiente manual (sección 7) y debe cerrarse antes de encender `WhatsApp_Bot_Activo` en producción.

## 1. Resultados numéricos

| Verificación | Resultado |
|---|---|
| Compilación `SLS_MVC.sln` Debug | OK, 0 errores |
| Pruebas C# (`WhatsAppUnitTests.exe`, mismo comando de compilación del CI) | 1090 OK al inicio; **1152 OK, 0 FALLAN** con las 62 pruebas nuevas de QA |
| Pruebas JS (`node --test` de Etiquetas, Notas, Liquidación y WhatsAppBot) | 253 OK al inicio; **257 OK, 0 FALLAN, 2 todo** (defectos documentados) |
| `DbMigrator validate` | OK (21 migraciones) |
| Migraciones 017-021 en LocalDB limpia | up OK (21 aplicadas) → casos SQL 017, 018, 019, 020, 021 OK → `down --steps 5` (0 tablas `SLS_WA_*` y 0 SP `sp_SLS_WA_*` después) → re-up OK (5 aplicadas) → casos 019 y 021 OK |
| Casos SQL nuevos (QA) | `018_trigger_rendimiento_casos.sql` OK; `019_alertas_umbral_bajas_casos.sql` OK |
| Columnas de los SP vs. DTO (16 resultsets de 10 SP) | 100 % mapeadas; sin columnas huérfanas (ver observación O2) |

Commits de pruebas (sin trailer): `aa53eb7`, `54c4a5a`, `2eade32`, `bfc1aec`, `de608b9`.

## 2. Matriz de criterios de aceptación (spec v4.3)

Leyenda: **C** = cubierto por prueba automática; **P** = parcial (lo automático cubre la regla, falta la parte de entorno real, ver §7); **S** = sin cubrir.
Prefijos: `B3 …`, `B7 Fila n`, `B9 Orden/Encuesta`, `B8 Plantilla` son pruebas C# de la suite (`Tests/WhatsAppBot/*`); `SQL Cn` son los casos de `mssql_database/tests/01x_*`; `wa-*.test.js` son pruebas JS; `QAC-n` son las pruebas nuevas de QA.

| HU | Criterio | Estado | Prueba |
|---|---|---|---|
| HU-01 | Con ruta disponible hoy (T1 a las 09:40: variables, ruta, orden CONTACTANDO, plazo desde Meta) | C | B3 Calendario (09:40→R1), B3 Variables, B9 Orden (T1 con encabezado y 4 parámetros; CONTACTANDO; plazo al aceptar Meta; mensaje saliente ligado a la factura) |
| HU-01 | "En 5 minutos o menos" | P | B3 Plan/B9 prueban la decisión; el tiempo real depende de la cadencia del worker (Q8 manual) |
| HU-01 | Margen de envío 11:25 R1 / 11:26 R2 | C | B3 Calendario: 11:25 ofrece R1 y 11:26 ofrece R2 |
| HU-01 | Todavía alcanza R4 (17:50) | C | B3 Calendario 17:50/17:55; B3 Plan T1 17:50 R4 |
| HU-01 | No llega a tiempo (17:54) | C | B3 Plan T1 17:54:45 PROGRAMADA; B9 17:54:50 E40 |
| HU-01 | Ya no alcanza R4 (17:56 / 18:30) | C | B3 Plan T1 17:56 PROGRAMADA 08:00 siguiente; B3 Calendario tras ventana |
| HU-01 | De noche, sábado y domingo, feriado | C | B3 Plan T1 martes 21:00 con miércoles feriado → jueves 08:00; domingo 09:00 R1; en feriado no se envía |
| HU-01 | T1 no se repite | C | B9 "T1 se envía una vez"; SQL 018 C2; PK por paso (SQL 018 C9) |
| HU-01 | Operación masiva 20 facturas / 20 envíos | C/P | SQL 017 C5, 018 C3 (20 órdenes), B9 paso único; **nuevo** Q5 rendimiento; los 20 envíos reales requieren E2E |
| HU-01 | La operación no depende de WhatsApp (≤ 1 s extra) | C | SQL 018 C10; **nuevo** `018_trigger_rendimiento_casos.sql`: 20 facturas = INSERT 44 ms, UPDATE estado 5 ms |
| HU-02 | Botón "Enviar ubicación" → solicitud interactiva, EN_CONVERSACION, no confirma | C | B7 Fila 7 (UBIC), B8 JSON de `location_request_message` |
| HU-02 | Pin válido (≥ 6 decimales en NOTA y traza, sin cambiar estado de factura) | C | B7 Fila 8 (NOTA 6 decimales), SQL 015 (ya en suite), wa-traza |
| HU-02 | Pin fuera de rango (WARN, pide una vez) | C | B7 Fila 9 |
| HU-02 | Ubicación en tiempo real (pide 1 vez) | C | B7 Fila 10 |
| HU-02 | No estaré disponible (NO_DISPONIBLE_HOY, sin otros proactivos, retoma 08:00) | C | B7 Fila 11; B3 Plan retoma (libre si ventana abierta, plantilla T2 si no) |
| HU-02 | Pin en NO_DISPONIBLE_HOY | C | B7 Fila 8 "un pin saca la orden de NO_DISPONIBLE_HOY" |
| HU-02 | Texto libre (menú máx. 1 cada 30 min) | C | B7 Fila 14 |
| HU-02 | Pedir ayuda (PAUSA_AYUDA, M9/M9b, el pin se sigue anotando) | C | B7 Fila 12, B7 Fila 6; **nuevo** QAC-5 (M9b a las 23:00) |
| HU-02 | BAJA/STOP | C | B7 Fila 1 y 2; SQL 019 C14 |
| HU-02 | Factura no activa (M13 máx. 1 cada 30 min) | C | B7 Fila 4 |
| HU-02 | Fuera de la ventana de 24 h | C | B3 Plan (libre solo con ventana), B9 "FUERA_DE_VENTANA" |
| HU-03 | Encuesta NPS (una vez, en horario, sin baja, RECIBIDA no envía) | C | B9 Encuesta (31), SQL 018 C7/C7b, B7 Fila 3 |
| HU-04..06, 09 | Ligado a factura/grupo, estados en orden y duplicados, atribución `context.id`→BSUID→teléfono, pin agrupado, nada se pierde | C | B9 Orden/Encuesta, BSUID (67 pruebas), SQL 019 C13/C27-C34, B7 Fila 8 (pin de grupo) |
| HU-07 | Datos incompletos (marca, sin aviso al comercio, sin vencimiento) | C | B3 Plan DATOS_INCOMPLETOS E26; B9; wa-chips/wa-traza |
| HU-07 | Datos completados por el personal | C | B3 Plan (vuelve a NUEVA E27); SQL 019 C10; WhPanel (Completar_Datos); QAC-1 |
| HU-07 | Sin WhatsApp 131026 y celular corregido (máx. 3 plantillas) | C | B9 131026→SIN_WHATSAPP; SQL 019 C22 |
| HU-07 | Filtros "Datos incompletos"/"Sin WhatsApp" | C | wa-filtros.test.js; SQL 019 C11 |
| HU-07 | Un envío por plantilla y orden con concurrencia | C | SQL 019 C7/C17-C21 (reserva única), B9 |
| HU-07 | Anulada o liquidada: se cancelan envíos programados | C | B9 (cancelación, E05 con motivo) |
| HU-08 | Plantilla en pausa/bot apagado: no se envía, plazo no corre, alerta | C | B3 Plan E38+alerta; B9; SQL 019 C4; wa-alertas |
| HU-10 | Ventana 08:00-17:55 y 0 en feriados; 7 días hábiles | C | B3 Calendario (ventana inclusiva, feriados) |
| HU-10 | Pantalla de feriados (usuario/fecha, sin pasada ni duplicada) | C | CfgFer-7, SQL 019 C3, wa-feriados |
| HU-10 | Margen y corte configurables, rangos y coherencia | C | B3 Calendario (margen 10, corte 3), B3 Validador, CfgFer-4, wa-config |
| HU-10 | La orden cambia mientras espera | C | B9 (baja/E. CLIENTE/anulación antes del HTTP) |
| HU-10 | Las respuestas no esperan (23:00) | C | **nuevo** QAC-5 (menú, ubicación, no disponible, ayuda y pin a las 23:00) |
| HU-10 | Configuración auditada | C | SQL 019 C2; CfgFer-6 historial |
| HU-11 | Traza (contenido, historial parcial, ≤ 3 s, sin secretos, acceso interno) | C/P | wa-traza, QAC-1; SP Traza 24 ms con 1500 facturas; sin secretos (escaneo y XSS); **E21 y E24: D2 y D1** |
| HU-11 | Retención 90 días | C | SQL 019 C12 |
| HU-12, HU-13 | Should/Could | n/a | fuera del alcance de esta entrega |
| HU-14 | Lista antes/después de la salida y después de la última | C | B3 Calendario (11:28→R1, 11:30→R2, 18:05→R1 día siguiente), B7 Fila 8 (B3 con fecha) |
| HU-14 | Paquete aún no en almacén, y al pasar a PENDIENTE | C | B7 Fila 8 (DESPACHADA → EN_CONVERSACION y B4), B3 Plan/B9 |
| HU-14 | Sin respuesta: paso silencioso | C | B3 Plan paso silencioso |
| HU-14 | Lista y no asignada: promesa incumplida | C | B3 Plan promesa incumplida; B9 |
| HU-14 | Vista del despacho ≤ 3 s y "solo lo coordinado" | C/P | SQL 019 C8; wa-listas; B17-*; Listas_Ruta 10 ms (10 clientes conectados: manual, Q12) |
| HU-14 | Asignada → EN_RUTA | C | B3 Plan proxima revisión EN_RUTA, B9 |
| HU-15 | T1-T3, separación 12 h, respondió, avisos libres, tope 3/7, fin del contacto | C | B3 Plan T2/T3/topes/B7 (33 pruebas) |
| HU-16 | Plazo 48 h, feriados, vence, filtro, lista/en ruta, ayuda congela, escribe después del cierre, sin bot no hay cierre, despacho retoma | C | B3 Plazo (12), B3 Plan vencimiento, B7 Fila 5, WhPanel (Marcar_Gestionada), SQL 019 C9 |
| HU-17 | Aplazada (S9) | n/a | |
| HU-18 | 1.ª devolución (libre/plantilla, plazo), 2.ª, máximo agotado | C | B9 Orden (13 pruebas de devolución) |
| HU-18 | Solicitud rechazada o cancelada: no hace nada | P | SQL 019 C16 (devoluciones acotadas) y B9 "devolución ya consumida"; no hay prueba explícita del rechazo con el flujo real |
| HU-19 | Una plantilla por celular y día, agrupada | C | B3 Agrupador, SQL 019 C7 |
| HU-19 | Orden nueva con ventana abierta (B13 libre) | C | B3 Plan B13; B9 |
| HU-19 | Parada por falta de entrega, calidad media/baja | C | B3 Plan T3 sin delivered; B3 Plan calidad |
| HU-19 | Umbral de bajas > 2 % | C | **nuevo** `019_alertas_umbral_bajas_casos.sql` U1-U5 (antes sin prueba) |
| HU-20 | Variables, "hoy" en T1, botones índice 0 y 1 | C | B3 Variables, B8 Plantilla (20), B7 Fila 7 |
| HU-20 | Plantillas retiradas y botones tardíos | C | B7 Fila 7 (legado) |
| HU-20 | Ninguna plantilla contiene "mañana" | P | los textos viven en Meta: Q2 manual (`GET message_templates`) |

Resumen: 0 criterios sin cubrir; 6 parciales (todos por dependencia de entorno real o de un flujo que solo se ejercita en E2E).

## 3. Q1-Q12 del ADR (offline)

| Q | Estado | Evidencia |
|---|---|---|
| Q1 | Hecho | 1090 pruebas de la suite: ejemplos 5.2, plazo, cadencia, agrupación, filas §10.3, B3 exacto (hoy/otro día, saltos de línea, emojis), JSON de T1/T2/location_request, `ValidadorConfigBot` |
| Q2 | **Pendiente manual** | §7 |
| Q3 | Hecho | wa-traza, wa-chips, wa-listas (anti-rebote, duplicados por secuencia, resincronización con doble del cliente SignalR) |
| Q4 | Hecho | casos SQL 017-021 ejecutados (up, casos, down, re-up) |
| Q5-Q7 | Hecho salvo "10 clientes conectados" | `SESSION_CONTEXT` (SQL 017 C6); trigger 20 facturas: 44/5/0 ms; con 1500 facturas: Traza 24 ms, Coordinación 15 ms, Orden_Estados (500 ids) 39 ms, Listas_Ruta 10 ms, Alertas 15 ms. Con 10 clientes SignalR: manual |
| Q8 | **Pendiente manual** | E2E con el número de pruebas, §7 |
| Q9 | Hecho | `mssql_database/scripts/019_metricas_bot.sql` (solo lectura, ejecutado en la LocalDB vacía sin errores) |
| Q10 | Hecho | README: 1152 pruebas de C#, 257 de JS, sección de QA con tabla de funciones; novedades 2.5.0 verificadas (§6) |
| Q11 | No ejecutado | `npx modern-web-guidance@latest legacy-scan .` descarga un paquete; se deja al dueño (§7) |
| Q12 | Parcial | Hecho: TokenListas (válido/alterado/expirado/otra clave: B3 TokenListas), `AutorizarListasAttribute`, avisos sin datos personales (B17-3), fallo del notificador no afecta la transición (B9), 403 sin permiso. **Pendiente manual**: transporte real en site4now, `longPolling`/`serverSentEvents`, aviso ≤ 2 s en 2 navegadores, reciclado del pool |

## 4. Contrato cliente-servidor (mayor riesgo)

Resultado: **sin desajustes** entre los `WA_*.js` y `WhatsAppBotController`. Se fijó con:

- `Tests/WhatsAppBot/Fixtures/contrato_cliente_servidor.json`: lista, por endpoint, las propiedades que leen los js (≈ 170 lecturas).
- C# `Test_QAC_01`: serializa las respuestas reales (DTO poblados por reflexión con los mismos ajustes del controlador, y las acciones de Configuración, Historial, Feriados, Bot_Activar, Configuracion_Guardar, Listas_Ruta, Listas_Ruta_Token, errores VALIDACION y CONCURRENCIA, aviso del hub) y exige cada nombre. 25 bloques, todos OK.
- JS `wa-contrato.test.js`: ningún `WA_*.js` puede leer con `v(obj,"X")` algo que no esté en el contrato, y la envoltura (`success`, `data`, `codigo`, `errores`, `message`, `token`, `version`...) es la que el servidor emite.
- `QAC-3`: las 21 claves de `API_URLS.whatsapp_bot` que usan los js existen en la vista y cada una apunta a una acción real; la bandera `esAdministrador_Bot` del cliente (Interno + `HOME_ADMINISTRATIVO`) coincide con `EsAdministrador()`.
- `QAC-4`: los códigos de error que el cliente maneja (`YA_RESUELTA`, `YA_GESTIONADA`, `NO_SIN_COORDINACION`, `YA_PAUSADA`, `BAJA`, `SIN_ORDEN`, `FECHA_PASADA`, `DUPLICADA`, `CONCURRENCIA`, `SIN_TIEMPO_REAL`) los produce el servidor; los métodos del hub que escucha el cliente (`ordenLista`, `pasoRuta`, `cambioMarca`, `estadoRuta`, `config`) son exactamente `TiposAvisoListas.Todos`; coinciden el nombre del hub (`listasRutaHub`), el parámetro del token (`t`) y la ruta `/signalr`.
- `QAC-6`: el cuerpo JSON real que produce `WA_Config.cuerpoGuardar` (camelCase, `rutas:[{ruta,salida}]`, `version`) se enlaza con el binder real de MVC (`JsonValueProviderFactory` + `DefaultModelBinder`) a `ConfigPeticion` sin errores de modelo.
- Columnas de los SP contra DTO (ejecución real en LocalDB con `MapaColumnasBot`): `Config_Obtener`, `Alertas`, `Orden_Estados`, `Listas_Ruta`, `Plantilla_Listar`, `Coordinacion_Consulta`, `Feriado_Listar`, `Config_Historial`, `Atencion_Facturas`, `Traza`: sin columnas sin propiedad.
- Fechas: los `…Utc` salen con `Z` y las fechas de ruta como medianoche `Z`; los js usan `soloFecha` para estas últimas, por lo que no hay corrimiento de día.

## 5. Defectos y observaciones

Sin bloqueantes ni mayores.

| ID | Severidad | Dónde | Descripción y cómo reproducir | Esperado |
|---|---|---|---|---|
| D1 | Menor | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Traza.js:247-248` (no hay `E24` en `CATALOGO`); lo emite `CapaNegocio/WhatsAppBot/MaquinaBot.cs:292` | Con la orden en PAUSA_AYUDA, el cliente envía un texto o botón sin pin (fila 6b). La traza muestra la fila genérica "Evento E24" sin título ni detalle. Prueba: `wa-contrato.test.js` "QA-D1" (marcada `todo`). | UX 5.2 define E24 "Mensaje con el bot en pausa" con los títulos de E10/E11/E12 y el texto de E09/E13 |
| D2 | Menor | ADR 005 (§Historial: "hitos E21 desde la fila y solo antes de `HISTORIAL_ESTADOS_DESDE`"); el cliente los pinta en `WA_Traza.js:150`; ningún productor en `sp_SLS_WA_Traza` ni en C# | Abrir la traza de una factura anterior a la migración 017: aparece la franja "Historial parcial" pero ningún hito (recogida, despacho, recepción, asignada, recibida). Prueba: "QA-D2" (`todo`). | Hitos E21 desde las columnas de fecha de la fila. No consta decisión que lo difiera |
| D3 | Menor | `CapaEntidad/WhatsAppBot_DTOs.cs` `BotCoordinacionFila` y `sp_SLS_WA_Coordinacion_Consulta` (falta `NO_DISPONIBLE_FECHA`); lo lee `WA_Chips.js:173` | En la Consulta el chip "No disponible hoy" tiene el tooltip genérico "El cliente no estará disponible hoy." sin la fecha; en Asignación (Orden_Estados) y en la traza sí la muestra. | Mismo dato en las tres superficies |
| O1 | Observación | `WhatsAppWebhookController.cs:136-142` (código anterior al bot) | Con firma inválida (401) se guarda el cuerpo crudo completo en `SLS_WhatsApp_Logs`: lo puede generar cualquiera sin autenticación, sin límite de tamaño y sin enmascarar teléfonos/BSUID. Recomendación: truncar y enmascarar, o guardar solo hash y longitud. | No se corrige aquí |
| O2 | Observación | `sp_SLS_WA_Plantilla_Listar` vs `BotPlantilla` | `DecisionPorId` y `ActualizadoUtc` no vienen en el resultset (quedan en valor por defecto). El cliente no los usa. | Quitar las propiedades o devolver las columnas |
| O3 | Observación | `VERSION` = 2.4.6 mientras `Notas_Version.js` ya tiene 2.4.7, 2.4.8 y 2.5.0 | Es lo esperado antes del bump del CI (`feat:` → 2.5.0); al integrar con `production` hay que hacer `git pull --tags` y comprobar que la nota 2.5.0 sigue siendo la más reciente. | |

Verificaciones de seguridad (todas OK):

- Firma `X-Hub-Signature-256`: HMAC-SHA256 sobre bytes crudos, tiempo constante, placeholders rechazados; apagado/encendido del bot usa el mismo control (HU-02 de la suite, WH-2, regresión HMAC UTF-8).
- Idempotencia por `message_id`: prueba de la suite (HU-02 Idempotencia), `Entrante_Registrar` por wamid (SQL 019 C13), eventos con clave de idempotencia (B9).
- Antiforgery: `QAC-2` comprueba por reflexión que los 10 POST llevan `[ValidarAntiForgeryAjax]` y que ningún GET lo necesita ni cambia datos; el filtro acepta el token por cabecera (cuerpos JSON), responde 401 sin sesión y 403 sin token. Cualquier POST nuevo hace fallar la prueba hasta revisarse.
- Permisos: `QAC-2` ejecuta las 21 acciones sin permiso → 403 y 0 llamadas a la base y al hub; usuario externo con permisos → 403 (CfgFer-1, B17-8).
- Escape en DOM: prueba nueva de veneno (`"'><img onerror><script>`) en todos los campos de la cabecera, en todos los `d.*` de `DatosJson`, para E01-E41 y en el historial: 0 etiquetas inyectadas; además las pruebas XSS de chips, config, feriados, listas y alertas.
- Secretos: escaneo de código, SQL, tests, Web.config, `_secrets/*.example.config` y notas del vault (tokens `EAA…`, secretos y claves base64): 0 hallazgos; `SignalR_ListasTokenKey` solo en `_secrets` con `PEGAR_AQUI_`; `WhatsApp_Bot_Activo` = false por defecto.
- BSUID enmascarado: `DestinoWhatsApp.Enmascarado()` y `Bsuid.EnmascararRecipientEnJson` en el envío y en el log del cliente (BSUID: 67 pruebas). Excepción: O1 (código anterior).

## 6. Novedades 2.5.0

`Notas_Version.js` (v2.5.0, 2026-12-08) lista 10 "Nuevo" y 1 "Mejorado", todo `para: ["Interno"]` y con "Dónde:". Cada punto se comprobó contra el código: estado y filtros de la Consulta (`WA_Chips`, `WA_Panel`), cronología (`WA_Traza`), Listas por ruta y Pausar (`WA_Listas_Ruta`, `Conversacion_Pausar`), Marcar como gestionada, Completar datos, avisos para la administración (`Alertas_Bot`), estado en Asignación (`WA_Asignacion`) y botón "Bot WhatsApp" con configuración y feriados (`WA_Config_Panel.js:399`). No promete nada inexistente: no anuncia envíos automáticos al cliente (siguen apagados por defecto). La clave `NOVEDADES.Interno` de `Tutor.js` cambió a `2026-12-v252`. Los tests de notas pasan y no fijan la versión.

## 7. Pendientes manuales (para el dueño)

Realizar en development con el número de pruebas (§17.4 del ADR) y las dos WABA; nada de esto se puede hacer sin Meta real, navegador o el hosting.

1. **Q2 plantillas** (ambas WABA): `GET /{waba_id}/message_templates?name=delivery_coordination_first` (y `_reminder`, `_last_notice`, `nps_post_delivery`). Confirmar nombre, idioma `es_DO`, categoría UTILITY (NPS: MARKETING), que T2 no tiene `HEADER`, el nombre de cada parámetro (`customer_name`, `company_name`, `cutoff_time`, `route_time`, `delivery_day`, `deadline_time`, `deadline_date`), los botones (índice 0 "Enviar ubicación para confirmar", 31 caracteres: si Meta lo rechaza, usar "Enviar ubicación") y que ningún cuerpo contenga "mañana".
2. **Q2 payloads reales**: pedir a un celular de pruebas que comparta *ubicación en tiempo real* y guardar el JSON del webhook; confirmar el tipo (`unsupported`/otro) y que el bot responde B9 una sola vez. Revisar la forma real de `user_preferences`, `phone_number_quality_update` y `template_category_update` (suscribir los campos, O2).
3. **Q2 emojis y tarifa**: enviar el mensaje B3 desde development a un Android y a un iPhone y comprobar 👌📍 y los saltos de línea; confirmar en el panel de Meta la tarifa vigente de Utilidad para RD (supuesto del 1,6 plantillas por orden de la spec §8).
4. **Q8 E2E** (con `WhatsApp_Bot_TelefonosPermitidos` = número de pruebas, `WhatsApp_Bot_Activo=true`, `ENCOLAR_ACTIVO=1`, plantillas reanudadas): (a) crear factura a las 09:40 → pasar a DESPACHADA → T1 en ≤ 5 min y traza E29/E04; (b) responder con pin → "Listo, {cliente}…" en ≤ 1 min y orden LISTA_PARA_RUTA; (c) botón "No estaré disponible"; (d) escribir BAJA; (e) 17:56 → PROGRAMADA y envío a las 08:00; (f) 20 facturas de 20 celulares a la vez (20 envíos, ninguno extra); (g) devolución aceptada → recoordinación; (h) apagar `ENCOLAR_ACTIVO` y comprobar alerta SIN_ENVIO_POSIBLE. Ejecutar al final `mssql_database/scripts/019_metricas_bot.sql`.
5. **Q12 SignalR en site4now**: abrir "Listas por ruta" en 2 navegadores; confirmar en DevTools el transporte negociado (`webSockets` o el que el hosting permita), forzar `longPolling` y `serverSentEvents` con `$.connection.hub.start({ transport: [...] })`, cambiar una orden y medir el aviso en ≤ 2 s; reciclar el pool y ver la resincronización; entrar con un usuario sin permiso (sin token → 403). Con 10 pestañas abiertas, comprobar que la lista y la traza cargan en ≤ 3 s.
6. **Calidad visual y accesibilidad** (no se pudo abrir navegador): recorrer Consulta, traza, Listas por ruta, Configuración y Feriados en escritorio y móvil con teclado y lector de pantalla: foco al abrir/cerrar modales, 44 px de área táctil, contraste de chips, regiones `aria-live`, y los 5 estados (carga, vacío, error, éxito, deshabilitado). Las pruebas JS cubren el HTML de cada estado y de `role`/`aria`, no el renderizado.
7. **Q11**: `npx modern-web-guidance@latest legacy-scan .` sobre las vistas nuevas, si el dueño lo permite.
8. **Antes de producción**: backup, aplicar 017-021 con `DbMigrator`, definir `SignalR_ListasTokenKey` (32 bytes en base64) en `_secrets`, verificar `WhatsApp_Bot_BaseDatosEsperada` y activar primero solo con `WhatsApp_Bot_TelefonosPermitidos`.

## 8. Pruebas nuevas de QA

| Archivo | Contenido |
|---|---|
| `Tests/WhatsAppBot/Fixtures/contrato_cliente_servidor.json` | Lecturas del cliente por endpoint |
| `Tests/WhatsAppBot/BotConfigFeriadosTests.cs` (bloque `QAC`) | QAC-1 a QAC-6: contrato, antiforgery/403, URLs, errores y hub, 23:00, binder JSON |
| `Tests/WhatsAppBot/wa-contrato.test.js` | Contrato JS, XSS sobre la traza completa y 2 `todo` (D1, D2) |
| `mssql_database/tests/018_trigger_rendimiento_casos.sql` | Q5-Q7 |
| `mssql_database/tests/019_alertas_umbral_bajas_casos.sql` | HU-19 umbral de bajas |
| `mssql_database/scripts/019_metricas_bot.sql` | Q9, solo lectura |

## Revalidación 2026-12-08

Rama `feature/whatsapp-bot-coordinacion`, desde `681bdcb` (correcciones `a8ab17d`, `c5715ea`, `4388623`, `1c1e9b5`, `681bdcb`; decisiones 147-158). Código de producción sin tocar. Commits de QA (sin trailer): `10f8b20` (retira QA-D2) y `b7db2f9` (regresión y caso SQL C36).

### Veredicto: APROBADO CON OBSERVACIONES

Sin defectos nuevos bloqueantes ni mayores. La matriz de criterios de la sección 2 sigue igual: las 1174 pruebas previas pasan sin cambios y no se rompió ningún criterio. Quedan 3 observaciones menores (abajo) y los pendientes manuales actualizados (sección "Pendientes manuales actualizados").

### Estado de cada hallazgo

| ID | Estado | Evidencia |
|---|---|---|
| I1 efectos del `failed` atómicos | Cerrado | Caso SQL C35 (resta 2 a 1, no repite al reentregar, pausa por 132001) y **nuevo C36**: mensaje de grupo resta a cada orden, un `failed` posterior a `delivered` no aplica ni resta, y un error al pausar (CHECK) deja estado, resta y paso de plantilla como estaban (savepoint del SP). C# `WH-8b`. |
| I2 sin reenvío si falla guardar tras enviar | Cerrado | `B10 I2` (entrada) y **nuevo** `Test_BotRev_I2_Aviso_Libre_Fallo_Al_Guardar_No_Reenvia` (aviso libre de `ProcesadorOrden`: no relanza, un solo envío, E08, contador del día y próxima revisión). |
| I3 timeout 15 s y cancelación | Cerrado | `Test_BotRev_I3_*` (campo `Timeout` del `HttpClient` y token del bucle visto desde el procesador). Un envío cancelado o vencido cae en `TimeoutDespuesDeEnviar` (paso incierto, no se reenvía). |
| I4 OWIN 4.2.3 | Cerrado (offline) | **Nuevo** `Test_BotRev_I4_*`: `Microsoft.Owin`, `Host.SystemWeb` y `Security` pedidas en 2.1.0.0 se resuelven a 4.2.3.0 con el `exe.config`; redirects idénticos en `Web.config` y `exe.config`; pipeline OWIN real (`AppBuilder` + `MapSignalR`): `/signalr/ping` 200 y `/signalr/negotiate` del hub sin token 401 (`AutorizarListas`). Falta IIS real (pendiente 9). |
| O1 log de firma inválida | Cerrado | `WH-8c` (sin cuerpo, sin firma, límites de 64 caracteres, controlador sin `rawBodyForLog`). |
| D1 texto de E24 | Cerrado | `wa-contrato.test.js` QA-D1 pasa (ya no es `todo`) y el texto no lleva códigos. |
| D2 hitos E21 de facturas viejas | **Descartado** (decisión 158 del dueño: no se reconstruye la traza de facturas anteriores a la 017) | La prueba `todo` QA-D2 se retiró de `wa-contrato.test.js` (`10f8b20`). |
| D3 `NoDisponibleFecha` en la consulta | Cerrado | Caso SQL C11b, DTO, fixture de contrato C#/JS. |
| M1 keep-alive con `resultado` | Cerrado | **Nuevo** `Test_BotRev_M1_M2_*` (YAML) y **ejecución real** del paso extraído del workflow en Windows PowerShell 5.1 contra LocalDB (plazo acortado a 30 s): sin secreto → `sin_conexion`, conexión inválida → `sin_conexion`, hito viejo → `sin_hito`, hito renovado → `ok`; la condición del rollback exige `sin_hito`. |
| M2 sin `Get-Random` | Cerrado | Prueba de texto sobre `_secrets/appSettings.secrets.example.config`. |
| M3 `WhatsApp_Bot_EsProduccion` | Cerrado | `Test_BotRev_M3_*` (cierre por defecto, aviso en log, producción sin restricción, procesador de órdenes y de encuesta). |
| M4 `Entrante_Registrar` sin bloqueos | Cerrado | `B5 019` (M4) y casos 019. |
| M5 ping de relevo de 3 s | Cerrado | Prueba B15 M5. |
| M6 mensaje de las pruebas JS | Cerrado | Aserción nueva sobre el workflow (`Rev M6`). |

### Resultados

| Verificación | Resultado |
|---|---|
| Compilación `SLS_MVC.sln` Debug | OK, 0 errores |
| Pruebas C# (mismo comando del CI) | **1195 OK, 0 FALLAN** (1174 previas + 21 aserciones nuevas) |
| Pruebas JS (Etiquetas, Notas, Liquidación, WhatsAppBot) | **259 OK, 0 FALLAN, 0 todo** |
| Migraciones 017-021 en LocalDB descartable nueva (`qa_bot_rev_scratch`, ya eliminada; esquema base armado desde `mssql_database/Tables` y `Store Procedure`) | up OK (21) → casos 017, 018, 019 (C1-C36), umbral de bajas, rendimiento del trigger (20 facturas: INSERT 88 ms, UPDATE 4 ms), 020 y 021 OK → `down --steps 5` (0 tablas `SLS_WA_*` y 0 SP `sp_SLS_WA_*`) → re-up OK (5) → casos 018, 019, 020 y 021 OK |
| `DbMigrator validate` | OK (21 migraciones) |

Pruebas nuevas: `Tests/WhatsAppBot/BotProcesadorOrdenTests.cs` (I2), `BotListasRutaTests.cs` (I4), `BotEntradaKeepAliveTests.cs` (M1, M2, M6), `mssql_database/tests/019_whatsapp_bot_procedimientos_casos.sql` (C36), y ajustes de conteo en `BotMigracion019Tests.cs` y `BotBsuidTests.cs`. README actualizado (1195 pruebas y tres filas en la referencia técnica).

### Observaciones nuevas (menores, no bloquean)

| ID | Dónde | Descripción |
|---|---|---|
| R1 | `sp_SLS_WA_Mensaje_Estado_Aplicar` (019) | La resta de `PLANTILLAS_USADAS` por `failed` es un UPDATE relativo y atómico, pero ya no incrementa `VERSION` de la orden (antes pasaba por `Orden_Aplicar`). Un worker que leyó la orden antes del fallo puede aplicar su transición con una versión vigente y decidir el tope de 3 con el contador viejo, una vez. No hay pérdida de datos; se corrige solo en la siguiente pasada. |
| R2 | `.github/workflows/backend-iis-deploy.yml`, paso keepalive de producción | Usa `shell: powershell` (5.1) y `Out-File -Encoding utf8`, que escribe BOM en `GITHUB_OUTPUT`. La documentación de GitHub usa esa misma forma y el runner lee con detección de BOM, pero no se puede probar fuera de Actions (pendiente 10). Alternativa sin riesgo: escribir con `UTF8Encoding($false)`. |
| R3 | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Traza.js` (pintado de E21) | Tras la decisión 158 ningún productor emite E21: el pintado queda como código muerto inerte (la propia decisión permite dejarlo o retirarlo). No se toca. |

Nota de prueba: `Startup.Configuration` fija `GlobalHost.Configuration`, que SignalR solo admite una vez por proceso; la prueba I4 repite el mismo `MapSignalR` y no llama a `Configuration` por segunda vez (B17-9 ya cubre `Startup.Configurar`).

### Pendientes manuales actualizados

Se conservan los de la sección 7 (1 a 7) con estos cambios y añadidos:

8. **Antes de producción** (reemplaza al anterior): backup, aplicar 017-021 con `DbMigrator`, definir `SignalR_ListasTokenKey` (32 bytes) en `_secrets`, verificar `WhatsApp_Bot_BaseDatosEsperada` y **definir `WhatsApp_Bot_EsProduccion=true` en los `_secrets` del sitio de producción al activar el bot**. Sin esa clave (o con otro valor) el sitio se trata como no productivo y, con `WhatsApp_Bot_TelefonosPermitidos` vacía, no se envía a nadie (queda un aviso en el log). En development y staging dejarla en `false` y listar el número de pruebas. Activar primero solo con `WhatsApp_Bot_TelefonosPermitidos`.
9. **OWIN 4.2.3 en IIS** (site4now): tras desplegar, abrir `/signalr/ping` (200) y "Listas por ruta" con sesión; confirmar en el registro de eventos que no hay `FileLoadException` de `Microsoft.Owin`.
10. **Keep-alive de producción**: en la primera ejecución del workflow con `KEEPALIVE_CHECK_PROD=true`, comprobar que el paso publica `resultado` (R2) y que, con el secreto `DB_MIGRACION_CONN` ausente o la base inalcanzable, el job falla sin revertir el sitio.
11. Retirado: ya no hay D2 pendiente (decisión 158).
