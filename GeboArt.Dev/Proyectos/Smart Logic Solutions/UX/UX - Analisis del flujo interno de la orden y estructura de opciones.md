---
tags: [smart-logic-solutions, ux]
fecha: 2026-12-15
version_sistema: 2.32.0
estado: EN CURSO — decisiones 1, 2 y 4 respondidas el 15/12/2026; resto pendiente
issue: "#298"
---
# UX - Análisis del flujo interno de la orden y estructura de opciones

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue: #298 «Panel interno: menú por etapas del flujo de la orden, Ficha única y buscador de órdenes» (#295 y #297 se implementan aparte) · Relacionadas: [[UX - Vista seguimiento ordenes sin coordinar]], [[UX - Devolucion reasignacion almacen]], [[UX - Forma de pago real al entregar]], [[UX - Cierre de caja diseño Stitch]], [[UX - Bot WhatsApp y trazabilidad por factura]].

Fuente: mapa del proceso y diagnóstico (D1 a D42) armados sobre el código de la v2.32.0 y tres propuestas alternativas («etapas», «ficha», «bandejas»). Nada se ha cambiado en el código. Las rutas de archivo son relativas al repositorio. Lo marcado **sin verificar** no se comprobó contra la base de datos.

---

## 1. Resumen ejecutivo

1. Hoy una orden normal (domicilio, pago en efectivo) obliga al personal a pasar por unas **8 pantallas y 6 entradas del menú** desde que llega hasta que se liquida y se paga al mensajero.
2. El menú no sigue el orden del trabajo: casi todo (recibir paquetes, coordinar, asignar, devoluciones y **cobrar al mensajero**) está metido en «Inicio A.», y la Liquidación aparece antes que el Cierre de caja.
3. El dinero está repartido: el cobro al mensajero vive en la pantalla de Asignación; las transferencias se confirman en tres sitios distintos con reglas distintas; el pago a mensajeros está dentro de «Reportes»; el anticipo de la empresa, en «Opciones».
4. Hay acciones importantes escondidas detrás del número de factura (Completar datos, Corregir método, Atención resuelta) que en la pantalla de Asignación no existen.
5. La misma palabra significa cosas distintas: «Recibir» se usa para 4 acciones y «Devolver» para 3.
6. Hay callejones sin salida: una transferencia marcada «No recibida» por error, un cobro de otro día que no se puede anular, faltantes del mensajero que nadie ve, una orden por API que no se puede recibir.
7. **Recomendación:** ordenar el menú por etapas del proceso (Entrada → Coordinación → Ruta → Devoluciones → Caja → Empresas → Mensajeros → Reportes → Configuración) y dar a cada orden una **Ficha única** que se abre desde cualquier pantalla, con su historial y «lo siguiente que hay que hacer».
8. Se hace por fases: primero arreglos rápidos sin rediseño (menú, nombres, botones rotos, permisos), luego la Ficha y el buscador, y por último los centros de Caja, Entrada y Ruta diseñados con Stitch.
9. Ningún estado de la orden cambia. Solo cambia dónde está cada opción y cómo se llama.
10. Los callejones que tocan reglas de negocio (reabrir una «No recibida», saldar faltantes, anular factura, cierre de nacionales) van por su lado, cada uno con su spec.
11. El dueño tiene que decidir 12 cosas (sección 7), sobre todo: si se acepta el menú por etapas, si la confirmación de transferencias queda en un solo sitio, si Caja necesita permisos separados y cómo encaja el grupo «Devoluciones» con la decisión de #231 (las acciones van sobre la orden, sin módulo aparte).
12. La propuesta choca con cuatro decisiones vigentes que hay que resolver antes de la spec (sección 5.5): el módulo de almacén retirado en #231, no mostrar «Pago: Pendiente/Pagada», el conteo ciego y el indicador del bot que hoy vive en la Consulta.

---

## 2. Proceso actual

### 2.1 Etapas

| # | Etapa | Estado de la orden | Dónde se hace hoy |
|---|---|---|---|
| E1 | Entrada de la orden | — → FACTURADA (o PENDIENTE si llega por API o sincronización) | Inicio E. (empresa o interno con «Actuar como») · Inicio A. › Cargar Facturas · API |
| E2 | Despacho y recogida | FACTURADA → DESPACHADA | Inicio E. › Hoja de despacho · App Entregas › Recoger |
| E3 | Llegada a SLS | → PENDIENTE | Inicio A. › pestaña Recepción (la última) |
| E4 | Revisión de datos y coordinación (bot) | sin cambio (cambia el estado del bot) | Inicio A. › Consulta · menú Sin coordinar |
| E5 | Asignación y ruta | PENDIENTE / EN ALMACEN → ASIGNADA | Inicio A. › Consulta (Asignar selección) · Inicio A. › Asignación (escáner) |
| E6 | Entrega o no entrega | ASIGNADA → E. CLIENTE, o devolución POR REVISAR | App Entregas |
| E7 | Confirmación de transferencias | cambia la transferencia (P/C/N) | Consulta › Pagos por confirmar · Recibir dinero · Cierre Caja › Paso 2 |
| E8 | Cobro al mensajero y devoluciones | E. CLIENTE → RECIBIDA · PENDIENTE ALMACEN → EN ALMACEN | Inicio A. › **Asignación** › Recibir / Recibir todas |
| E9 | Caja del día | sin cambio | Cierre Caja › Cierre Caja |
| E10 | Liquidación, factura y cobro a la empresa | RECIBIDA → liquidada | Liquidación → Facturación › Consultar Facturas |
| E11 | Pago a mensajeros | pago del mensajero marcado | Reportes › Pago Mensajeros |
| E12 | Correcciones y auditoría | varios | Asignación › Recepciones de hoy · Cierre Caja › Historial |

Ramas: **R1 devolución** (POR REVISAR → PENDIENTE ALMACEN → EN ALMACEN → reasignar o DEVUELTA AL COMERCIO) · **R2 devuelta a la empresa** (DEVUELTA → Reenviar o Cancelar) · **R3 anulada** por la empresa (desde FACTURADA).

### 2.2 Diagrama

```mermaid
flowchart TD
  A1[Empresa crea orden<br/>Inicio E.] -->|FACTURADA| A2[Hoja de despacho<br/>Inicio E.]
  A2 --> A3[Recoger<br/>App Entregas]
  A3 -->|DESPACHADA| A4[Recibir paquete<br/>Inicio A. › Recepción]
  API[Factura por API<br/>sin pantalla] --> P0
  SYNC[Cargar Facturas<br/>Inicio A.] --> P0
  A4 --> P0((PENDIENTE))
  P0 --> B1{¿Datos y WhatsApp?}
  B1 -- no --> B2[Completar datos<br/>Consulta › nº factura · Sin coordinar]
  B2 --> B1
  B1 -- sí --> B3[Bot coordina]
  B3 --> C1[Asignar<br/>Consulta o Asignación]
  C1 --> AS((ASIGNADA))
  AS --> D1{Mensajero<br/>App Entregas}
  D1 -- Entregar --> EC((E. CLIENTE))
  D1 -- Devolver --> DV[POR REVISAR<br/>Consulta › Devoluciones]
  DV -- Aceptar --> PA[PENDIENTE ALMACEN] --> EA((EN ALMACEN))
  EA -->|Reasignar| C1
  EA -->|Devolver al comercio · Consulta| DC((DEVUELTA AL COMERCIO))
  EC --> T1{¿Transferencia P?}
  T1 -- sí --> T2[Confirmar / No recibida<br/>3 sitios distintos]
  T2 --> R0
  T1 -- no --> R0[Cobrar al mensajero<br/>Inicio A. › ASIGNACIÓN]
  R0 --> RC((RECIBIDA))
  RC --> K1[Cierre del día<br/>Cierre Caja]
  RC --> L1[Liquidación → Factura → Pago<br/>Liquidación · Facturación]
  RC --> M1[Pago a mensajeros<br/>REPORTES]
  P0 -->|Devolver a la empresa · Consulta| DE((DEVUELTA))
  DE -->|Reenviar / Cancelar · Inicio E.| A1
```

La liquidación no exige que exista un cierre de caja guardado: sale directamente de RECIBIDA.

