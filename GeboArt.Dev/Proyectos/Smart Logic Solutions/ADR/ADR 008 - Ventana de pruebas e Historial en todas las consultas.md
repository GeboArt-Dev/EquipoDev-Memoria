---
tipo: adr
proyecto: Smart Logic Solutions
feature: ventana-de-pruebas-e-historial-en-todas-las-consultas
estado: propuesto
fecha: 2026-12-09
tags: [smart-logic-solutions, adr]
---

# ADR 008 - Ventana de pruebas e Historial en todas las consultas

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Ventana de pruebas e Historial en todas las consultas|Spec - Ventana de pruebas e Historial en todas las consultas]] (APROBADA 09/12/2026, P1-P4 y HU-A5) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 006 - Configuracion del bot en Opciones|ADR 006]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec bot v4.3]]

Base de código: producción v2.7.0 (migración 022 aplicada; en el árbol principal la rama actual aún está en 2.5.1/021: partir de `development` actualizado). Nueva migración: **023**.

## 1. Contexto

Historias cubiertas: HU-A1 a HU-A5 (ventana de pruebas y fin de producción configurable), HU-B1 a HU-B4 (Historial) y Parte C (novedades y versión).

Decisiones del dueño (09/12/2026) que rigen el diseño:
- D1. "Modo prueba" = `WhatsApp_Bot_TelefonosPermitidos` (en `_secrets`) con al menos 1 teléfono válido. La ventana de pruebas solo aplica a esos teléfonos y se ignora sola con la lista vacía.
- D2. Solo se puede **encender fuera del horario de producción** (después del fin vigente o antes del inicio) y **se apaga sola al inicio del siguiente horario de producción**. Horas de inicio y fin propias. Activación, desactivación y apagado automático ("Sistema") quedan en "Historial de cambios". Teléfonos enmascarados.
- D3. En pruebas se envía también en feriados; a los teléfonos de prueba no se les aplica "una plantilla por celular al día" mientras la ventana está activa. Máximo 3 plantillas por orden, rutas, corte, margen y 48 h sin cambios (22:14 → R1 del siguiente día con rutas).
- D4. Envío Nacional: Historial por fila desde el despliegue, "Historial parcial" en lo anterior, sin columna WhatsApp ni filtros.
- D5. Facturas API: Historial por fila (Delivery recibida → domicilio; Envío recibida → nacional; Pendiente → "Recibida por la API" + estado de bandeja), columna WhatsApp ("No aplica" fuera de Delivery) y filtros de coordinación combinables.
- D6. "traza/trazabilidad" → "Historial" en la UI (no "Historial de cambios"); icono `fa-clock-rotate-left`.
- D7 (HU-A5). Fin de la ventana de producción editable; vacío = salida R4 − margen; más tarde que R4 − margen → T1 ofrece la primera ruta del siguiente día con rutas.
- D8 (confirmado por el dueño 09/12/2026, antes `[Probable]` en la spec): **en un feriado la ventana de pruebas se puede encender a cualquier hora y se apaga sola al inicio del siguiente horario de producción** (CA-A4.3).
- D9 (confirmado por el dueño 09/12/2026, antes `[Probable]`): **el fin de producción también puede fijarse antes de R4 − margen**; el bot deja de enviar T1 antes y esas órdenes esperan al inicio del día siguiente (CA-A5.7).

Estado verificado en el código:
- [Seguro] `ConfigBot.VentanaFin` es derivado (`Salidas[3] − MargenEnvioMin`, `CapaNegocio/WhatsAppBot/ConfigBot.cs:53`) y `CalendarioRutas.EnVentana` lo usa (`CalendarioRutas.cs:70`). Cambiar la fuente de `VentanaFin` propaga el fin configurable al calendario sin tocar llamadores.
- [Seguro] `CalendarioRutas.RutaOfrecida(t)` solo devuelve rutas **de hoy**; tras R4 − margen devuelve `null` y T1 pasa a PROGRAMADA (`PlanificadorOrden.PrimerContacto`; `ProcesadorOrden.EnviarPlantillaAsync`, incluida la 2.ª comprobación con el reloj real y el bucle de reintentos). Sin cambios, ni la ventana de pruebas a las 22:14 ni un fin de producción posterior a 17:55 enviarían nada.
- [Seguro] T1 (`delivery_coordination_first`) tiene la variable `delivery_day` ("…y sale {{delivery_day}} en la ruta de las {{route_time}}"), hoy siempre "hoy" (`RutaCalendario.DiaEntrega`). T2 (`_reminder`) no la tiene: su texto fijo dice "la entrega de hoy".
- [Seguro] "Una plantilla por celular al día" vive en dos sitios: la PK de `SLS_WA_CELULAR_DIA` en `sp_SLS_WA_Orden_Reservar_Envio` (019, líneas 1015-1030) y `CelularYaRecibioPlantillaHoy = ctx.CelularDia != null` (`ConstructorPlan.cs:107`).
- [Seguro] `OpcionesProcesadorOrden.TelefonoPermitido` ya normaliza la lista con `TelefonoE164.Normalizar` (`ProcesadorOrden.cs:73`).
- [Seguro] `SLS_WA_CONFIG` es fila única con `ROWVERSION`; `sp_SLS_WA_Config_Guardar` (cuerpo vigente en 022) audita con `CROSS APPLY` en `SLS_WA_CONFIG_HIST`. `sp_SLS_WA_Orden_Contexto` hace `SELECT * FROM SLS_WA_CONFIG`: las columnas nuevas llegan al worker sin redefinir ese SP.
- [Seguro] `FACTURA_ENVIOS` y `FACTURA_API` no tienen historial. `FACTURA_ENVIOS` ya tiene `TR_FACTURA_ENVIOS_FECHA_D` (001). `CD_Factura_Envios` usa `new SqlConnection` (sin autor en `SESSION_CONTEXT`); `CD_Api_Factura` ya usa `ConexionAutor`.
- [Seguro] `sp_Api_Factura_Actualizar_Estado` copia a `FACTURA_ENVIOS` (TIPO_FACTURA 1) o `FACTURA_DELIVERY` (TIPO_FACTURA 2) al pasar a 2, enlazadas solo por `NFACTURA + EMPRESA_ID`; su `CATCH` se traga cualquier error y devuelve 0.
- [Seguro] Las tres pestañas viven en `Views/Home/Home_Administrador.cshtml`, que ya carga `WA_Chips`, `WA_Traza`, `WA_Panel` y `Factura_API.js`.
- [Seguro] Font Awesome empaquetado: Free 6.5.1 (`Content/fontawesome.css:2`), con `.fa-clock-rotate-left` (línea 5543). Se usa ese icono.
- [Seguro] Permisos: `FACTURA_DELIVERY_CONSULTAR`, `FACTURA_ENVIOS_CONSULTAR`, `FACTURA_API` (`CapaEntidad/Usuario_Restricciones.cs`); `PermisosPanelBot.Puede` resuelve por `AccionPanelBot`.
- [Seguro] No hay aprendizajes invalidados en `Aprendizajes/` que afecten a este diseño.

