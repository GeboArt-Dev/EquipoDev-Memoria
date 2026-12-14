---
tags: [Smart Logic Solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: vista-seguimiento-ordenes-sin-coordinar
issue: 165
entrega: 1 (MVP, hotfix sobre production)
estado: aceptado en modo continuo (el dueño no revisa el ADR)
fecha: 2026-12-13
---

# ADR 016 - Vista de seguimiento de órdenes sin coordinar (issue #165, entrega 1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Vista seguimiento ordenes sin coordinar|Spec - Vista seguimiento ordenes sin coordinar]] · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Vista seguimiento ordenes sin coordinar|UX - Vista seguimiento ordenes sin coordinar]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] (§5, §6, §13.5, §13.6, §13.12) · Coherencia: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 014 - Rediseno mensajes de coordinacion v3|ADR 014]] (no está en production; este ADR no depende de él) · Opciones: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 006 - Configuracion del bot en Opciones|ADR 006]]

**Diagnóstico:** [Seguro] la vista se puede servir sin cambiar el modelo de la orden. Todo lo que necesita ya existe en `SLS_WA_ORDEN`, `SLS_WA_CONVERSACION` y `FACTURA_DELIVERY` en production (v2.12.5, migraciones hasta la 037). Hace falta:
- 1 columna de configuración (umbral);
- 1 índice;
- 2 SP nuevos y 2 SP redefinidos (detalle de "ya gestionada" y corrección del celular "sin WhatsApp");
- 1 hub SignalR nuevo, que reutiliza el token y el notificador de "Listas por ruta";
- 3 puntos donde hoy no se publica aviso.

Todo va en la **migración 040**.

## 0. Paso 0: memoria y código leído

- `Aprendizajes/Hipotesis-Validadas.md` y `Aprendizajes.md`: sin patrones invalidados aplicables (SignalR, migraciones, índices filtrados, hotfix). No se descarta ninguna alternativa por memoria.
- Código leído **solo** en el worktree de la rama `feat/165-vista-sin-coordinar` (creada desde `origin/production`, `VERSION = 2.12.5`): migraciones 018, 019, 022, 025 y 036; `PlanificadorOrden.cs`, `ProcesadorOrden.cs`, `ProcesadorEntrada.cs`, `MaquinaBot.cs`, `ReglasCierreOrden.cs`, `TokenListas.cs`, `ListasRuta.cs`, `CN_WhatsAppBot.cs`, `TraductorErroresBot.cs`, `WhatsAppBotController.cs`, `Hubs/*`, `NotificadorListasSignalR.cs`, `WA_Traza.js`, `WA_Listas_Ruta.js`, `WA_Panel.js`, `_Menu.cshtml`, `_ConfiguracionRutas.cshtml`, `Configuracion_Bot.cshtml`, `Home_Administrador.cshtml`, `Notas_Version.js`, `Tutor.js`, `Tests/WhatsAppUnitTests.cs` y el workflow `backend-iis-deploy.yml`.
- [Seguro] Ninguna pieza depende de #162, ni de las migraciones 038/039 ni de ADR 014.

## 1. Contexto

### 1.1 Historias cubiertas (entrega 1)

| HU | Cobertura en este ADR |
|---|---|
| HU-01 Lista | SP `sp_SLS_WA_Sin_Coordinar_Listar` + `ConstructorSinCoordinar` (§5.1, §5.3) |
| HU-02 Acceso | `AccionPanelBot.SinCoordinar` = `FACTURA_DELIVERY_ASIGNAR` + interno; página con 403 estándar; hub propio con token derivado (§6) |
| HU-03 Orden | Orden fijado por el servidor (§2.4) |
| HU-04 Filtros | En el cliente, sobre la lista completa (§2.5) |
| HU-05 Contadores | El servidor los calcula al cargar y el cliente los recalcula cada 60 s (§2.3) |
| HU-06 Umbral | `SLS_WA_CONFIG.POR_VENCER_H` (1–12, defecto 2), SP de guardado auditado, tarjeta en Opciones › Bot WhatsApp (§2.6) |
| HU-07 Historial | `WAPanel.abrirTraza(codigoId, { opener })` existente |
| HU-08 Contactar | `CelularE164` del servidor; `tel:+{E164}` y `https://wa.me/{E164}` (§9.4) |
| HU-09 Completar datos | Acción existente `Factura_Completar_Datos`. La 040 permite el celular con `SIN_COORDINACION`/`SIN_WHATSAPP` (§9.3) |
| HU-10 Gestionada | Acción existente `Orden_Marcar_Gestionada`. La 040 devuelve quién y cuándo en `YA_GESTIONADA` |
| HU-11 Gestionadas hoy | 3.er conjunto de resultados del SP de lista + índice `IX_SLS_WA_ORDEN_GESTIONADA` |
| HU-12 Tiempo real | Hub `sinCoordinarHub` + 3 avisos que faltaban (§2.7) |
| HU-13 Novedades | `Notas_Version.js` 2.12.6 + clave `NOVEDADES.Interno` (§7.2 F-8) |

### 1.2 Hallazgos de código que condicionan el diseño

- [Seguro] **Versión:** production ya está publicada como **2.12.5** (`VERSION = 2.12.5` y entrada 2.12.5 en `Notas_Version.js`). Por eso el hotfix sale como **2.12.6**, siempre que el commit sea de tipo `fix(...)`. Con `feat:`, `bump-version.ps1` lo subiría a 2.13.0. Esto ajusta el supuesto P-07 de la spec.
- [Seguro] **Numeración:** el ADR 015 (Cierre de caja, PROPUESTO) reserva las migraciones 040 y 041. Este hotfix usa la **040** por indicación del orquestador y sale primero, así que **el ADR 015 debe pasar a 041/042** antes de implementarse.
- [Seguro] `sp_SLS_WA_Orden_Marcar_Gestionada` y `sp_SLS_WA_Factura_Completar_Datos` solo están definidos en la 019 en production. `Config_Guardar`/`Config_Obtener` se redefinieron por última vez en la 036. **No** se tocan para no pisar cuerpos que development pueda haber cambiado.
- [Seguro] Al vencer el plazo, la orden se cierra con `ESTADO_ORDEN='SIN_COORDINACION'` y motivo/submotivo (`PlanificadorOrden.Vencimiento`, `ProcesadorOrden.RecoordinarAsync`, `ReglasCierreOrden.Cerrar`). Ese cierre ya publica `cambioMarca` (`ProcesadorOrden.AplicarCierre`, líneas ~310, ~402, ~439).
- [Seguro] **Faltan avisos** que HU-12 necesita:
  - (a) la cancelación de una orden `SIN_COORDINACION` (`ReaccionarAsync` no avisa si el estado nuevo no es `EN_RUTA`);
  - (b) un texto del cliente con la orden cerrada (`MaquinaBot` solo registra E13, sin transición);
  - (c) "Completar datos" desde el panel y la edición de la factura (no publican nada).
- [Seguro] `SLS_WA_CONVERSACION.ULTIMO_ENTRANTE_UTC` se actualiza en cada mensaje para cada orden activa del celular, incluidas las `SIN_COORDINACION` (`ProcesadorEntrada`, anotación por contexto).
- [Seguro] El hub `listasRutaHub` admite tokens de usuarios con `FACTURA_DELIVERY_CONSULTAR`. Usarlo incumpliría HU-02 ("sin `ASIGNAR` no recibe ninguna actualización de esta vista").

## 2. Decisión

### 2.1 Resumen

Pantalla nueva `WhatsAppBot/Sin_Coordinar`, con carga completa por HTTP:
- `Sin_Coordinar_Listar` devuelve las pendientes, las gestionadas hoy, el umbral, la hora del servidor y los contadores.
- El cliente filtra y recalcula el semáforo y los contadores cada 60 s.
- Ante cualquier aviso del hub `sinCoordinarHub` (sin datos personales), y al conectar o reconectar, vuelve a pedir la lista con un anti-rebote de 2 s. Es el mismo patrón que "Listas por ruta" (ADR 005 §13.12).

Las acciones reutilizan los endpoints existentes; la 040 solo afina dos SP.

```mermaid
flowchart LR
    subgraph Worker/Webhook
      PO[ProcesadorOrden] -->|cambioMarca / ordenLista| N
      PE[ProcesadorEntrada + MaquinaBot] -->|cambioMarca| N
    end
    subgraph Controladores
      MG[Orden_Marcar_Gestionada] -->|cambioMarca| N
      CD[Factura_Completar_Datos] -->|cambioMarca NUEVO| N
      FD[Factura_Delivery_Guardar_Modificar] -->|cambioMarca NUEVO| N
      PV[Config_Por_Vencer_Guardar] -->|config NUEVO| N
    end
    N[NotificadorListasSignalR.Compartido] --> G1[(grupo listas / listasRutaHub)]
    N --> G2[(grupo sinCoordinar / sinCoordinarHub NUEVO)]
    G2 -->|aviso sin datos personales| V[WA_Sin_Coordinar_Vista.js]
    V -->|GET Sin_Coordinar_Listar| C[WhatsAppBotController]
    C --> CN[CN_SinCoordinar] --> SP[(sp_SLS_WA_Sin_Coordinar_Listar)]
```

### 2.2 Ruta de referencia (respuesta a P-02)

Orden de prioridad, primera con ruta y fecha no nulas:
1. **Asignada** (`RUTA_ASIGNADA`, `FECHA_RUTA_ASIGNADA`).
2. **Elegida** (`RUTA_ELEGIDA`, `FECHA_RUTA_ELEGIDA`, migración 025).
3. **Ofrecida** (`RUTA_OFRECIDA`, `FECHA_RUTA_OFRECIDA`).
4. Si ninguna tiene datos: **Sin ruta**.

Se añade la elegida (la spec solo nombraba asignada y ofrecida) porque es la intención expresa del cliente y es más precisa que la última oferta. La respuesta incluye `RutaOrigen` para trazabilidad.

**Salida** = `FechaRuta` + hora de salida de esa ruta según el `RUTAS_SALIDA` **vigente**, en hora de RD convertida a UTC (RD = UTC−4, sin horario de verano). **Fecha de entrega** = `FechaRuta`.

| Motivo | Qué dato existe al cerrar | Ruta de referencia esperada |
|---|---|---|
| `PLAZO_48H` / `SIN_RESPUESTA`, `NO_DISPONIBLE`, `SIN_WHATSAPP` | [Probable] Sin asignada: sin pin no hay `LISTA_PARA_RUTA` y "No disponible" borra la asignada y la elegida (`MaquinaBot.NoDisponible`). La ofrecida existe desde T1/T2/T3 o desde el paso silencioso E31; la elegida existe si el cliente eligió ruta | Elegida u ofrecida. Como el plazo se redondea al corte de una salida (ADR 005 §5.4), casi siempre entra como **Vencida** |
| `SEGUNDA_DEVOLUCION`, `RECHAZO_CLIENTE` | [Probable] Cierre desde `EN_RUTA` sin `LimpiarRutaAsignada`: se conserva la asignada de la ruta fallida (pasada) | Asignada → **Vencida** |
| `DEVOLUCION_SIN_CONTACTO` | [Seguro] La 1.ª devolución borra la asignada (`ProcesadorOrden` línea ~390). [Probable] Queda la ofrecida original o ninguna | Ofrecida → **Vencida**, o **Sin ruta** |

[Probable] Con datos reales casi todas las filas serán "Vencida" o "Sin ruta"; "Por vencer" y "A tiempo" solo aparecerán con rutas elegidas u ofrecidas futuras. Esto **cumple la definición de la spec** (§3.3) y el orden de HU-03 sigue dando prioridad a la salida más antigua y la espera más larga. Queda como dato para revisar P-01 tras una semana (§8).

### 2.3 Semáforo (función pura, igual en C# y JS)

```
nivel(salidaUtc, ahoraUtc, umbralH):
  salidaUtc == null            -> SIN_RUTA
  ahoraUtc >= salidaUtc        -> VENCIDA
  salidaUtc - ahoraUtc < umbralH horas -> POR_VENCER
  en otro caso                 -> A_TIEMPO
```

Igual que `EstadoRuta.SALIO` (`t ≥ salida`). Con el umbral de 2 h a las 10:00: 09:30 → Vencida, 11:30 → Por vencer, 13:30 → A tiempo, sin ruta → Sin ruta (HU-01).

El cliente calcula `ahora = Date.now() + (AhoraUtc − instante de recepción)`, para no depender del reloj del puesto. Cada 60 s recalcula el nivel, el texto "Sin coordinar desde" y los contadores, sin pedir datos. Si cambia la fecha de RD, recarga la lista: así "Gestionadas hoy" se vacía a medianoche (HU-11).

### 2.4 Orden (HU-03), fijado por el servidor

Claves: `tieneRuta DESC`, `SalidaUtc ASC`, `SinCoordUtc ASC`, `CodigoId ASC`.

No depende de la hora, así que el recálculo cada 60 s no reordena y los filtros conservan el orden. Ejemplo de HU-03: B(11:30, 5 h), A(11:30, 3 h), C(13:30), D(sin ruta).

### 2.5 Filtros (HU-04) y contadores (HU-05)

- Los filtros se aplican en el cliente sobre `Pendientes`:
  - Ruta: 1–4 o `SIN_RUTA`.
  - Empresa: `EmpresaId`, con las empresas presentes.
  - Motivo: clave `Motivo` o `Motivo/Submotivo` para `PLAZO_48H`.
  - Fecha de entrega desde/hasta: excluye "Sin ruta" (S-4).
- Contadores **globales**:
  - `Pendientes` = total;
  - `PorVencer`, `Vencidas` = niveles;
  - `GestionadasHoy` = longitud de su lista.
- Límite de seguridad: 1000 pendientes. Si se supera, `Truncado = true` y la UI muestra un aviso. [Probable] El volumen real es de decenas.

### 2.6 Umbral "por vencer" (HU-06): dónde se guarda y la UI

- **Columna** `SLS_WA_CONFIG.POR_VENCER_H TINYINT NOT NULL DEFAULT 2 CHECK (1–12)`, en la configuración del bot que ya existe.
- **Guardado** con un SP propio, `sp_SLS_WA_Config_PorVencer_Guardar`, que audita en `SLS_WA_CONFIG_HIST` (`ENTIDAD='CONFIG'`, `CAMPO='POR_VENCER_H'`, valor anterior y nuevo, usuario y fecha). **No** se modifican `Config_Guardar` ni `Config_Obtener`: así se evita pisar sus cuerpos de development y no se cambia el contrato `ConfigPeticion` ni la versión optimista del formulario general.
- **UI:** tarjeta independiente con su propio botón "Guardar" en Opciones › Bot WhatsApp, en un JS nuevo (`WA_Config_Por_Vencer.js`), sin tocar `WA_Config.js`. Textos de UX §9.
- **Corte por velocidad (decisión documentada):** la tarjeta es la tarea F-7. Si retrasa la entrega, el hotfix sale sin ella: el valor por defecto de 2 h funciona y el endpoint queda disponible para un administrador. HU-06 quedaría parcial (falta la UI) y se registra en el QA.
- **Efecto colateral:** [Seguro] el `ROWVERSION` de `SLS_WA_CONFIG` cambia con cualquier `UPDATE`. Si se guarda el umbral con el formulario general abierto, su siguiente guardado da `CONCURRENCIA`. Mitigación: tras guardar el umbral, la tarjeta recarga la página (`location.reload()`).

### 2.7 Tiempo real (HU-12)

- **Hub nuevo** `sinCoordinarHub` (grupo `sinCoordinar`), solo de servidor a cliente, como `listasRutaHub`. Métodos de cliente (los mismos nombres y la misma carga `AvisoListas`): `ordenLista`, `pasoRuta`, `cambioMarca`, `estadoRuta` y `config`.
- **Publicación:** `NotificadorListasSignalR.EmitirAlHub` emite cada aviso a los dos grupos (`listas` y `sinCoordinar`). Las avisos no llevan datos personales (ADR 005 §13.12), así que reenviarlos todos es seguro. El cliente vuelve a pedir la lista de forma idempotente.
- **Avisos nuevos:**

| # | Dónde | Cambio |
|---|---|---|
| A1 | `ProcesadorOrden.ReaccionarAsync` | Si `p.Orden.EstadoOrden == SIN_COORDINACION` y el estado nuevo no es `EN_RUTA` (cancelada), añade `AvisoOrden { CambioMarca = true }`. La asignación ya avisa con `Listas = true` |
| A2 | `MaquinaBot` (fila 5b, solo órdenes cerradas) | Por cada orden `sinCoord`, añade `TransicionBot { CodigoId, AvisoCambioMarca = true }` (sin cambio de orden: `TieneCambioDeOrden` = false, así que no escribe en la base y solo publica) |
| A3 | `WhatsAppBotController.Factura_Completar_Datos` y `Factura_DeliveryController.Factura_Delivery_Guardar_Modificar` | Tras el éxito, `Notificador().Publicar(new AvisoOrden { CodigoId, CambioMarca = true })` |
| A4 | `Config_Por_Vencer_Guardar` | Tras el éxito, `PublicarConfig()` |

- [Especulando] Las ediciones por la API de empresas o por scripts no avisan. Se reflejan con el siguiente aviso, con "Actualizar" o al reconectar. Limitación aceptada de la entrega 1.

### 2.8 Archivos

| Capa | Archivo (ruta relativa al repo) | Tipo | Rol |
|---|---|---|---|
| SQL | `mssql_database/Migrations/040_sin_coordinar_vista.up.sql` / `.down.sql` | Nuevo | backend-dev |
| SQL | `mssql_database/tests/040_sin_coordinar_vista_casos.sql` | Nuevo | backend-dev |
| Entidad | `CapaEntidad/WhatsAppBot_DTOs.cs` | Añadir DTO | backend-dev |
| Datos | `CapaDatos/LlamadasBot.cs`, `CapaDatos/CD_WhatsAppBot.cs`, `CapaDatos/TraductorErroresBot.cs` | Añadir / modificar | backend-dev |
| Negocio | `CapaNegocio/WhatsAppBot/SinCoordinar.cs` | Nuevo | backend-dev |
| Negocio | `CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs` (solo enum + permisos), `TokenListas.cs` (`DerivarClave`), `ProcesadorOrden.cs` (A1), `MaquinaBot.cs` (A2) | Modificar | backend-dev |
| Negocio | `CapaNegocio/CapaNegocio.csproj` | Modificar | backend-dev |
| Web | `CapaPresentacionAdmin/Controllers/WhatsAppBotController.cs`, `Controllers/Factura_DeliveryController.cs` (A3) | Modificar | backend-dev |
| Web | `CapaPresentacionAdmin/Hubs/SinCoordinarHub.cs`, `Hubs/AutorizarSinCoordinarAttribute.cs` | Nuevo | backend-dev |
| Web | `CapaPresentacionAdmin/Infraestructura/NotificadorListasSignalR.cs` | Modificar | backend-dev |
| Web | `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` (incluye **también** los archivos nuevos del frontend, con las rutas exactas de §7.2) | Modificar | backend-dev |
| Tests C# | `Tests/WhatsAppBot/BotSinCoordinarTests.cs` (nuevo), `Tests/WhatsAppUnitTests.cs` (registro + `Test_Notas` 2.12.6), `.github/workflows/backend-iis-deploy.yml` (compilar el archivo nuevo) | Nuevo / modificar | backend-dev |
| Vista | `CapaPresentacionAdmin/Views/WhatsAppBot/Sin_Coordinar.cshtml` | Nuevo | frontend-dev |
| JS | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Sin_Coordinar.js` (lógica pura, UMD), `WA_Sin_Coordinar_Vista.js` (DOM + hub), `WA_Config_Por_Vencer.js` | Nuevo | frontend-dev |
| Vistas compartidas | `Views/Shared/_Menu.cshtml`, `Views/Shared/_ConfiguracionRutas.cshtml`, `Views/WhatsAppBot/Configuracion_Bot.cshtml` | Modificar | frontend-dev |
| CSS | `CapaPresentacionAdmin/CSS/WhatsAppBot/WhatsAppBot.css` (bloque `wa-sc-*`) | Modificar | frontend-dev |
| Novedades | `CapaPresentacionAdmin/Js/Notas_Version.js`, `CapaPresentacionAdmin/Js/Tutor.js` | Modificar | frontend-dev |
| Tests JS | `Tests/WhatsAppBot/wa-sin-coordinar.test.js`, `Tests/WhatsAppBot/wa-config-por-vencer.test.js` (nuevos), `Tests/Notas/notas-version.test.js` | Nuevo / modificar | frontend-dev |
| Docs | `README.md` (versión 2.12.6, registro de cambios, número de pruebas) | Modificar | qa-engineer |

## 3. Decisión de stack visual y UI

- **Librería de componentes:** se mantiene la existente (Bootstrap 5 + jQuery + DataTables + SweetAlert), sin librerías nuevas. Motivo: es un hotfix sobre production y la vista replica la Consulta y "Listas por ruta". Añadir FlyonUI, Shadcn u otra aumentaría el riesgo y el peso sin beneficio.
- **Iconografía:** Font Awesome 6 (ya cargado): `fa-circle-pause`, `fa-hourglass-half`, `fa-circle-exclamation`, `fa-circle-check`, `fa-circle-minus`, `fa-phone`, `fa-brands fa-whatsapp`, `fa-user-pen`, `fa-clipboard-check`, `fa-clock-rotate-left`.
- **Gráficos:** ninguno. Los contadores son tarjetas de texto (UX §2.2); no hace falta una librería de gráficos.
- **Layout shell:** el `_Layout` existente (menú lateral fijo y carga por `ajax-link`). Sin Bento Grid: la vista es una tabla operativa (UX §2). `wa-tabla-mov` en móvil.
- **Dependencias autorizadas:** ninguna nueva. `frontend-dev` usa las ya presentes: `jquery.signalR-2.4.3.min.js`, `WA_Chips.js`, `WA_Traza.js`, `WA_Listas.js` y `WA_Panel.js`.

## 4. Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| Reutilizar `listasRutaHub` y su token | Lo abren usuarios con `FACTURA_DELIVERY_CONSULTAR`; incumple HU-02 ("sin `ASIGNAR` no recibe actualizaciones") |
| Ampliar el formato del token con un "alcance" | Cambia `TokenListas.Validar` (4 campos) y su prueba de compatibilidad. La clave derivada por propósito separa los hubs sin tocar el formato |
| Guardar el umbral en `Config_Guardar` (`ConfigPeticion`) | Obliga a redefinir `Config_Guardar`/`Config_Obtener`, cuyo cuerpo pueden haber cambiado development o #162. Al volver a development pisaría cambios. Además altera el contrato de la configuración general |
| Umbral solo en `Web.config` | No queda auditado por usuario ni es editable por un administrador (incumple HU-06) |
| Refresco cada 60 s del servidor | El dueño lo rechazó para "Listas por ruta" (ADR 005 §13.4). Aquí el tick de 60 s solo recalcula en el cliente, sin red |
| Índice filtrado `WHERE ESTADO_ORDEN='SIN_COORDINACION'` | [Probable] Obliga a `QUOTED_IDENTIFIER`/`ANSI_NULLS` ON en todo DML sobre `SLS_WA_ORDEN` (trigger y SP antiguos). Basta con `IX_SLS_WA_ORDEN_ESTADO`, que ya existe |
| Nuevo controlador `SinCoordinarController` | Duplicaría `Usuario()`, `Json200`, `Error` y las pruebas del panel; el controlador del panel ya concentra el patrón |
| Ruta de referencia = "próxima ruta disponible hoy" | Daría a todas las órdenes el mismo nivel; pierde la información de la ruta incumplida y contradice §3.3 de la spec |

## 5. Contratos

### 5.1 Migración `040_sin_coordinar_vista`

**up**, repetible:
- **Compuerta** `THROW 51200`: debe existir `SLS_WA_CONFIG.MENU_ACTIVO` (036) y `sp_SLS_WA_Orden_Marcar_Gestionada`.
- `IF COL_LENGTH(N'dbo.SLS_WA_CONFIG', N'POR_VENCER_H') IS NULL ALTER TABLE dbo.SLS_WA_CONFIG ADD POR_VENCER_H TINYINT NOT NULL CONSTRAINT DF_SLS_WA_CONFIG_POR_VENCER DEFAULT (2) CONSTRAINT CK_SLS_WA_CONFIG_POR_VENCER CHECK (POR_VENCER_H BETWEEN 1 AND 12);`
- `IF NOT EXISTS (...) CREATE INDEX IX_SLS_WA_ORDEN_GESTIONADA ON dbo.SLS_WA_ORDEN (GESTIONADA_UTC);` (sin filtro).
- `CREATE OR ALTER` de los 4 SP de §5.2.

**down**, compuerta `51291`:
- Restaura los cuerpos **de la 019** de `sp_SLS_WA_Orden_Marcar_Gestionada` y `sp_SLS_WA_Factura_Completar_Datos`.
- `DROP` de `sp_SLS_WA_Sin_Coordinar_Listar` y `sp_SLS_WA_Config_PorVencer_Guardar`.
- `DROP INDEX IX_SLS_WA_ORDEN_GESTIONADA`.
- `DROP CONSTRAINT DF_/CK_` y `DROP COLUMN POR_VENCER_H`.

[Seguro] La migración no se edita una vez aplicada (regla del dueño). Aplicarla en producción requiere la compuerta humana (Gobernanza Nivel 3).

### 5.2 Procedimientos

> Nota 13/12/2026 (#183): `SIN_WHATSAPP` = `O.SUBMOTIVO = 'SIN_WHATSAPP'`; coincide con la regla del celular editable en `Factura_Completar_Datos`.

**`dbo.sp_SLS_WA_Sin_Coordinar_Listar`** (nuevo, lectura, `READ UNCOMMITTED` como el resto de lecturas del panel)

```sql
@DesdeUtc DATETIME2(3), @HastaUtc DATETIME2(3),   -- [00:00, 24:00) de hoy RD en UTC; los calcula C#
@Max INT = 1000, @SoloCabecera BIT = 0
-- THROW 51204 'VALIDACION:rango' si alguno es NULL, @HastaUtc <= @DesdeUtc o el rango supera 25 h; @Max fuera de 1..5000 -> 1000
```

| Conjunto | Columnas |
|---|---|
| 1 cabecera (1 fila) | `POR_VENCER_H`, `PLAZO_ORDEN_H`, `RUTAS_SALIDA`, `SYSUTCDATETIME() AS AHORA_UTC`. Con `@SoloCabecera = 1` termina aquí |
| 2 pendientes (`TOP (@Max + 1)`) | `CODIGO_ID`, `NFACTURA` (RTRIM), `EMPRESA_ID`, `EMPRESA`, `CLIENTE`, `DIRECCION`, `CELULAR` (trim), `dbo.fn_SLS_WA_TelefonoE164(F.CELULAR) AS CELULAR_E164`, `MOTIVO_SIN_COORD`, `SUBMOTIVO`, `SIN_COORD_UTC`, `RUTA_ASIGNADA`, `FECHA_RUTA_ASIGNADA`, `RUTA_ELEGIDA`, `FECHA_RUTA_ELEGIDA`, `RUTA_OFRECIDA`, `FECHA_RUTA_OFRECIDA`, `C.ULTIMO_ENTRANTE_UTC`, `O.UBICACION_TRAS_CIERRE_UTC`, `CAST(ISNULL(C.SIN_WHATSAPP,0) \| CASE WHEN O.SUBMOTIVO='SIN_WHATSAPP' THEN 1 ELSE 0 END AS BIT) AS SIN_WHATSAPP`, `DATOS_FALTANTES` calculado **en vivo** con la misma expresión que `Factura_Completar_Datos` (`CLIENTE,` / `DIRECCION,` / `CELULAR,` sin la última coma; NULL si no falta nada) |
| 3 gestionadas hoy | `CODIGO_ID`, `NFACTURA`, `EMPRESA`, `CLIENTE`, `MOTIVO_SIN_COORD`, `SUBMOTIVO`, `GESTIONADA_UTC`, `GESTIONADA_POR_NOMBRE`, `GESTIONADA_NOTA`, `ESTADO_ORDEN`, con `ORDER BY GESTIONADA_UTC DESC` |

- Universo de pendientes: `FACTURA_DELIVERY F JOIN EMPRESAS E JOIN SLS_WA_ORDEN O LEFT JOIN SLS_WA_CONVERSACION C`, con `WHERE F.ESTADO = 1 AND O.ESTADO_ORDEN = 'SIN_COORDINACION' AND O.GESTIONADA_UTC IS NULL` (usa `IX_SLS_WA_ORDEN_ESTADO`).
- Gestionadas: `WHERE O.GESTIONADA_UTC >= @DesdeUtc AND O.GESTIONADA_UTC < @HastaUtc`, en cualquier estado actual (una gestionada asignada después sigue contando como gestionada hoy).

**`dbo.sp_SLS_WA_Config_PorVencer_Guardar`** (nuevo)

```sql
@Horas INT, @UsuarioId INT = NULL, @UsuarioNombre NVARCHAR(100) = NULL
-- 51204 'VALIDACION:porVencerH' si @Horas NULL o fuera de 1..12
-- Transacción propia/SAVE TRAN (patrón 036); UPDLOCK, HOLDLOCK sobre ID = 1; 51203 'NO_EXISTE:config'
-- Si cambia: INSERT SLS_WA_CONFIG_HIST ('CONFIG', NULL, 'POR_VENCER_H', anterior, nuevo, NULL, @UsuarioId, @UsuarioNombre)
--            y UPDATE POR_VENCER_H, ACTUALIZADO_UTC/POR_ID/POR_NOMBRE
-- SELECT POR_VENCER_H AS HORAS, CAST(@cambio AS BIT) AS CAMBIO
```

**`dbo.sp_SLS_WA_Orden_Marcar_Gestionada`** (redefinido: mismo cuerpo que la 019 y un solo cambio)

```sql
-- antes:  THROW 51208, N'YA_GESTIONADA', 1;
-- ahora:  DECLARE @m NVARCHAR(300) = N'YA_GESTIONADA:' + ISNULL(@porNombre, N'') + N'|' + CONVERT(NVARCHAR(30), @gest, 126);
--         THROW 51208, @m, 1;   -- @porNombre se lee junto a @gest en el SELECT con UPDLOCK
```

**`dbo.sp_SLS_WA_Factura_Completar_Datos`** (redefinido: mismo cuerpo que la 019 y un solo cambio en `@setCel`)

```sql
-- antes:  ... OR @estadoOrden = 'SIN_WHATSAPP')
-- ahora:  ... OR @estadoOrden = 'SIN_WHATSAPP' OR (@estadoOrden = 'SIN_COORDINACION' AND @submotivo = 'SIN_WHATSAPP'))
-- (@submotivo se lee con O.SUBMOTIVO en el mismo SELECT; ENVIO sigue en 'ORDEN_CERRADA' para SIN_COORDINACION)
```

### 5.3 Endpoints (`WhatsAppBotController`, reglas comunes de ADR 005 §13)

| Método | Acción | Permiso (`AccionPanelBot`) | Entrada | Respuesta / errores |
|---|---|---|---|---|
| GET | **`Sin_Coordinar`** (página) | `SinCoordinar` = interno + `FACTURA_DELIVERY_ASIGNAR` | — | `View("Sin_Coordinar")` con `ViewBag.PuedeModificar` (`CompletarDatos`), `ViewBag.PuedeHistorial` (`Traza`) y `ViewBag.EsAdministrador`. Sin permiso: `VistaSinPermisoResult` (403 con `_SinPermiso`) |
| GET | **`Sin_Coordinar_Listar`** | `SinCoordinar` | — (hoy RD del servidor) | `SinCoordinarRespuesta` (§5.4) / 200 `{ success:false, codigo:"ERROR_CARGA", message:"No se pudo cargar la lista." }` / 403 `AccesoDenegado()`. `SinCache()`. La secuencia se lee **antes** que los datos |
| GET | **`Sin_Coordinar_Token`** | `SinCoordinar` | — | `{ success, token, expiraEl }` (como `Listas_Ruta_Token`, con la clave derivada `"sin-coordinar"`) / `SIN_TIEMPO_REAL` |
| GET | **`Config_Por_Vencer`** | `Configuracion` (administrador) | — | `{ success, horas, minimo:1, maximo:12 }` (con `@SoloCabecera = 1`) |
| POST | **`Config_Por_Vencer_Guardar`** | `PorVencerGuardar` (administrador) + `[ValidarAntiForgeryAjax]` | `{ horas }` | `{ success, horas, cambio }` / `VALIDACION` con `errores:{ horas: "Indique un número entero de horas entre 1 y 12" }`. Tras el éxito, `PublicarConfig()` |
| POST | `Orden_Marcar_Gestionada` (existente) | `MarcarGestionada` | `{ codigoId, nota }` | Igual que antes. `YA_GESTIONADA` añade `usuario` y `fecha` (ISO UTC); `message` = "Esta orden ya fue gestionada por {usuario} a las {h:mm AM/PM}" en hora RD. Sigue `NO_SIN_COORDINACION` ("Esta orden ya no está sin coordinar") y `NO_EXISTE` |
| POST | `Factura_Completar_Datos` (existente) | `CompletarDatos` | Sin cambios | Sin cambios de forma; **publica** `cambioMarca` tras el éxito (A3) |

Validación de `horas` en `ValidadorPorVencer` (C#, pura) antes del SP: entero 1–12. Rechaza 0, 13, decimales y texto (el binder recibe `string horas` y lo interpreta con `NumberStyles.None` e `InvariantCulture`).

### 5.4 DTO de respuesta `SinCoordinarRespuesta` (PascalCase, como `ListasRutaRespuesta`)

```json
{ "type": "object", "required": ["success", "data"], "properties": {
  "success": { "const": true },
  "data": { "type": "object", "required": ["AhoraUtc", "PorVencerH", "PlazoOrdenH", "Secuencia", "Truncado", "Permisos", "Contadores", "Pendientes", "GestionadasHoy"], "properties": {
    "AhoraUtc": { "type": "string", "format": "date-time" },
    "PorVencerH": { "type": "integer", "minimum": 1, "maximum": 12 },
    "PlazoOrdenH": { "type": "integer" },
    "Secuencia": { "type": ["string", "null"] },
    "Truncado": { "type": "boolean" },
    "Permisos": { "type": "object", "properties": { "CompletarDatos": { "type": "boolean" }, "Historial": { "type": "boolean" } } },
    "Contadores": { "type": "object", "properties": {
      "Pendientes": { "type": "integer" }, "PorVencer": { "type": "integer" }, "Vencidas": { "type": "integer" },
      "ATiempo": { "type": "integer" }, "SinRuta": { "type": "integer" }, "GestionadasHoy": { "type": "integer" } } },
    "Pendientes": { "type": "array", "items": { "type": "object", "properties": {
      "CodigoId": { "type": "integer" }, "NFactura": { "type": "string" },
      "EmpresaId": { "type": ["integer", "null"] }, "Empresa": { "type": ["string", "null"] },
      "Cliente": { "type": ["string", "null"] }, "Direccion": { "type": ["string", "null"] },
      "Celular": { "type": ["string", "null"] },
      "CelularE164": { "type": ["string", "null"], "pattern": "^1[2-9]\\d{9}$", "description": "11 dígitos sin +; null si no es válido" },
      "CelularValido": { "type": "boolean" },
      "Motivo": { "enum": ["PLAZO_48H", "SEGUNDA_DEVOLUCION", "DEVOLUCION_SIN_CONTACTO", "RECHAZO_CLIENTE", null] },
      "Submotivo": { "type": ["string", "null"], "description": "SIN_RESPUESTA | NO_DISPONIBLE | SIN_WHATSAPP | otro" },
      "SinCoordUtc": { "type": ["string", "null"], "format": "date-time" },
      "Ruta": { "type": ["integer", "null"], "minimum": 1, "maximum": 4 },
      "RutaOrigen": { "enum": ["ASIGNADA", "ELEGIDA", "OFRECIDA", null] },
      "FechaEntrega": { "type": ["string", "null"], "format": "date" },
      "Salida": { "type": ["string", "null"], "pattern": "^\\d{2}:\\d{2}$" },
      "SalidaUtc": { "type": ["string", "null"], "format": "date-time" },
      "Nivel": { "enum": ["VENCIDA", "POR_VENCER", "A_TIEMPO", "SIN_RUTA"] },
      "UltimaRespuestaUtc": { "type": ["string", "null"], "format": "date-time", "description": "Solo si ULTIMO_ENTRANTE_UTC > SinCoordUtc" },
      "UbicacionRecibidaUtc": { "type": ["string", "null"], "format": "date-time" },
      "SinWhatsapp": { "type": "boolean" },
      "DatosFaltantes": { "type": ["string", "null"], "description": "CLIENTE,DIRECCION,CELULAR (subconjunto)" } } } },
    "GestionadasHoy": { "type": "array", "items": { "type": "object", "properties": {
      "CodigoId": { "type": "integer" }, "NFactura": { "type": "string" }, "Empresa": { "type": ["string", "null"] },
      "Cliente": { "type": ["string", "null"] }, "Motivo": { "type": ["string", "null"] }, "Submotivo": { "type": ["string", "null"] },
      "GestionadaUtc": { "type": "string", "format": "date-time" }, "GestionadaPor": { "type": ["string", "null"] },
      "Nota": { "type": ["string", "null"] }, "EstadoOrden": { "type": "string" } } } } } } } }
