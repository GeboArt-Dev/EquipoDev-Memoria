---
tipo: adr
proyecto: Smart Logic Solutions
feature: delivery-iniciar-viaje-y-whatsapp
estado: aprobado
revision: 2
fecha: 2026-12-10
issue: https://github.com/Kelor-Original-Clothing/SLS/issues/89
rama: feat/89-delivery-viaje-whatsapp
tags: [smart-logic-solutions, adr]
---

# ADR 010 - Delivery: Iniciar viaje y WhatsApp con mensaje predefinido

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Delivery-Iniciar-Viaje-y-WhatsApp|Spec - Delivery-Iniciar-Viaje-y-WhatsApp]] (APROBADA 10/12/2026, D1-D8; **D1 cambiada por el dueño el 10/12/2026**) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Delivery-Iniciar-Viaje-y-WhatsApp|UX - Delivery-Iniciar-Viaje-y-WhatsApp]] (APROBADA 10/12/2026) · Issue GitHub [#89](https://github.com/Kelor-Original-Clothing/SLS/issues/89) · Rama `feat/89-delivery-viaje-whatsapp` (desde `development`, v2.10.3)

> **APROBADO por el dueño el 10/12/2026**, junto con el diseño UX.
>
> **Solución:** 1 migración de solo lectura (026), 3 columnas nuevas en la consulta de facturas del mensajero y un módulo JS puro testeable que arma los enlaces y el texto. No se crean endpoints ni dependencias nuevas.
>
> **Revisión 2 (10/12/2026): el dueño cambió D1.** Su indicación: "Necesito que sea en el menor paso posible. Cuando lo toque que abra la app que esté por defecto en el móvil."
> - Se eliminan la hoja inferior y la elección entre Google Maps y Waze. "Iniciar viaje" pasa a ser **un solo toque**: un `<a>` con el enlace de cada plataforma (§2.3).
> - Quedan sin efecto, por este cambio:
>   - En la UX: la sección §3.1, la hoja `#MJ_Viaje` (§4.5) y lo relativo a la hoja en §8.
>   - En HU-1 de la spec: los escenarios "exactamente 2 opciones" y "si cierra la elección".
>
> **Decisiones del dueño registradas (10/12/2026):**
> - **O-1 aprobada:** si falta el nombre del mensajero, el texto dice "Soy el mensajero de Smart Logistic Solution…".
> - **O-2 aprobada:** no se usan como respaldo las coordenadas de `NOTA`; esas facturas muestran "Sin ubicación".
> - **O-3 superada** por el cambio a un solo toque.
> - **O-4 aprobada:** el CI incluye `Tests/Mensajero`.
> - **Riesgo de duplicados por número de factura descartado:** el dueño confirma que cada factura empieza con un identificador único por cliente. No hay `/fix` aparte.

## 0. Paso 0 (memoria) y verificación del código

- [Seguro] **Memoria:** `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas en lugar de JS de terceros). Se aplica en §3: "Iniciar viaje" y "WhatsApp" son `<a href>` nativos, sin JS en el toque y sin librerías nuevas. Ningún patrón invalidado coincide con este diseño.
- [Seguro] **`sp_Mensajero_Facturas`:**
  - Solo se define en `mssql_database/migrations/001_cambios_core.up.sql:925`.
  - Su único consumidor es `CD_Mensajero.Facturas`, que usan `MensajeroController.Facturas` y `CN_Mensajero.Resumen`.
  - `Resumen` solo usa `.Count`.
- [Seguro] **`SLS_WA_CONVERSACION`** (migración 018):
  - Tiene **PK `CODIGO_ID`**, así que hay una fila por factura.
  - `sp_SLS_WA_Conversacion_Guardar` (019:560-572) valida el rango y **sobrescribe** `UBICACION_LAT/LNG/UTC` con cada pin nuevo. La fila siempre contiene el pin más reciente.
  - El purgado (019:1363) pone a NULL las coordenadas de órdenes cerradas fuera de retención. No afecta a las facturas `ASIGNADA`.
- [Seguro] **Nombre del mensajero:**
  - `DELIVERY.NOMBRE` es el nombre completo (`[Required] [StringLength(150)]`).
  - `MensajeroController.MensajeroDeLaSesion()` ya resuelve qué mensajero se ve: el de la sesión si es un Delivery, o el elegido en `mjVerMensajero` si es un Interno administrativo.
- [Seguro] **Serialización:** se usa el `JsonResult` por defecto (JavaScriptSerializer). Un `decimal` sale como número JSON con su escala (`18.4861230`).
- [Seguro] **Pruebas existentes:**
  - **C#:** ejecutable propio formado por `Tests/WhatsAppUnitTests.cs` y los archivos del `csc` del workflow. Los `Test_*` se registran en `Main` y leen archivos con `LeerArchivoRepo`.
  - **JS:** `node --test` sobre módulos UMD (`module.exports` / `window.X`), sin jsdom.
  - El workflow (`.github/workflows/backend-iis-deploy.yml:233-236`) **solo ejecuta** `Tests/Etiquetas`, `Tests/Notas`, `Tests/Liquidacion` y `Tests/WhatsAppBot`.
- [Seguro] **WhatsApp hoy:** el botón usa `https://wa.me/1` + los últimos 10 dígitos y se muestra con cualquier dígito (`Mensajero.js:91-92`).
- [Seguro] **iOS:** solo permite elegir una **app de navegación predeterminada** en la **Unión Europea** (iOS 18.4+, por la DMA). Fuera de la UE, como en República Dominicana, no existe esa opción y la app de mapas del sistema es Apple Maps.
- [Especulando] Ninguna fuente confirma que los esquemas `maps://` o `maps.apple.com` se redirijan a la app elegida, ni siquiera en la UE.

## 1. Contexto

| HU | Prioridad | Cubierta en |
|---|---|---|
| HU-1 Iniciar viaje: un toque a la app predeterminada (nueva D1), sin coordenadas, fuera de rango, Android, iOS, escritorio y POR REVISAR | Must | §2.2, §2.3, §5.1, §6 |
| HU-2 WhatsApp con mensaje predefinido (D3, D4, D5, D7, D8) | Must | §2.3, §5.3 |
| HU-3 Teléfono ausente o con menos de 10 dígitos (D6) | Should | §2.3 |
| HU-4 Novedades de versión | Must | §7 (tarea F6) |
| HU-5 Historial / Recoger | Won't | Fuera de alcance |

## 2. Decisión

### 2.1 Flujo

```mermaid
sequenceDiagram
    participant M as Mensajero (navegador)
    participant JS as Mensajero.js + Mensajero_Enlaces.js
    participant C as MensajeroController.Facturas
    participant DB as sp_Mensajero_Facturas (026)
    M->>JS: abre /Delivery/Home, pestaña Por entregar
    JS->>JS: plataforma(navigator.userAgent, navigator.maxTouchPoints) una vez
    JS->>C: GET Mensajero/Facturas
    C->>DB: DELIVERY_ID = MensajeroDeLaSesion()
    DB-->>C: filas + UBICACION_LAT/LNG (NULL si falta o fuera de rango) + MENSAJERO_NOMBRE
    C-->>JS: { resultado: true, data: [...] }
    JS->>JS: htmlBotonViaje(f, plataforma) y htmlBotonWhatsApp(f, mensajero) (puros)
    M->>M: un toque en "Iniciar viaje": el <a> abre la app de mapas (Android/iOS) o Google Maps web (escritorio)
    M->>M: toque en "WhatsApp": el <a> abre api.whatsapp.com/send con el texto codificado
```

### 2.2 Decisiones técnicas

| # | Decisión | Justificación |
|---|---|---|
| A1 | **Coordenadas solo de `SLS_WA_CONVERSACION`** (LEFT JOIN por `FD.CODIGO_ID`). No se lee `NOTA` (O-2 aprobada). | [Seguro] Hay 1 fila por factura y se sobrescribe con cada pin, así que siempre es el pin más reciente. |
| A2 | **Rango validado dos veces.** El SP devuelve las 2 coordenadas solo si ambas existen y están en rango; si no, devuelve las 2 en NULL. `coordenadas()` vuelve a comprobarlo en JS. | `DECIMAL(10,7)` admite hasta ±999.9999999. Así el caso "fuera de rango" se prueba en SQL y en node. |
| A3 | **`MENSAJERO_NOMBRE = DELIVERY.NOMBRE`** del `DELIVERY_ID` consultado. | Cubre D4 y D5 con una sola regla y sin consultas extra. |
| A4 | **Módulo JS puro nuevo:** `Js/Mensajero/Mensajero_Enlaces.js`, en formato UMD (`window.MJ_Enlaces` + `module.exports`). | Es el patrón vigente que ya se prueba con node. `Mensajero.js` no se puede cargar en node. |
| A5 | **WhatsApp con `https://api.whatsapp.com/send?phone=…&text=…`** en lugar de `wa.me`. | [Probable] La redirección de `wa.me` ha corrompido emojis según reportes públicos. |
| A6 | **"Iniciar viaje" es un `<a href>` directo** con el enlace de la plataforma calculado al pintar (nueva D1). | Es un solo toque. La navegación ocurre dentro del gesto del usuario, que es lo que Chrome exige para lanzar apps por intent. |
| A7 | **Plataforma detectada con `navigator.userAgent` + `navigator.maxTouchPoints`**, en una función pura. | `userAgentData` no existe en Safari ni en Firefox. El iPad con iPadOS se presenta como "Macintosh". |

### 2.3 Reglas de negocio (funciones puras de `Mensajero_Enlaces.js`)

**Coordenadas: `coordenadas(lat, lng)`**
- Acepta número o cadena numérica.
- Devuelve `null` si falta alguna, si no es un número finito o si queda fuera de `[-90, 90]` / `[-180, 180]` (con los límites incluidos).
- Si es válida, devuelve `{ lat: Number(lat).toFixed(7), lng: Number(lng).toFixed(7) }`.

**Plataforma: `plataforma(ua, maxTouchPoints)`**
1. Si `ua` coincide con `/Android/i` → `"android"`.
2. Si coincide con `/iPhone|iPad|iPod/i`, o con `/Macintosh/i` y `maxTouchPoints > 1` → `"ios"`.
3. En cualquier otro caso, incluido un `ua` vacío → `"escritorio"`, que es el respaldo seguro (abre la web).

**Enlace de viaje: `enlaceViaje(c, plataforma)`** → `{ href, nuevaPestana }`. La coma entre latitud y longitud va literal.

| Plataforma | `href` exacto | `target` | Qué abre |
|---|---|---|---|
| **Android** | `intent:<lat>,<lng>?q=<lat>,<lng>#Intent;scheme=geo;S.browser_fallback_url=<urlWebCodificada>;end` | ninguno | [Probable] Android reconstruye `geo:<lat>,<lng>?q=<lat>,<lng>` con `ACTION_VIEW` y **sin `package`**. Abre la app de mapas predeterminada o, si no hay ninguna fijada, el selector del sistema (Google Maps, Waze u otra). |
| **iOS** (iPhone y iPad) | `https://maps.apple.com/?daddr=<lat>,<lng>&dirflg=d` | `_blank` | [Seguro] Formato de Apple Maps Links. Abre Apple Maps con la ruta en coche. [Seguro] Fuera de la UE es la app de mapas del sistema. |
| **Escritorio** | `https://www.google.com/maps/dir/?api=1&destination=<lat>,<lng>` | `_blank` | [Seguro] Formato de Maps URLs. Abre la ruta en Google Maps web, en una pestaña nueva. |

`<urlWebCodificada>` es el enlace de escritorio pasado por `encodeURIComponent`.

- **Android: intent URL en lugar de `geo:` a secas.** Las dos abren la app predeterminada o el selector. Solo la intent URL tiene respaldo: si no hay ninguna app de mapas, Chrome navega a `S.browser_fallback_url` (comportamiento documentado). Con `geo:` a secas, en ese caso no pasa nada o aparece un error.
  - Se usa la forma opaca `intent:` (sin `//`) para que `Intent.parseUri` reconstruya `geo:lat,lng?…` [Probable].
- **iOS: el enlace https en lugar de `maps://?daddr=`.** Abren la misma app, pero el enlace https cae en la web si se eliminó Apple Maps.
- **Contingencia para Android.** Si la prueba manual M1-M3 muestra que un navegador Android en uso no resuelve la intent URL, `enlaceViaje` pasa a devolver `geo:<lat>,<lng>?q=<lat>,<lng>`. Es un cambio de una línea y J2 ya lo cubre.

**Teléfono: `telefonoWhatsApp(celular)`** (D6 y HU-3)
- Se quitan todos los caracteres que no sean dígitos.
- Con menos de 10 dígitos devuelve `null` y el botón WhatsApp no se pinta.
- Si no, devuelve `"1" + los últimos 10 dígitos`.
- "Llamar" no cambia.

**Texto: `textoWhatsApp({ cliente, mensajero, comercio })`** (D3, D4, D5 y D7)

Normalización de cada nombre:
- `null` y `undefined` pasan a `""`.
- `\r`, `\n` y `\t` se cambian por un espacio.
- Se recortan los espacios de los extremos.
- Tildes, ñ, `&`, `#`, `+` y comillas se conservan.

El texto son 7 líneas unidas con `"\n"`, sin salto final:
1. `"📦🚚 Hola " + cliente + ","`. Sin cliente: `"📦🚚 Hola,"`.
2. `""`
3. `"Soy " + mensajero + " de Smart Logistic Solution, en nombre de " + comercio + "."`
   - Sin comercio: `"Soy " + mensajero + " de Smart Logistic Solution."`.
   - Si el comercio ya termina en punto, no se añade otro.
   - Sin mensajero (O-1 aprobada): se escribe `"el mensajero"`.
4. `""`
5. `"📍 Por favor, confirme si se encuentra en la ubicación que nos compartió para realizar la entrega."`
6. `""`
7. `"📱 Quedo atento a su respuesta. Gracias. 🙏"`

Literal esperado para el escenario D4:

```text
📦🚚 Hola Ana Pérez,

Soy Juan Rodríguez Pérez de Smart Logistic Solution, en nombre de Kelor.

📍 Por favor, confirme si se encuentra en la ubicación que nos compartió para realizar la entrega.

📱 Quedo atento a su respuesta. Gracias. 🙏
```

- **Emojis:** en el código fuente se escriben como escapes `\u{…}`: 📦 U+1F4E6, 🚚 U+1F69A, 📍 U+1F4CD, 📱 U+1F4F1, 🙏 U+1F64F.
- **`urlWhatsApp(celular, datos)`:**
  - Sin teléfono válido devuelve `null`.
  - Si no, devuelve `"https://api.whatsapp.com/send?phone=" + tel + "&text=" + encodeURIComponent(texto)`.
  - Antes de codificar se eliminan los sustitutos UTF-16 huérfanos.

**Constructores HTML puros**
- **`htmlBotonViaje(f, plataforma)`:**
  - Con coordenadas válidas: `<a class="btn btn-outline-primary mj-btn-viaje" href="…">`. Lleva `target="_blank" rel="noopener"` solo si `nuevaPestana`, y `aria-label="Iniciar viaje a la entrega de <CLIENTE> (abre la app de mapas)"`. Icono `fa-diamond-turn-right`.
  - Sin coordenadas: `<button type="button" class="btn mj-btn-sinubic" disabled aria-label="Sin ubicación: el cliente no ha enviado su ubicación">` con el icono `fa-location-dot`.
  - Se pinta en todas las tarjetas, también con devolución "POR REVISAR" (D8).
- **`htmlBotonWhatsApp(f, mensajero)`:**
  - Devuelve `""` sin teléfono válido.
  - Si no, `<a class="btn btn-outline-success" target="_blank" rel="noopener" href="…" aria-label="Escribir por WhatsApp a <CLIENTE> (abre WhatsApp)">` con `fa-brands fa-whatsapp`.
- **`esc()`:** escapa `& < > " '` en todos los textos y atributos, incluido el `href`.

## 3. Decisión de Stack Visual y UI

- **Componentes:** Bootstrap 5.3.8 existente, solo botones `.btn`. Sin Offcanvas, sin SweetAlert y sin librerías nuevas.
- **HV-FE-001:** el toque es un `<a href>` nativo, sin JS.
- **Iconos:** Font Awesome Free 6.5.1, ya cargado: `fa-diamond-turn-right`, `fa-location-dot` y `fa-brands fa-whatsapp`. El de WhatsApp sustituye a `fa-comment`, según la UX aprobada.
- **Gráficos:** no aplica.
- **Layout:** sin cambios en el shell. Fila 1 de ancho completo (`grid-column: 1 / -1`, 48 px) en `.mj-acciones`, según la UX §4.1. "Sin ubicación" según la UX §4.3.
- **Dependencias:** no se autoriza ningún paquete nuevo porque no hace falta.

## 4. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| Hoja inferior para elegir Google Maps o Waze | El dueño la descartó (nueva D1): añade un paso. |
| `geo:` a secas en Android | No tiene respaldo. Queda como contingencia. |
| Intent con `package=com.google.android.apps.maps` | No respeta la app predeterminada. |
| `maps://?daddr=` en iOS | No tiene respaldo web. |
| `comgooglemaps://` o `waze://` en iOS | No es la app predeterminada y no tiene respaldo. |
| Leer las coordenadas de `NOTA` | Frágil. Descartado por O-2. |
| Construir el texto de WhatsApp en C# | Duplica el texto por fila y complica los emojis. |
| `wa.me` | Problemas de emojis en su redirección. |
| Endpoint nuevo por factura | Añade una petición por toque. |

## 5. Contratos

### 5.1 Migración 026 (`mssql_database/migrations/026_mensajero_facturas_ubicacion.up.sql` / `.down.sql`)

- **Número:** 026, la siguiente libre ([Seguro] la última es la 025). Si otra rama la ocupa antes, se renumera antes de aplicarla en un entorno compartido. Nunca se edita una migración ya aplicada.
- **Formato:** ASCII sin BOM, sin `USE`, con `GO` y comentarios sin tildes.
- **Script up:**
  1. Compuerta: `IF OBJECT_ID(N'dbo.sp_Mensajero_Facturas', N'P') IS NULL OR OBJECT_ID(N'dbo.SLS_WA_CONVERSACION', N'U') IS NULL OR OBJECT_ID(N'dbo.DELIVERY', N'U') IS NULL THROW 51200, N'Compuerta 026: …', 1;`.
  2. `CREATE OR ALTER PROCEDURE dbo.sp_Mensajero_Facturas @DELIVERY_ID INT`, con copia literal del cuerpo de 001:925-959 y estas adiciones:
     - `LEFT JOIN dbo.SLS_WA_CONVERSACION C ON C.CODIGO_ID = FD.CODIGO_ID`
     - `LEFT JOIN dbo.DELIVERY D ON D.CODIGO_ID = DA.DELIVERY_ID`
     - 3 columnas al final:
       - `CASE WHEN C.UBICACION_LAT BETWEEN -90 AND 90 AND C.UBICACION_LNG BETWEEN -180 AND 180 THEN C.UBICACION_LAT END AS UBICACION_LAT`
       - el mismo `CASE … THEN C.UBICACION_LNG END AS UBICACION_LNG`
       - `LTRIM(RTRIM(D.NOMBRE)) AS MENSAJERO_NOMBRE`
  3. No se devuelve `UBICACION_UTC`.
- **Script down:** `CREATE OR ALTER` con el cuerpo exacto de 001:925-959.
- **Volcado:** se actualiza `mssql_database/Store Procedure/dbo.sp_Mensajero_Facturas.StoredProcedure.sql`.
- **Compatibilidad:** [Seguro] solo se añaden columnas al final.
- **Script de casos:** `mssql_database/tests/026_mensajero_facturas_ubicacion_casos.sql`. Todo en una transacción con `ROLLBACK`; lanza `THROW 51026` si un caso falla.

| Caso | Datos | Esperado |
|---|---|---|
| C1 | Pin válido | Valores con escala 7 |
| C2 | Sin fila en `SLS_WA_CONVERSACION` | Latitud y longitud NULL |
| C3 | Latitud y longitud NULL | NULL |
| C4 | Latitud `95` | Ambas NULL |
| C5 | Longitud `-181` | Ambas NULL |
| C6 | Límites `90` y `-180` | Se devuelven |
| C7 | — | `MENSAJERO_NOMBRE = DELIVERY.NOMBRE` |
| C8 | — | Mismo número de filas que con la definición de la 001 |
| C9 | Devolución "POR REVISAR" | Sale, con coordenadas |

### 5.2 Entidad C# (`CapaEntidad/Mensajero.cs`, clase `Mensajero_Factura`)

```csharp
public decimal? UBICACION_LAT { get; set; }   // pin más reciente del cliente; null si falta o fuera de rango
public decimal? UBICACION_LNG { get; set; }
public string MENSAJERO_NOMBRE { get; set; }  // nombre completo del mensajero consultado (D4/D5)
```

Sin cambios en `CD_Mensajero`, `CN_Mensajero`, `Mensajero_Resumen` ni `MensajeroController`.

### 5.3 Endpoint existente `GET /Mensajero/Facturas`

Sin cambios de ruta, método ni autorización. Request sin parámetros.

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "Mensajero/Facturas - respuesta",
  "oneOf": [
    {
      "type": "object",
      "required": ["resultado", "data"],
      "properties": {
        "resultado": { "const": true },
        "data": {
          "type": "array",
          "items": {
            "type": "object",
            "required": ["NFACTURA", "CLIENTE", "CELULAR", "EMPRESA", "UBICACION_LAT", "UBICACION_LNG", "MENSAJERO_NOMBRE"],
            "properties": {
              "NFACTURA": { "type": "string" },
              "CLIENTE": { "type": ["string", "null"] },
              "CELULAR": { "type": ["string", "null"] },
              "DIRECCION": { "type": ["string", "null"] },
              "EMPRESA": { "type": ["string", "null"] },
              "DEVOLUCION_ESTADO": { "enum": ["POR REVISAR", "RECHAZADA", null] },
              "UBICACION_LAT": { "type": ["number", "null"], "minimum": -90, "maximum": 90 },
              "UBICACION_LNG": { "type": ["number", "null"], "minimum": -180, "maximum": 180 },
              "MENSAJERO_NOMBRE": { "type": ["string", "null"], "maxLength": 150 }
            },
            "additionalProperties": true
          }
        }
      }
    },
    {
      "type": "object",
      "required": ["resultado", "mensaje"],
      "properties": {
        "resultado": { "const": false },
        "mensaje": { "const": "Esta opción es solo para mensajeros." }
      }
    }
  ]
}
```

| Caso | HTTP | Cuerpo |
|---|---|---|
| Sin sesión | 302 a login o 401 en AJAX (`[ValidarSesion]`) | — |
| Ni Delivery ni Interno administrativo | 200 | `{ "resultado": false, "mensaje": "Esta opción es solo para mensajeros." }` |
| Error de SQL | 500 | Mensajero.js muestra "No hay conexión…" |

### 5.4 Contrato del módulo `MJ_Enlaces`

| Función | Entrada | Salida |
|---|---|---|
| `coordenadas(lat, lng)` | number \| string \| null | `{ lat, lng }` (strings) \| `null` |
| `plataforma(ua, maxTouchPoints)` | string, number | `"android"` \| `"ios"` \| `"escritorio"` |
| `enlaceViaje(c, plataforma)` | coordenadas, plataforma | `{ href, nuevaPestana }` \| `null` |
| `telefonoWhatsApp(celular)` | string \| null | `"1"` + 10 dígitos \| `null` |
| `textoWhatsApp({ cliente, mensajero, comercio })` | strings \| null | string |
| `urlWhatsApp(celular, datos)` | — | string \| `null` |
| `htmlBotonViaje(f, plataforma)` / `htmlBotonWhatsApp(f, mensajero)` | fila de `data` | string HTML |
| `esc(t)` | any | string escapado |

## 6. Qué pasa si no hay app instalada

| Plataforma | Sin app de mapas | Nivel |
|---|---|---|
| Android con Chrome | Chrome abre `S.browser_fallback_url`: Google Maps web con la ruta, en la misma pestaña. Con Atrás se vuelve a la lista, que se recarga. | [Seguro] el mecanismo; [Probable] con `scheme=geo` (se comprueba en M2) |
| Android con varias apps y ninguna predeterminada | Sale el selector del sistema. Tras elegir "Siempre", basta un toque. | [Probable] |
| Android con Samsung Internet o Firefox | Samsung Internet soporta intent URLs. Firefox puede ignorar el fallback; si M3 falla, se aplica la contingencia `geo:`. | [Probable] / [Especulando] |
| iOS | Si se eliminó Apple Maps, abre la web de Apple Maps en una pestaña nueva. | [Probable] |
| Escritorio | Siempre se abre la web. | [Seguro] |

## 7. Plan de implementación

**`backend-dev`**

| # | Tarea | Archivos |
|---|---|---|
| B1 | Migración 026, up y down (`git pull --tags` antes) | `mssql_database/migrations/026_mensajero_facturas_ubicacion.up.sql`, `.down.sql` |
| B2 | Volcado del procedimiento | `mssql_database/Store Procedure/dbo.sp_Mensajero_Facturas.StoredProcedure.sql` |
| B3 | Casos C1-C9 y ciclo `validate` → `up` → `down --steps 1 --confirmar` → `up` en LocalDB | `mssql_database/tests/026_mensajero_facturas_ubicacion_casos.sql` |
| B4 | 3 propiedades en `Mensajero_Factura` | `CapaEntidad/Mensajero.cs` |
| B5 | CI (O-4 aprobada): `if (Test-Path "Tests/Mensajero") { $pruebas += "Tests/Mensajero/*.test.js" }` y mensaje de error actualizado | `.github/workflows/backend-iis-deploy.yml` (líneas 233-238) |
| B6 | Pruebas C# (§7.1) | `Tests/WhatsAppUnitTests.cs` |

**`frontend-dev`** (después de B4)

| # | Tarea | Archivos |
|---|---|---|
| F1 | Módulo UMD con las funciones de §2.3 y §5.4, emojis como escapes, y alta en el csproj | `CapaPresentacionAdmin/Js/Mensajero/Mensajero_Enlaces.js` (nuevo), `<Content Include="Js\Mensajero\Mensajero_Enlaces.js" />` |
| F2 | Calcular `MJ.plataforma = MJ_Enlaces.plataforma(navigator.userAgent, navigator.maxTouchPoints)` una vez. En `MJ_Cargar_Facturas`, pintar primero la fila "Iniciar viaje" (`htmlBotonViaje`) y el WhatsApp nuevo (`htmlBotonWhatsApp`). El resto no cambia y no hay manejadores de clic nuevos. | `CapaPresentacionAdmin/Js/Mensajero/Mensajero.js` |
| F3 | `<script>` de `Mensajero_Enlaces.js` antes de `Mensajero.js`, sin marcado de hoja | `CapaPresentacionAdmin/Views/Delivery/Mensajero.cshtml` |
| F4 | Estilos `.mj-btn-viaje` (48 px, fila completa) y `.mj-btn-sinubic` (borde discontinuo `#adb5bd`, `opacity: 1`, `cursor: not-allowed`), más `:focus-visible` de 3 px `#0a58ca` | `CapaPresentacionAdmin/CSS/Mensajero/Mensajero.css` |
| F5 | WCAG 2.1 AA: contraste, áreas táctiles ≥ 44 px, orden de Tab, `aria-label` que avisa de que se abre otra app | — |
| F6 | Notas de versión y claves de NOVEDADES (detalle abajo) | `CapaPresentacionAdmin/Js/Notas_Version.js`, `CapaPresentacionAdmin/Js/Tutor.js` |