## 2. Decisión

### 2.1 Fin de la ventana de producción configurable (HU-A5)
1. Columna `SLS_WA_CONFIG.VENTANA_FIN VARCHAR(5) NULL`; `NULL` = automático (R4 − margen; se recalcula solo si cambian R4 o el margen, CA-A5.2).
2. `ConfigBot` recibe `TimeSpan? ventanaFin` opcional. `VentanaFin` = configurado ?? calculado; nuevas `VentanaFinCalculada` y `VentanaFinAutomatica`. `InterpreteEntrada.ConfigDe(BotConfig)` lee `VENTANA_FIN`.
3. Validación (`ValidadorConfigBot`): formato `HH:mm` múltiplo de 5 hasta 23:55 (regex existente, `FORMATO_HORA`); fin > inicio (`VENTANA_FIN_ORDEN`, CA-A5.6). Cualquier otro valor se acepta (D9): posterior a R4 − margen, con aviso no bloqueante "Después de las {R4 − margen} el primer mensaje ofrece R1 del siguiente día con rutas"; anterior, con aviso "Las órdenes que lleguen después de las {fin} esperan al inicio del día siguiente".
4. Entre R4 − margen y un fin posterior solo **T1** puede enviarse y ofrece la ruta de §2.3. T2, T3, B6 y B7 siguen exigiendo una ruta de hoy (sin cambios), porque T2 dice "la entrega de hoy". Con un fin anterior, `EnVentana` corta antes para todo (T1, T2 y T3), sin más cambios.
5. Se aplica desde el siguiente ciclo (≤ 2 min) sin reciclar (CA-A5.8): el worker lee la configuración en cada `Orden_Contexto`.

### 2.2 Ventana de pruebas (HU-A1 a HU-A4)
1. Columnas en `SLS_WA_CONFIG`: `PRUEBA_ACTIVA BIT NOT NULL DEFAULT 0`, `PRUEBA_ACTIVADA_UTC DATETIME2(3) NULL`, `PRUEBA_INICIO VARCHAR(5) NULL`, `PRUEBA_FIN VARCHAR(5) NULL`. Se guardan con `Configuracion_Guardar` (mismo GUARDAR, concurrencia por `VERSION`, auditoría). La expiración **no se guarda**: se calcula con la configuración vigente, así un cambio de la hora de inicio se respeta (CA-A2.2).
2. Horas propias opcionales: vacías = todo el tiempo fuera del horario de producción; con valores, además debe estar dentro de `[inicio, fin]` (inicio < fin, sin cruzar medianoche).
3. Clase pura nueva `CapaNegocio/WhatsAppBot/VentanaPrueba.cs`, única dueña de la regla:

| Función | Regla |
|---|---|
| `ModoPrueba(IList<string> permitidos)` | Al menos 1 teléfono válido tras `TelefonoE164.Normalizar` |
| `EsTelefonoDePrueba(permitidos, e164)` | `ModoPrueba` y el teléfono está en la lista |
| `PuedeActivar(cal, ahoraRD)` | `!cal.EnVentana(ahoraRD)`: fuera de inicio..fin vigente (CA-A5.9); en feriado siempre true (D8) |
| `Expira(cal, activadaRD)` | `cal.SiguienteApertura(activadaRD)`: inicio del siguiente horario de producción, saltando feriados (D8) |
| `Encendida(p, cal, ahoraRD, modoPrueba)` | `modoPrueba && p.Activa && p.ActivadaRD.HasValue && ahoraRD < Expira(cal, p.ActivadaRD)` |
| `Vigente(p, cal, ahoraRD, modoPrueba)` | `Encendida && !cal.EnVentana(ahoraRD) && (sin horas propias o p.Inicio <= hora <= p.Fin)`. **No** mira feriados |
| `ProximaApertura(p, cal, ahoraRD, modoPrueba)` | Si `Encendida` y hay `p.Inicio` aún no alcanzado hoy (y anterior a la expiración): hoy a `p.Inicio`; si no, `null` |
| `Estado(...)` | `SIN_TELEFONOS`, `APAGADA`, `PROGRAMADA` (encendida, fuera de sus horas), `VIGENTE` |
| `Validar(entrada, cal, ahoraRD, modoPrueba, estabaEncendida)` | Horas: formato y `PRUEBA_ORDEN` (inicio ≥ fin). Al pasar a encendida: `PRUEBA_SIN_TELEFONOS` si no hay modo prueba y `PRUEBA_EN_HORARIO` si `!PuedeActivar` |

4. Guardado (`CN_WhatsAppBot`): al pasar de apagada a encendida, `PRUEBA_ACTIVADA_UTC = ahoraUtc`; si ya estaba encendida, no cambia aunque se editen las horas. No se reactiva sola (CA-A2.4).
5. **Apagado automático auditado (CA-A1.6, CA-A2.1)**: doble mecanismo.
   - Lógico e inmediato: todo el código evalúa `Encendida`/`Vigente`; a la hora de inicio de producción deja de tener efecto aunque la fila diga 1.
   - Escritura: `BotDespachador`, una vez por minuto, llama a `CN_WhatsAppBot.ApagarPruebaSiCaducoAsync(ahoraUtc)`, que lee `Config_Obtener(hoyRD)` (trae feriados) y, si `ahoraRD >= Expira`, ejecuta `sp_SLS_WA_Prueba_Apagar @ActivadaUtc` (UPDATE condicionado a `PRUEBA_ACTIVA = 1 AND PRUEBA_ACTIVADA_UTC = @ActivadaUtc`, idempotente entre instancias) con fila de historial `CAMPO='PRUEBA_ACTIVA'`, `1 → 0`, `USUARIO_NOMBRE = N'Sistema'`, `MOTIVO = N'Apagado automático al inicio del horario de producción'`, y luego `PublicarConfig()`.
   - [Probable] `Config_Obtener` trae solo los 3 feriados próximos: basta salvo 4 o más feriados seguidos; en ese caso el apagado escrito se adelanta (más seguro, nunca más tarde).
