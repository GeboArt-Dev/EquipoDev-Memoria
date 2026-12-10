---
tags: [smart-logic-solutions, qa]
tipo: qa
proyecto: Smart Logic Solutions
feature: formas-de-pago-y-comprobantes
version: 2.7.0
fecha: 2026-12-09
veredicto: APROBADO
---

# QA - Formas de pago y comprobantes (v2.7.0)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] (APROBADA 09/12/2026) · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] (D2 = `App_Data\Comprobantes` + regla skip de msdeploy)

Rama `feat/formas-pago-comprobantes` (sin commit) contra `origin/development` v2.6.0.

## Veredicto: APROBADO

Sin bugs Bloqueantes ni Mayores. 3 observaciones menores (apartado "Bugs y observaciones"). Las pruebas contra Meta real, el despliegue real y el navegador quedan en la lista manual del final: ningún test automático las cubre.

## Ejecución

| Comando | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | 0 errores |
| Suite C# (`WhatsAppUnitTests.exe`, compilada con la lista de archivos del workflow) | **1524 aprobados, 0 fallidos** (v2.6.0: 1265; 259 nuevos) |
| `node --test Etiquetas Notas Liquidacion WhatsAppBot` | **297 aprobados, 0 fallidos** (v2.6.0: 281; 16 nuevos) |
| Los 3 archivos de test C# nuevos están en el `csc` del workflow | Sí (comprobado además por `CI 007: ...` en la suite) |
| LocalDB `MSSQLLocalDB` | Disponible. Base nueva `sls022_qa` (tablas de `tbl/` + migraciones 006 y 015-020; la 021 no se pudo aplicar por falta del esquema base, no afecta a la 022) y luego la 022 |
| `022_whatsapp_pago_comprobantes_casos.sql` | `OK: casos 022` (C1-C12) |
| Ciclo 022 up → down → up → up | Down deja 0 tablas, 0 SP y 0 columnas de la 022 y `CONFIG_HIST` en 1000 bytes (NVARCHAR(500)); los 2 up siguientes y los casos vuelven a dar OK (repetible). Las 4 restricciones DEFAULT/CHECK con "PAGO" o "COMPROB" que quedan pertenecen a `FACTURAS` y `TIPO_COMPROBANTE_FISCAL`, no a la 022 |

## Verificación independiente del texto sembrado

Se extrajo el bloque 3.1 y el 3.3 de la spec y se compararon con lo que dejó la 022 en la base (`CAST ... AS VARBINARY` decodificado en UTF-16):

| Texto | Spec (caracteres) | Base (caracteres) | Igual byte a byte | Con CR | Con "Qik" | Con "Ã" |
|---|---|---|---|---|---|---|
| 3.1 formas de pago | 778 | 778 | Sí | No | No | No |
| 3.3 acuse | 84 | 84 | Sí | No | No | No |