Detalle de F6:
- Entrada nueva al inicio de `NOTAS`, con `version: "2.11.0"` [Probable].
  - **Nuevo**, para Delivery e Interno: "Botón «Iniciar viaje»: con un toque abre tu app de mapas hacia la ubicación del cliente. Dónde: Mis entregas."
  - **Mejorado**, para Delivery e Interno: "El botón WhatsApp abre el chat con un saludo ya escrito para confirmar la ubicación. Dónde: Mis entregas."
  - Cada punto ≤ 120 caracteres.
- En `Tutor.js`, claves nuevas para `NOVEDADES.Delivery` (hoy `'2026-12-v230'`) e `Interno` (hoy `'2026-12-v2103'`).

**`qa-engineer`**

| # | Tarea | Archivos |
|---|---|---|
| Q1 | Pruebas JS (§7.2) | `Tests/Mensajero/mensajero-enlaces.test.js` (nuevo), `Tests/Notas/notas-version.test.js` |
| Q2 | Suites C# y node, SQL 026 (up/down/up) y prueba manual M1-M8 | — |
| Q3 | README (versión, registro de cambios y número de pruebas) y JSDoc del módulo | `README.md` |
| Q4 | Informe | `<vault>/GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/QA - Delivery Iniciar viaje y WhatsApp.md` |