6. Despertar órdenes al activar (CA-A3.3): `sp_SLS_WA_Config_Guardar` recibe `@TelefonosPruebaE164` (CSV normalizado, máx. 20, solo en la activación) y, en la misma transacción, pone `PROXIMA_REVISION_UTC = SYSUTCDATETIME()` en las órdenes `NUEVA`/`PROGRAMADA` cuyo `dbo.fn_SLS_WA_TelefonoE164(F.CELULAR)` está en la lista; después `ConexionAutor.NotificarCambioEstado()`.
7. Chequeo en el worker:
   - `OpcionesProcesadorOrden` añade `ModoPrueba` y `EsTelefonoDePrueba(e164)` (delegan en `VentanaPrueba`).
   - `ProcesadorOrden` calcula, con el teléfono resuelto, `ContextoPrueba { EsTelefonoDePrueba, Encendida, Vigente(t), ProximaApertura }` y lo pasa a `ConstructorPlan.Contexto(ctx, cfg, ahoraUtc, botActivo, prueba)`. `ContextoPlan` añade `VentanaPruebaVigente` y `ProximaAperturaPrueba`.
   - `PlanificadorOrden.PrimerContacto`: `bool enVentana = cal.EnVentana(ahora) || c.VentanaPruebaVigente; ruta = enVentana ? cal.RutaOfrecidaT1ParaEnvio(ahora) : null;` sin ruta → `ProximaRevision = min(cal.SiguienteApertura(ahora), c.ProximaAperturaPrueba)`. `Seguimiento` (T2/T3/B6/B7) no cambia.
   - `ProcesadorOrden.EnviarPlantillaAsync`: si `paso == "T1"`, usa `RutaOfrecidaT1ParaEnvio` y exige `cal.EnVentana(t) || prueba.Vigente(t)` en las **dos** comprobaciones (antes de reservar y con `RelojUtc()` justo antes del HTTP) y en el bucle de reintentos. T2/T3 siguen con `RutaOfrecidaParaEnvio`. `CoordinadorGrupoCelular` recibe el mismo `ContextoPrueba` en `LiderGrupo`.
   - Si sale con `!cal.EnVentana(ahoraReal) && prueba.Vigente(ahoraReal)`, el E04 lleva `datos.ventanaPrueba = true` → chip "Enviado en ventana de pruebas" (CA-A3.1). Dentro del horario de producción nunca se marca (CA-A2.3).
   - Entradas del cliente sin cambios (CA-A3.5).
8. Exención del límite diario (CA-A4.4), solo si `EsTelefonoDePrueba && Encendida`:
   - `ConstructorPlan`: `CelularYaRecibioPlantillaHoy = ctx.CelularDia != null && !prueba.ExentoLimiteDiario`.
   - `IRepositorioOrden.ReservarAsync(..., bool omitirCelularDia)` → `sp_SLS_WA_Orden_Reservar_Envio @OmitirCelularDia BIT = 0`: con 1 no consulta ni inserta `SLS_WA_CELULAR_DIA`; el resto igual. `Resultado_Envio` y `Liberar_Reserva` no cambian (operan por `GRUPO_ID`; sin fila no hacen nada).
   - Salvaguardas: default 0 en el SP; el valor solo se calcula en C# desde `_secrets`; con la lista vacía `EsTelefonoDePrueba` es `false` por construcción; máximo de 3 plantillas, 7 proactivos y 1 T1 por orden intactos (CA-A4.5).

### 2.3 Oferta de ruta de T1 fuera de las rutas de hoy
- `CalendarioRutas.RutaOfrecidaT1(t)`: `RutaOfrecida(t)` si existe; si no, R1 del siguiente día hábil (`SiguienteDiaHabil(t)`), `EsHoy = false`. `RutaOfrecidaT1ParaEnvio(ahora)` aplica los 20 s de la comprobación final. Nunca una ruta de hoy cuya salida pasó (CA-A5.4).
- `RutaCalendario.DiaEntrega`: `EsHoy ? "hoy" : "el " + VariablesPlantilla.FechaCorta(Salida)` (mismo formato "el jueves 10/12" que B4b). Nunca "mañana". No cambia la plantilla aprobada en Meta: solo el valor de la variable.
- A las 22:14: "Envíenos su ubicación antes de las 11:30 AM para confirmar y sale el jueves 10/12 en la ruta de las 11:30 AM". `RutaAsignada` (sin cambios) asigna R1 del siguiente hábil a una ubicación a las 22:20 (CA-A4.2, CA-A5.5).
- [Seguro] Sustituye, solo en estos dos casos, el escenario "Siempre hoy en T1" de la spec v4.3 (línea 642); lo piden CA-A4.1 y CA-A5.4 aprobados.