```

- Instantes en UTC con `Z` (los `AjustesJson` del controlador). La UI los muestra en hora de RD con `WAChips`.
- Clases C#:
  - en `CapaEntidad/WhatsAppBot_DTOs.cs`: `BotSinCoordinarCabecera`, `BotSinCoordinarFila`, `BotGestionadaHoyFila` y `BotSinCoordinarListado` (los 3 conjuntos);
  - en `CapaNegocio/WhatsAppBot/SinCoordinar.cs`: `SinCoordinarRespuesta`, `SinCoordinarPendiente`, `SinCoordinarGestionada` y `SinCoordinarContadores`.

### 5.5 Negocio (`CapaNegocio/WhatsAppBot/SinCoordinar.cs`, nuevo)

| Tipo | Responsabilidad |
|---|---|
| `NivelesSinCoordinar` (const) | `VENCIDA`, `POR_VENCER`, `A_TIEMPO`, `SIN_RUTA` |
| `SemaforoSinCoordinar.Nivel(DateTime? salidaUtc, DateTime ahoraUtc, int umbralH)` | Pura, §2.3 |
| `ConstructorSinCoordinar.Armar(BotSinCoordinarListado datos, DateTime ahoraUtc, string secuencia, bool puedeCompletar, bool puedeHistorial)` | Pura: ruta de referencia (§2.2) con el parser de `RUTAS_SALIDA` de `InterpreteEntrada`/`ConfigBot` (no duplicarlo), `SalidaUtc`, nivel, orden (§2.4), contadores, `UltimaRespuestaUtc` solo si es posterior, `CelularValido` y `Truncado` |
| `ValidadorPorVencer.Horas(string)` | Pura: `ErrorBot` o entero 1–12 |
| `IRepositorioSinCoordinar` | `ListarAsync(DateTime desdeUtc, DateTime hastaUtc, bool soloCabecera)`, `PorVencerGuardarAsync(int horas, int? usuarioId, string usuarioNombre)` |
| `RepositorioSinCoordinar : IRepositorioSinCoordinar` | Sobre `CD_WhatsAppBot` |
| `CN_SinCoordinar(IRepositorioSinCoordinar repo = null, Func<DateTime> ahoraUtc = null)` | `ListarAsync(secuencia, puedeCompletar, puedeHistorial)` (fallo → `ERROR_CARGA`), `PorVencerAsync()`, `PorVencerGuardarAsync(string horas, int? id, string nombre)`. Clase aparte para no tocar el constructor de `CN_WhatsAppBot` |

`CN_WhatsAppBot.cs` solo cambia en lo siguiente:
- `AccionPanelBot` añade **al final** `SinCoordinar` y `PorVencerGuardar`;
- `PermisosPanelBot.Puede`: `SinCoordinar` → `p.FACTURA_DELIVERY_ASIGNAR`; `PorVencerGuardar` → `esAdministrador`.

`TokenListas.DerivarClave(string claveBase64, string proposito)` (pura): `Base64(HMACSHA256(claveBytes, UTF8("SLS|hub|" + proposito)))`. Devuelve `null` si la clave base no es válida.

### 5.6 Tiempo real: contrato SignalR

- **Hub:** `[HubName("sinCoordinarHub")] [AutorizarSinCoordinar] public class SinCoordinarHub : Hub`, con `Grupo = "sinCoordinar"`. `OnConnected`/`OnReconnected` lo añaden al grupo. Sin métodos invocables.
- **`AutorizarSinCoordinarAttribute : AuthorizeAttribute`:**
  - `AuthorizeHubConnection` valida el `qs` `t` con `TokenListas.Validar(token, ahora, TokenListas.DerivarClave(SignalR_ListasTokenKey, "sin-coordinar"))` y `TipoUsuario == "Interno"`;
  - `AuthorizeHubMethodInvocation` devuelve siempre `false`;
  - excepción → `false`.
  - Un token de listas **no** abre este hub y uno de este hub no abre listas, porque las claves son distintas.
- **Métodos de cliente:** `ordenLista`, `pasoRuta`, `cambioMarca`, `estadoRuta` y `config`. Carga `AvisoListas`: `{ tipo, secuencia, codigoId?, ruta?, rutaAnterior?, fecha, emitidoEl }`, **sin datos personales**.
- **Emisión:** `NotificadorListasSignalR.EmitirAlHub(metodo, aviso)` invoca `Clients.Group(ListasRutaHub.Grupo)` en `ListasRutaHub` **y** `Clients.Group(SinCoordinarHub.Grupo)` en `SinCoordinarHub`. Cada invocación tiene su propio `try/catch`/`ContinueWith` WARN: un fallo en un hub no impide el otro. Se mantiene la secuencia única (`UltimaSecuencia`), que `Sin_Coordinar_Listar` también devuelve.
- **Sin claves nuevas** en `_secrets`/`Web.config`: se reutilizan `SignalR_ListasTokenKey`, `SignalR_ListasTokenMin` y `SignalR_ConnectionTimeoutSeg`.

## 6. Seguridad

- **Autenticación:** `[ValidarSesion]` en el controlador; el hub usa un token HMAC de 15 min (ADR 005 §13.12) con clave derivada por propósito.
- **Autorización:**
  - página, lista y token: interno + `FACTURA_DELIVERY_ASIGNAR`;
  - "Completar datos": `FACTURA_DELIVERY_MODIFICAR` (sin cambios);
  - Historial: `FACTURA_DELIVERY_CONSULTAR` (`Traza`, sin cambios; si falta, la UI oculta "Historial" con `Permisos.Historial`);
  - umbral: administrador.
  - Cliente (empresa) y Mensajero: `EsInterno()` = false, así que 403 y el menú no se pinta.
- **Validación de entradas:**
  - `horas` en C# y en el SP (CHECK + THROW);
  - nota y datos con los validadores y SP existentes;
  - `codigoId > 0`.
  - Todos los POST con `[ValidarAntiForgeryAjax]`.
- **Datos personales:** nunca por el hub, solo por HTTP con sesión y permiso. `SinCache()` en la lista y en el token. El token no se registra en logs.
- **XSS:** la UI escapa todo texto del servidor (cliente, empresa, dirección y nota) con `WAChips.esc`/`esc` antes de insertarlo; DataTables con `render` que escapa.
- **Contactar:** enlaces `tel:` y `wa.me` construidos **solo** con `CelularE164` (11 dígitos validados en el servidor); `rel="noopener"`. No llama a Meta ni envía nada desde el número del bot.
- **Secretos:** ninguno nuevo; ninguno en código ni en este documento.
- **Gobernanza Nivel 3:** aplicar la 040 en producción y fusionar en `production` requieren la autorización del dueño (no hay coste en dinero; es una mutación de esquema).

## 7. Plan de implementación (BACKEND y FRONTEND en paralelo, sin archivos compartidos)

**Contrato de integración fijado aquí (no se negocia durante la implementación):**
- nombres de las acciones (§5.3) y la forma JSON (§5.4);
- nombre del hub `sinCoordinarHub` y nombre de la vista `Views/WhatsAppBot/Sin_Coordinar.cshtml`;
- `ViewBag.PuedeModificar` / `ViewBag.PuedeHistorial` / `ViewBag.EsAdministrador`;
- rutas de los archivos JS del frontend (las incluye `backend-dev` en el `.csproj`).

### 7.1 BACKEND (`backend-dev`), incluido el CI

| # | Tarea | Archivos |
|---|---|---|
| B-1 | Migración 040 up/down (§5.1, §5.2) y casos SQL: listar con los 4 motivos, gestionadas de hoy y ayer, umbral 0/13/3 con historial, `YA_GESTIONADA` con detalle, celular en `SIN_COORDINACION`/`SIN_WHATSAPP`, down repetible | `mssql_database/Migrations/040_sin_coordinar_vista.up.sql`, `.down.sql`, `mssql_database/tests/040_sin_coordinar_vista_casos.sql` |
| B-2 | DTO de los 3 conjuntos | `CapaEntidad/WhatsAppBot_DTOs.cs` |
| B-3 | Llamadas Dapper (`QueryMultiple`) y CD; `TraductorErroresBot`: 51208 con detalle `nombre\|fecha` → `ErrorBot { Codigo="YA_GESTIONADA", Usuario, Fecha, Mensaje }` (mismo patrón que `CONCURRENCIA`); `VALIDACION:porVencerH` → campo `horas` | `CapaDatos/LlamadasBot.cs`, `CapaDatos/CD_WhatsAppBot.cs`, `CapaDatos/TraductorErroresBot.cs` |
| B-4 | `SinCoordinar.cs` (§5.5) + `.csproj` | `CapaNegocio/WhatsAppBot/SinCoordinar.cs`, `CapaNegocio/CapaNegocio.csproj` |
| B-5 | Enum y permisos; `TokenListas.DerivarClave` | `CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs`, `CapaNegocio/WhatsAppBot/TokenListas.cs` |
| B-6 | Avisos A1 y A2 | `CapaNegocio/WhatsAppBot/ProcesadorOrden.cs`, `CapaNegocio/WhatsAppBot/MaquinaBot.cs` |
| B-7 | Hub, atributo y doble emisión | `CapaPresentacionAdmin/Hubs/SinCoordinarHub.cs`, `Hubs/AutorizarSinCoordinarAttribute.cs`, `Infraestructura/NotificadorListasSignalR.cs` |
| B-8 | Acciones de §5.3 (bloque al final del controlador); A3 en los dos controladores; mensaje de `YA_GESTIONADA` en hora RD | `CapaPresentacionAdmin/Controllers/WhatsAppBotController.cs`, `Controllers/Factura_DeliveryController.cs` |
| B-9 | `.csproj` web: `Compile` de los 2 hubs; `Content` de `Views\WhatsAppBot\Sin_Coordinar.cshtml`, `Js\WhatsAppBot\WA_Sin_Coordinar.js`, `Js\WhatsAppBot\WA_Sin_Coordinar_Vista.js` y `Js\WhatsAppBot\WA_Config_Por_Vencer.js` | `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` |
| B-10 | Pruebas C# (§7.4) y registro; compilación en CI; `Test_Notas` de 2.12.6 sobre el texto fijado en F-8 | `Tests/WhatsAppBot/BotSinCoordinarTests.cs`, `Tests/WhatsAppUnitTests.cs` (`EjecutarPruebasBotSinCoordinar();` + test de notas), `.github/workflows/backend-iis-deploy.yml` |

Orden: B-1 → B-2 → B-3 → B-4/B-5 → B-6/B-7 → B-8 → B-9 → B-10. Compilación: la de `AGENTS.md` (MSBuild `SLS_MVC.sln`).

### 7.2 FRONTEND (`frontend-dev`)

| # | Tarea | Archivos |
|---|---|---|
| F-1 | Lógica pura UMD `WASinCoordinar`, que debe incluir: `nivel`, `contadores`, `textoTiempo` (S-9: "N min" / "N h M min" / "N d N h"), `textoMotivo` (UX §3 con `C.plazoTexto`; código desconocido → "Otro motivo"), `opcionesMotivo`, `aplicarFiltros` (conserva el orden), `hayFiltros`, `enlacesContacto(e164)` → `{ tel:"tel:+"+e, wa:"https://wa.me/"+e }`, `cabParaCompletar(fila)` (§9.3), `textoSalida`, `cambioDeDia` y `relojServidor` | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Sin_Coordinar.js` |
| F-2 | Vista y DOM: cabecera con `WAListas.htmlConexion`, contadores, pestañas, filtros, DataTables (`ordering:false`, `pageLength:50`), menú de acciones, modales Gestionar/Completar/Contactar (UX §4), estados (UX §6), móvil (UX §7) y accesibilidad (UX §8). Hub con `$.hubConnection(..., qs:{t})` y `createHubProxy("sinCoordinarHub")` + `WAListas.crearTiempoReal`; recarga con anti-rebote de 2 s; tick de 60 s sin red. Historial con `WAPanel.abrirTraza(id, { opener })`. Si `PuedeHistorial` es false, el elemento no se dibuja | `Views/WhatsAppBot/Sin_Coordinar.cshtml` (mismo patrón `esAjax`/Layout que `Configuracion_Bot.cshtml`; `@Html.AntiForgeryToken()`; scripts `WA_Chips`, `WA_Traza`, `WA_Listas`, `WA_Panel`, `jquery.signalR-2.4.3.min.js` como en `Home_Administrador`, `WA_Sin_Coordinar`, `WA_Sin_Coordinar_Vista`), `Js/WhatsAppBot/WA_Sin_Coordinar_Vista.js` |
| F-3 | URLs: `sinCoordinarPagina`, `sinCoordinarListar`, `sinCoordinarToken`, `configPorVencer` y `configPorVencerGuardar` en `API_URLS.whatsapp_bot` | `Views/Shared/_ConfiguracionRutas.cshtml` |
| F-4 | Menú: en "Panel Principal", tras "Inicio E.", `if (permisos.FACTURA_DELIVERY_ASIGNAR)` (dentro del bloque `Interno`): enlace `ajax-link` a `Url.Action("Sin_Coordinar","WhatsAppBot")`, icono `fa-circle-pause text-danger`, texto "Sin coordinar" | `Views/Shared/_Menu.cshtml` |
| F-5 | Estilos `wa-sc-*` (UX §2–§8; `#waScPagina :focus-visible` en la regla existente; `tabular-nums`) | `CSS/WhatsAppBot/WhatsAppBot.css` |
| F-6 | Conflictos de Gestionar: con `YA_GESTIONADA` se usa `message` tal cual (ya viene con usuario y hora); con `NO_SIN_COORDINACION` / `NO_EXISTE`, "Esta orden ya no está sin coordinar". En los tres casos la fila sale y se recarga la lista | `WA_Sin_Coordinar_Vista.js` |
| F-7 | (Should; si retrasa, se omite y se registra en el QA) Tarjeta del umbral en Opciones: `<div id="waCfgPorVencer">` después de `#waCfgPagina` + script; `GET configPorVencer`, `POST configPorVencerGuardar`; validación 1–12 en el cliente; `invalid-feedback` y ayuda de UX §9; recarga la página tras guardar (§2.6) | `Views/WhatsAppBot/Configuracion_Bot.cshtml`, `Js/WhatsAppBot/WA_Config_Por_Vencer.js` |
| F-8 | Novedades 2.12.6, al inicio de `NOTAS`. Texto fijado (lo verifica B-10): `{ para: ["Interno"], texto: "Nueva pantalla con las órdenes sin coordinar, ordenadas por urgencia y en vivo. Dónde: Menú › Sin coordinar." }` en `nuevo`. Además, `NOVEDADES.Interno = '2026-12-v2126'`. Aplicar el skill `release-notes` y `validar-nota.mjs --proyecto` hasta 0 infracciones | `Js/Notas_Version.js`, `Js/Tutor.js` |
| F-9 | Pruebas node (§7.4) | `Tests/WhatsAppBot/wa-sin-coordinar.test.js`, `Tests/WhatsAppBot/wa-config-por-vencer.test.js`, `Tests/Notas/notas-version.test.js` |