**Commit:** un PR hacia `development` con `feat(mensajero): iniciar viaje y WhatsApp con mensaje predefinido`. El CI sube la versión menor; después, `git pull --tags`. Los ajustes posteriores van como `docs(...)` o `chore(...)`. Nada de commit ni push sin la autorización del dueño.

### 7.1 Pruebas C# (`Tests/WhatsAppUnitTests.cs`, registradas en `Main`)

| Test | Verifica |
|---|---|
| `Test_Viaje001_Migracion026_Formato` | Par up/down; ASCII sin BOM; sin `USE`; con `GO`; compuerta con los 3 objetos |
| `Test_Viaje002_Migracion026_Contrato` | LEFT JOIN por `CODIGO_ID`; los 2 `BETWEEN` por columna; `MENSAJERO_NOMBRE`; conserva las 20 columnas, el `WHERE` y el `ORDER BY` de la 001 |
| `Test_Viaje003_Migracion026_Down` | El down restaura la 001 y el volcado coincide con el up |
| `Test_Viaje004_Entidad` | Por reflexión: latitud y longitud son `decimal?` y `MENSAJERO_NOMBRE` es `string` |
| `Test_Viaje005_Vista_Y_Csproj` | El script nuevo se carga antes de `Mensajero.js`; está en el csproj; `Mensajero.js` ya no usa `wa.me/`; la vista no contiene `MJ_Viaje` ni `offcanvas` |
| `Test_Viaje006_Tutor_Clave` | Las claves `Delivery` e `Interno` cambiaron respecto a `'2026-12-v230'` y `'2026-12-v2103'` (sin fijar el valor nuevo) |