### 2.4 Historial (HU-B1 a HU-B4)
1. **Envío Nacional**: tabla `FACTURA_ENVIOS_ESTADO_HIST` (mismas columnas que `FACTURA_DELIVERY_ESTADO_HIST`, 017) y trigger `TR_FACTURA_ENVIOS_ESTADO_HIST` (`AFTER INSERT, UPDATE`, set-based, `IF NOT UPDATE(ESTADO_TEXTO) RETURN`, autor por `SESSION_CONTEXT` con el respaldo `RECIBIDA_POR`/`SISTEMA` de 017, sin CHECK/FK, sin resultados, no escribe en `FACTURA_ENVIOS`). Hito `HISTORIAL_ENVIOS_DESDE`. Para tener autor (CA-B2.2), las escrituras de `CD_Factura_Envios` (guardar/modificar, eliminar, cambio de estado) y las de envíos de `CD_Factura_Asignacion` (asignación masiva, recibir masivo) pasan a `ConexionAutor.AbrirAsync` (sin cambiar SP ni parámetros).
2. **Bandeja API**: tabla `FACTURA_API_ESTADO_HIST` (`ESTADO_DE`/`ESTADO_A` = código 1..5 en texto) y trigger `TR_FACTURA_API_ESTADO_HIST` (`AFTER INSERT, UPDATE`, solo si `UPDATE(ESTADO)`), mismo diseño "nunca falla". Hito `HISTORIAL_API_DESDE`. "Recibida por la API" se deriva de `FACTURA_API.FECHA_REGISTRO`, por lo que también aparece en las antiguas.
3. **Lectura**:
   - `sp_SLS_Historial_Envio @CodigoId`: cabecera (`NFACTURA`, `CLIENTE`, `EMPRESA`, `ESTADO_TEXTO`, `PROVINCIA`, `TERMINAL`, `FECHA_D`, `HISTORIAL_DESDE`) + filas.
   - `sp_SLS_Historial_Api @CodigoId`: cabecera (`NFACTURA`, `CLIENTE`, `EMPRESA`, `TIPO_FACTURA`, `ESTADO`, `FECHA_REGISTRO`, `HISTORIAL_DESDE`, `DESTINO_TIPO` ∈ {`DELIVERY`,`ENVIO`,NULL}, `DESTINO_CODIGO_ID`) + filas. Destino por `NFACTURA + EMPRESA_ID` (`TOP 1 … ORDER BY CODIGO_ID DESC`), como `Orden_Contexto`; solo si `ESTADO >= 2`.
   - `sp_Api_Factura_Listar_Admin` (CREATE OR ALTER en 023, patrón 021): añade **al final** `DELIVERY_CODIGO_ID` y `ENVIO_CODIGO_ID`; filtros, orden y columnas previas intactos.
4. **Entrega Domicilio**: `Traza` y `sp_SLS_WA_Traza` sin cambios (solo texto visible e icono, CA-B4.1).
5. **Facturas API, WhatsApp**: chips con el endpoint existente `Orden_Estados(codigoIds)` sobre los `DELIVERY_CODIGO_ID` de las filas cargadas (lotes de 200). Sin `DELIVERY_CODIGO_ID` → "No aplica". Filtros: mismo predicado `WAChips.coincide` y `WAChips.htmlFiltros`, con un `$.fn.dataTable.ext.search` propio de `#tablaFacturasApiAdmin` que se combina con los filtros actuales (empresa, estado y archivadas se aplican en servidor; el de coordinación en cliente). Contadores en cliente (`WAChips.contadoresDe(filas)`, nueva función pura).
6. **Permisos (como hoy)**: `Historial_Envio` exige `FACTURA_ENVIOS_CONSULTAR`; `Historial_Api` exige `FACTURA_API`. Para destino Delivery el modal llama a `Traza` (`FACTURA_DELIVERY_CONSULTAR`); si responde 403 muestra solo la parte de bandeja con "No tienes permiso para ver el historial de Entrega Domicilio". La columna WhatsApp de API muestra "—" si `Orden_Estados` responde 403.
7. **Renombrado** (D6): textos visibles "traza/trazabilidad" → "historial" en `WA_Traza.js`, `WA_Panel.js`, `WA_Chips.js`, `WA_Listas*.js`, `WA_Alertas.js`, `WA_Asignacion.js`, vistas, `WhatsAppBot.css` (solo textos) y guías de `Tutor.js`. Ids, clases, funciones y endpoints (`waTraza*`, `Traza`, `abrirTraza`) **no se renombran** (no son visibles y lo usan las pruebas). Modal "Historial de la factura"; botón con `aria-label`/`title` "Ver historial"; icono `fa-solid fa-clock-rotate-left`. Las notas de versión antiguas no se reescriben.

## 3. Decisión de Stack Visual y UI
Sin dependencias nuevas: Bootstrap 5, jQuery, DataTables, SweetAlert y Font Awesome Free 6.5.1 ya empaquetados (iconos `fa-clock-rotate-left` y `fa-flask`). Sin gráficos ni Bento Grid: son un formulario y tablas existentes. **No se autoriza ningún paquete nuevo.**
- Opciones > Bot WhatsApp > "Ventana de plantillas" (CA-A5.1 a A5.3): campo "Fin" (`input type=time step=300`). Vacío: "Fin: 5:55 PM (salida de R4 − margen)". Fijado: "Fin: 7:00 PM (fijado a mano) · calculado: 5:55 PM" y enlace-botón "Usar el cálculo (R4 − margen)" que lo vacía. Avisos no bloqueantes de §2.1.3 bajo el campo (`aria-live=polite`).
- Bloque "Ventana de pruebas (solo pruebas)": interruptor, horas de inicio y fin opcionales ("vacías = todo el tiempo fuera de producción"), "2 teléfonos: ***1234, ***5678", texto "Se apaga sola a las {inicio de producción}" y estado (`role=status`): "Activa", "Activa desde las 9:00 PM", "Apagada", "Inactiva: no hay teléfonos de prueba". Sin teléfonos: interruptor `disabled` con `aria-describedby` → "Disponible solo con teléfonos de prueba configurados". Rechazo en horario: "Solo se puede activar fuera del horario de producción (8:00 AM a 5:55 PM)" (CA-A1.4).
- Botón Historial en las tres tablas: objetivo táctil de 44 px, `aria-label="Ver historial de la factura {NFACTURA}"`, foco visible y retorno del foco al cerrar (patrón actual de `abrirTraza`).
- Facturas API: columna "WhatsApp" con el chip de `WA_Chips` o "No aplica" (`text-muted`, contraste AA) y la barra de filtros de coordinación sobre la tabla.

## 4. Alternativas descartadas
- **Tabla propia para la ventana de pruebas**: evitaría tocar `VERSION` de la configuración, pero obliga a redefinir `Orden_Contexto`, a un segundo endpoint y a otra auditoría. Descartada: el bloque vive en la misma página y se guarda con el mismo GUARDAR.
- **Guardar la expiración (`PRUEBA_EXPIRA_UTC`)**: no respetaría un cambio posterior de la hora de inicio (CA-A2.2). Descartada en favor de `PRUEBA_ACTIVADA_UTC` + `SiguienteApertura`.
- **Solo caducidad perezosa sin escritura**: no deja el apagado automático con autor "Sistema" en el historial (CA-A1.6). Descartada; se mantiene como guarda lógica.
- **T2/T3 en la ventana de pruebas o tras R4 − margen**: T2 aprobado dice "la entrega de hoy"; habría que crear y aprobar otra plantilla en Meta (fuera de alcance). Descartada.
- **Saltar el límite diario borrando filas de `SLS_WA_CELULAR_DIA`**: destructivo y con carreras frente a la PK. Descartada en favor de `@OmitirCelularDia`.
- **Reconstruir el historial nacional desde `ESTADO_FECHA`/`RECIBIDA_*`**: datos incompletos y sin autor; el dueño eligió "Historial parcial" (P3, criterio de la decisión 158). Descartada.
- **`fa-history`**: alias antiguo; 6.5.1 ya trae `fa-clock-rotate-left`. Descartada.