Ningún archivo de §7.1 aparece en §7.2 ni al revés. `README.md` es de `qa-engineer`.

### 7.3 QA (`qa-engineer`)

- Ejecutar las pruebas C# y node, los casos SQL de la 040 y la prueba E2E en development con 2 puestos (HU-12 ≤ 10 s) y con un usuario sin `ASIGNAR` (HU-02).
- Medir la carga con 200 pendientes (≤ 3 s).
- Actualizar `README.md`: versión 2.12.6, registro de cambios y número de pruebas.
- Registrar si F-7 se entregó.

### 7.4 Pruebas unitarias esperadas

**C# (`Tests/WhatsAppBot/BotSinCoordinarTests.cs`, patrón `static void Test_...` + `Assert`):**

| ID | Caso |
|---|---|
| SC01 | `Nivel`: 10:00 RD, umbral 2, salidas 09:30/11:30/13:30/null → VENCIDA/POR_VENCER/A_TIEMPO/SIN_RUTA; límite exacto `ahora == salida` → VENCIDA; `salida − ahora == 2 h` → A_TIEMPO; umbral 3 y 2 h 59 min → POR_VENCER (HU-06) |
| SC02 | Ruta de referencia: asignada > elegida > ofrecida > sin ruta; `RutaOrigen` correcto; ruta con fecha y sin número (o al revés) → se ignora |
| SC03 | Salida UTC = fecha + `RUTAS_SALIDA` vigente + 4 h; con `RUTAS_SALIDA` cambiada se usa la nueva |
| SC04 | Orden HU-03 (B, A, C, D) y "vencidas primero" |
| SC05 | Contadores 12 = 3 vencidas, 4 por vencer, 3 a tiempo y 2 sin ruta (HU-05) |
| SC06 | `UltimaRespuestaUtc` solo si es posterior a `SinCoordUtc`; `CelularValido` según `CelularE164`; `Truncado` con `Max + 1` filas |
| SC07 | `ValidadorPorVencer`: "0", "13", "2.5", "abc", "" → error con el texto de HU-06; "1" y "12" → válidos |
| SC08 | `PermisosPanelBot`: `SinCoordinar` solo interno + `ASIGNAR` (no basta `CONSULTAR`; Cliente/Delivery → false); `PorVencerGuardar` solo administrador |
| SC09 | Controlador: sin permiso, `Sin_Coordinar` → `VistaSinPermisoResult` (403) y `Sin_Coordinar_Listar`/`Sin_Coordinar_Token` → 403 sin datos; con permiso → `success` y la forma de §5.4 (las claves `Pendientes`, `GestionadasHoy`, `Contadores`, `AhoraUtc`, `PorVencerH`, `Secuencia`) |
| SC10 | `Factura_Completar_Datos` y `Config_Por_Vencer_Guardar` publican (`cambioMarca` / `config`) solo con éxito (notificador falso); `Orden_Marcar_Gestionada` sigue publicando |
| SC11 | `TraductorErroresBot`: 51208 `YA_GESTIONADA:Ana\|2026-12-13T14:05:00` → `Usuario = "Ana"`, `Fecha` correcta, mensaje con "a las 10:05 AM"; 51208 sin detalle → mensaje genérico (compatible con la 019) |
| SC12 | `TokenListas.DerivarClave` determinista, ≥ 32 bytes y distinta por propósito; `AutorizarSinCoordinarAttribute` acepta su token y rechaza uno de listas, uno caducado y uno de tipo no interno; `AuthorizeHubMethodInvocation` → false |
| SC13 | `NotificadorListasSignalR` (emisor inyectado): cada aviso llega a los 2 grupos; un fallo en uno no impide el otro |
| SC14 | A1: `ReaccionarAsync` con una orden `SIN_COORDINACION` cancelada → aviso `CambioMarca`. A2: texto del cliente con solo órdenes `SIN_COORDINACION` → transición sin cambio de orden con `AvisoCambioMarca` y E13 conservado |
| SC15 | Migración 040 (estructura offline): compuerta, `GO` por lote, up repetible (`IF COL_LENGTH`/`IF NOT EXISTS`), down restaura el texto de la 019 de los 2 SP, nombres de constraint e índice, sin `CREATE INDEX ... WHERE` |
| SC16 | Novedades: `Notas_Version.js` tiene una entrada vigente con el punto de F-8 `para:["Interno"]`; la clave `Interno` de `Tutor.js` cambió (sin fijar el número de versión, regla de AGENTS.md) |