### 7.2 Pruebas JS

En `Tests/Mensajero/mensajero-enlaces.test.js`, que requiere B5:

| # | Caso |
|---|---|
| J1 | `coordenadas`: 7 decimales, cadenas numéricas y límites. Fuera de rango, `NaN`, `""`, `null` o una sola coordenada → `null` |
| J2 | `enlaceViaje`, igualdad exacta por plataforma (tres casos debajo de la tabla) |
| J3 | `plataforma` con userAgents reales: Chrome Android y Samsung Internet → android; Safari iPhone y CriOS → ios; iPadOS con "Macintosh" y `maxTouchPoints` 5 → ios; Safari macOS (0), Chrome Windows y Edge → escritorio; `""` y `undefined` → escritorio |
| J4 | `telefonoWhatsApp` con los 3 formatos de HU-3; 9 dígitos, vacío o `null` → `null` |
| J5 | Texto completo igual carácter por carácter: 4 bloques, sin `\r`, 5 emojis, "compartió" y "Smart Logistic Solution" |
| J6 | D3: sin cliente → `"📦🚚 Hola,"`; sin comercio → `"…Smart Logistic Solution."`; `"Kelor S.R.L."` sin doble punto; sin mensajero → `"Soy el mensajero de Smart Logistic Solution"` (O-1) |
| J7 | Matriz de 8 combinaciones: nunca aparece `"[NOMBRE"`, `"null"` ni `"undefined"` |
| J8 | Caracteres especiales: `searchParams.get("text")` devuelve el texto exacto; sin espacios, `\n` ni `#` crudos; saltos en los nombres pasan a espacio; un sustituto huérfano no lanza error |
| J9 | `htmlBotonViaje`: con coordenadas es un `<a>` con el `href` de su plataforma; `target="_blank"` en iOS y escritorio y no en Android; `aria-label` escapado. Sin coordenadas o fuera de rango: `<button disabled>` "Sin ubicación" sin `href`. Con "POR REVISAR", igual (D8) |
| J10 | `htmlBotonWhatsApp`: `""` con menos de 10 dígitos; `href` empieza por `https://api.whatsapp.com/send?phone=18095551234&text=`; lleva `target="_blank"` y `fa-whatsapp`; `<script>` en un nombre sale escapado |
| J11 | D5: con "Pedro Gómez", el texto contiene `"Soy Pedro Gómez de Smart Logistic Solution"` |