## 5. Contratos

### 5.1 Endpoints

| Método | Ruta | Request | Respuesta 200 | Errores |
|---|---|---|---|---|
| GET | `/WhatsAppBot/Configuracion` (existente) | — | `data` añade `VentanaFinCalculada` ("HH:mm"), `VentanaFinAutomatica` (bool) y `Prueba` (esquema abajo); `VentanaFin` pasa a ser el efectivo | 403 no administrador (sin cambios) |
| POST | `/WhatsAppBot/Configuracion_Guardar` (existente, `[ValidarAntiForgeryAjax]`) | `ConfigPeticion` añade `VentanaFin: string\|null` ("" = automático; null = sin cambio) y `Prueba: { Activa: bool, Inicio: "HH:mm"\|"", Fin: "HH:mm"\|"" } \| null` (null = sin cambio) | `{ success, version }`; `PublicarConfig()` tras el éxito | 400 `{ success:false, codigo:"VALIDACION", errores:[{Codigo,Campo}] }` con `VENTANA_FIN_ORDEN`, `PRUEBA_ORDEN`, `PRUEBA_SIN_TELEFONOS`, `PRUEBA_EN_HORARIO`, `FORMATO_HORA` · 409 `CONCURRENCIA` · 403 |
| GET | `/WhatsAppBot/Historial_Envio?codigoId=` (nuevo) | `codigoId > 0` | `{ success, data: { Cabecera, Historial[], HistorialDesde } }` | 400 `VALIDACION` · `NO_EXISTE` · 403 sin `FACTURA_ENVIOS_CONSULTAR` |
| GET | `/WhatsAppBot/Historial_Api?codigoId=` (nuevo) | `codigoId > 0` | `{ success, data: { Cabecera, Historial[], HistorialDesde, Destino: { Tipo:"DELIVERY"\|"ENVIO", CodigoId } \| null } }` | 400 · `NO_EXISTE` · 403 sin `FACTURA_API` |
| GET | `/WhatsAppBot/Traza`, `/WhatsAppBot/Orden_Estados` | sin cambios | sin cambios | sin cambios |
| GET | `Api_Factura_Listar_Admin` (existente) | sin cambios | cada fila añade `DELIVERY_CODIGO_ID: int\|null`, `ENVIO_CODIGO_ID: int\|null` | sin cambios |

Las acciones nuevas usan `Autorizado(AccionPanelBot.HistorialEnvio|HistorialApi, out u)` y `SinCache()`; los 2 valores nuevos del enum llevan `case` explícito y se actualizan las pruebas que recorren el enum. Rutas en `_ConfiguracionRutas.cshtml`: `whatsapp_bot.historialEnvio`, `whatsapp_bot.historialApi`.

```json
{ "$id": "Prueba", "type": "object", "required": ["Disponible","Telefonos","Activa","Estado","PuedeActivarAhora","ApagadoA"],
  "properties": {
    "Disponible": { "type": "boolean", "description": "ModoPrueba" },
    "Telefonos": { "type": "array", "maxItems": 20, "items": { "type": "string", "pattern": "^\\*\\*\\*\\d{4}$" } },
    "Activa": { "type": "boolean", "description": "Encendida (guardada, no caducada y con teléfonos)" },
    "Inicio": { "type": ["string","null"], "pattern": "^([01]\\d|2[0-3]):[0-5][05]$" },
    "Fin": { "type": ["string","null"], "pattern": "^([01]\\d|2[0-3]):[0-5][05]$" },
    "Estado": { "enum": ["SIN_TELEFONOS","APAGADA","PROGRAMADA","VIGENTE"] },
    "PuedeActivarAhora": { "type": "boolean" },
    "ApagadoA": { "type": "string", "pattern": "^([01]\\d|2[0-3]):[0-5][05]$", "description": "Hora de inicio de producción" } } }
```

```json
{ "$id": "HistorialFila", "type": "object", "required": ["Id","FechaUtc","FuenteAutor"],
  "properties": { "Id": {"type":"integer"}, "Operacion": {"enum":["I","U"]}, "EstadoDe": {"type":["string","null"]}, "EstadoA": {"type":["string","null"]},
    "FechaUtc": {"type":"string","format":"date-time"}, "AutorTipo": {"type":["string","null"]}, "AutorNombre": {"type":["string","null"]},
    "Origen": {"type":["string","null"]}, "FuenteAutor": {"enum":["C","F","N"]} } }
```

Cabecera API: `{ NFactura, Cliente, Empresa, TipoFactura, Estado (1..5), FechaRegistroUtc }`. Cabecera Envío: `{ NFactura, Cliente, Empresa, EstadoTexto, Provincia, Terminal, FechaD }`. Ninguna devuelve teléfonos.