La 022 es UTF-8 con BOM y el primer carácter es el emoji de tarjeta (UNICODE 55357, verificado también por los casos SQL y por la prueba C# que lee el archivo y lo compara con `TextosBot`). La única aparición de "Qik" en la 022 es el comentario "sin Qik, P7".

## Tabla de verificación

Los nombres de test son los del reporte de la suite (`[PASS]`); `SQL` = casos 022; `Node` = `wa-pago-comprobante.test.js`.

### HU-01 Envío tras la confirmación con ubicación

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Pin válido en almacén: B3 y después B14 (texto libre, sin plantilla) | `Pago maquina: pin con el paquete en almacen = B3 y una candidata`; `Pago entrada: B3 sale primero y luego B14`; `Pago entrada: B14 es texto libre con el texto por defecto` | OK |
| Pin con el paquete en DESPACHADA: B4 y después B14 | `Pago maquina: pin con el paquete fuera del almacen = B4 y una candidata` | OK |
| Pin desde "No estaré disponible" o B13 se trata igual | Mismos tests: el disparo cuelga de `AplicarPin`, que usan todas las rutas de pin válido; `Pago maquina: pin repetido de una orden ya lista tambien es candidata` | OK |
| Sin ubicación no hay B14 (botón, texto, pin fuera de rango, `unsupported`) | `Pago maquina: un boton no dispara`; `un texto no dispara`; `pin fuera de rango no dispara`; `unsupported no dispara` | OK |
| Casos sin respuesta (pausa, sin coordinación, en ruta/entregada/cancelada) | `Pago maquina: B12 (sin coordinacion) no dispara`; `pausa por ayuda no dispara`; `en ruta no dispara`; baja y estados en `Pago reintento: con baja / en pausa / sin coordinacion no se envia` | OK |
| Orden: B14 solo tras la respuesta de Meta a B3/B4; si B3 falla de forma definitiva se intenta igual | `Pago entrada: B3 sale primero y luego B14`; `Pago entrada: si B3 falla, B14 sale igual`; `B14 queda ENVIADO aunque B3 fallara` | OK |
| No cuenta como proactivo ni lleva monto | `Pago entrada: el mensaje no lleva monto`; B14 va por `IEnviadorLibre` y no toca los contadores (revisado en `ProcesadorPagoInfo`) | OK |

### HU-02 Facturas pagadas

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Factura pagada: 0 mensajes y traza "Formas de pago omitidas: factura pagada" | `Pago entrada: todas pagadas = solo B3, sin reserva y con E43`; `la factura pagada recibe E43 FACTURA_PAGADA`; Node `E43: omitida o no enviada` | OK |
| Factura no pagada: se envía | `Pago entrada: B3 sale primero y luego B14` | OK |
| Grupo mixto: 1 mensaje; todas pagadas: 0 | `Pago entrada: grupo mixto = 1 solo B14 y solo se reserva la no pagada`; `todas pagadas = solo B3` | OK |
| Estado desconocido = no pagada (regla `TOTAL <= PAGO`) | `Pago: PAGO nulo no esta pagada (se envia)`; `TOTAL nulo no esta pagada`; `1000/999.99`; `1000/1000`; `0/0`; `Pago: la 022 usa la misma regla en Orden_Contexto y PagoInfo_Contexto`; SQL C3 | OK |

### HU-03 Una sola vez

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Ubicación repetida: B3 y 0 mensajes de pago | `Pago entrada: una ubicacion repetida no repite B14 (una vez por orden)`; `reserva rechazada (ya enviado o incierto) = 0 mensajes B14`; SQL C4 (`ENVIADO`/`INCIERTO` no se reservan) | OK |
| Mismo wamid reentregado | Reserva atómica en `sp_SLS_WA_PagoInfo_Reservar` (SQL C4: 2 llamadas = 1) y bandeja con `WAMID UNIQUE` | OK |
| Pines simultáneos | SQL C4 (reserva con `UPDLOCK, HOLDLOCK`; 2 llamadas dan 1 reserva). No se probó concurrencia real de 2 conexiones: ver nota en la lista manual | OK |
| Grupo de 2 órdenes: 1 mensaje, ambas informadas | `Pago entrada: grupo mixto = 1 solo B14`; SQL C4 (grupo parcial) | OK |
| Otra orden del mismo cliente recibe su mensaje (P9) | Una fila por `CODIGO_ID` en `SLS_WA_PAGO_INFO` (SQL C4) | OK |
| Recoordinación tras devolución: 0 mensajes | SQL C4: `ENVIADO` no se vuelve a reservar | OK |

### HU-04 Interruptores y teléfonos permitidos

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Teléfono no permitido: 0 mensajes, 0 descargas, 0 archivos | `Pago entrada: telefono no permitido = 0 envios, 0 reservas y 0 eventos de pago`; `= 0 Comprobante_Registrar`; `Comp acuse: telefono no permitido = sin acuse`; `Pago reintento: telefono no permitido no se envia` | OK |
| Bot apagado: 0 mensajes y 0 acuses | Los pasos `PAGO_INFO`, `COMPROBANTES` y la bandeja corren solo dentro de `_opciones.Activo` (`BotDespachador`, revisado); prueba de despachador existente de bandeja apagada | OK |
| Envío automático apagado y bot encendido: B14 sale | B14 no depende de `EncolarActivo` (revisado en `ProcesadorPagoInfo`; `Pago entrada: B3 sale primero y luego B14` con config por defecto) | OK |
| Mensaje desactivado (P1): 0 mensajes | `Pago entrada: con el interruptor apagado solo sale B3 y no se reserva`; `E43 DESACTIVADO una vez por orden`; `Pago reintento: con el interruptor apagado no se envia` | OK |

### HU-05 Traza y fallos

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Envío aceptado: "Formas de pago enviadas" con marcas de entregado y leído, sin texto ni cuentas | Node `E42: formas de pago enviadas, con marcas de entregado y leido y sin texto ni cuentas`; `Pago entrada: el mensaje B14 queda registrado y enlazado al resultado`; `Contrato 007: ... Traza_Emite_Mensaje`; SQL C5 (E42 por factura una sola vez) y C10 | OK |
| Error temporal: 1 reintento a 5 min y luego "no enviadas" | `Pago resultado: error temporal = REINTENTO a 5 min`; `fallo de red antes de enviar = REINTENTO`; `Pago reintento: un segundo fallo temporal es FALLIDO TEMPORAL_AGOTADO (1 solo reintento)`; `Pago reintento: con la ventana cerrada queda FUERA_VENTANA` | OK |
| Incierto, ventana cerrada o definitivo: sin reintento | `timeout despues de enviar = INCIERTO (nunca se reenvia)`; `131047 = FUERA_VENTANA`; `error definitivo = FALLIDO`; `sin destino = FALLIDO SIN_DESTINO`; `Pago reintento: sin filas vencidas no se envia nada (un INCIERTO no se reclama)`; `Pago ventana: ...` | OK |
| La confirmación no depende del mensaje de pago | `Pago resultado: una excepcion al enviar B14 deja INCIERTO y no relanza`; `si falla el registro del mensaje ya enviado igual queda ENVIADO`; `TrasConfirmacionAsync` no lanza y se llama después de `ResponderAsync` | OK |

### HU-06 Formato y límites

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Formato idéntico a 3.1, sin mojibake, LF | `Pago entrada: el texto sale identico en UTF-8, sin mojibake, sin CR y de hasta 4096`; `contenido de la spec 3.1 (sin Qik)`; `Pago textos: la siembra 3.1 de la 022 es igual a la constante de C#`; SQL C1; comparación independiente de este QA (778/778, igual) | OK |
| Longitud ≤ 4.096 y texto editado más largo no se guarda | `Pago validador: acepta 4096 caracteres y 25 MB`; `4097 caracteres es TEXTO_LARGO`; `CRLF cuenta como un solo caracter`; SQL C1/C2 (CHECK rechaza 4.097, historial con 4.096); Node `Validacion: ... 4.096 si, 4.097 no` | OK |

### HU-07 Comprobantes

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Comprobante válido: se guarda, E44 con fecha/tipo/tamaño y enlace, marca en Consulta, acuse y no B1, factura intacta | `Comp maquina: imagen con pago informado = comprobante, sin respuesta y sin B1 ni marca de menu`; `Comp entrada: la imagen no recibe B1 ni ninguna respuesta`; `Comp procesador: el exito deja GUARDADO con mime, tamano, SHA-256 y E44`; `el acuse B15 sale con el texto por defecto`; `Contrato 007: la fila con comprobante emite Comprobante{Recibido, Cantidad, Ultimo}`; Node `E44` y `Chip comprobante`; SQL C7 y C9 | OK |
| Varios comprobantes: se guardan los 3, 1 acuse cada 30 min | `Comp acuse: los 3 archivos se guardan`; `3 archivos seguidos = 1 solo acuse`; `intervalo de 30 minutos`; `el SP exige 30 min entre acuses y la ventana de 24 h`; SQL C8 | OK |
| Tipo no admitido: E45 y B1 | `Comp maquina: un .docx registra E45 NO_ADMITIDO y sigue con B1`; `un audio registra E45`; `zip, gif y sticker no son comprobantes`; `Comp entrada: un audio registra E45 y responde B1` | OK |
| Tamaño máximo: no se guarda, E45 con tamaño, sin acuse | `Comp tamano: file_size mayor al limite se rechaza sin descargar`; `aunque Meta declare un tamano chico, el flujo se corta al pasar del limite`; `exactamente el limite es valido`; `Comp grande: RECHAZADO con E45 DEMASIADO_GRANDE, tamano y limite`; `sin acuse (spec literal)` | OK |
| Sin mensaje de pago previo: como hoy (B1), sin guardar | `Comp maquina: sin pago informado cae en la fila 14 actual (B1) y no se guarda`; `Comp entrada: sin pago informado responde B1 y no guarda` | OK |
| Idempotencia por wamid | `Comp entrada: el mismo wamid repetido es una sola ficha (idempotente)`; SQL C6; E44 con clave propia (`Comp procesador: el SP inserta el E44 por cada factura enlazada ... una sola vez`, SQL C7) | OK |
| Varias órdenes: 1 archivo, evento en cada factura | `Comp maquina: solo se enlazan las ordenes con las formas de pago ya informadas`; `CAMBIO_MARCA al hub por cada factura`; SQL C7 (E44 por factura) | OK |
| Fallo de descarga: 3 reintentos (1/5/15) y luego E45; no disponible sin reintento | `Comp reintentos: intento 1 = REINTENTO a 1 min`, `intento 2 ... 5 min`, `intento 3 ... 15 min`, `tras 3 reintentos queda FALLIDO con E45 NO_DESCARGADO y sin acuse`; `Comp no disponible: 404 / 131052 = FALLIDO sin reintento`; `Comp errores Meta: 5xx y 429 son temporales`, `100 (id invalido) = no disponible` | OK |

### HU-08 Seguridad y ubicación

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Guardado fuera de la base, con ficha (ruta, mime, tamaño, SHA-256, wamid, CODIGO_ID, fecha) | `Comp almacen: ruta relativa aaaa/mm/guid.ext`; `el archivo queda en disco con el mismo contenido`; `el nombre es un guid aleatorio`; ficha en SQL C6/C7. D2 aprobado: carpeta dentro del sitio en `App_Data\Comprobantes` | OK (con la desviación aprobada D2) |
| Los despliegues no borran comprobantes | `CI 007: la regla skip de App_Data\Comprobantes esta en las 4 invocaciones de msdeploy`; revisión del diff: 4 invocaciones `-verb:sync`, cada una con `-skip:skipAction=Delete,absolutePath=\\App_Data\\Comprobantes(\\|$)` y `...\\App_Data$`, mismo formato que `_secrets`. Despliegue real no ejecutado | OK |
| Sin acceso público | IIS bloquea `App_Data` por defecto (`hiddenSegments` heredado; el `Web.config` solo añade `_secrets` y no usa `<clear/>`); `Comprobante: busca solo por id y lee la ruta guardada dentro de la raiz`. Comprobación por URL directa en el servidor: manual | OK |
| Acceso autenticado y con permiso; sin sesión, Cliente, Delivery o sin permiso: rechazo | `Comprobante: sin permiso = 403 y 0 lecturas de disco ni de base`; `un usuario Cliente es 403 aunque traiga permisos`; `un usuario Delivery es 403`; `accion GET, no anonima` (`[ValidarSesion]` en la clase); `con permiso y hash correcto entrega el contenido y el mime por la extension`; `PDF inline con nombre saneado`; `nosniff y private, no-store` | OK |
| Descarga: solo https y hosts de Meta, redirecciones, tope en flujo, bytes mágicos, SHA-256, escritura atómica, ruta bajo la raíz | `Comp hosts: ...` (http, IP, localhost, puerto, credenciales, dominios que contienen el nombre); `Comp hosts descarga: una redireccion a un host ajeno se rechaza sin seguirla`, `como mucho 3 redirecciones`; `Comp tamano: ... el flujo se corta`; `Comp tipo real: ... MZ renombrado a .pdf se rechaza`, `png declarado como jpeg se guarda como png`; `Comp hash: un SHA-256 distinto al de Meta es temporal`; `Comp almacen: no quedan archivos .part (escritura atomica)`; `Comp ruta: se rechaza la ruta guardada ...` (13 casos de traversal); `Comprobante: ruta guardada invalida se rechaza sin leer disco` (5 casos); `Comprobante: un SHA-256 distinto = 500 INTEGRIDAD`; `Comp descarga: el token va en la cabecera Authorization y nunca en la url` | OK |
| Carpeta no configurada o no escribible: traza, alerta y reintentos | `Comp carpeta: sin permiso de escritura = REINTENTO con motivo NO_GUARDADO`; `tras los reintentos queda FALLIDO con E45 NO_GUARDADO`; `sp_SLS_WA_Alertas avisa COMPROBANTE_NO_GUARDADO`; `Comp almacen: sin carpeta es NO_CONFIGURADA`; SQL C11 | OK |

### HU-09 Administración de los textos

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Editar: el siguiente envío usa el texto nuevo; historial con anterior y nuevo | `Pago entrada: el texto configurado se envia con CRLF normalizado a LF`; `Pago config: Configuracion_Guardar pasa los 4 campos`; SQL C2 (historial con 4.096 caracteres, columnas `NVARCHAR(MAX)`); Node `Historial: los textos largos van en <details> ...` | OK |
| Activar o desactivar con historial | `Pago entrada: con el interruptor apagado ...`; `Contrato 007: Configuracion emite Pagos con los 4 campos`; Node `Seccion Mensajes de pago: accesible, con contador en vivo y todo escapado`; historial `PAGO_MENSAJE_ACTIVO` en SQL C2 | OK |
| Validación: vacío, solo espacios, > 4.096, MB fuera de 1-25 | `Pago validador: texto vacio`; `solo espacios`; `4097 caracteres`; `0 y 26 MB fuera de rango`; `1 MB vale`; `rechaza caracteres de control`; Node `Validacion: vacio, solo espacios, 4.096 si, 4.097 no, controles y MB 1-25`; `Errores del servidor por campo de pagos` | OK |
| Sin permiso: el servidor rechaza | `QAC-02` existente (todo POST con antiforgery y 403 sin permiso en todas las acciones) sigue en verde; `Contrato 007: la peticion de guardado acepta los campos de pago` | OK |

### HU-10 Novedades y versión

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Entrada 2.7.0 en `Notas_Version.js` con `para: ["Interno"]` y clave `NOVEDADES.Interno = 2026-12-v270` | `Tests/Notas/*.test.js` y `Test_Notas*` en verde sin fijar la versión; revisión del diff de `Notas_Version.js` y `Tutor.js`; README actualizado en esta pasada | OK |

### Interfaz (Visual Definition of Done)

| Criterio | Evidencia | Resultado |
|---|---|---|
| Sin gráficos analíticos ni Bento Grid (no aplican: página de configuración y traza existentes, sin dependencias nuevas, ADR §3) | ADR 007 §3 | N/A |
| Iconografía vectorial coherente (Font Awesome: `fa-money-check-dollar`, `fa-receipt`, `fa-file-pdf`, `fa-ban`, `fa-file-circle-exclamation`) | Revisión de `WA_Traza.js` y `WA_Chips.js` | OK |
| Estados de la sección "Mensajes de pago": cargado, error de validación por campo (`aria-invalid`, `invalid-feedback`), deshabilitado/desactivado con texto ("está desactivado: no se envía, pero el texto se conserva"), vacío (la sección se omite si el servidor no envía `pagos`), éxito y carga heredados de la página | Node `Seccion Mensajes de pago: accesible ...`; `Valores de pagos: ... sin 'pagos' se omite la seccion` | OK (HTML y comportamiento por test; sin render en navegador) |
| WCAG 2.1 AA: contador `role="status" aria-live="polite"` con aviso en texto, `aria-describedby`, `label for`, interruptor `role="switch"`, enlace con "(pestaña nueva)" en texto oculto, objetos de 44 px, estado de los eventos con texto y no solo color, todo escapado | Node (mismo test) y revisión del HTML generado | OK por código; contraste y foco visibles quedan en la lista manual |

### Otros criterios pedidos por el orquestador

| Criterio | Evidencia | Resultado |
|---|---|---|
| Disparo solo tras pin válido y B3/B4; B12, pausa, en ruta no | Tests de máquina de HU-01 | OK |
| Retry policy (5 min, un solo reintento, incierto/ventana/definitivo sin reintento; descarga 1/5/15) | HU-05 y HU-07 | OK |
| E42-E45 en la traza y chip en la Consulta | Node `E42`, `E43`, `E44`, `E45`, `Los eventos E42-E45 del bot cuentan en la pestana WhatsApp`, `Chip comprobante: ...` | OK |
| Regla msdeploy en las 4 invocaciones | Diff y test `CI 007` | OK |
| `.gitignore` de la carpeta | `git check-ignore` confirma `CapaPresentacionAdmin/App_Data/Comprobantes/` ignorada; test `Comprobante: la carpeta de comprobantes esta en .gitignore` | OK |
| Migración 022 up/down + casos | LocalDB: ver "Ejecución" | OK |
| Cabeceras de seguridad de la descarga (`nosniff`, `private, no-store`, `inline`) | `Comprobante: nosniff y private, no-store`; `PDF inline ...` | OK |

## Bugs y observaciones

No hay bugs Bloqueantes, Mayores ni Menores que obliguen a volver al dev.

| # | Severidad | Hallazgo | Pasos / Esperado vs obtenido |
|---|---|---|---|
| O-1 | Observación (no bloquea) | La lista blanca de hosts de descarga incluye `fbcdn.net` además de `fbsbx.com`, `facebook.com` y `whatsapp.net` del ADR §2.3.4 | Revisar `HostsMeta.Sufijos`. Esperado por el ADR: 3 sufijos. Obtenido: 4 (`fbcdn.net` es el CDN de Meta, `https` obligatorio). Recomendación: mantenerlo y anotarlo en el ADR |
| O-2 | Observación | `Notas_Version.js` 2.7.0 trae 4 puntos en "Nuevo" y no la frase única de HU-10 | Cubre el mismo contenido con "Dónde:" y `para: ["Interno"]`; las pruebas de novedades pasan. Aceptable salvo que el dueño quiera el texto literal |
| O-3 | Observación | El README del repo tenía la lista de `csc` desactualizada (faltaban `BotConfigFeriadosTests` y `BotConfigPaginaTests`); se corrigió junto con las 3 nuevas | Sin impacto en el CI (el workflow ya las lista) |

Riesgos aceptados por el dueño o ya documentados: la carpeta vive dentro del sitio (D2) y debe entrar en las copias de seguridad del hosting; no hay purga (R1 pendiente); un archivo de más del límite no recibe respuesta (spec literal); una empresa que envíe `PAGO = 0` en un pedido pagado hará que el cliente reciba B14 (D1).

## Cobertura que ningún test automático da

- Meta real: ni el envío de B14 y B15 ni la descarga del `media-id` se probaron contra la Graph API (hay dobles de `HttpMessageHandler`).
- Concurrencia real de dos pines simultáneos con dos conexiones a la base.
- Un despliegue msdeploy real (solo se verificó la regla en las 4 invocaciones).
- Render en navegador de la traza, la Consulta y la página de configuración (sin capturas).
- Permisos reales de escritura del App Pool sobre `App_Data\Comprobantes` en el hosting.

## Lista manual para probar en producción (solo con teléfonos permitidos)

Precondiciones: aplicar la migración 022; `WhatsApp_Bot_TelefonosPermitidos` con los teléfonos de prueba (con la lista vacía en producción el bot no restringe); `WhatsApp_Bot_Activo = true`; carpeta `App_Data\Comprobantes` con permiso Modificar para el App Pool (si `WhatsApp_Comprobantes_Ruta` está vacía) y dentro de las copias de seguridad; una factura de delivery de prueba con `PAGO` menor que `TOTAL` (no pagada) y otra con `PAGO >= TOTAL`.

1. Opciones > Bot WhatsApp: aparece la sección "Mensajes de pago" con el interruptor activado, los dos textos y 10 MB. El texto de pago empieza por la tarjeta y no tiene Qik ni caracteres extraños.
2. Enviar el pin válido desde un teléfono permitido con la factura no pagada: llegan B3 y, justo después, el mensaje de pago con negritas, emojis y saltos de línea idénticos a la spec, sin monto. La traza muestra "Formas de pago enviadas" y luego entregado y leído, sin el texto ni las cuentas.
3. Repetir la ubicación: llega B3 con la ruta vigente y no un segundo mensaje de pago.
4. Con la factura pagada: llega B3 o B4 y ningún mensaje de pago; la traza muestra "Formas de pago omitidas: factura pagada".
5. Un teléfono no permitido envía un pin, una foto y un PDF: 0 respuestas, 0 archivos en la carpeta.
6. Solo pulsar un botón o escribir texto, o enviar un pin fuera de rango: no llega mensaje de pago.
7. Enviar una foto JPG o PNG, y luego un PDF, desde el teléfono con el pago ya informado: no llega el menú B1; llega el acuse una sola vez en 30 minutos; la traza muestra "Comprobante de pago recibido" con tipo y tamaño en menos de 1 minuto; la Consulta muestra el chip "Comprobante recibido" en menos de 5 minutos.
8. "Ver comprobante" abre la imagen o el PDF en una pestaña nueva con el tipo correcto. Con otro usuario interno sin permiso de consulta de facturas, y con un usuario Cliente o Delivery, la URL devuelve 403 sin contenido; sin sesión redirige al inicio de sesión.
9. Pedir `https://<sitio>/App_Data/Comprobantes/...` directamente: no entrega el archivo (404.8 o 403).
10. Enviar un audio, un .docx y un .zip: la traza muestra "Archivo no admitido" y el bot responde el menú B1. Enviar una imagen mayor al límite (bajar el límite a 1 MB para la prueba): "Archivo demasiado grande" y sin acuse.
11. Enviar un archivo con la factura pagada o sin pago informado: se comporta como antes (B1, sin guardar).
12. Editar el texto de pago en la página (añadir una línea), guardar, abrir una orden nueva: el mensaje usa el texto nuevo; el historial muestra el antes y el después completos en un desplegable. Intentar guardar vacío, solo espacios o más de 4.096 caracteres: no guarda y muestra el aviso. Desactivar el mensaje: ya no se envía y la traza muestra "omitidas: mensaje desactivado en la configuración".
13. Tras el siguiente despliegue: el comprobante guardado sigue abriéndose (el SHA-256 se verifica en cada lectura; un error 500 INTEGRIDAD indicaría un archivo alterado) y la carpeta no se vacía.
14. Revisar en el navegador contraste, foco visible por teclado, lector de pantalla en el contador y objetivos de 44 px en la sección nueva, y el chip y el botón "Ver comprobante" en móvil.

## Revalidación tras los 7 arreglos de revisión (09/12/2026)

Cambios del backend revisados: migración 022 (`sp_SLS_WA_PagoInfo_Reservar` fija `LIDER_CODIGO_ID` = menor orden reservada; `sp_SLS_WA_PagoInfo_Resultado` con `@CodigoIds` opcional; `sp_SLS_WA_PagoInfo_Reclamar` transaccional) y el resto de arreglos de código.

| Comprobación | Resultado |
|---|---|
| MSBuild Debug | 0 errores |
| Suite C# | **1538 aprobados, 0 fallidos** (antes 1524) |
| `node --test` | **297 aprobados, 0 fallidos** |
| LocalDB `sls022_qa`: 022 down → up con el archivo nuevo, más `022_whatsapp_pago_comprobantes_casos.sql` | `OK: casos 022` |
| Prueba ad hoc (en transacción con rollback): reservar `@b,@a` pasando `@b` como líder | `LIDER_CODIGO_ID` queda en la menor orden reservada (`@a`) en ambas filas |
| Prueba ad hoc: `Resultado` con `@CodigoIds = @b` | Solo `@b` pasa a ENVIADO con su E42; `@a` sigue ENVIANDO |
| Prueba ad hoc: `Resultado` con `@CodigoIds = NULL` | Resuelve las ENVIANDO restantes (`@a`) |

README: conteo de C# actualizado a 1538 en la sección 3, en el pipeline y en la entrada v2.7.0. Veredicto: **APROBADO** (sin cambios).