Valores exactos de J2 (con 18.4861230, -69.9312340):
- **Android:** `intent:18.4861230,-69.9312340?q=18.4861230,-69.9312340#Intent;scheme=geo;S.browser_fallback_url=https%3A%2F%2Fwww.google.com%2Fmaps%2Fdir%2F%3Fapi%3D1%26destination%3D18.4861230%2C-69.9312340;end`, con `nuevaPestana` false.
- **iOS:** `https://maps.apple.com/?daddr=18.4861230,-69.9312340&dirflg=d`, con `nuevaPestana` true.
- **Escritorio:** `https://www.google.com/maps/dir/?api=1&destination=18.4861230,-69.9312340`, con `nuevaPestana` true.
- El fallback decodificado debe ser igual al enlace de escritorio.

En `Tests/Notas/notas-version.test.js`:

| # | Caso |
|---|---|
| J12 | Existe la nota buscada por texto: "Iniciar viaje" en `nuevo` y "WhatsApp" en `mejorado`. Cada punto es para Delivery e Interno, tiene "Dónde: Mis entregas", ≤ 120 caracteres y ningún término técnico. Ninguno es para Cliente. |

### 7.3 Prueba manual (QA)

| # | Caso |
|---|---|
| M1 | Android (Chrome) con app de mapas predeterminada: un toque abre esa app con el destino |
| M2 | Android (Chrome) sin apps de mapas: abre Google Maps web |
| M3 | Android sin app predeterminada: aparece el selector. Repetir en Samsung Internet |
| M4 | iPhone: abre Apple Maps con la ruta |
| M5 | Escritorio: pestaña nueva y `/Delivery/Home` sigue abierta |
| M6 | WhatsApp en Android, iPhone y Web/Escritorio: el texto es idéntico |
| M7 | Teclado: Tab llega a "Iniciar viaje"; "Sin ubicación" no recibe foco |
| M8 | Interno que cambia de mensajero: el texto usa el nombre elegido |