### 5.2 Migración 023 (`mssql_database/Migrations/023_ventana_pruebas_historial_consultas.up.sql` / `.down.sql`)
Compuerta `THROW 51200` si faltan la 022 (`COL_LENGTH('dbo.SLS_WA_CONFIG','PAGO_MENSAJE_ACTIVO')`), la 017 (`SLS_SISTEMA_HITO`) o `dbo.fn_SLS_WA_TelefonoE164`. Sin `USE`. Repetible.
1. `SLS_WA_CONFIG` + `VENTANA_FIN VARCHAR(5) NULL`, `PRUEBA_ACTIVA BIT NOT NULL CONSTRAINT DF_SLS_WA_CONFIG_PRUEBA_ACTIVA DEFAULT (0)`, `PRUEBA_ACTIVADA_UTC DATETIME2(3) NULL`, `PRUEBA_INICIO VARCHAR(5) NULL`, `PRUEBA_FIN VARCHAR(5) NULL` (cada una con `IF COL_LENGTH(...) IS NULL`).
2. `CREATE OR ALTER sp_SLS_WA_Config_Obtener` (cuerpo 022 + 5 columnas).
3. `CREATE OR ALTER sp_SLS_WA_Config_Guardar` (cuerpo 022 +) `@VentanaFin VARCHAR(5) = NULL` (`''` → NULL; NULL → sin cambio), `@PruebaActiva BIT = NULL`, `@PruebaActivadaUtc DATETIME2(3) = NULL`, `@PruebaInicio VARCHAR(5) = NULL`, `@PruebaFin VARCHAR(5) = NULL` (`''` → NULL), `@TelefonosPruebaE164 VARCHAR(500) = NULL`. Defensa: formato `LIKE '[0-2][0-9]:[0-5][05]'`, inicio < fin, `VentanaFin > VentanaInicio` → `THROW 51204 'VALIDACION:prueba'|'VALIDACION:ventanaFin'`. Filas nuevas del `CROSS APPLY`: `VENTANA_FIN` (NULL mostrado como `AUTO`), `PRUEBA_ACTIVA`, `PRUEBA_INICIO`, `PRUEBA_FIN`. Despertar de órdenes (§2.2.6).
4. `CREATE PROCEDURE sp_SLS_WA_Prueba_Apagar @ActivadaUtc DATETIME2(3)` (§2.2.5): devuelve `APAGADA BIT`.
5. `CREATE OR ALTER sp_SLS_WA_Orden_Reservar_Envio` (cuerpo 019) + `@OmitirCelularDia BIT = 0`.
6. Tablas `FACTURA_ENVIOS_ESTADO_HIST` y `FACTURA_API_ESTADO_HIST` con índice `(CODIGO_ID, ID)`; hitos `HISTORIAL_ENVIOS_DESDE` y `HISTORIAL_API_DESDE`; triggers `TR_FACTURA_ENVIOS_ESTADO_HIST` y `TR_FACTURA_API_ESTADO_HIST`.
7. `CREATE OR ALTER sp_SLS_Historial_Envio`, `sp_SLS_Historial_Api` y `sp_Api_Factura_Listar_Admin` (cuerpo 016 + 2 columnas al final).

Down (compuerta `51291` si la 023 no está aplicada): quita triggers, SP nuevos, tablas e hitos; restaura los cuerpos 022 (`Config_Obtener`, `Config_Guardar`), 019 (`Reservar_Envio`) y 016 (`Listar_Admin`); quita las 5 columnas y su `DEFAULT`. [Seguro] Pierde el historial nuevo y la configuración de pruebas: reversión de emergencia.

Casos SQL `mssql_database/tests/023_ventana_pruebas_historial_consultas_casos.sql` (transacción con `ROLLBACK`, patrón 019/022):
C1 `@VentanaFin='19:00'`, luego `'16:00'` y luego `''` → 19:00, 16:00 y NULL, 3 filas `VENTANA_FIN`. C2 prueba inicio ≥ fin → 51204 sin cambios. C3 activación con 2 teléfonos despierta solo NUEVA/PROGRAMADA de esos teléfonos. C4 `Prueba_Apagar` con el `@ActivadaUtc` correcto → 1 fila "Sistema"; segunda llamada o `@ActivadaUtc` distinto → 0 cambios. C5 `Reservar_Envio` con `@OmitirCelularDia=1` en dos órdenes del mismo teléfono y día → ambas reservadas, 0 filas en `CELULAR_DIA`; con 0 → la 2.ª `CELULAR_DIA`. C6 trigger de envíos: INSERT + 2 cambios de `ESTADO_TEXTO` + 1 cambio de otra columna → 3 filas; autor desde `SESSION_CONTEXT`. C7 trigger API: 1→2→3 → 3 filas; cambio de `MENSAJERO_ID` → 0. C8 `sp_Api_Factura_Actualizar_Estado` a 2 con tipo 2 → fila API + copia en Delivery con su historial 017; `Historial_Api` devuelve `DESTINO_TIPO='DELIVERY'`. C9 `Listar_Admin` conserva columnas y orden + 2 nuevas. C10 rendimiento: UPDATE masivo de 5 000 envíos con trigger < 2× sin trigger (patrón `018_trigger_rendimiento_casos.sql`).

## 6. Seguridad
- `[ValidarSesion]` en la clase. Configuración (fin, prueba) solo administradores, 403 en servidor (CA-A1.7, CA-A5.10). Lecturas nuevas con el permiso de su pestaña en servidor; ocultar el botón no es el control.
- Teléfonos de prueba: solo desde `_secrets` (`OpcionesBot`); la respuesta lleva `***` + últimos 4. El CSV completo solo va como parámetro al SP en la activación; no se guarda en historial ni en `Trace`. La ventana y la exención se calculan en C# desde esa lista; ningún parámetro HTTP puede activarlas para otro teléfono.
- Doble guarda contra mensajes a clientes reales: (1) `TelefonoPermitido` ya bloquea a quien no está en la lista mientras haya lista; (2) `Vigente` y la exención exigen `EsTelefonoDePrueba`; con la lista vacía todo vuelve a la regla normal sin depender de la base (CA-A3.4).
- Entradas: horas por regex en C# y `LIKE` en el SP; `codigoId > 0`; `codigoIds` como hoy; CSV de teléfonos ≤ 20 y normalizado. POST con `[ValidarAntiForgeryAjax]`. Sin secretos nuevos.
- Gobernanza: sin gasto ni mutaciones destructivas fuera del `down` de emergencia; aplicar la 023 en producción y la prueba real requieren al dueño.

## 7. Plan de implementación
Rama desde `development` actualizado (`git pull --tags`; debe contener la 022). Commit de la funcionalidad: `feat(whatsapp-bot): ventana de pruebas, fin de ventana configurable e historial en todas las consultas` (versión menor).