### 2.3 Casos (resumen)

| Caso | Recorrido actual | Lo que duele |
|---|---|---|
| C1 Domicilio en efectivo (camino feliz) | Inicio E. → Recepción → Consulta/Asignación → App → Asignación (cobrar) → Cierre Caja → Liquidación → Facturación → Reportes | ~8 cambios de pantalla; el cobro está en Asignación |
| C2 Envío nacional | Igual hasta PENDIENTE; asignación con otro diseño («AGREGAR», «Delivery»); se «recibe» en terminal y ahí termina | No hay estados después de E. TERMINAL; «Quitar» no tiene bloqueos en nacional |
| C3 Factura por API | Llega sola; Recepción la rechaza («se recibe en Facturas API») y en esa pestaña no hay acción para recibir | Si la empresa no confirma, la orden queda congelada; «Eliminar» deja la orden viva |
| C4 Datos incompletos / sin WhatsApp | Consulta › nº de factura › Historial › Completar datos, o menú Sin coordinar | Acciones escondidas; Pausar bot solo en Listas por ruta |
| C5 Pagada por adelantado | Total: sin paso propio. Parcial: la caja exige el saldo exacto | Error 51419 bloquea toda la recepción sin decir qué orden (#284); servicio prepagado sin interfaz |
| C6 Efectivo, transferencia o mixto | Confirmar la P en uno de 3 sitios; luego Recibir todas | Recibir todas no deja confirmar las P: hay que ir y volver |
| C7 Transferencia no recibida o «No recibida» por error | P→N en 3 sitios; C→N solo administrador en Cierre; N por error: dos «Corregir método» o «Anular cobro» solo ese día | Callejón (#295); faltante del mensajero sin aviso; texto que menciona una acción que no existe |
| C8 No entregada → almacén → reasignar o devolver al comercio | Revisar en Consulta; recibir en almacén en 3 sitios; devolver al comercio con un botón pequeño | Acciones dispersas; con P pendiente no se puede devolver |
| C9 Devuelta a la empresa o anulada | Consulta › columna Devolver, o Inicio E. | El interno no ve DEVUELTA/ANULADA en Inicio A. |
| C10 Doble cobro / incidencia | Consulta › Pagos por confirmar › Revisar (caso A o B) | La devolución al cliente no deja constancia |
| C11 Diferencias en la recepción | Autorización al recibir y al cerrar; consulta en Historial de cierres | No hay forma de saldar ni descontar un faltante |
| C12 Correcciones | Anular cobro (solo hoy) → rehacer cierre → Historial | Una corrección cruza 3 pantallas; no existe «des-recibir» |
| C13 Liquidación con anticipo | El anticipo se registra en Opciones › Empresas; luego Liquidación | El dinero de la empresa está en Configuración |
| C14 Factura de la liquidación | Liquidación › Facturar → Facturación › Pagar, o «Marcar deuda pagada» en Liquidación | Dos sitios para saldar; no existe Anular factura |
| C15 El mensajero no marca «Entregada» en la app | Desde la 051 Cobrar solo toma órdenes en E. CLIENTE. Si el mensajero no usa la app (en producción el 08/12 había 0 en E. CLIENTE, `ADR 005 - Anexo O4`), el interno tiene que entrar a menú «App de mensajeros» › Entregas, elegir el mensajero y entregar por él (queda `EJECUTOR_REAL_ID`) antes de poder cobrar | La propuesta no decía dónde queda este paso; la caja depende de él. Tarea 8 de `Pendientes.md` (guarda temporal de la 008) sigue abierta |
| C16 «Quitar» sobre una orden ya entregada (E. CLIENTE, sin cobrar) | Asignación › Quitar + escáner. La orden vuelve a PENDIENTE, se borra la asignación y se limpia el pago (inventario del ciclo, T10 y §5.7). Solo la regla 50 bloquea, y únicamente con la orden RECIBIDA | Riesgo de perder el rastro de una entrega con dinero en la calle. **Sin probar** contra la base |
| C17 Nacional: el mensajero no ve sus órdenes | La app solo maneja Domicilio (`sp_Mensajero_Facturas` filtra `DA.TIPO = 'DELIVERY'`); la oficina marca E. TERMINAL a mano. Nacional tampoco tiene rama de devolución (no existe almacén ni devolver al comercio para nacionales) | Cubierto solo en parte por F3-5 |

---

## 3. Problemas encontrados, priorizados

**Prioridad 1 — afectan dinero o dejan órdenes sin salida**

| # | Problema | Evidencia |
|---|---|---|
| D3 | El cobro al mensajero vive en Asignación (logística), aunque exige el permiso de Cierre de caja | `Views/Home/_Home_A_Delivery_Asignacion.cshtml:103,161-170`; `ReglasCierre.cs:202-205` |
| D8 | Confirmar/«No recibida» una transferencia en 3 sitios con reglas distintas | Consulta, Recibir dinero, Cierre Caja › Paso 2 |
| D23 | «No recibida» por error: dos «Corregir método»; si ya se cobró, solo el mismo día | #295 |
| D24 | Anular un cobro de otro día: la pantalla solo lista hoy; el servidor admite 31 días | `Js/…/Caja_Recepcion.js:932`; `ReglasRecepcion.cs:225-234` |
| D25 | Una C pasada a N con la orden ya cobrada crea un faltante del mensajero sin aviso | migración 044:70-72 |
| D29 | Corregir método no aparece si la orden se creó días atrás (filtro por fecha de creación) o si hay más de 255 | `Home_Administrativo.js:41-43`; #277 |
| D30 | Error 51419 bloquea toda la recepción sin decir qué orden | #284 |
| D41 | Liquidación, Facturación, Reportes Empresas y Configuración no comprueban permiso en el menú; en el servidor Liquidación solo protege «Anular» | `_Menu.cshtml`; `Entrega_LiquidacionController.cs:112` |
| D11 | La asignación por escáner no valida el estado de origen (**sin verificar** en la base si acepta FACTURADA o ANULADA) | migración 062:560 |
| D22 | Orden por API rechazada en Recepción y sin acción en Facturas API | `CapaNegocio/CN_Despacho.cs:102`; `Js/Factura_API/Factura_API.js:171` (aparcado por el dueño) |
| D43 | «Quitar» devuelve a PENDIENTE una orden ya entregada (E. CLIENTE) y limpia su pago; solo la regla 50 (RECIBIDA) lo impide (**sin probar**) | `fn_Factura_Bloqueos_Asignacion` (049:17-69); `sp_Factura_Funciones_Asignacion` @FUNCION 2 (062:560) |
| D44 | El cobro depende de que el mensajero marque «Entregada»; si no usa la app, el interno debe entregar por él desde «App de mensajeros». Ese paso no tiene sitio en la estructura | Migración 051; `ADR 005 - Anexo O4`; `Pendientes.md` tarea 8 |

**Prioridad 2 — orden y estructura**

| # | Problema | Evidencia |
|---|---|---|
| D1 | El menú no sigue el proceso (Liquidación antes que Caja; Reportes con un pago dentro) | `Views/Shared/_Menu.cshtml:15-178` |
| D2 | Inicio A. ordena por tipo de orden; la entrada (Recepción) es la última pestaña | `Views/Home/Home_Administrador.cshtml:46-93` |
| D4 | La Consulta mezcla 5 etapas (bot, asignación, devoluciones, pagos, devolver a la empresa) | `_Home_A_Delivery_Consulta.cshtml` |
| D5 / D6 | Pago Mensajeros en Reportes; Conciliación en Facturación; anticipo en Opciones | `Reporte_Delivery.cshtml:85`; `Factura_Reporte.cshtml:66-70`; `Empresa_Anticipo.js` |
| D7 | El interno trabaja en la pantalla de empresas para ver FACTURADA/DEVUELTA/ANULADA | Inicio A. filtra `ESTADO = 1` |
| D10 / D18 | Recibir en almacén en 3 sitios; Devolver al comercio con un botón pequeño; la lista del almacén no tiene acciones | `Devolucion_Reglas.js:430` |
| D12 / D13 | Correcciones de caja en 3 pantallas; la deuda de la empresa se salda en 2 | — |
| D15 / D16 / D17 | Historial ausente en Asignación; Completar datos y otras acciones escondidas tras el nº de factura; Pausar bot solo en Listas | `WA_Traza.js`, `WA_Panel.js`, `WA_Listas.js:137` |
| D19 | «Asignar selección» no se ve en el móvil | `d-none d-md-inline-block` |
| D26 / D27 / D28 | Doble cobro sin constancia; no existe Anular factura; nacional sin cierre después de E. TERMINAL | `WA_Pagos.js:316`; migración 049:17 |
| D45 | La liquidación toma órdenes RECIBIDA aunque su recepción no esté en un cierre de caja guardado: se puede liquidar dinero no arqueado (deducción, **sin probar**) | `063…up.sql`, `sp_Entrega_Domicilio_Liquidacion_Resumida` (líneas 40 y 70) |
| D46 | Liquidación: el filtro FACTURADO/FACTURADA está roto, las reservas `CP_LIQUIDACION` son frágiles y falta listar lo pendiente por empresa (tarea 6 de `Pendientes.md`). Afecta a la bandeja «Por liquidar» propuesta | `Analisis - Liquidacion-Estado-Actual.md` (riesgo 1); `Inicio.md` |

**Prioridad 3 — nombres, botones rotos, limpieza**

| # | Problema | Evidencia |
|---|---|---|
| D32 / D33 | «Recibir» = 4 cosas; «Devolver/DEVUELTA» = 3 cosas | — |
| D34 / D35 / D36 | Domicilio y Nacional nombran distinto lo mismo; «Inicio A./E.» no dicen nada; «Envió Nacional», filtro API «3 = Recibido», icono equivocado en «Eliminar» | `_Home_A_Envios_Asignacion.cshtml:53-69`; `Factura_API.js:144-148` |
| D37 / D38 | 4 tarjetas de Reporte de Ventas llaman a `AbrirReporte()`, que no existe; 2 tarjetas sin acción | `Factura_Reporte.cshtml` (#168); `EmpresaReporte.cshtml:104,116` |
| D39 / D40 | Vistas sin ruta; funciones globales repetidas entre `Home_Empresas.js` y `Home_A_F_D_Consulta.js` | — |
| D42 | Panel Facturas API fuera de su `@if (permisos.FACTURA_API)` y consultando cada 60 s aunque el usuario no tenga el permiso; `Api_Factura_Listar_Admin` no comprueba el permiso en el servidor; el contador de la pestaña sale de la lista ya filtrada y marca 0 al filtrar | `Home_Administrador.cshtml` (panel `FACTURA_API_PANEL`); `Home_AdministrativoController.cs:65` (contador) |
| D47 | Fallos menores de Nacional y de Cargar Facturas: «Recibir Todas» no avisa si el servidor falla y deja el botón rotulado «Procesar»; `sp_Factura_Envios_Recibir_Masivo` y `sp_Factura_Envios_Consultar_Asignadas` no están en el repositorio; Cargar Facturas preselecciona una empresa no conectada; la columna «Provincia/Terminal» muestra `DIRECCION` | `Home_A_F_E_Asignacion.js:289-353`; `Home_A_Modal_Sincronizacion.js`; `Home_A_F_E_Consulta.js:79` |
| D21 / D31 | «Ver la app de un mensajero» sin disparador; servicio prepagado sin interfaz | `_ActuarComo.cshtml:12-23`; `Servicio_PrepagoController.cs` |

Lo que el personal tiene que saberse de memoria hoy: que se cobra en Asignación; que el nº de factura es un botón; confirmar las P antes de Recibir todas; ampliar el rango de fechas para ver órdenes viejas; que Anular cobro solo sirve hoy; la receta de dos «Corregir método»; que DEVUELTA/ANULADA se buscan en Inicio E.; que las órdenes API no pasan por Recepción; que nacional se cierra a mano; que el anticipo está en Opciones.

---

## 4. Evaluación de las propuestas

Escala 1 (malo) a 5 (muy bueno).

| Criterio | Etapas (menú por etapa) | Ficha (orden al centro) | Bandejas (por rol) |
|---|---|---|---|
| Claridad para el personal | 4 — el menú cuenta el proceso | 5 — «qué hago ahora» en cada orden | 4 — cada uno ve su trabajo; depende de roles que no existen |
| Cobertura de casos y problemas | 3 — resuelve posición y nombres, no los casos raros | 5 — siguiente acción y motivo de bloqueo cubren casi todos los casos | 4 — buena, añade contadores y faltantes visibles |
| Costo y riesgo del cambio | 4 — F0 barata con rutas actuales | 2 — endpoint agregado, búsqueda global, ficha nueva | 2 — rehace Inicio A. completo; mezcla parciales (D40) |
| Compatibilidad con permisos y reglas | 3 — propone permisos por grupo, sin analizar el modelo real | 4 — el servidor calcula las acciones; reutiliza modales | 4 — la única que comprobó que no hay roles y que «administrador» = `HOME_ADMINISTRATIVO` |
| Adopción gradual | 5 — se puede publicar por piezas, rutas viejas siguen | 3 — la ficha v0 (buscador + Historial) es gradual, la v1 no | 3 — seis fases largas, la Torre como semilla ayuda |
| **Total** | **19** | **19** | **17** |

**Base elegida: «Etapas»**, porque es la única que se puede empezar ya sin rediseño y sin tocar reglas, y su árbol es el más simple de explicar. Se le añade de «Ficha» el componente que más problemas resuelve (Ficha de la orden + buscador, con acciones calculadas en el servidor). De «Bandejas» se toman: el análisis real de permisos, la página «Hoy» que crece desde la Torre de control, los contadores en el menú, «Faltantes» visibles en Mensajeros y la regla de reutilizar el diseño Stitch del Cierre que ya existe.

---

## 5. Estructura recomendada

### 5.1 Principios

1. **El menú sigue a la orden**: cada grupo es una etapa, y dentro de cada grupo las entradas van en el orden en que se trabaja.
2. **Una acción, un sitio principal.** Los demás sitios son atajos que abren el mismo componente con la misma regla (nunca copias).
3. **La orden lleva su Ficha**: un clic en el número de factura, en cualquier tabla, abre la misma Ficha con historial, estado del pago y «Siguiente paso». Las acciones no permitidas se ven deshabilitadas con el motivo.
4. **Lo masivo se queda en las bandejas; lo individual va en la Ficha.**
5. **Un verbo por acción** (glosario 5.3). Solo cambian textos visibles; los valores de estado guardados no se tocan.
6. **El servidor decide.** Mover u ocultar una opción no protege nada: cada acción se comprueba en el servidor.

### 5.2 Árbol

```
BARRA SUPERIOR
├─ Buscar orden (nº, teléfono, QR) → Ficha de la orden, en cualquier estado y sin filtro de fecha
└─ Se quedan como hoy: Modo práctica · fecha y hora · menú de usuario (Actuar como empresa, Volver a administrador, Cerrar sesión) · Cómo usarme

HOY  (evolución de la Torre de control)
├─ Tarjetas con contador por bandeja (solo las que permita el usuario) + «Para atender» + indicadores
├─ Alertas del bot e indicador «Envío automático» (solo administradores, solo lectura; hoy en la Consulta, ver 5.5)
└─ Todas las órdenes ............ la lista general de hoy (tarjetas por estado, fechas, filtros WhatsApp, Método y Transferencia)
                                 con DEVUELTA AL COMERCIO y ANULADA; sin acciones propias: cada fila abre la Ficha
                                 (ubicación a decidir, decisión 10)

1 · ENTRADA
├─ Recibir paquetes ............ escáner QR/hoja › Recibir paquete
├─ Por llegar [n] .............. FACTURADA / DESPACHADA por empresa (hoy solo en Inicio E.)
├─ Llegadas por API [n] ........ historial · Descartar registro API
├─ Sincronizar facturas ........ (botón «Cargar Facturas»)
└─ Órdenes de empresas ......... Nueva orden (Actuar como) · Editar · Hoja de despacho · Devueltas/anuladas · Devolver por lote

2 · COORDINACIÓN
├─ Sin coordinar [n] ........... Contactar · Completar datos · Marcar gestionada · Atención resuelta · Pausar bot
└─ Listas por ruta ............. (un solo sitio; incluye Pausar bot)

3 · RUTA
├─ Por asignar [n] ............. PENDIENTE + EN ALMACEN (marcadas «Reasignación») · Domicilio | Nacional mismo diseño
│                                Asignar selección (también en el móvil)
├─ Asignar con escáner ......... Asignar · Quitar · Imprimir ruta
├─ En la calle [n por mensajero]  ASIGNADA · Quitar · Reimprimir
├─ Entregar por un mensajero ... (hoy «App de mensajeros» con selector) para cuando el mensajero no marca Entregada (C15)
└─ Nacional en terminal [n] .... Confirmar en terminal

4 · DEVOLUCIONES
├─ Por revisar [n] ............. Aceptar · Rechazar (motivo y foto)
├─ Almacén [n] ................. Recibir en almacén · Reasignar (→ Por asignar) · Entregar al comercio
└─ Entregadas al comercio ...... consulta

5 · CAJA
├─ Pagos por confirmar [n] ..... P de todos los orígenes + Incidencias · Confirmar · No recibida · Revisar · Corregir método
├─ Cobrar a mensajeros ......... Cobrar · Cobrar todas · «Hay n transferencias por confirmar» · Recibir devoluciones
├─ Cobros registrados .......... selector de fecha · Detalle · Anular cobro · Rehacer cierre
├─ Cierre del día .............. (diseño Stitch ya aprobado) · Retiro de efectivo · Verificar con el banco
└─ Historial de cierres ........ Cierres · Dinero por mensajero · Diferencias por mensajero · Trazabilidad de una orden · Intentos

6 · EMPRESAS
├─ Por liquidar [n · RD$] ...... → Nueva liquidación
├─ Liquidaciones ............... Imprimir y guardar · Anular · Facturar
├─ Anticipos y prepagos ........ Registrar anticipo · Servicio prepagado (#255, sin interfaz hoy)
└─ Facturas y cobros ........... Nueva factura (manual) · Imprimir · Pagar (absorbe «Marcar deuda pagada» y «Desmarcar»)

7 · MENSAJEROS
├─ Pago a mensajeros ........... Registrar pago e imprimir
├─ Faltantes y diferencias ..... lectura hoy; saldar/descontar más adelante
└─ Ver la app de un mensajero

8 · REPORTES (solo lectura)
└─ Entregas · Pagos a mensajeros · Empresas · Ventas · Conciliación de pagos

9 · CONFIGURACIÓN (hoy «Opciones»)
└─ General · Bot WhatsApp · Mensajeros (con Recogida y horarios) · Empresas y usuarios · Comprobantes · Usuarios

FICHA DE LA ORDEN (modal grande en escritorio, página completa en el móvil)
├─ Cabecera: nº · empresa · tipo · estado · estado del bot · pago (método y confirmación P/C/N, incidencia; sin «Pago: Pendiente/Pagada», ver 5.5) · mensajero · liquidación
├─ Siguiente paso: una sola acción principal según la etapa
├─ Acciones por etapa (Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa), deshabilitadas con motivo
└─ Pestañas: Línea de tiempo (WA_Traza) · Pago y cobros · Entrega y devoluciones · Datos y conversación · Liquidación
```

### 5.3 Glosario de verbos (solo textos visibles)

| Hoy | Queda |
|---|---|
| Recibir (paquete, en Recepción) | **Recibir paquete** |
| Recibir / Recibir todas (dinero) | **Cobrar** / **Cobrar todas** |
| RECIBIR (Nacional) | **Confirmar en terminal** |
| Recibir en almacén | **Recibir en almacén** |
| Devolver (columna de Consulta e Inicio E.) | **Devolver a la empresa** |
| Devolver (app del mensajero) | **No entregada** |
| Devolver al comercio | **Entregar al comercio** |
| Chip «DEVUELTA» en Asignación | **No entregada por el mensajero** |
| Delivery / AGREGAR (Nacional) | **Mensajero** / **Asignar** |
| Eliminar (Facturas API) | **Descartar registro API** |
| Inicio A. / Inicio E. | desaparecen como nombres para el interno; «Portal de empresas» para lo de la empresa |

### 5.4 Correspondencia hoy → propuesta

Abreviaturas: CON = Inicio A. › Consulta · ASG = Inicio A. › Asignación · REC = Inicio A. › Recepción · IE = Inicio E. · SC = Sin coordinar · CC = Cierre Caja · CH = Historial de cierres · LIQ = Liquidación · FAC = Facturación › Consultar Facturas.

| Acción | Hoy | Queda |
|---|---|---|
| Crear orden por una empresa | IE con Actuar como | 1 › Órdenes de empresas › Nueva orden |
| Recibir paquete | REC (última pestaña) | 1 › Recibir paquetes + Ficha |
| Cargar Facturas | Botón en Inicio A. | 1 › Sincronizar facturas |
| Ver FACTURADA / DESPACHADA | Solo IE | 1 › Por llegar + Buscar orden |
| Facturas API (historial, eliminar) | Pestaña API | 1 › Llegadas por API |
| Reenviar / Cancelar / Anular | IE | Sin cambio para la empresa; el interno lo ve en 1 › Órdenes de empresas y en la Ficha |
| Completar datos · Atención resuelta | Modal del nº de factura en CON | Ficha › Coordinación + 2 › Sin coordinar |
| Contactar · Marcar gestionada | SC | 2 › Sin coordinar + Ficha |
| Pausar bot | Solo modal de Listas | Ficha + 2 › Listas por ruta |
| Listas por ruta | CON y ASG | 2 › Listas por ruta |
| Asignar selección | CON (oculto en el móvil) | 3 › Por asignar |
| Columna oculta de asignar | CON (`visible:false`) | Se elimina |
| Asignar / Quitar con escáner | ASG; Nacional con combo AGREGAR | 3 › Asignar con escáner (mismo diseño) |
| Recibir en terminal (Nacional) | Envío Nacional › Asignación | 3 › Nacional en terminal › Confirmar en terminal |
| Aceptar / Rechazar devolución | CON (botón condicional e insignia) | 4 › Por revisar + Ficha |
| Recibir en almacén | CON col. Estado, modal Devoluciones, ASG | 4 › Almacén + casilla en 5 › Cobrar a mensajeros |
| Devolver al comercio | Botón pequeño en CON | 4 › Almacén (fila y lote) + Ficha |
| Ver DEVUELTA AL COMERCIO | CON › Buscar (Todos) | 4 › Entregadas al comercio + Buscar orden |
| Devolver a la empresa | CON col. Devolver; IE fila y lote | Ficha (individual) + 1 › Órdenes de empresas (lote) |
| Historial de la factura | nº de factura, columna, botón, Listas, SC (no en ASG) | Ficha, desde cualquier tabla |
| Confirmar / No recibida (P) | CON, Recibir dinero, CC Paso 2 | 5 › Pagos por confirmar; atajos al mismo componente en Cobrar y en CC Paso 2; Ficha |
| C → N (rechazo del banco) | CC Paso 2 (administrador) | 5 › Pagos por confirmar (filtro Confirmadas, administrador) con aviso de faltante; CC Paso 2 se queda |
| Revisar incidencia | CON › Pagos por confirmar | 5 › Pagos por confirmar › Incidencias |
| Corregir método | CON columna Método o modal Historial | Ficha › Pago (sin depender de fechas) + 5 › Pagos por confirmar |
| Cobrar / Cobrar todas | ASG | 5 › Cobrar a mensajeros (aviso de mudanza en ASG durante 2 versiones) |
| Recepciones de hoy / Anular cobro | ASG (solo hoy) | 5 › Cobros registrados con fecha |
| Cierre del día | CC | 5 › Cierre del día |
| Rehacer / anular cierre | CH › Detalle | 5 › Historial de cierres |
| Diferencias e intentos | Pestañas de CH | 5 › Historial + 7 › Faltantes y diferencias |
| Generar / guardar / anular liquidación | LIQ | 6 › Por liquidar y Liquidaciones |
| Registrar anticipo | Opciones › Empresas › fila | 6 › Anticipos y prepagos (+ enlace desde LIQ) |
| Facturar liquidación | LIQ › fila → FAC | 6 › Liquidaciones › Facturar |
| Pagar factura · Marcar deuda pagada | FAC; LIQ (administrador) | 6 › Facturas y cobros › Pagar; en LIQ queda como atajo |
| Pago a mensajeros | Reportes › Pago Mensajeros | 7 › Pago a mensajeros |
| Conciliación de pagos | Facturación › Reporte de Ventas | 8 › Conciliación |
| Recogida (empresas y horarios) | Opciones › Delivery › botón de fila | 9 › Mensajeros › Recogida |
| Ver la app del mensajero | Existe como menú «App de mensajeros» › Entregas e Historial (misma vista `Mensajero` con selector, solo administrador); el modo `Delivery` del modal Actuar como no tiene disparador | 7 › Ver la app de un mensajero (la de hoy, con selector) + 3 › Entregar por un mensajero; el modo muerto del modal se quita o se enlaza |
| Servicio prepagado | Sin interfaz | 6 › Anticipos y prepagos (fase 3) |
| Lista general de órdenes (tarjetas por estado, rango de fechas, Buscar) | CON | HOY › Todas las órdenes (decisión 10) + Buscar orden |
| Filtros WhatsApp, «Pide atención», Método, Transferencia, Pago aplicado | CON (y filtros WhatsApp también en Facturas API) | HOY › Todas las órdenes; los de coordinación también en 2 › Sin coordinar; los de pago en 5 › Pagos por confirmar |
| Alertas del bot e indicador «Envío automático» | CON (solo administradores; decisión P1 de ADR 006) | HOY (ver 5.5) |
| Recibir paquete «También sin despachar» y «Recibir seleccionadas» | REC | 1 › Recibir paquetes (sin cambio de función) |
| Editar orden · Hoja de despacho (interno) | IE | 1 › Órdenes de empresas + Ficha (Editar sigue bloqueado si está liquidada o facturada, #258) |
| Devolver orden de Envío Nacional · columna Historial | Envío Nacional › Consulta | Ficha (individual) + 1 › Órdenes de empresas (lote) |
| Imprimir Resumida / Detallada / Total recibidas | ASG (desplegable); Nacional con botones | Resumida y Detallada en 3 › Asignar con escáner; «Total recibidas» en 5 › Cobros registrados |
| Entregar por el mensajero (interno) | Menú «App de mensajeros» con selector | 3 › Entregar por un mensajero |
| Retiro de efectivo · Anular retiro | CC (cabecera y Paso 3) | 5 › Cierre del día |
| Verificar con el banco | CC › Paso 2 | 5 › Cierre del día (atajo al componente de 5 › Pagos por confirmar) |
| Dinero por mensajero · Trazabilidad de una orden | Pestañas de CH (solo administrador, solo lectura) | 5 › Historial de cierres; la trazabilidad de una orden también en Ficha › Pago y cobros |
| Nueva factura manual · Imprimir factura | FAC | 6 › Facturas y cobros |
| Desmarcar deuda pagada | LIQ (administrador) | 6 › Facturas y cobros, junto a Pagar |
| Imprimir liquidación (clic en ID) | LIQ | 6 › Liquidaciones |
| Pago M. Reporte | Reportes | 8 › Reportes › Pagos a mensajeros |
| Reportes Empresas (4 tarjetas que funcionan) | Reportes | 8 › Reportes › Empresas |
| Torre «Para atender» | Torre (solo administrador) | HOY |

### 5.5 Choques con decisiones vigentes (resolver antes de la spec)

| Decisión vigente | Dónde choca la propuesta | Cómo dejarlo compatible |
|---|---|---|
| **#231**: «No se pidió un módulo nuevo: la recepción debe ser una acción de la orden». Se retiró `/Almacen_Devoluciones` (`Fixes/Fix - 231 recepcion almacen en orden.md:9`) | El grupo **4 · DEVOLUCIONES** con bandejas «Por revisar» y «Almacén» es, en la práctica, volver a esa pantalla. F0-7 añade acciones a «Paquetes en el almacén» en la misma línea | Que las bandejas sean **filtros de la lista de órdenes** (o de HOY › Todas las órdenes) y que las acciones vivan en la Ficha y en la fila de la orden, no en una pantalla propia. Lo decide el dueño (decisión 11) |
| **Forma de pago v2, ajuste 3**: en ninguna pantalla se muestra «Pago: Pendiente / Pagada» ni un dato equivalente (`Specs/Spec - Forma de pago real al entregar.md:22,71,297`) | La cabecera de la Ficha mostraba «saldo»; la bandeja «Por liquidar» muestra RD$ | La Ficha muestra solo método y confirmación (ya corregido en 5.2). El monto de «Por liquidar» es de la empresa, no del pago de la orden: confirmarlo con el dueño |
| **Conteo ciego**: la Torre no muestra lo recolectado hoy y «Recibir todas» no enseña el esperado | HOY con contadores y la bandeja «Cobrar a mensajeros» con «[n]» | Los contadores de Caja cuentan órdenes, nunca montos por cobrar ni recolectados del día |
| **ADR 006, P1**: el indicador «Envío automático» queda en la Consulta, en solo lectura y solo para administradores | La propuesta disuelve la Consulta en bandejas | Moverlo a HOY (o a 2 · Coordinación) cambia una decisión aprobada: necesita el visto bueno del dueño |
| **ADR 018, Q7**: Devoluciones por revisar, Recibir en almacén y Devolver al comercio son solo de administrador | «Recibir devoluciones» dentro de 5 › Cobrar a mensajeros lo usa caja (#257), y el grupo 4 se mostraría por permiso | Mantener la regla actual en el servidor; si caja debe recibir devoluciones sin ser administrador, es un cambio de regla (decisión 4) |
| **`FACTURA_DELIVERY_ASIGNAR`** habilita confirmar transferencias (`fn_Caja_Transferencia_Puede_Confirmar`) | Pagos por confirmar pasa a 5 · CAJA, pero el permiso que lo abre es de Ruta | Mientras no haya permisos de Caja (decisión 4), el grupo Caja se muestra a quien tenga `FACTURA_DELIVERY_ASIGNAR` o `CIERRE_CAJA` |
| **«No toques los estados»** | F3-5 (cierre de nacionales) y el chip «No entregada por el mensajero» | F3-5 queda marcado como cambio de estados; el glosario solo cambia textos, nunca valores guardados |

---

## 6. Hoja de ruta

Cada issue sube versión y lleva su novedad en `Notas_Version.js` y la clave `NOVEDADES` de `Tutor.js`. Tamaño: S = horas a 1 día · M = 2 a 4 días · L = más de una semana.

### Fase 0 — Mejoras rápidas sin rediseño (no necesitan Stitch)

| # | Issue candidato | Qué resuelve | Tamaño |
|---|---|---|---|
| F0-1 | Menú lateral ordenado por etapas con títulos de grupo (mismas rutas), Pago Mensajeros fuera de Reportes y Conciliación de pagos dentro de Reportes | D1, D5 | S |
| F0-2 | Unificar verbos y rótulos según el glosario («Cobrar», «Devolver a la empresa», «Envío nacional», filtro API «3 = Asignada», icono de Descartar) | D32-D36 | S |
| F0-3 | Reporte de Ventas: arreglar u ocultar las 4 tarjetas de `AbrirReporte()` y las 2 de Reportes Empresas sin acción | D37, D38 — **ya existe #168**: se mantiene y se amplía con D38 | S |
| F0-4 | Quitar el texto que habla de «anular la confirmación» (acción inexistente) | Parte de D23 — **fusionar en #295** | S |
| F0-5 | El nº de factura de Asignación abre el Historial, y Pausar bot dentro del Historial | D15, D17 | S |
| F0-6 | En «Recibir todas», enlace «Confirmar n transferencias pendientes» que abre Pagos por confirmar filtrado | C6 4b, D8 parcial | S |
| F0-7 | Acciones por fila en la lista «Paquetes en el almacén» (Recibir, Entregar al comercio) | D10, D18 | S |
| F0-8 | «Asignar selección» visible en el móvil (barra fija) | D19 | S |
| F0-9 | Permisos del menú: Liquidación, Facturación, Reportes Empresas y Configuración; panel Facturas API dentro de su permiso; comprobar permiso en servidor para Quitar/Recibir y Liquidación | D41, D42 | M |
| F0-10 | Enlace «Registrar anticipo» en la franja de anticipo de Liquidación | D6 parcial | S |
| F0-11 | Fallos menores de Nacional y Cargar Facturas: mensaje de error y rótulo en «Recibir Todas», preselección de empresa conectada, columna «Provincia/Terminal»; traer al repositorio los dos SP que faltan | D47 | S |
| F0-12 | Contador de Facturas API independiente del filtro y `Api_Factura_Listar_Admin` con permiso en servidor (complementa F0-9) | D42 | S |

F0-7 queda sujeto a la decisión 11 (#231): si el dueño no quiere bandejas propias, las acciones se añaden a la fila de la orden y no a la lista del almacén.

### Fase 1 — Cambios medianos con componentes que ya existen

| # | Issue candidato | Qué resuelve | Tamaño |
|---|---|---|---|
| F1-1 | **Buscar orden** en la barra superior (nº, teléfono, QR), sin filtro de fecha ni de estado, que abre el Historial actual (Ficha v0) | D7, D29 (parte de pantalla), memoria punto 4 y 7 | M |
| F1-2 | Cobros registrados con selector de fecha (días anteriores solo administrador, hasta 31) | D24 (pantalla). Verificar antes si el servidor acepta medio T de reemplazo | M |
| F1-3 | Consulta: filtrar por fecha de entrega/actividad además de creación, y quitar el límite de 255 | D29 | M |
| F1-4 | Error 51419: decir qué orden bloquea y llevar a su Historial | D30 — **es #284**: se mantiene y se le añade este criterio | M |
| F1-5 | Asignación por escáner valida el estado de origen (y bloqueos de Quitar en Nacional) | D11, D28 parcial. Verificar antes en la base | M |
| F1-6 | Entradas del menú que abren directamente cada pestaña de Inicio A. (Recibir paquetes, Por asignar, Asignar con escáner, Cobrar a mensajeros) | D2, D3 en navegación (opción barata) | M |
| F1-7 | Domicilio y Nacional con el mismo vocabulario y controles en Asignación | D34 | M |
| F1-8 | Torre de control → «Hoy»: más contadores en «Para atender» (P, incidencias, por revisar, almacén, API, por liquidar) | Semilla de la página Hoy | M |
| F1-9 | «Ver como mensajero» y «Recogida» desde la ficha del mensajero: reutilizar la vista `Mensajero` con selector que ya abre «App de mensajeros» (no hace falta construir otra) y quitar o enlazar el modo `Delivery` sin disparador de `_ActuarComo.cshtml` | D20, D21, C15 | S |

### Fase 2 — Rediseños, primero con Stitch (precedente de rediseño de #292)

| # | Issue candidato | Qué resuelve | Tamaño |
|---|---|---|---|
| F2-1 | **Ficha de la orden v1**: cabecera, Siguiente paso, acciones calculadas en el servidor con motivo de bloqueo, reutilizando los modales actuales | D15, D16, D29, D8/D10/D12 como atajos; memoria puntos 2, 3 y 6 | L |
| F2-2 | **Centro de Caja**: Pagos por confirmar único, Cobrar a mensajeros (sale de ASG), Cobros registrados, Cierre del día (Stitch ya hecho), Historial | D3, D8, D12 | L |
| F2-3 | **Centro de Entrada**: Recibir paquetes, Por llegar, Llegadas por API, Sincronizar, Órdenes de empresas | D2, D7, D9 parcial | M |
| F2-4 | **Ruta y Devoluciones**: Por asignar, escáner, En la calle, Nacional en terminal; bandejas Por revisar y Almacén | D4, D10, D18, D34 | L |
| F2-5 | **Empresas**: Por liquidar → Liquidación → Factura → Cobro, Anticipos | D6, D13 | M |
| F2-6 | Limpieza de vistas huérfanas y funciones globales repetidas (antes de F2-3/F2-4) | D39, D40 | M |

### Fase 3 — Reglas de negocio (cada una con spec, ADR y decisión del dueño)

| # | Issue candidato | Qué resuelve | Tamaño |
|---|---|---|---|
| F3-1 | Reabrir una transferencia «No recibida» por error | D23 — **es #295**: se mantiene, con F0-4 dentro | M |
| F3-2 | Faltantes del mensajero: aviso al pasar C→N y saldar/descontar en Pago a mensajeros | D25, C11 | L |
| F3-3 | Constancia del reembolso en un doble cobro | D26 — se relaciona con **#287** (devolución con transferencia pagada: reembolso o saldo a favor); conviene fusionar el registro de reembolso | M |
| F3-4 | Anular factura de liquidación | D27 | M |
| F3-5 | Cierre de envíos nacionales después de E. TERMINAL | D28 (toca estados: decide el dueño) | L |
| F3-6 | Recibir manualmente una orden API | D22 (aparcado por el dueño) | M |
| F3-7 | Interfaz del servicio prepagado | D31 | M |
| F3-8 | «Des-recibir» una orden cobrada por error | C12 | M |
| F3-9 | Bloquear (o pedir autorización para) «Quitar» una orden ya entregada (E. CLIENTE). Verificar antes en la base qué pasa con su transferencia | D43, C16 | S |
| F3-10 | ¿La liquidación debe exigir que la recepción esté en un cierre guardado? | D45 | M |
| F3-11 | Liquidación: filtro FACTURADO/FACTURADA, reservas `CP_LIQUIDACION` y lista de pendiente por empresa (tarea 6 de `Pendientes.md`), base de la bandeja «Por liquidar» | D46 | M |
| F3-12 | Uso real de la app por los mensajeros y salida de la guarda temporal de la 008 (tarea 8 de `Pendientes.md`) | D44, C15 | M |

### Issues abiertos relacionados

| Issue | Relación | Qué hacer |
|---|---|---|
| #292 Configuración del bot: reorganizar por función | Es la referencia del método «rediseño con Stitch»; no es el rediseño del flujo | Se mantiene aparte; F2 sigue el mismo método |
| #295 «La transferencia sí llegó» | F3-1 | Se mantiene; absorbe F0-4 (texto engañoso) |
| #284 Error 51419 | F1-4 | Se mantiene; añadir criterio «decir qué orden» |
| #287 Devolución con transferencia pagada | F3-3 | Se mantiene; valorar fusionar el registro del reembolso |
| #294 Facturas ya pagadas (rama actual) | Corrige la liquidación | Sin cambio |
| #168 `AbrirReporte` no existe | F0-3 | Se mantiene y se amplía con las 2 tarjetas de Reportes Empresas |
| #216 Datos sin escapar en Estado de envíos y Pago de Delivery | Seguridad en pantallas que se mueven (Pago a mensajeros) | Resolver antes o junto con F0-1 |
| #205 Catálogo de estados en la base | Fuente única de nombres; facilita el glosario sin tocar estados | Se mantiene; F0-2 puede ser su primer paso visible |
| #246 Empresa: cambiar Eliminar por Anular | Mismo tema de verbos (C9) | Se mantiene; alinear con el glosario |
| #141 Incidencias e historial en el módulo de empresas | La Ficha podría reutilizarse en el Portal de empresas | Se mantiene; después de F2-1 |
| #200 Un solo indicador de carga | Estado «cargando» común en las bandejas | Se mantiene |
| #190 Comprobante de pago en modal | Encaja en la pestaña «Pago y cobros» de la Ficha | Se mantiene; se integra en F2-1 |
| #13 Registro y validación de transferencias en la recepción | Ya cubierto por Pagos por confirmar y Forma de pago real | Proponer cerrarlo como cubierto o fusionarlo en F2-2 |
| #254 Fondo de caja y gastos del día | Vive en 5 › Cierre del día | Se mantiene |
| #252 Liquidación automática diaria | Vive en 6 · Empresas | Se mantiene; después de F2-5 |
| #50, #51 Asignación por zona | Viven en 3 › Por asignar | Se mantienen; diseñarlos dentro de F2-4 |
| #56, #69 Alertas y dashboard operativo | Página «Hoy» | Se relacionan con F1-8 |
| Discussion #112 Seguimiento guiado | Idea base de la Ficha y el «Siguiente paso» | F2-1 la desarrolla |
| #134 Autorización en una ventana aparte | Cierre del día y Cobros registrados piden autorización | Se mantiene; diseñarlo dentro de F2-2 |
| Discussion #115 Tiempo real | Contadores de HOY y del menú se quedan viejos sin refresco | Tenerla en cuenta en F1-8 y F2 |
| #276, #277, #279 (cerrados) | Fallos ya corregidos de Pagos por confirmar y Corregir método | Sin acción; sirven como casos de prueba de F2-1 y F2-2 |
| #225 Eliminar por lote desde Sin asignar (cerrado) | La Spec sigue como PROPUESTA en el vault; no se verificó si se implementó | Verificar antes de diseñar «Devolver por lote» en 1 › Órdenes de empresas |

---

## 7. Decisiones del dueño

**Respondidas el 15/12/2026:**
- **1. Menú por etapas: SÍ.**
- **2. Textos visibles: «Puede ser».** Cada cambio de texto lo aprueba el dueño antes de implementarlo.
- **4. Permisos separados: sí, cuando el personal no tenga los permisos necesarios.**
- **Issues de la sección 8** (#295 «La transferencia sí llegó» y la asignación sin recepción): implementarlos y subirlos a producción.

1. **¿Se acepta el menú por etapas?**
   a) Sí, completo (9 grupos). b) Sí, pero empezando solo por reordenar el menú actual sin renombrar. c) No, solo arreglos sueltos.
2. **¿Se cambian los textos visibles** («Cobrar», «Devolver a la empresa», «Entregar al comercio», «No entregada por el mensajero») sin tocar los estados guardados?
   a) Sí. b) Solo en botones, no en chips ni en estados mostrados. c) No.
3. **Confirmar transferencias:**
   a) Una sola bandeja (Pagos por confirmar) y los otros sitios como atajos al mismo componente. b) Mantener las tres pantallas con acciones, pero con una regla común.
