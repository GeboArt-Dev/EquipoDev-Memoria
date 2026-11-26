---
tags: [portal-institucional-lmd, legal, borrador]
tipo: contenido-legal
fecha: 2026-11-19
autor: copywriter
estado: borrador para revisión de Jurídica
---
# Política de Cookies y texto del banner (borrador)

> **BORRADOR — requiere revisión de Jurídica LMD.** No es texto final. Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Relacionados: [[Politica de Privacidad]] · [[Matriz de Eventos de Medicion]] · [[ADR-Hibrido]]

Decisión: analítica GA4 con banner obligatorio y Consent Mode v2 (Ley 172-13). `[Seguro]` Regla técnica: sin decisión afirmativa, 0 solicitudes a Google y 0 cookies de medición (prueba V1 de la matriz de medición).

---

## A. Texto del banner

**Reglas de diseño (para frontend-dev):** los botones **Aceptar** y **Rechazar** tienen el mismo tamaño, color de peso visual, tipografía y ubicación jerárquica; se operan con teclado y lector de pantalla (B2); el banner no bloquea la lectura del contenido y no usa casillas premarcadas; el enlace a preferencias es un tercer control secundario.

**Titular (H2):** Su privacidad y las cookies

**Cuerpo:**
> Usamos cookies necesarias para que el portal funcione y recordar sus preferencias. Con su permiso, también usamos cookies de medición (Google Analytics) para saber qué partes del portal se usan y mejorarlas. No usamos cookies de publicidad. Puede cambiar su decisión en cualquier momento.

**Botones:** `[Aceptar]` `[Rechazar]`
**Enlace:** `Configurar preferencias` · `Política de cookies` · `Política de privacidad`

**Texto accesible:**
- Región: `role="region"` con `aria-label="Preferencias de privacidad"` (no es un diálogo modal; decisión 2026-11-21). Etiquetas de botón: "Aceptar cookies de medición" y "Rechazar cookies de medición" (el texto visible es Aceptar / Rechazar).
- Al decidir, anuncio: "Su preferencia se guardó."

**Panel "Configurar preferencias":**

| Categoría | Estado por defecto | Descripción |
|---|---|---|
| Necesarias | Siempre activas (no se pueden desactivar) | Recuerdan su decisión sobre cookies y sus preferencias de texto y contraste. Sin ellas el portal no puede ofrecer esas funciones |
| Medición (Google Analytics) | **Desactivada** | Datos agregados y seudónimos de uso del portal, para mejorarlo y para informes de uso a la institución. Solo se activa si usted la acepta |

Botones del panel: `[Guardar preferencias]` `[Aceptar todas]` `[Rechazar todas]` (los tres con peso visual equivalente).

**Variantes de texto (para prueba de usabilidad, no para persuadir a aceptar):** el texto no debe inducir la aceptación. Se prohíbe cualquier variante con lenguaje de presión ("Ayúdanos…", "Te recomendamos aceptar").

**Reabrir:** enlace permanente "Preferencias de cookies" en el pie de página (Infórmate).

## B. Política de cookies (texto de la página)

### 1. ¿Qué son las cookies?
Son pequeños archivos que el portal guarda en su dispositivo. Algunas son necesarias; otras miden el uso. También usamos almacenamiento local del navegador para recordar preferencias.

### 2. Qué cookies usamos

| Categoría | Nombre | Propietario | Finalidad | Duración | Activación |
|---|---|---|---|---|---|
| Necesaria | Decisión de cookies `[nombre por definir]` | LMD (propia) | Recordar si aceptó o rechazó la medición, con fecha y versión del texto, sin datos personales | `[por definir]` (propuesta 6 meses) | Siempre |
| Necesaria | `lmd.pref.v1` (almacenamiento local) | LMD (propia) | Recordar tamaño de texto y contraste | Hasta que lo borre | Al usar la herramienta |
| Medición | `_ga` | Google Analytics | Distinguir navegadores de forma seudónima | 2 años `[por confirmar]` | Solo si acepta |
| Medición | `_ga_<ID del flujo>` | Google Analytics | Mantener el estado de la sesión | 2 años `[por confirmar]` | Solo si acepta |
| Publicidad | Ninguna | — | El portal no usa cookies de publicidad ni remarketing | — | Permisos de Google siempre denegados |

`[Pendiente: auditar producción y plugins (por ejemplo, Site Kit, reproductores de video, sellos o iframes de terceros) y completar o corregir esta tabla antes de publicar. No declarar lo que no se haya verificado.]`

Elementos de terceros que podrían escribir sus propias cookies al cargarse: sellos NORTIC, Identificador Oficial del Estado, videos de YouTube. `[por confirmar]`

### 3. Medición con Google Analytics 4
Aplicamos **Consent Mode v2**: mientras no decida, los permisos de Google están en "denegado" y no se carga la medición. Solo si acepta se activa el permiso de analítica. Los permisos de publicidad (`ad_storage`, `ad_user_data`, `ad_personalization`) están siempre denegados. No enviamos a Google su correo, su teléfono, su nombre ni el texto que escribe en buscadores.

### 4. Cómo cambiar o retirar su decisión
- Use "Preferencias de cookies" en el pie de página.
- Al retirar la medición, dejamos de emitir eventos y borramos las cookies `_ga` del dominio.
- También puede borrar o bloquear cookies desde la configuración de su navegador. Si bloquea las necesarias, algunas funciones pueden dejar de funcionar.
- Además puede usar el complemento de inhabilitación de Google Analytics para navegadores `[Jurídica: confirmar si se menciona]`.

### 5. Más información
[[Politica de Privacidad]] · info@lmd.gob.do

**Versión del texto:** 1 (corresponde a `consentimiento_version` = "1" en `lmd_portal_options.medicion`). Si cambia el texto o las categorías, se incrementa la versión y se vuelve a pedir la decisión.

## Notas para Jurídica y para frontend-dev
1. Confirmar modo de Consent Mode: propuesta "básico" (sin pings antes de la decisión).
2. Plazo de caducidad de la decisión (propuesta 6 meses) y si "Rechazar" también caduca.
3. El registro de la decisión guarda fecha, versión del texto y resultado, sin PII.
4. La prueba V3 de la matriz exige paridad de botones; QA debe verificarla visualmente y con teclado.