**backend-dev**
1. Migración 023 up/down + casos SQL (§5.2).
2. `CapaEntidad`: `BotConfig` (+5 campos); `BotHistorialEnvio`, `BotHistorialApi`, `BotHistorialFila`; entidad de Facturas API (+`DELIVERY_CODIGO_ID`, `ENVIO_CODIGO_ID`).
3. `ConfigBot`, `InterpreteEntrada.ConfigDe`, `CalendarioRutas.RutaOfrecidaT1/RutaOfrecidaT1ParaEnvio`, `RutaCalendario.DiaEntrega` (§2.1, §2.3).
4. `VentanaPrueba.cs` y códigos nuevos en `ValidadorConfigBot`.
5. `ConstructorPlan`, `ContextoPlan`, `PlanificadorOrden.PrimerContacto`, `ProcesadorOrden` (selector T1 en las dos comprobaciones y reintentos, `omitirCelularDia`, `ventanaPrueba` en E04), `OpcionesProcesadorOrden`, `CoordinadorGrupoCelular`.
6. `IRepositorioOrden.ReservarAsync`, `CD_WhatsAppBot`/`LlamadasBot` (`@OmitirCelularDia`, `Config_Guardar` con los parámetros nuevos, `Prueba_Apagar`, `Historial_Envio`, `Historial_Api`).
7. `CN_WhatsAppBot`: respuesta `Configuracion` (+`VentanaFinCalculada`, `VentanaFinAutomatica`, `Prueba`), guardado (activación, CSV de despertar, `NotificarCambioEstado`), `ApagarPruebaSiCaducoAsync`, `PermisosPanelBot` (2 acciones). `BotDespachador`: llamada por minuto al apagado.
8. `WhatsAppBotController`: `Historial_Envio`, `Historial_Api`; `ConfigPeticion` (+`VentanaFin`, `Prueba`). `_ConfiguracionRutas.cshtml`: 2 URL.
9. `CD_Factura_Envios` y escrituras de envíos en `CD_Factura_Asignacion` con `ConexionAutor.AbrirAsync`.

**frontend-dev**
10. `WA_Config.js` / `WA_Config_Panel.js`: campo Fin con "Usar el cálculo", avisos, bloque "Ventana de pruebas" (§3), mensajes de los códigos nuevos, envío de `VentanaFin` y `Prueba`.
11. `WA_Traza.js`: modo "solo estados" (`opciones.origen = "ENVIO" | "API"`: sin pestaña WhatsApp, franjas ni acciones; `franjaParcial` con `HistorialDesde`); eventos "Recibida por la API" (`FechaRegistroUtc`) y estados de bandeja 1..5 con nombre; API Pendiente con "Aún no ingresa al almacén; el bot no la contacta todavía"; chip "Enviado en ventana de pruebas".
12. `WA_Panel.js`: `abrirTraza(codigoId, opciones)` funciona aunque la tabla de Domicilio no esté montada (modal bajo demanda) y acepta `{ origen }`; en API pide `Historial_Api` y, según `Destino`, `Traza` o `Historial_Envio`, uniendo las filas de bandeja a la pestaña Estados (403 → aviso §2.4.6).
13. `Home_A_F_E_Consulta.js`: botón Historial por fila (`origen: "ENVIO"`). Nuevo `Js/WhatsAppBot/WA_Api.js` (botón Historial, columna WhatsApp, filtros y `ext.search` de `#tablaFacturasApiAdmin`), cargado después de `WA_Panel.js` en `Home_Administrador.cshtml` y registrado en el `.csproj`; ganchos mínimos en `Factura_API.js` (columna y llamada tras cargar). `WA_Chips.js`: `contadoresDe(filas)`.
14. Renombrado visible a "Historial" e icono en todos los módulos, vistas y guías de `Tutor.js` (§2.4.7).
15. Novedades en `Js/Notas_Version.js` (`para: ["Interno"]`, validadas con `validar-nota.mjs --proyecto` hasta 0 infracciones) y `NOVEDADES.Interno = '2026-12-v280'` en `Js/Tutor.js` (ajustar el sufijo a la versión real):
    - Nuevo: "Puedes probar el bot fuera de horario con tus celulares de prueba. Dónde: Opciones > Bot WhatsApp."
    - Nuevo: "Puedes cambiar la hora de fin de envío del bot. Dónde: Opciones > Bot WhatsApp > Ventana de plantillas."
    - Nuevo: "Ves el historial de cada factura en Envío Nacional y Facturas API. Dónde: Inicio."
    - Nuevo: "Filtros y columna WhatsApp para pedidos a domicilio. Dónde: Inicio > Facturas API."
    - Mejorado: "El botón de seguimiento de la factura ahora se llama Historial y tiene un icono de reloj. Dónde: Inicio."

**qa-engineer**
16. Pruebas de §8; añadir los `.cs` nuevos a la lista de `csc` de `.github/workflows/backend-iis-deploy.yml`; `README.md` (versión menor, registro de cambios, número de pruebas); JSDoc de `abrirTraza`, `contadoresDe` y `WA_Api`; tests de novedades (`Tests/Notas`, `Test_Notas*`) sin fijar la versión. Ajustes posteriores solo de novedades/README/pruebas como `docs(...)`/`chore(...)`.