4. **Caja y coordinación, ¿son personas distintas?**
   a) Sí: crear permisos separados (Caja, Ruta, Empresas) y dejar de tratar a todo interno con `HOME_ADMINISTRATIVO` como administrador. b) No por ahora: el menú se arma con las casillas actuales.
5. **Permisos que hoy no se comprueban** (Liquidación, Facturación, Reportes Empresas, Configuración): ¿se activan ya aunque alguien pueda perder acceso?
   a) Sí, revisando antes los perfiles reales. b) Sí, pero con una versión de aviso. c) Después de la Fase 1.
6. **¿La Torre de control pasa a ser la página «Hoy» para todos los internos**, con contadores según permiso?
   a) Sí. b) Solo administradores, como hoy.
7. **Inicio E. para el interno:**
   a) Sigue siendo el portal de empresas con «Actuar como». b) El interno tiene su propia vista de FACTURADA, DEVUELTA y ANULADA en Entrada.
8. **¿Se usa Stitch para la Fase 2** (Ficha, Caja, Entrada, Ruta), como en el Cierre de caja?
   a) Sí, en el mismo proyecto Stitch, solo como referencia visual. b) No, diseño directo sobre Bootstrap.
9. **Orden de la Fase 3** (reglas de negocio): ¿qué va primero?
   a) #295 «La transferencia sí llegó» y faltantes del mensajero. b) Cierre de envíos nacionales. c) Anular factura. ¿Y se reabre la recepción manual de órdenes API (aparcada)?