Verificar con al menos 5 facturas de prueba.

## 8. Seguridad

- **Autorización:** sin cambios (`[ValidarSesion]` + `MensajeroDeLaSesion()`). No se recibe ningún id desde la pantalla.
- **Datos personales:**
  - Las coordenadas solo las ve quien ya ve la dirección y el celular de la factura.
  - Se siguen purgando según la retención de la migración 019.
  - No se escriben en logs ni en el Historial.
- **Validación:**
  - El rango de coordenadas se comprueba en el SP y en el cliente.
  - El teléfono se reduce a dígitos.
  - Las URLs solo contienen valores de `toFixed`, dígitos y texto pasado por `encodeURIComponent`.
- **Intent URL:**
  - Sin `package` ni `component`; solo `scheme=geo`, `ACTION_VIEW` y un fallback a un dominio fijo.
  - Chrome solo invoca actividades `BROWSABLE` y quita el fallback antes de entregar el intent.
- **XSS:** `esc()` en todos los textos y atributos.
- **Navegación:** `rel="noopener"` en todo `target="_blank"`. Dominios fijos: `www.google.com`, `maps.apple.com`, `api.whatsapp.com`.
- **Secretos:** ninguno.
- **Gobernanza:** sin gasto y sin mutaciones destructivas. La migración es de lectura y reversible.