**Node (`Tests/WhatsAppBot/wa-sin-coordinar.test.js`):**
- `nivel`: mismos casos que SC01.
- `textoTiempo`: 0 → "0 min", 59 min, "2 h 30 min" (09:15 → 11:45), "1 d 3 h".
- `textoMotivo`: los 6 textos de UX §3, el plazo configurable y ningún código interno visible.
- `aplicarFiltros`: ruta, empresa, motivo, fechas sin "Sin ruta", combinados, orden conservado y limpieza.
- `contadores` globales con filtros.
- `enlacesContacto`: `tel:+18095551234` y `https://wa.me/18095551234`; null → deshabilitado.
- `cabParaCompletar` (§9.3).
- `cambioDeDia` y recarga a medianoche.
- Escapado de HTML en cliente y nota.

**Node (`wa-config-por-vencer.test.js`):** validación 1–12 y el texto de error.

**Node (`notas-version.test.js`):** la nota vigente cumple el formato.

## 8. Riesgos y consecuencias

| Tipo | Detalle |
|---|---|
| + | Las órdenes sin coordinar dejan de estar ocultas en filtros. Nada nuevo en el modelo de la orden; acciones y reglas reutilizadas |
| + | Hub separado y token derivado: HU-02 se cumple también en tiempo real, sin claves nuevas |
| − [Probable] | Casi todas las filas serán "Vencida" o "Sin ruta" (§2.2): el semáforo discrimina poco con los datos reales. Revisar con el dueño P-01 tras una semana de uso. El cambio sería de regla, no de esquema |
| − [Seguro] | Conflicto de numeración con el ADR 015 (040/041): debe renumerarse a 041/042 |
| − [Probable] | Al volver a development, conflictos de texto en `ProcesadorOrden.cs`, `MaquinaBot.cs`, `WhatsAppBotController.cs`, `NotificadorListasSignalR.cs`, `_Menu.cshtml`, `Notas_Version.js` y `Tutor.js` (#162 los toca). Son líneas añadidas y localizadas. Antes de fusionar, `backend-dev` comprueba que la 039 de development no redefina `sp_SLS_WA_Orden_Marcar_Gestionada` ni `sp_SLS_WA_Factura_Completar_Datos`. Si lo hace, la 040 debe partir de ese cuerpo en development |
| − [Seguro] | Guardar el umbral cambia el `ROWVERSION` de la configuración (§2.6); mitigado con la recarga |
| − [Especulando] | Las ediciones por la API de empresas o por scripts no avisan en tiempo real (§2.7) |
| − [Seguro] | Celular válido = regla `fn_SLS_WA_TelefonoE164` (RD 809/829/849 o NANP con 1), más estricta que "10 dígitos o más" de HU-08. Se elige una sola fuente de verdad con el bot |
| − [Probable] | Un despachador con `ASIGNAR` sin `CONSULTAR` no verá "Historial" (permiso vigente de `Traza`); no se amplía el permiso en un hotfix |
| Operación | La 040 se aplica en producción con la compuerta del dueño. El commit debe ser `fix(whatsapp): ...` para obtener 2.12.6 |

## 9. Respuestas a las preguntas abiertas

### 9.1 P-02 (spec): ruta y fecha por motivo
Resuelta en §2.2: prioridad asignada > elegida > ofrecida > sin ruta, con la tabla por motivo.

### 9.2 P-03 (spec): ¿el bot vuelve a contactar tras completar datos?
[Seguro] **No.**
- `sp_SLS_WA_Factura_Completar_Datos` devuelve `ENVIO = 'ORDEN_CERRADA'` para `SIN_COORDINACION` (019, línea ~1214).
- `PlanificadorOrden` no planifica nada para órdenes `SIN_COORDINACION` (línea ~164).
- La orden sigue en la lista hasta que se gestione, se asigne o se cancele. La UI muestra `WATraza.mensajeCompletar(r)`: "Datos guardados. La orden ya está cerrada para el bot." Se mantiene así (S-7); no se cambia en el hotfix.

### 9.3 UX §11-1: marca "sin WhatsApp" para editar el celular
- El servidor devuelve `SinWhatsapp = true` cuando `SLS_WA_CONVERSACION.SIN_WHATSAPP = 1` o `SUBMOTIVO = 'SIN_WHATSAPP'`, y `DatosFaltantes` calculado en vivo.
- El frontend arma `cab` para `WATraza.camposEditables` con `cabParaCompletar(fila)` = `{ EstadoOrden: fila.SinWhatsapp ? "SIN_WHATSAPP" : "SIN_COORDINACION", DatosFaltantes, Cliente, Direccion, Celular }`, sin tocar `WA_Traza.js`.
- Para que el servidor acepte el cambio, la 040 amplía `@setCel` a `SIN_COORDINACION` + `SUBMOTIVO='SIN_WHATSAPP'` (§5.2). Esto materializa la regla ya escrita en la spec (§2: "o la orden está marcada sin WhatsApp"); no es una regla nueva.
- [Probable] Si `C.SIN_WHATSAPP = 1` con otro submotivo, el SP no lo acepta (solo `SUBMOTIVO`). En ese caso la UI habilitaría el campo y el servidor respondería `YA_TIENE_DATO` con el motivo visible (HU-09, "Dato que ya existe"). Para evitarlo, **`SinWhatsapp` se calcula solo con `SUBMOTIVO = 'SIN_WHATSAPP'`** y no con el bit de la conversación (prevalece sobre la columna de §5.2: `SIN_WHATSAPP` = `CASE WHEN O.SUBMOTIVO = 'SIN_WHATSAPP' THEN 1 ELSE 0 END`).

### 9.4 UX §11-2: prefijo 1 de RD
- [Seguro] `fn_SLS_WA_TelefonoE164` devuelve 11 dígitos sin `+`: `1` + 809/829/849 + 7 dígitos, o NANP con 1.
- Formatos:
  - `tel:+{CelularE164}` (E.164 con `+`);
  - `https://wa.me/{CelularE164}` (wa.me exige el número internacional sin `+`, ceros, guiones ni paréntesis);
  - en pantalla, `WATraza.formatoCelular` (809-555-1234).
- El cliente nunca construye el número a partir de `Celular` sin validar.

## 10. Línea para `Inicio.md` (sección `## ADR`, después de la línea del ADR 015)

`- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 016 - Vista seguimiento ordenes sin coordinar|ADR 016 - Vista seguimiento ordenes sin coordinar]] — issue #165 entrega 1 (hotfix 2.12.6 sobre production): SP de lista con ruta de referencia asignada>elegida>ofrecida, umbral POR_VENCER_H (1–12, defecto 2) auditado, hub sinCoordinarHub con token derivado, 3 avisos nuevos, celular editable en SIN_COORDINACION/SIN_WHATSAPP; migración 040 (el ADR 015 pasa a 041/042) (ACEPTADO en modo continuo 13/12/2026)`

---

## Entrega 2 (HU-20, HU-21)

Fecha: 2026-12-13 · Estado: **ACEPTADO por el dueño 13/12/2026** · Base: `development` (2.16.x), tras fusionar el PR #180 (entrega 1) · Spec §5 (HU-20, HU-21) · UX "Entrega 2" (E2.1–E2.13).

**Diagnóstico:** [Seguro] HU-20 y HU-21 se resuelven sin migración SQL, sin claves nuevas y sin tocar `Layout.js` ni el `main-bundle`. Hace falta:
- 2 acciones nuevas en `WhatsAppBotController` y 1 layout mínimo;
- 1 `OnAuthorization` propio del controlador, que solo cambia la respuesta cuando la petición lo pide de forma explícita;
- `ReturnUrl` con lista blanca en `AccesoController`;
- 1 gancho opcional en `Global.manejarError403`.

Fuera de esta vista, el comportamiento del sistema no cambia.

### E2.0 Paso 0 y hallazgos de código

- **Memoria:** en `Aprendizajes/` no hay patrones invalidados sobre sesión, ventanas emergentes ni redirecciones. No se descarta ninguna alternativa por memoria.
- **Código leído en `SLS-wt-165`:**
  - Vistas: `Sin_Coordinar.cshtml`, `_Layout.cshtml`, `_ConfiguracionRutas.cshtml`, `Acceso/Index.cshtml`.
  - JS: `WA_Sin_Coordinar_Vista.js`, `WA_Listas.js`, `Layout.js`, `Global.js`, `Actualizar.js`.
  - Controladores: `AccesoController.cs`, `BaseController.cs`, `WhatsAppBotController.cs`.
  - Filtros: `Filters/Seguridad.cs`, `ValidarAntiForgeryAjaxAttribute.cs`, `SessionHelper.cs`, `PracticaFilter.cs`.
  - Configuración y arranque: `bundleconfig.json`, `Startup.cs`, `Global.asax.cs`, `Web.config`.
  - Pruebas: `Tests/WhatsAppUnitTests.cs`, `Tests/WhatsAppBot/BotSinCoordinarTests.cs`, `Tests/WhatsAppBot/layout-403.test.js`.

| # | Hallazgo | Certeza | Consecuencia |
|---|---|---|---|
| H1 | El 401 de `[ValidarSesion]` y de `[ValidarAntiForgeryAjax]` **no llega al navegador como 401**: `FormsAuthenticationModule` convierte todo 401 en un 302 a `loginUrl`, salvo con `Response.SuppressFormsAuthenticationRedirect = true`. El propio repositorio lo asume (webhook y su regresión "401 sin 302", `Tests/WhatsAppUnitTests.cs` ~1382–1403) | [Seguro] | Esta vista tiene que suprimir la redirección en sus respuestas |
| H2 | Sin cookie, `BaseController.OnActionExecuting` responde con un 302 a `~/Acceso/Index` **antes** que `[ValidarSesion]`, porque el controlador es el primer filtro | [Seguro] | La petición no llega al JSON `sesionExpirada` |
| H3 | Por H1 y H2, hoy una petición AJAX con la sesión vencida sigue el 302 y recibe el HTML del login con un 200. jQuery da `parsererror`, y ni `$.ajaxSetup` ni `Global.manejarError403` ven el 401. La frase de la UX "hoy salta al login" no se cumple en la práctica | [Probable] | No cambia el diseño, porque esta vista recibirá un 401 real. El arreglo para todo el sistema es la decisión D-E2-A |
| H4 | `Layout.js` va concatenado en `Scripts/bundles/main-bundle.min.js` (`bundleconfig.json`). Ese bundle se regenera a mano con la extensión de VS y se versiona | [Seguro] | No se edita `Layout.js`: cambiarlo obliga a regenerar el bundle de todo el sistema |
| H5 | Los permisos **ya no** viven en la sesión: `BaseController` los guarda 2 min en `MemoryCache` por `id\|tipo`, y nadie lee el `Session["PermisosUsuario"]` del login. La sesión ASP.NET (InProc; sin `<sessionState>`, dura 20 min) solo guarda "Actuar como" | [Seguro] | Base de la respuesta a P-E2-6 (E2.3) |
| H6 | El ticket de Forms dura 24 h (`timeout="1440"` y `AddDays(1)`). `slidingExpiration` tiene su valor por defecto (true): una petición hecha cuando ya pasó más de la mitad del plazo renueva el ticket | [Probable] | La comprobación periódica mantiene viva la sesión mientras la vista está abierta (R2) |
| H7 | El hub `sinCoordinarHub` no usa la cookie: autoriza con el token HMAC de 15 min. Nunca rechaza "por sesión". En cambio, al renovar el token, `Sin_Coordinar_Token` sí responde 401 | [Seguro] | El caso 3 de UX E2.4 se cubre con la renovación del token |
| H8 | `Web.config` no tiene `<machineKey>`, así que la clave es autogenerada | [Especulando] Si el grupo de aplicaciones no la conserva, cada reciclaje o despliegue invalida todos los tickets | Sería la causa más frecuente de "Sesión expirada" en producción (R3) |

Comparación con development (VERSION 2.16.0): Layout.js, Global.js (manejarError403), AccesoController, Acceso/Index.cshtml, Startup.cs, BaseController, Filters/Seguridad.cs, ValidarAntiForgeryAjaxAttribute.cs, Web.config (forms), bundleconfig.json y WA_Listas.js (CONEXION) son iguales en lo que usa este diseño. Development aún no contiene la entrega 1 (llega con el PR #180). Sin migración SQL (si hiciera falta, sería la 043).

### E2.1 Contexto: criterios cubiertos

| Criterio (Spec §5) | Cobertura |
|---|---|
| HU-20 Desacoplar | Acción `Sin_Coordinar_Ventana` + `_LayoutVentana.cshtml` (E2.4.1, E2.4.2). Misma vista y mismo JS, así que conserva las funciones de la entrega 1 |
| HU-20 Recordar tamaño y filtros | `localStorage` por usuario (E2.6) |
| HU-20 Una sola ventana | Nombre fijo `slsSinCoordinar` + `window.open("", nombre)`, que no recarga (D7) |
| HU-20 Permisos | Mismo `AccionPanelBot.SinCoordinar`; `PuedeModificar` y `PuedeHistorial` se calculan en el servidor |
| HU-21 Aviso en ≤ 1 min | Comprobación cada 50 s + cualquier petición de la vista + renovación del token (D5) |
| HU-21 Lista no actualizada; ninguna acción sin sesión | Estado `sesionExpirada` en el cliente y `ajaxPost` bloqueado. El servidor rechaza igualmente con 401 |
| HU-21 Volver a entrar con los filtros | `ReturnUrl` con lista blanca + filtros guardados antes de salir (E2.4.4, E2.6) |

### E2.2 Decisiones

| # | Decisión |
|---|---|
| D1 | **Acción nueva** `GET WhatsAppBot/Sin_Coordinar_Ventana`. Comparte con `Sin_Coordinar` el método privado `PaginaSinCoordinar(bool ventana)`. Usa la misma vista `Sin_Coordinar.cshtml`, que elige `_LayoutVentana` cuando `ViewBag.Ventana == true` y la carga no es AJAX |
| D2 | **Layout mínimo** `Views/Shared/_LayoutVentana.cshtml`. Carga los mismos estilos, el `main-bundle`, `_ConfiguracionRutas`, `Global.js` y `Actualizar.js`. No incluye menú, barra superior, pie, `Tutor.js`, `Notas_Version.js`, `Entrenamiento.js`, `_ActuarComo` ni "Cómo usarme" (E2.4.2) |
| D3 | **La dirección de la ventana se conserva sin tocar `Layout.js`** (H4). `_LayoutVentana` registra, después del bundle, un `$(fn)` que restaura `location.pathname` con `history.replaceState` si `Layout.js` la cambió. jQuery ejecuta los `ready` en orden de registro, así que este corre después [Seguro] |
| D4 | **401 real solo cuando la petición lo pide.** `WhatsAppBotController` sobrescribe `OnAuthorization`; como el controlador es el primer filtro de autorización, corre antes que `[ValidarAntiForgeryAjax]` y que `BaseController.OnActionExecuting`. Si la petición no está autenticada (`User.Identity.IsAuthenticated == false`), aplica la función pura `SesionSinCoordinar.Decidir` (E2.4.5): <br>• AJAX con la cabecera `X-SLS-Sesion: aviso` → **401 JSON con `SuppressFormsAuthenticationRedirect = true`**; <br>• GET normal de las dos páginas → redirección al login con `ReturnUrl`; <br>• cualquier otro caso → `base`, sin cambios |
| D5 | **Comprobación de sesión** con `GET WhatsAppBot/Sin_Coordinar_Sesion` cada **50 s**, con temporizador propio y `timeout` de 8 s. 50 + 8 < 60, así que cumple "1 minuto o menos" con margen. También se comprueba con `visibilitychange` (al volver a estar visible), `online` y `focus`, con un anti-rebote de 5 s. No toca la base de datos, salvo la caché de permisos de `BaseController` |
| D6 | **Cabecera y 401 sin redirección mediante un `$.ajaxPrefilter`.** La vista lo registra una sola vez (`w.__waScPrefiltro`). Solo actúa si `#waScPagina` está en el DOM y la URL es del mismo origen y empieza por `SLS_BASE + "WhatsAppBot/"`. Así cubre también las peticiones de `WA_Panel.js` y `WA_Traza.js` (Historial) sin tocar esos archivos. `/signalr` queda fuera. <br>En esas peticiones, si `s.error` es el heredado de `$.ajaxSetup` (`Layout.js`), lo envuelve: <br>• ante un 401, llama a `SLS_Al401` y no redirige; <br>• con cualquier otro estado, llama al original |
| D7 | **Una sola ventana:** `var v = window.open("", "slsSinCoordinar", features)`. <br>• `v === null` → el navegador la bloqueó (aviso de UX E2.2.3). <br>• `v.location.href === "about:blank"` → ventana nueva: `v.location.replace(urlVentana)`. <br>• En otro caso, ya existía: no se navega (conserva filtros y modales) y se llama a `v.focus()`. Si a los 300 ms `document.hasFocus()` sigue en true, no se pudo traer al frente: aviso informativo de 6 s. <br>**Sin `noopener`**: anularía la referencia necesaria para detectar el bloqueo y dar el foco. Es el mismo origen, así que no hay riesgo de tabnabbing |
| D8 | **Gancho 401 opcional** en `Global.manejarError403`. Si `xhr.status === 401` y `window.SLS_Al401` es una función que devuelve `true`, no redirige y devuelve `true`. Sin gancho, el comportamiento es idéntico al actual. <br>La vista registra `SLS_Al401`, y el gancho se protege solo: si `#waScPagina` ya no está en el DOM, devuelve `false`. Así otro módulo cargado por `ajax-link` conserva la redirección |
| D9 | **`ReturnUrl` con lista blanca exacta.** Solo se aceptan las rutas canónicas `Url.Action("Sin_Coordinar","WhatsAppBot")` y `Url.Action("Sin_Coordinar_Ventana","WhatsAppBot")`, sin consulta ni fragmento, y solo con `TipoUsuario == "Interno"`. Se devuelve **la cadena canónica del servidor**, nunca la del usuario. Cualquier otro valor lleva al inicio de siempre (E2.4.4) |
| D10 | **Estado nuevo del chip** `sesionExpirada` en `WA_Listas.CONEXION` (añadido; no cambia los existentes): `{ texto:"Sin actualizar · sesión expirada", icono:"fa-user-lock", familia:"rojo" }`. "Listas por ruta" no lo usa |
| D11 | **Al expirar:** `est.rt.detener()` (sin reintentos) y `clearInterval(est.tick)`. La comprobación sigue cada 50 s para detectar la recuperación. <br>**Al recuperar** (200 después de expirar, o un `usuarioId` distinto del de la página), primero se guardan los filtros (E2.6) y luego: <br>• en la ventana aparte, `location.reload()`; <br>• en la principal, `location.assign(API_URLS.whatsapp_bot.sinCoordinarPagina)`: carga completa con menú, porque `Layout.js` dejó la barra de direcciones en la raíz |
| D12 | **Ninguna acción sin sesión.** Si `est.sesion === "expirada"`, el `ajaxPost` de la vista rechaza sin enviar (`$.Deferred().reject({ status: 401, sinEnviar: true })`). La UI deshabilita lo indicado en UX E2.5. El servidor responde 401 igualmente (defensa en profundidad) |

### E2.3 Respuesta técnica a P-E2-6: qué cuenta como "sesión expirada"

[Seguro] Cuenta como expirada la **falta de un ticket de Forms válido** (`User.Identity.IsAuthenticated == false`). Ocurre cuando la cookie `.SMARTLOGISTICSOLUTIONS` no está, caducó (24 h), no se puede descifrar o se borró con "Cerrar sesión". Es exactamente lo que, con la cabecera de D6, produce el **401**, y coincide con la decisión UX ("la que haga que las peticiones respondan 401").

No cuentan como expirada:
- **Caducidad de la sesión ASP.NET** (InProc, 20 min). [Seguro] Desde que `BaseController` usa `MemoryCache` (H5), solo guarda "Actuar como". Si caduca, el usuario efectivo vuelve a ser el real. En esta vista no cambia nada: "Actuar como" solo admite Cliente o Delivery, que nunca son internos, así que la vista ya respondía 403.
- **Cambio de usuario en el mismo navegador** (otro inicio de sesión sobrescribe la cookie). La comprobación devuelve 200 con otro `usuarioId` y la vista se recarga (UX E2.5, "otro usuario").
- **Permiso retirado.** Da 403 y pasa al estado "sin permiso" (UX E2.6). Por la caché de permisos (2 min por servidor), se nota en ≤ 2 min + 50 s. HU-21 no fija un tiempo para este caso.
- **Error de red, 5xx o tiempo agotado.** No cambia el estado de la sesión. El chip de tiempo real ya muestra "Sin conexión en vivo".
- **Token antiforgery inválido** (403 con JSON `message`, solo en POST). Se mantiene el mensaje actual "Recargue la página".

### E2.4 Contratos

#### E2.4.1 Página de la ventana aparte

| Método | Ruta | Permiso | Respuesta |
|---|---|---|---|
| GET | `/WhatsAppBot/Sin_Coordinar_Ventana` | `AccionPanelBot.SinCoordinar` (interno + `FACTURA_DELIVERY_ASIGNAR`) | 200 `View("Sin_Coordinar")` con `_LayoutVentana`. Sin permiso: `VistaSinPermisoResult` (403). Sin sesión (GET no AJAX): 302 a `/Acceso/Index?ReturnUrl=%2FWhatsAppBot%2FSin_Coordinar_Ventana` |
| GET | `/WhatsAppBot/Sin_Coordinar` (existente) | Igual | Sin cambios, salvo `ViewBag.Ventana = false` y `ViewBag.UsuarioId`. Sin sesión (GET no AJAX): 302 al login con `ReturnUrl=%2FWhatsAppBot%2FSin_Coordinar` |

`ViewBag` de las dos acciones:
- sin cambios: `PuedeModificar`, `PuedeHistorial` y `EsAdministrador`;
- nuevos: `Ventana` (bool) y `UsuarioId` (`u.Id`, entero > 0, el mismo que usa el token del hub). Ni nombre ni correo.

Cambios en `Sin_Coordinar.cshtml`:
- `Layout = esAjax ? null : (ventana ? "~/Views/Shared/_LayoutVentana.cshtml" : "~/Views/Shared/_Layout.cshtml")`.
- `#waScPagina` añade `data-ventana="1|0"` y `data-usuario="@UsuarioId"`. En la ventana aparte, el margen pasa de `py-3` a `py-2`.
- El botón "Abrir en ventana aparte" (UX E2.1) solo se dibuja con `ventana == false`.
- `<div id="waScSesion"></div>` va antes de `#waScContadores`, con `position: sticky; top: 0` (UX E2.5).

#### E2.4.2 Layout mínimo `_LayoutVentana.cshtml` (contrato de contenido)

| Incluye | No incluye |
|---|---|
| `<!DOCTYPE html>`, `<html lang="es-DO">`, `<title>Sin coordinar · SLS</title>`, `viewport` e icono | `_Menu`, `sb-topnav`, pie, botón "Cómo usarme", `#MD_Procesando` |
| `site-styles.min.css`, `sweet-alert.css` y `SLS_Modulos_Comunes.css`, con los mismos `?v=` | `Entrenamiento.css`/`.js`, `Tutor.js`, `Notas_Version.js`, `_ActuarComo`, `Ruta_Mensajeros.js`, `manifest` |
| Script en línea: `window.SLS_VENTANA_APARTE = true; window.SLS_BASE; window.SLS_RAIZ; window.SLS_VERSION; const LOGIN_URL`. `Global.manejarError403` usa `LOGIN_URL`; `Actualizar.js` usa `SLS_VERSION` y `SLS_RAIZ` | `SLS_ICO_MAP`, `SLS_Ico` y `SLS_Estado`: los JS de la vista no los usan (verificado con grep) |
| `main-bundle.min.js`, `_ConfiguracionRutas`, `Global.js` y `Actualizar.js` (recarga tras publicar; útil en una ventana siempre abierta) | `dataTables.buttons` y `buttons.bootstrap4` (la vista no exporta) |
| `<body class="wa-sc-ventana">`, `<main id="main-content">@RenderBody()</main>`, `@RenderSection("scripts", required: false)` y el `$(fn)` de D3 | — |

#### E2.4.3 Comprobación de sesión

`GET /WhatsAppBot/Sin_Coordinar_Sesion`
- **Cabeceras:** `X-Requested-With: XMLHttpRequest` (jQuery) y `X-SLS-Sesion: aviso` (prefiltro D6).
- **Respuesta:** con `SinCache()`. Sin antiforgery, porque es un GET sin efectos, y sin leer datos de órdenes. `PracticaFilter` deja pasar los GET.

```json
{ "oneOf": [
  { "description": "200 sesión válida y con permiso", "type": "object", "required": ["success", "usuarioId", "ahoraUtc"],
    "properties": { "success": { "const": true }, "usuarioId": { "type": "integer", "minimum": 1 }, "ahoraUtc": { "type": "string", "format": "date-time" } },
    "additionalProperties": false },
  { "description": "401 sesión expirada (solo con X-SLS-Sesion: aviso)", "type": "object", "required": ["sesionExpirada", "mensaje"],
    "properties": { "sesionExpirada": { "const": true }, "mensaje": { "const": "Sesión expirada" } } },
  { "description": "403 sin permiso SinCoordinar: AccesoDenegado(), cuerpo vacío (no JSON)" }
] }
```

**Cómo distingue el cliente cada respuesta.** La función pura `WASinCoordinar.clasificarRespuesta(xhr)` se aplica a **todas** las peticiones de la vista:

| Respuesta | Clasificación | Efecto |
|---|---|---|
| 2xx con JSON | `ok` | Si estaba expirada → recuperar (D11). Si `usuarioId` ≠ `data-usuario` → recargar |
| 401 | `expirada` | Estado de UX E2.5 |
| 200 + `parsererror`, con `data-sls-login="1"` en `responseText` | `expirada` | Defensa por si se cuela algún 302 (H1/H2). Requiere la marca en `Acceso/Index.cshtml` |
| 403 con `responseJSON.message` | `tokenPagina` | Mensaje actual de `Global.manejarError403` ("Recargue la página") |
| 403 sin JSON | `sinPermiso` | UX E2.6: lista vacía y tiempo real detenido. En `Factura_Completar_Datos`: "Ya no tiene permiso para completar datos." |
| 0, 5xx o `timeout` | `red` | El estado de la sesión no cambia |

#### E2.4.4 `ReturnUrl` (anti open-redirect)

- **`GET /Acceso/Index?ReturnUrl=<ruta>`:**
  - Si el usuario ya está autenticado como interno y `RetornoLogin.Resolver` devuelve una ruta → `Redirect(ruta)`.
  - En otro caso se mantiene el `switch` actual. Sin sesión, `ViewBag.ReturnUrl` = la ruta resuelta o `null`.
- **`Acceso/Index.cshtml`:**
  - `<input type="hidden" id="txtReturnUrl" value="@ViewBag.ReturnUrl" />` (Razor lo codifica);
  - el POST añade `ReturnUrl: $("#txtReturnUrl").val()`;
  - `<body data-sls-login="1">` (marca de E2.4.3).
- **`POST /Acceso/Index (Usuario, Clave, ReturnUrl)`:** si el login es válido y `RetornoLogin.Resolver(ReturnUrl, TipoUsuario, permitidas)` devuelve una ruta, `redirectUrl` = esa ruta. Si no, se usa el destino actual por tipo de usuario. La forma `{ success, redirectUrl }` no cambia.
- **`RetornoLogin.Resolver(string returnUrl, string tipoUsuario, IList<string> permitidas)`** → `string` o `null`. Es pura y va en `CapaPresentacionAdmin/Infraestructura/RetornoLogin.cs`. Devuelve `null` si:
  - el valor está vacío o en blanco, o supera 200 caracteres;
  - `tipoUsuario != "Interno"`;
  - contiene `\`, caracteres de control (`\r`, `\n`, `\t`) o `%` (no se decodifica: la comparación es literal);
  - no empieza por `/`, o empieza por `//`;
  - contiene `?` o `#`;
  - no coincide **exactamente** (`OrdinalIgnoreCase`) con ningún elemento de `permitidas`.
- Si coincide, devuelve **el elemento de `permitidas`** (la cadena canónica del servidor).
- El controlador calcula `permitidas` con `Url.Action`, así que respeta un posible directorio virtual.
- La redirección de D4 construye `ReturnUrl` con esa misma cadena canónica (`Url.Action`), nunca con `Request.RawUrl`.

#### E2.4.5 `SesionSinCoordinar.Decidir` (pura, `CapaPresentacionAdmin/Infraestructura/SesionSinCoordinar.cs`)

```
enum DecisionSesion { Seguir, Expirada401, RedirigirLogin }
Decidir(bool autenticado, bool esAjax, string cabeceraSesion, string metodo, string accion):
  autenticado                                         -> Seguir
  esAjax && cabeceraSesion == "aviso" (Ordinal)       -> Expirada401
  !esAjax && metodo == "GET" && accion in {Sin_Coordinar, Sin_Coordinar_Ventana} (OrdinalIgnoreCase) -> RedirigirLogin
  en otro caso                                        -> Seguir   (comportamiento actual intacto)
```

Con `Expirada401`, `OnAuthorization` hace lo siguiente:
- `Response.StatusCode = 401`;
- `Response.SuppressFormsAuthenticationRedirect = true`;
- `Response.TrySkipIisCustomErrors = true`;
- `filterContext.Result = new JsonResult { Data = new { sesionExpirada = true, mensaje = "Sesión expirada" }, JsonRequestBehavior = AllowGet }`.

Con `RedirigirLogin`: `Redirect(UrlAcceso() + "?ReturnUrl=" + Uri.EscapeDataString(canónica))`. Para las pruebas, `UrlAcceso()` y `RutasRetorno()` son `protected virtual` (por defecto, `Url.Action`).

#### E2.4.6 URLs del cliente

`_ConfiguracionRutas.cshtml` añade a `API_URLS.whatsapp_bot`:
- `sinCoordinarVentana: '@Url.Action("Sin_Coordinar_Ventana", "WhatsAppBot")'`
- `sinCoordinarSesion: '@Url.Action("Sin_Coordinar_Sesion", "WhatsAppBot")'`

#### E2.4.7 Base de datos

Sin migraciones ni SP nuevos. Sin claves nuevas en `Web.config` ni en `_secrets`.

### E2.5 Seguridad

- **Autenticación y autorización:** las dos acciones nuevas aplican `Autorizado(AccionPanelBot.SinCoordinar)`, igual que `Sin_Coordinar`. "Completar datos" e "Historial" conservan sus permisos (HU-09). La ventana aparte no amplía ningún permiso: es la misma vista.
- **Open redirect:** lista blanca exacta y cadena canónica del servidor (E2.4.4). No se usa `Request.RawUrl` ni se refleja la entrada.
- **CSRF:** la ventana emite `@Html.AntiForgeryToken()`, porque está en la vista. Los POST siguen con `[ValidarAntiForgeryAjax]`. `Sin_Coordinar_Sesion` es un GET sin efectos.
- **401 sin redirección:** solo con la cabecera de la vista. El cuerpo es fijo y no expone nada.
- **Datos personales:** la comprobación no devuelve datos de órdenes, nombres ni correos. `localStorage` guarda solo:
  - el identificador numérico del usuario (en la clave);
  - los filtros: ids de ruta y empresa, nombre de empresa, motivo y fechas;
  - el tamaño de la ventana.
  Nada de clientes ni celulares.
- **Ventana:** mismo origen y sin `noopener` (D7). No se pasan datos por `window.opener`.
- **Secretos:** ninguno nuevo.
- **Gobernanza Nivel 3:** no hay mutaciones de esquema ni coste. Fusionar en `production` sigue necesitando la autorización del dueño.

### E2.6 Claves de `localStorage`

`{uid}` = `data-usuario` (entero > 0). Si falta o no es válido, **no se guarda ni se lee nada**. Todo acceso va en `try/catch`: en modo privado o con la cuota llena, la vista funciona sin recordar nada.

| Clave | Forma (JSON) | Cuándo se escribe | Cuándo se lee o se borra |
|---|---|---|---|
| `sls_wa_sc_v1_{uid}_ventana_tam` | `{ "w": int, "h": int, "x": int\|null, "y": int\|null }` (`innerWidth`/`innerHeight`, `screenX`/`screenY`) | En la ventana aparte: en `resize` (anti-rebote de 500 ms) y en `pagehide` | La lee la principal al abrir la ventana. `tamanoVentana(guardado, screen)` recorta a `availWidth`/`availHeight` (mínimo 320 × 320; por defecto 1100 × 800). `x` e `y` solo se usan si caen dentro de la pantalla disponible (P-E2-1) |
| `sls_wa_sc_v1_{uid}_filtros_ventana` | `{ "v":1, "ruta":"", "empresa":"", "empresaNombre":null, "motivo":"", "desde":"", "hasta":"", "tab":"pendientes" }` | En la ventana aparte: en cada cambio de filtro o de pestaña, y antes de "Iniciar sesión de nuevo" | Se lee al iniciar la ventana, antes de dibujar. "Limpiar filtros" la borra. Si la forma no es válida, se borra y se ignora |
| `sls_wa_sc_v1_{uid}_filtros_principal` | La misma forma + `"expiraMs": epoch` (ahora + 12 h) | Solo en la principal, justo antes de salir al login o de recargar por recuperación (D11) | Al iniciar la principal se aplica **una vez** y se borra. Si caducó, se borra sin aplicarla |

Validación al leer (pura, `WASinCoordinar.leerFiltrosGuardados`):
- `ruta` ∈ {"", "1", "2", "3", "4", "SIN_RUTA"};
- `empresa` = "" o solo dígitos;
- `motivo`: como máximo 60 caracteres de `[A-Z_/]`;
- `desde`/`hasta` = "" o una fecha `dd/mm/aaaa` válida;
- `tab` ∈ {"pendientes", "gestionadas"}.

Un campo inválido se deja vacío.

El nombre de la ventana (no es una clave de `localStorage`) es `slsSinCoordinar`.

### E2.7 Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| Arreglo **para todo el sistema**: `SuppressFormsAuthenticationRedirect` en `[ValidarSesion]`/`[ValidarAntiForgeryAjax]` y 401 en `BaseController` para AJAX | Cambia el comportamiento de todos los módulos: empezarían a saltar al login, cuando hoy reciben HTML. La restricción es no romper el resto. Queda como decisión del dueño (D-E2-A) |
| Editar `Layout.js` (que no borre la dirección en la ventana y respete el gancho 401) | Obliga a regenerar a mano `main-bundle.min.js` (H4), que usan todas las pantallas. D3 y D6 logran lo mismo sin tocarlo |
| Un bundle aparte, sin `Layout.js`, para la ventana | Duplica 12 librerías y añade un segundo artefacto que se regenera a mano. Riesgo de versiones distintas entre bundles |
| `?ventana=1` en `Sin_Coordinar` en lugar de una acción nueva | Complica la lista blanca exacta de `ReturnUrl` (habría que analizar la consulta) y mezcla dos modos en la misma dirección |
| `window.open(url, nombre)` directo | Si la ventana existe, la **navega** (la recarga) y pierde filtros, página y la nota de un modal. Incumple UX E2.2.2 |
| Comprobar la sesión desde el hub (latido SignalR) | El hub no usa la cookie (H7) y no admite métodos invocables (`AuthorizeHubMethodInvocation` = false, ADR 016 §5.6) |
| Pedir `Sin_Coordinar_Listar` cada 60 s | Mueve datos personales sin necesidad. El dueño rechazó el refresco periódico (ADR 005 §13.4) |
| Leer la caducidad de la cookie en el cliente | La cookie es `HttpOnly`, y además no detectaría el cierre de sesión en otra pestaña |
| `Url.IsLocalUrl` como única validación de `ReturnUrl` | Acepta cualquier ruta local, lo que amplía la superficie (por ejemplo, `Cerrar_Sesion` u otras acciones GET con efectos). La lista blanca exacta es lo mínimo necesario |
| Guardar tamaño y filtros en el servidor | La spec pide "en el mismo navegador". Añadiría tabla, SP y migración |
| Sustituir `Global.manejarError403` desde la vista (monkey-patch) | Frágil cuando la vista se recarga. El gancho explícito de D8 ocupa una línea, se puede probar y sin gancho no cambia nada |

### E2.8 Plan de implementación

**Contrato fijado (no se negocia durante la implementación):**
- nombres de las acciones: `Sin_Coordinar_Ventana` y `Sin_Coordinar_Sesion`;
- cabecera `X-SLS-Sesion: aviso` y forma JSON de E2.4.3;
- `ViewBag.Ventana` / `ViewBag.UsuarioId` y `data-ventana` / `data-usuario`;
- gancho `window.SLS_Al401(xhr) → bool`;
- claves de `localStorage` de E2.6;
- `ReturnUrl` (mismo nombre de parámetro que usa Forms) y la marca `data-sls-login="1"`.

#### E2.8.1 BACKEND (`backend-dev`)

| # | Tarea | Archivos |
|---|---|---|
| B2-1 | `RetornoLogin.Resolver` (pura, E2.4.4) | `CapaPresentacionAdmin/Infraestructura/RetornoLogin.cs` (nuevo) |
| B2-2 | `SesionSinCoordinar.Decidir` + `DecisionSesion` (pura, E2.4.5) | `CapaPresentacionAdmin/Infraestructura/SesionSinCoordinar.cs` (nuevo) |
| B2-3 | En el controlador: <br>• `override OnAuthorization` (D4) con `Decidir`; <br>• método privado `PaginaSinCoordinar(bool ventana)`, al que llama `Sin_Coordinar` con `false`; <br>• acción `Sin_Coordinar_Ventana` → `PaginaSinCoordinar(true)`; <br>• acción `Sin_Coordinar_Sesion` (E2.4.3, `SinCache()`, `ahoraUtc = DateTime.UtcNow`). <br>Para las pruebas, `protected virtual bool Autenticado()` (por defecto, `User?.Identity?.IsAuthenticated == true`), `UrlAcceso()` y `RutasRetorno()` | `CapaPresentacionAdmin/Controllers/WhatsAppBotController.cs` |
| B2-4 | `Index()` → `Index(string ReturnUrl)` y `Index(string Usuario, string Clave, string ReturnUrl)`. Además, `internal static string DestinoTrasLogin(string tipo, string returnUrl, IList<string> permitidas, string porDefecto)`, pura, para probar las dos ramas | `CapaPresentacionAdmin/Controllers/AccesoController.cs` |
| B2-5 | `Compile` de los 2 `.cs` nuevos y `Content` de `Views\Shared\_LayoutVentana.cshtml` | `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` |
| B2-6 | Pruebas C# SC17–SC22 (E2.9) | `Tests/WhatsAppBot/BotSinCoordinarTests.cs` (sin archivos nuevos, así que el workflow no cambia) |

Orden: B2-1 → B2-2 → B2-3 → B2-4 → B2-5 → B2-6.

#### E2.8.2 FRONTEND (`frontend-dev`)

| # | Tarea | Archivos |
|---|---|---|
| F2-1 | Layout mínimo (E2.4.2), el `$(fn)` de D3 y el estilo `wa-sc-ventana` | `Views/Shared/_LayoutVentana.cshtml` (nuevo) |
| F2-2 | <br>• elección del layout; <br>• `data-ventana` y `data-usuario`; <br>• `#waScSesion` antes de los contadores; <br>• botón "Abrir en ventana aparte" (UX E2.1): solo fuera de la ventana aparte, con `d-none d-md-inline-flex` y solo el icono de 768 a 991 px | `Views/WhatsAppBot/Sin_Coordinar.cshtml` |
| F2-3 | Funciones puras nuevas en `WASinCoordinar`: <br>• `clasificarRespuesta(xhr)`; <br>• `claveAlmacen(uid, tipo)`; <br>• `serializarFiltros` / `leerFiltrosGuardados(json, ahoraMs)`; <br>• `tamanoVentana(guardado, pantalla)`; <br>• `featuresVentana(t)`; <br>• `tituloVentana(contadores, estado)` (tabla de UX E2.2); <br>• `textoHoraDatos(ms)` ("…Muestra los datos de las 10:42 a. m."); <br>• `decidirComprobacion(estadoSesion, usuarioPagina, clasificacion, usuarioRespuesta)` → `sigue \| expirar \| sinPermiso \| recuperar \| recargar \| ignorar`; <br>• `esUrlDeLaVista(url, base, origen)` | `Js/WhatsAppBot/WA_Sin_Coordinar.js` |
| F2-4 | En la vista: <br>• prefiltro de D6 y gancho `SLS_Al401`, que se protege solo (D8); <br>• comprobación de D5 (cada 50 s y con `visibilitychange`, `online` y `focus`); <br>• estados `expirada`, `sinPermiso` y `recuperando` según UX E2.5/E2.6: aviso fijo arriba, chip, "a las …" en los contadores, `wa-sc-desactualizada`, controles deshabilitados, modales con alerta y "Iniciar sesión de nuevo", foco según UX E2.7; <br>• bloqueo de `ajaxPost` (D12); <br>• guardar y restaurar filtros, pestaña y tamaño (E2.6); <br>• `abrirVentana()` (D7) con los avisos de bloqueo y de "ya abierta"; <br>• título de la ventana; <br>• "Iniciar sesión de nuevo" → `LOGIN_URL + "?ReturnUrl=" + encodeURIComponent(urlPropia)`; <br>• `detener()` borra el temporizador de sesión y deja `SLS_Al401` sin efecto | `Js/WhatsAppBot/WA_Sin_Coordinar_Vista.js` |
| F2-5 | Estado `sesionExpirada` en `CONEXION` (D10) | `Js/WhatsAppBot/WA_Listas.js` |
| F2-6 | Gancho `SLS_Al401` en `manejarError403` (D8), solo para el 401 | `Js/Global.js` |
| F2-7 | `sinCoordinarVentana` y `sinCoordinarSesion` | `Views/Shared/_ConfiguracionRutas.cshtml` |
| F2-8 | Campo oculto `txtReturnUrl`, `ReturnUrl` en el POST y `data-sls-login="1"` en `<body>` | `Views/Acceso/Index.cshtml` |
| F2-9 | Estilos: `.wa-sc-sesion` fijo arriba (sticky), `.wa-sc-desactualizada` (borde izquierdo rojo de 4 px, sin bajar la opacidad) y `.wa-sc-ventana` | `CSS/WhatsAppBot/WhatsAppBot.css` |
| F2-10 | Novedades: un punto "Nuevo" (ventana aparte) y uno "Mejorado" (aviso de sesión), con `para: ["Interno"]` y "Dónde: Menú › Sin coordinar"; nueva clave `NOVEDADES.Interno`. Aplicar el skill `release-notes` y `validar-nota.mjs --proyecto` hasta 0 infracciones | `Js/Notas_Version.js`, `Js/Tutor.js` |
| F2-11 | Pruebas node (E2.9) | `Tests/WhatsAppBot/wa-sin-coordinar.test.js`, `Tests/WhatsAppBot/wa-listas.test.js`, `Tests/WhatsAppBot/global-al401.test.js` (nuevo), `Tests/Notas/notas-version.test.js` |

Ningún archivo aparece en las dos tablas. `README.md` es de `qa-engineer`. El `.csproj` solo lo toca `backend-dev`, que también añade `_LayoutVentana.cshtml`.

#### E2.8.3 QA (`qa-engineer`)

Prueba E2E en development (navegador interno):
1. Abrir la ventana aparte, filtrar, redimensionar, cerrarla y volver a abrirla → mismo tamaño y mismos filtros.
2. Volver a pulsar "Abrir en ventana aparte" con la ventana abierta → no se abre otra y la nota escrita en un modal sigue ahí.
3. Bloqueador de ventanas emergentes activo → se muestra el aviso.
4. "Cerrar sesión" en otra pestaña:
   - el aviso aparece en ≤ 60 s en la ventana principal y en la aparte;
   - "Acciones" queda deshabilitado;
   - "Iniciar sesión de nuevo" vuelve a la misma ventana con los filtros.
5. Iniciar sesión en otra pestaña → la vista se recupera sola en ≤ 60 s.
6. Entrar con otro usuario sin `ASIGNAR` → 403 "Sin acceso".
7. `ReturnUrl=//evil.com`, `ReturnUrl=https://evil.com` y `ReturnUrl=/Acceso/Cerrar_Sesion` → llevan al inicio de siempre.
8. Regresión: otra pantalla (por ejemplo, "Listas por ruta") con la sesión cerrada se comporta igual que antes.

Además, actualizar `README.md` (versión, registro de cambios y número de pruebas).

### E2.9 Plan de pruebas (lo que se puede probar en `Tests/` con el estilo actual)

**C# (`Tests/WhatsAppBot/BotSinCoordinarTests.cs`, con `static void Test_...` + `Assert`, `ControladorSCPrueba` y los `FakeCtx` de `WhatsAppUnitTests.cs`):**

| ID | Caso |
|---|---|
| SC17 | `RetornoLogin.Resolver`: <br>• rutas permitidas exactas, también con otra capitalización → cadena canónica; <br>• `null`, `""`, `"  "` → `null`; <br>• `"//evil.com"`, `"/\\evil.com"`, `"https://evil.com/WhatsAppBot/Sin_Coordinar"`, `"/WhatsAppBot/Sin_Coordinar?x=1"`, `"/WhatsAppBot/Sin_Coordinar#a"`, `"/WhatsAppBot/Sin_Coordinar/../Home"`, `"%2F%2Fevil.com"`, `"/WhatsAppBot/Sin_Coordinar\r\nSet-Cookie:x"`, `"javascript:alert(1)"` y una cadena de 201 caracteres → `null`; <br>• tipo `Cliente` o `Delivery` → `null`; <br>• con `permitidas` en un directorio virtual (`/sls/WhatsAppBot/Sin_Coordinar`) → acepta solo esa ruta |
| SC18 | `SesionSinCoordinar.Decidir`, tabla completa: <br>• autenticado → `Seguir`; <br>• AJAX + `aviso` → `Expirada401`; <br>• AJAX sin cabecera o con otro valor → `Seguir`; <br>• GET no AJAX de `Sin_Coordinar`/`Sin_Coordinar_Ventana` → `RedirigirLogin`; <br>• GET no AJAX de otra acción → `Seguir`; <br>• POST no AJAX → `Seguir` |
| SC19 | `OnAuthorization`, con una subclase de prueba que lo expone, `Autenticado()` = false y `FakeCtx` con cabeceras: <br>• con la cabecera → 401, `SuppressFormsAuthenticationRedirect == true`, `TrySkipIisCustomErrors == true` y JSON con `"sesionExpirada":true`; <br>• sin la cabecera → `Result == null` (sigue el flujo actual); <br>• GET no AJAX de `Sin_Coordinar_Ventana` → `RedirectResult` cuyo `Url` termina en `?ReturnUrl=%2FWhatsAppBot%2FSin_Coordinar_Ventana`; <br>• autenticado → `Result == null` |
| SC20 | `Sin_Coordinar_Ventana`: <br>• sin `ASIGNAR` → `VistaSinPermisoResult` (403); <br>• con permiso → `ViewResult` "Sin_Coordinar", `ViewBag.Ventana == true` y `ViewBag.UsuarioId == Quien.Id`. <br>`Sin_Coordinar` → `ViewBag.Ventana == false` |
| SC21 | `Sin_Coordinar_Sesion`: <br>• sin permiso → `HttpStatusCodeResult` 403; <br>• con permiso → JSON con `success:true`, `usuarioId == Quien.Id` y `ahoraUtc` en ISO con `Z`; <br>• el repositorio falso registra **0** llamadas (no lee la base) |
| SC22 | `AccesoController.DestinoTrasLogin`: <br>• interno + `ReturnUrl` válido → ruta canónica; <br>• interno + `ReturnUrl` inválido → `Home_Administrador`; <br>• Cliente + `ReturnUrl` válido → su inicio. <br>Comprobaciones estáticas de vistas: <br>• `Acceso/Index.cshtml` contiene `txtReturnUrl`, `ReturnUrl:` y `data-sls-login="1"`; <br>• `_LayoutVentana.cshtml` contiene `_ConfiguracionRutas`, `Global.js`, `RenderSection("scripts"` y `SLS_VENTANA_APARTE`, y no contiene `_Menu`, `Tutor.js` ni `Notas_Version.js`; <br>• `Sin_Coordinar.cshtml` contiene `_LayoutVentana`, `data-ventana` y `data-usuario`; <br>• `_ConfiguracionRutas.cshtml` contiene `sinCoordinarVentana` y `sinCoordinarSesion` |

`Test_Razor132_TodasLasVistas_SinErroresDeParseo` (`Tests/Vistas/VistasRazorTests.cs`) ya comprueba que el layout nuevo se puede parsear, sin cambios en la prueba.

**Node:**

- **`wa-sin-coordinar.test.js`:**
  - `clasificarRespuesta`: los 6 casos de E2.4.3.
  - `claveAlmacen`: `(7, "filtros_ventana")` → `"sls_wa_sc_v1_7_filtros_ventana"`; uid `0`, `-1`, `"abc"` o `null` → `null`.
  - `serializarFiltros` / `leerFiltrosGuardados`:
    - ida y vuelta sin pérdidas;
    - JSON roto → `null`;
    - ruta `"9"` → vacía;
    - fecha `"31/02/2026"` → vacía;
    - `expiraMs` vencido → `null`.
  - `tamanoVentana`:
    - sin valor guardado → 1100 × 800, recortado a la pantalla;
    - guardado mayor que la pantalla → recortado;
    - `NaN` o negativo → valor por defecto;
    - `x`/`y` fuera de la pantalla → `null`.
  - `featuresVentana`: contiene `width=` y `height=`, y no contiene `noopener`.
  - `tituloVentana`: las 6 filas de UX E2.2.
  - `textoHoraDatos`: 14:42Z → "10:42 a. m."; 18:05Z → "2:05 p. m."
  - `decidirComprobacion`:
    - sesión válida → `sigue`;
    - 401 → `expirar`;
    - 200 después de expirar → `recuperar`;
    - otro `usuarioId` → `recargar`;
    - 403 → `sinPermiso`;
    - error de red → `ignorar`;
    - 401 con la sesión ya expirada → `ignorar` (el aviso no se repite, UX E2.7).
  - `esUrlDeLaVista`:
    - `"/WhatsAppBot/Traza?codigoId=1"` → true;
    - `"/signalr/negotiate"` → false;
    - `"https://otro.com/WhatsAppBot/x"` → false;
    - `"//otro.com/WhatsAppBot/x"` → false;
    - con `base = "/sls/"` → solo `"/sls/WhatsAppBot/..."`.
- **`wa-listas.test.js`:** `htmlConexion("sesionExpirada")` devuelve el texto "Sin actualizar · sesión expirada", `wa-chip--rojo` y `fa-user-lock`. Los estados anteriores no cambian.
- **`global-al401.test.js`** (nuevo; carga `Global.js` con `vm`, como `layout-403.test.js`):
  - sin gancho, un 401 → `location.href = LOGIN_URL` y devuelve `true` (igual que hoy);
  - gancho que devuelve `true` → `location` no cambia y devuelve `true`;
  - gancho que devuelve `false` o lanza una excepción → redirige;
  - el 403 sigue igual que hoy.
- **`notas-version.test.js`:** la nota vigente cumple el formato (sin fijar el número de versión).

**No se puede probar en `Tests/`** (va a la E2E de QA, E2.8.3):
- `window.open` real y el foco;
- el `localStorage` del navegador (solo se prueban las funciones puras);
- la conversión 401→302 de `FormsAuthenticationModule` (H1).

### E2.10 Riesgos y consecuencias

| Tipo | Detalle |
|---|---|
| + | La vista deja de mostrar datos viejos como si estuvieran "en vivo". El resto del sistema no cambia: el 401 real solo existe con la cabecera de esta vista |
| + | Sin migración, sin claves nuevas y sin tocar el bundle global |
| − R1 [Probable] | H3: en el resto del sistema, con la sesión vencida, las peticiones siguen dando un error genérico en lugar de llevar al login. Ya pasaba antes; se documenta para D-E2-A |
| − R2 [Probable] | Con la renovación deslizante (H6), la comprobación cada 50 s mantiene la sesión abierta mientras la vista esté abierta, así que un puesto desatendido sigue con la sesión iniciada. Hoy ya ocurre con el token del hub, que se pide cada menos de 15 min. Decisión D-E2-B |
| − R3 [Especulando] | H8: si la clave de máquina no se conserva, cada despliegue invalida las sesiones y todas las ventanas mostrarán "Sesión expirada" tras publicar. `Actualizar.js` recargará la ventana, que irá al login con `ReturnUrl` y luego volverá a la ventana. Hay que comprobarlo en development tras un despliegue |
| − R4 [Probable] | Con la ventana minimizada, el navegador limita los temporizadores (hasta uno por minuto), así que el aviso puede tardar algo más de 60 s. Aparece en cuanto se restaura la ventana (`visibilitychange`). Con la ventana visible, se cumple el minuto |
| − R5 [Probable] | Con varios monitores, algunos navegadores ignoran `left`/`top` o no traen la ventana al frente. Se cubre con el aviso de UX E2.2 y con la respuesta a P-E2-1 |
| − R6 [Seguro] | `Actualizar.js` y `Global.CargarConfiguracionEmpresa` también corren en la ventana aparte, con peticiones sin la cabecera. Con la sesión vencida no muestran nada nuevo; el aviso lo da la comprobación de la vista |
| − R7 [Probable] | El modo práctica (cookie) también se aplica en la ventana aparte, aunque ahí no se ve el interruptor. Las acciones responden "MODO PRÁCTICA: no se guardó nada", así que nunca falla en silencio |
| − R8 [Probable] | Conflictos al llevar el cambio a development en `WhatsAppBotController.cs`, `AccesoController.cs`, `Global.js`, `Notas_Version.js` y `Tutor.js`. Son bloques añadidos y localizados |

### E2.11 Decisiones que necesita el dueño (ninguna bloquea; se adopta la opción indicada)

| # | Pregunta | Opción adoptada |
|---|---|---|
| D-E2-A | ¿Arreglamos ya, en **todo el sistema**, que una sesión vencida lleve al login (H1–H3)? Sería `SuppressFormsAuthenticationRedirect` en los dos filtros y un 401 en `BaseController` para AJAX | **No en esta entrega**, por la restricción de cambio mínimo. Se propone como un `/fix` aparte |
| D-E2-B | ¿Se acepta que, mientras la vista esté abierta, la sesión siga iniciada (R2)? | **Sí**: es un monitor de despacho, y hoy ya ocurre con el token del hub. La alternativa (una duración máxima absoluta de la sesión) exige cambiar el ticket de todo el sistema |
| D-E2-C | Versión y tipo de commit de la entrega 2. Es una funcionalidad (`feat` → versión menor). Va por development (indicación del orquestador). | `feat(...)` → menor (2.17.0 si no se publica otra antes); el ADR no fija el número |
| P-E2-1, P-E2-2, P-E2-4, P-E2-5, P-E2-7 (UX) | — | Se respetan las decisiones UX: <br>• posición de la ventana si el navegador lo permite; <br>• fechas recordadas tal cual; <br>• recarga sola en ≤ 60 s; <br>• botón oculto por debajo de 768 px; <br>• sin borrador de la nota |
| P-E2-3 (UX) | — | Aviso sin salto automático al login, solo en esta vista (D4, D6, D8). Es compatible con H1–H3: hoy el salto automático no funciona de forma fiable |