10. **¿Dónde queda la lista general de órdenes** (la Consulta de hoy, con todos los estados y filtros) si sus acciones pasan a la Ficha y a las bandejas?
   a) HOY › Todas las órdenes. b) 8 · Reportes (solo lectura). c) Se mantiene como «Consulta» dentro de 3 · Ruta.
11. **Devoluciones y #231:** ¿un grupo de menú «Devoluciones» con bandejas propias, o solo filtros sobre la lista de órdenes con las acciones en la orden (como pidió el dueño al retirar `/Almacen_Devoluciones`)?
   a) Grupo propio (revierte el criterio de #231). b) Filtros y acciones en la orden.
12. **Indicador «Envío automático» del bot** (ADR 006, P1): ¿se mueve de la Consulta a HOY?
   a) Sí. b) Se queda donde quede la lista general (decisión 10).

**Sin verificar** antes de la spec: si «Quitar» sobre una orden E. CLIENTE pierde la transferencia (D43); si la liquidación de verdad toma recepciones sin cierre (D45); si el escáner acepta de verdad órdenes FACTURADA o ANULADA; las condiciones de `sp_Factura_Envios_Recibir_Masivo` y `sp_Factura_Envios_Consultar_Asignadas` (no están en el repositorio); si el servidor acepta un medio T como reemplazo al anular un cobro; si «Pagar» de Facturación puede absorber «Marcar deuda pagada» sin backend; si las pestañas de Inicio A. se pueden abrir directamente desde una URL; cómo están repartidas las casillas de permiso entre los internos reales.