## 8. Plan de pruebas
**C#** (nuevos `Tests/WhatsAppBot/BotVentanaPruebaTests.cs` y `Tests/WhatsAppBot/BotHistorialConsultasTests.cs`, en la lista de `csc`):
- `ConfigBot`: sin fin → 17:55 (CfgFer-2 y B3 siguen verdes); con 19:00 → `EnVentana(18:30)` y `VentanaFinCalculada` 17:55; con 16:00 → `EnVentana(16:30)` false y T1 de las 16:30 queda PROGRAMADA para las 08:00 del siguiente hábil (D9); cambiar R4 sin fin fijado recalcula.
- `RutaOfrecidaT1`: 09:40 → R1 hoy, "hoy"; 18:30 con fin 19:00 → R1 del siguiente hábil, "el jueves 10/12"; 22:14 víspera de feriado → R1 del siguiente hábil; nunca una ruta de hoy ya salida.
- `VentanaPrueba`: `PuedeActivar` false 10:00 hábil, true 17:56, 07:59 y a las 10:00 de un feriado (D8); con fin 19:00, false a las 18:30; con fin 16:00, true a las 16:30; `Expira` desde 22:14 → 08:00 siguiente hábil, desde 06:00 → 08:00 de hoy, desde un feriado a las 10:00 → 08:00 del siguiente hábil; cambiar `VentanaInicio` a 09:00 mueve la expiración; `Vigente` false con lista vacía, caducada, fuera de sus horas propias o dentro de producción.
- Planificador/Procesador (repositorio espía): CA-A3.1 (22:14 → T1 con R1 de mañana y `ventanaPrueba=true`); CA-A3.2 (otro teléfono → `NO_PERMITIDO_ENTORNO`); CA-A3.3 (PROGRAMADA → envía tras activar); CA-A3.4 (lista vacía + `PRUEBA_ACTIVA=1` → PROGRAMADA a las 08:00, 0 envíos); feriado con prueba vigente a las 10:00 → envía; T2 a las 22:14 → no envía; CA-A4.4 (2.ª orden del mismo teléfono de prueba → `omitirCelularDia: true`, sin `AGRUPADA`); teléfono normal → `false`; prueba apagada → `false`; 2.ª comprobación con `RelojUtc` a las 08:00:05 → libera la reserva; CA-A2.3 (envío a las 09:00 sin marca).
- Apagado: `ApagarPruebaSiCaducoAsync` llama a `Prueba_Apagar` solo tras la expiración y una vez; `PublicarConfig` tras apagar.
- Controlador: `Configuracion` sin números completos (regex `\d{5,}` sobre `Prueba` = 0) y `***1234`; `Configuracion_Guardar` de un no administrador → 403 y 0 llamadas; activar a las 10:00 hábil → `PRUEBA_EN_HORARIO`; fin ≤ inicio → `VENTANA_FIN_ORDEN`; fin 16:00 aceptado; `Historial_Envio` sin `FACTURA_ENVIOS_CONSULTAR` → 403 sin llamada; `Historial_Api` sin `FACTURA_API` → 403; ids ≤ 0 → `VALIDACION`; enum con `case` para los 2 valores nuevos.
- Fuentes: 023 sin `USE`, con compuerta, `@OmitirCelularDia BIT = 0`, triggers sin `FOREIGN KEY`/`CHECK`; `Listar_Admin` conserva el orden; `CD_Factura_Envios` usa `ConexionAutor` en escrituras.

**Node** (`Tests/WhatsAppBot/*.test.js`):
- `wa-traza.test.js`: título, `aria-label`, icono; modo `ENVIO` sin pestaña WhatsApp ni franjas; `API` pendiente con "Recibida por la API" y el texto de CA-B3.4; chip de ventana de pruebas.
- `wa-config.test.js`: Fin automático/fijado con "calculado" y "Usar el cálculo"; avisos para fin posterior y anterior a R4 − margen; bloque de pruebas en sus estados; interruptor deshabilitado sin teléfonos.
- Nuevo `wa-api.test.js`: "No aplica" en Envío y Delivery pendiente; filtro combinado con empresa/estado; `contadoresDe`.
- Nuevo `wa-sin-traza.test.js`: barrido de literales visibles en `Js/**/*.js` y `Views/**/*.cshtml` con `/traza|trazabilidad/i`, excluyendo ids/clases/funciones (`waTraza*`, `Traza(`, `abrirTraza`) y entradas antiguas de `Notas_Version.js` → 0 (CA-B1.1).
- Regresión: `wa-filtros`, `wa-chips`, `wa-asignacion`, `wa-contrato`, `wa-api-urls-global` en verde (CA-B4.1).

**QA manual** (producción con el dueño): encender a las 18:00 → orden de teléfono de prueba con mensaje ≤ 2 min y R1 del siguiente día; ubicación → R1 del siguiente día; otra factura el mismo día → sale; a las 08:00 el historial de cambios muestra "Sistema" y la página "Apagada"; vaciar la lista y reciclar → "Inactiva: no hay teléfonos de prueba"; muestra de 20 cambios en Envío Nacional y API con autor.

## 9. Riesgos y consecuencias
- [+] El dueño prueba sin tocar a clientes reales; la regla vive en una sola clase pura y probada; el fin configurable reutiliza el mismo calendario.
- [+] Historial uniforme en las tres pestañas reutilizando modal, chips y endpoints.
- [−] T1 dice "el jueves 10/12" en pruebas y con fin > R4 − margen (sustituye "Siempre hoy" de v4.3 en esos casos, pedido por CA-A4.1/CA-A5.4).
- [−] Encender, apagar o el apagado automático cambian `VERSION`: un administrador con la página abierta recibirá "CONCURRENCIA" al guardar (comportamiento existente y explicado).
- [−] Triggers nuevos en `FACTURA_ENVIOS` (pasa a dos AFTER) y `FACTURA_API`. [Probable] Coste bajo (set-based, 1 INSERT por cambio real); C10 lo mide. Emergencia: `DISABLE TRIGGER`.
- [Probable] Un fallo del trigger de API quedaría oculto por el `CATCH` de `sp_Api_Factura_Actualizar_Estado` (devuelve 0 y la API reintenta): por eso el diseño "nunca falla" y el caso C8.
- [Probable] Escrituras de envíos que no pasen por `ConexionAutor` (sincronización desde otra base) quedarán con autor `SISTEMA`. Aceptable; QA lo revisa en la muestra.
- [−] Un fin > R4 − margen en producción manda T1 por la tarde-noche prometiendo R1 del día siguiente y adelanta el inicio del plazo de 48 h. Un fin < R4 − margen deja sin ofrecer las últimas rutas en T1. Ambos se avisan al guardar.
- [−] En un feriado encendida temprano, la ventana dura hasta el siguiente día hábil (D8): muchas horas de exención del límite diario para los teléfonos de prueba (solo ellos).
- [−] El `down` de la 023 pierde el historial nuevo y la configuración de pruebas.

## 10. Puntos para el dueño
Resueltos por el dueño (09/12/2026): D8 (feriado: activación a cualquier hora y apagado al inicio del siguiente horario de producción) y D9 (fin de producción también anterior a R4 − margen).

Pendientes, no bloqueantes (recomendación: aceptar):
- **Q1:** en la ventana de pruebas solo se envía el primer mensaje (T1); recordatorio (T2) y último aviso (T3) siguen el horario normal porque la plantilla T2 dice "la entrega de hoy".
- **Q2:** las horas propias de la ventana de pruebas son opcionales (vacías = todo el tiempo fuera de producción). La spec aprobada solo pide el interruptor; las horas vienen de la decisión del dueño transmitida por el orquestador.

ADR listo para aprobación del dueño.