## 9. Riesgos, consecuencias y decisiones del dueño

**Riesgos**

| Riesgo | Mitigación |
|---|---|
| [Probable] En iOS siempre abre Apple Maps: fuera de la UE no se puede elegir otra app predeterminada | Lo acepta la nueva D1 ("app por defecto"). Respetar Waze o Google Maps en iOS exigiría volver a ofrecer una elección. |
| [Probable] Abrir `geo:` vía intent exige que la app declare la categoría `BROWSABLE`; en Waze no está verificado | M3 |
| [Probable] La intent URL puede no funcionar en todos los navegadores Android | Contingencia `geo:` |
| [Probable] Selector del sistema la primera vez | Se resuelve eligiendo "Siempre" |
| [Probable] En Android el fallback web se abre en la misma pestaña | Atrás y la lista se recarga |
| [Especulando] La detección por userAgent puede fallar con navegadores raros o con el modo "sitio de escritorio" | Esos casos caen en escritorio y Google Maps web sigue funcionando |
| Emojis en `api.whatsapp.com/send` | M6 |
| Choque de número de migración (026) o de versión (2.11.0) con otra rama | Renumerar antes de aplicar en un entorno compartido |
| La spec dice "6 emojis" pero enumera 5 | Manda el literal aprobado (5) |