---

## 8. ¿Siguen haciendo falta los dos issues pedidos?

### 8.1 «La transferencia sí llegó» sobre una «No recibida» → **sigue haciendo falta** (ya creado: #295)
- El nuevo flujo **no lo vuelve innecesario**. La Ficha de la orden (F2-1) solo pone la acción en un sitio fácil de encontrar.
- El problema es una regla: «No recibida» es un estado final. Ningún cambio de menú o de pantalla lo resuelve; hace falta cambiar esa regla, y eso va en la Fase 3 (F3-1).
- Mientras no exista, el camino en 2.32 es: «Corregir método» a Efectivo, luego a la forma real, y confirmar en Pagos por confirmar. Está documentado en `Aprendizaje/Aprendizaje - Transferencia marcada No recibida por error`.
- Ajustes al #295:
  - absorber F0-4: quitar el texto que habla de «anular la confirmación», una acción que no existe;
  - añadir como criterio que «Corregir método» deje volver al mismo método cuando la transferencia está «No recibida». Es la variante mínima si el dueño no quiere una acción nueva.

### 8.2 Orden que no aparece en la Consulta (VF-D19753) → **sigue haciendo falta**: su causa es un hueco en la asignación, no la ubicación de las opciones

**Causa verificada en código (2.32.0):**
- La empresa crea la orden en `FACTURADA` con `ESTADO = 0`, que significa que SLS aún no la recibió (`sp_Factura_Delivery_Guardar`, 054).
- Solo la Recepción (`sp_Recepcion_Recibir`, 004) la pasa a `PENDIENTE` con `ESTADO = 1`.
- La **asignación individual** (`sp_Factura_Funciones_Asignacion`, función 1, vigente en la 062) no exige que la orden esté recibida y no cambia `ESTADO`. La **masiva** sí lo exige: solo acepta PENDIENTE o EN ALMACÉN.
- Historial de VF-D19753: FACTURADA (creada por la empresa) → ASIGNADA (un interno) → E. CLIENTE. Nunca pasó por Recepción.
- La ocultan, porque filtran `ESTADO = 1`: la Consulta de Domicilio, la consulta de coordinación del bot, Sin coordinar y «Mensaje no entregado». La Consulta de Envíos tiene el mismo filtro.
- La ven: Asignación, el portal de la empresa, Recibir dinero y la **liquidación**, que sí la incluye.

