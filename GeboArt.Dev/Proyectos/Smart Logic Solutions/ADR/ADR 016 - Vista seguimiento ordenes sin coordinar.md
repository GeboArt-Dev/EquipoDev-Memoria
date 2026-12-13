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