**Consecuencias**
- **Positivas:**
  - Un solo toque, sin JS en la interacción.
  - Ni endpoints ni dependencias nuevas.
  - Lógica pura cubierta con node.
  - Migración reversible.
- **Negativas:**
  - El comportamiento cambia según la plataforma y exige prueba manual en dispositivos reales.
  - En iOS no se respeta una preferencia por Waze.
  - El CI tiene que incluir `Tests/Mensajero`.

**Decisiones del dueño (10/12/2026)**

| # | Decisión | Resultado |
|---|---|---|
| D1 (nueva) | Un toque abre la app de mapas por defecto, sin elegir | Aplicada en §2.3 y §6 |
| O-1 | Texto si falta el nombre del mensajero | **Aprobada:** "Soy el mensajero de Smart Logistic Solution…" |
| O-2 | Respaldo con las coordenadas de `NOTA` | **Aprobada:** sin respaldo; se muestra "Sin ubicación" |
| O-3 | Preguntas de UX sobre la hoja y la elección de app | **Superada** por el cambio a un solo toque |
| O-4 | El CI ejecuta `Tests/Mensajero` | **Aprobada** (B5) |
| — | Duplicados por número de factura sin `EMPRESA_ID` | **Descartado:** cada factura empieza con un identificador único por cliente. No hay `/fix`. |

**Pendiente del orquestador:**
- `product-owner`: ajustar HU-1 y la métrica de la spec. Ya no hay "2 opciones": Android abre la app predeterminada, iOS abre Apple Maps y escritorio abre Google Maps web.
- `ux-designer`: retirar de la UX lo relativo a la hoja (§3.1, §4.5 y §8).

**Fuentes externas**
- Emojis con `wa.me`:
  - [Stack Overflow (archivo kiwix)](https://kiwix.lema.org/stackoverflow.com_en_all_2023-11/questions/64215662/whatsapp-click-to-chat-with-emojis)
  - [Kirby forum](https://forum.getkirby.com/t/whatsapp-link-in-kirby/20174)
  - [Superhuman/Coda](https://connect.superhuman.com/t/send-coda-emojis-to-whatsapp/50199)
- Intent URLs y fallback: [Android Intents with Chrome](https://developer.chrome.com/docs/android/intents)
- App de navegación predeterminada en iOS solo en la UE:
  - [Engadget](https://www.engadget.com/apps/ios-184-introduces-a-new-default-navigation-app-choice-but-only-in-europe-223408294.html?src=rss)
  - [MacRumors](https://www.macrumors.com/2025/01/10/ios-18-4-eu-users-set-google-maps-as-default-app/)
  - [9to5Mac](https://9to5mac.com/2025/03/28/google-maps-default-iphone-app-eu/)
  - [Apple Community (iOS 26, Reino Unido)](https://origin-discussions2-us-dr-prz.apple.com/thread/256147961)
  - [Michael Tsai (DMA)](https://mjtsai.com/blog/2025/03/14/dma-compliance-default-maps-app-in-eu)

ADR aprobado por el dueño el 10/12/2026 (revisión 2)