**Relación con el nuevo flujo:**
- El buscador de órdenes (F1-1) y la Ficha (F2-1) la harían visible y alcanzable.
- Pero no corrigen la causa. Seguiría habiendo órdenes asignadas sin recepción física y sin registro de quién las recibió.
- Va como issue propio de la Fase 0/1 (regla de asignación, tamaño S/M), antes que F1-1.

**Texto base del issue:**
- Problema: lo de arriba.
- Qué se pide:
  1. La asignación individual aplica la misma regla que la masiva: solo PENDIENTE o EN ALMACÉN, con el aviso «Recíbela primero en Recepción». Alternativa, a decidir por el dueño: recibirla automáticamente al asignarla, dejando constancia de quién lo hizo.
  2. Corregir con autorización los datos de las órdenes que ya quedaron así: listarlas primero, sin contar las DEVUELTA ni las ANULADA, y revisar también los Envíos.
  3. No quitar el filtro de la Consulta, porque volverían a salir órdenes devueltas, anuladas y de la API.
- Criterios:
  - asignar individualmente una orden FACTURADA, DESPACHADA, DEVUELTA o ANULADA se bloquea, o se recibe automáticamente, según la decisión;
  - las órdenes PENDIENTE y EN ALMACÉN, y la reasignación, siguen igual;
  - las órdenes afectadas vuelven a verse en la Consulta;
  - hay pruebas de la asignación individual y de la masiva.

---

## Anexo — Inventario de acciones por pantalla (hoy)

| Pantalla | Acciones | Etapas que mezcla |
|---|---|---|
| Inicio E. (empresa o interno con Actuar como) | Nueva factura Domicilio/Nacional · Hoja de despacho · Anular (FACTURADA) · Devolver (fila y lote) · Reenviar · Cancelar | E1, E2, R2, R3 |
| Inicio A. › Cargar Facturas | Sincronizar (solo empresas 1 y 2) | E1 |
| Inicio A. › Recepción | Escanear QR/hoja · Recibir | E3 |
| Inicio A. › Facturas API | Historial · Eliminar (icono de devolver) · filtro de estado | E1 |
| Inicio A. › Entrega Domicilio › Consulta | Filtros y chips (incl. WhatsApp) · nº factura → Historial (Completar datos, Atención resuelta, Gestionada, Corregir método) · Asignar selección · columna Método · Pagos por confirmar (Confirmar, No recibida, Revisar) · Listas por ruta (Pausar bot) · Devoluciones por revisar (Aceptar/Rechazar) · Recibir en almacén · Devolver al comercio · Devolver a la empresa · Buscar | E4, E5, E7, R1, R2 |
| Inicio A. › Entrega Domicilio › Asignación | Asignar/Quitar con escáner · Imprimir · Listas por ruta · Recibir dinero (individual, con confirmar P) · Recibir todas (con casilla Recibir devoluciones) · Recepciones de hoy (Detalle, Anular cobro, rehacer cierre) | E5, E7, E8, E12 |
| Inicio A. › Envío Nacional › Consulta / Asignación | Asignar selección · combo AGREGAR/QUITAR · RECIBIR · Recibir Todas · Historial (columna) · Devolver | E5, E6 (terminal) |
| Sin coordinar | Pendientes · Contactar · Completar datos · Marcar como gestionada | E4 |
| App Entregas (mensajero) | Recoger · Por entregar · Entregar (E/T/M) · Devolver (motivo y foto) | E2, E6 |
| Cierre Caja › Cierre Caja | Actualizar · Paso 1 arqueo · Paso 2 transferencias (Verificar, No recibida, C→N administrador) · Paso 3 · Retiros · Confirmar y guardar · Imprimir | E7, E9 |
| Cierre Caja › Historial | Cierres (Detalle, Rehacer, Anular) · Diferencias por mensajero · Intentos | E12 |
| Liquidación | Nueva (empresa, fecha, No cobrar nacionales) · Generar · Imprimir y guardar · Anular · Facturar · Marcar deuda pagada | E10 |
| Facturación › Consultar Facturas | Pagar · formulario de factura con NCF | E10 |
| Facturación › Reporte de Ventas | 4 tarjetas rotas · Conciliación de pagos | Reportes, E9 |
| Reportes | Pago Mensajeros (registrar pago e imprimir) · Pago M. Reporte · Reporte Delivery · Reportes Empresas (2 tarjetas sin acción) | E11, reportes |
| Opciones › Empresas | Gestión · Anticipo · Usuarios | Configuración, E10 |
| Opciones › Delivery | Gestión · Recogida (empresas y horarios) | Configuración, E2 |
| Torre de control | Indicadores · «Para atender» con enlace al módulo (solo administrador) | Panel |
| App de mensajeros (menú, solo administrador) | Selector de mensajero · Escanear · Entregar · Devolver · Llamar · WhatsApp · Iniciar viaje · Mi dinero · Recoger | E2, E6 (el interno entrega por el mensajero) |
| Facturación › Consultar Facturas (completo) | Nueva factura (manual) · Buscar · Imprimir · Pagar | E10 |
| Opciones › Configuración · Bot WhatsApp · Comprobante · Usuario | Datos de la entidad, impuestos, DGII · plantillas, feriados, ventana de pruebas, límites · NCF · usuarios internos | Configuración |
| Barra superior y menú de usuario | Modo práctica · Actuar como empresa · Volver a administrador · Cómo usarme | Transversal |

---

## Revisión de completitud

Revisión hecha el 2026-12-15 comparando este informe con los cinco inventarios (pantallas, ciclo, envíos y API, dinero, memoria) y el mapa del proceso. Comprobé en el vault la decisión de #231 (`Fixes/Fix - 231 recepcion almacen en orden.md:9`), la regla «Pago: Pendiente/Pagada» (`Specs/Spec - Forma de pago real al entregar.md:22,71`), el indicador P1 (`ADR/ADR 006 - Configuracion del bot en Opciones.md`) y con `gh` el título y el estado de #13, #50, #51, #56, #69, #134, #141, #168, #205, #225, #252, #254, #276, #277 y #279. No toqué el código.

**Cambios hechos**
1. Resumen: 12 decisiones (antes 9) y un punto nuevo sobre los choques con decisiones vigentes.
2. Casos nuevos en 2.3: C15 (el mensajero no marca Entregada y el interno entrega por él), C16 («Quitar» sobre E. CLIENTE) y C17 (Nacional sin app y sin rama de devolución).
3. Problemas nuevos: D43 y D44 (prioridad 1), D45 y D46 (prioridad 2), D47 (prioridad 3). D42 reescrito: la evidencia citada (`Home_AdministrativoController.cs:65`) era la del contador, no la del panel; ahora describe los tres fallos.
4. Árbol 5.2: barra superior completa; HOY con alertas del bot, indicador y «Todas las órdenes»; «Editar» y «Hoja de despacho» en Órdenes de empresas; «Entregar por un mensajero» en Ruta; Retiro de efectivo y Verificar con el banco en Cierre del día; Dinero por mensajero y Trazabilidad en Historial; Nueva factura, Imprimir y Desmarcar en Facturas y cobros. La cabecera de la Ficha ya no muestra «saldo».
5. Correspondencia 5.4: 20 acciones del inventario que no tenían destino. Corregida la fila «Ver la app del mensajero»: no está «sin disparador», existe como menú «App de mensajeros» con selector.
6. Sección 5.5 nueva con 7 choques con decisiones vigentes (#231, Pago Pendiente/Pagada, conteo ciego, ADR 006 P1, ADR 018 Q7, permiso de confirmar transferencias, «No toques los estados»).
7. Hoja de ruta: F0-1 incluye la Conciliación; F0-11 y F0-12 nuevos; nota sobre F0-7 y #231; F1-9 reescrito para reutilizar la vista existente (cubre D20, que no tenía fase); F3-9 a F3-12 nuevos. Issues relacionados: #134, Discussion #115, #276/#277/#279 y #225.
8. Decisiones 10, 11 y 12 nuevas; lista «Sin verificar» ampliada.
9. Anexo: cuatro filas de pantallas que faltaban.

**Quedó abierto**
- Las afirmaciones marcadas «sin probar» (D11, D43, D45, Quitar en Nacional, condiciones de los dos SP ausentes, medio T en Anular cobro) siguen sin comprobar contra la base.
- La puntuación de la sección 4 viene de las tres propuestas y no tiene evidencia propia; no la cambié, aunque «Etapas» pierde puntos en «Compatibilidad con reglas» por el choque con #231 si se elige la opción a) de la decisión 11.
- No verifiqué si la Spec de #225 (eliminar por lote) llegó a implementarse.
- No hay documento de roles por puesto ni reparto real de permisos entre los internos; las decisiones 4 y 5 dependen de ello.
- ~~La causa de que VF-D19753 no saliera en la Consulta (¿ESTADO = 0?) sigue sin verificar.~~ Verificada después: ver la sección 8.
- No añadí la entrada de este informe en `Inicio.md` ni hice `graph_refresh`: esta fase era de revisión del informe.
