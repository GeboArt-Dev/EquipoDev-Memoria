---
tags: [portal-institucional-lmd, sistema, medicion]
tipo: matriz-medicion
etapa_respira: "Sistema (S), tramo medicion"
fecha: 2026-11-19
autor: data-analyst
estado: ajustada a la decision del dueno 2026-11-19 (GA4 con Consent Mode v2); sin implementar
---

# Matriz de Eventos de Medicion: Portal Institucional LMD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Flujos y estados: [[Narrativa-y-UX]] · Diagnostico: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Normas: [[Brechas - A2 2023 y B2 2017]] · Pilares y KPI: [[Copy - UVP Voz y Pilares]] · Decision: [[Decision - Aprobacion ADR Sistema 2026-11-19]] · ADR: [[ADR-Hibrido]]

Taxonomia: `[Seguro]` verificado en codigo, norma o vault · `[Probable]` inferido · `[Especulando]` hipotesis.

**Diagnostico cuantitativo:** hoy hay 0 eventos, 0 linea base y 0 herramienta estadistica verificada en los temas `[Seguro]` (0 coincidencias de gtag, GA4, dataLayer o consentimiento). Esto es una brecha directa de A2 5.04.3 (G6) y de la evidencia de A2 5.04.1-5.04.2 (G5, P2). Este documento es una especificacion: no hay codigo, etiqueta ni propiedad creada, y ningun ID de medicion se inventa (lo entrega la LMD y vive como constante de configuracion, `LMD_GA4_MEASUREMENT_ID` `[Probable]` como nombre, nunca en `lmd_portal_options` ni en el codigo). Cualquier activacion en produccion es Nivel 3 y requiere aprobacion del dueno (P1-8).

Sin paid media: no hay CAC, ROAS ni LTV. El "resultado" del portal es el exito de tarea (encontrar y contactar al gobierno local, descargar un dato, completar un tramite informativo). Toda metrica de vanidad (paginas vistas, sesiones) solo se reporta vinculada a un KPI de tarea.

---

## 1. Principios

1. **Privacidad por diseno.** Se mide el comportamiento agregado de la interfaz, no a las personas. Las preferencias de accesibilidad (tamano de texto, contraste) no se miden: pueden inferir una discapacidad. Permanecen en `localStorage` y nunca se envian.
2. **Consentimiento (Ley 172-13) con Consent Mode v2.** Ningun evento ni envio antes del consentimiento: hasta la decision afirmativa no se carga `gtag.js`, no se hace ninguna solicitud a Google y no se escribe cookie de analitica. El estado por defecto (`analytics_storage`, `ad_storage`, `ad_user_data`, `ad_personalization` = `denied`) se declara solo en local, sin red. Con `aceptar_medicion` se carga `gtag.js` y se actualiza `analytics_storage` a `granted`; las tres senales de publicidad permanecen en `denied` siempre. Con `solo_necesarias` o revocacion no se carga ni se envia nada. Botones "Aceptar" y "Rechazar" con igual peso visual (microcopy en [[Copy - UVP Voz y Pilares]] 4.2). El estado (fecha, version del texto, decision) se guarda en el navegador sin PII. Jurídica de la LMD valida el texto y la base legal `[por confirmar]`. La carga de GA4 la hace el tema padre (gtag con consent mode), no Site Kit, hasta auditar ese plugin.
3. **Sin PII en claro, nunca.** Prohibido enviar al dataLayer o a cualquier herramienta: correo, telefono, nombre de persona, texto libre digitado por el usuario (consulta de busqueda del sitio y texto del combobox incluidos), IP completa, user-agent crudo, identificadores de autoridad municipal. Las URL se envian sin query string de busqueda (`?s=`) ni parametros con datos: `page_location` y `page_referrer` se sobreescriben con la ruta normalizada, sin `?` ni `#`. Sin User-ID, sin Google Signals, sin senales de publicidad ni remarketing.
4. **No medir datos personales de los usuarios.** Los datos de los alcaldes y funcionarios del directorio son datos publicos de la entidad, pero no se registran sus valores: se registra el `entidad_id` (identificador interno de la entidad) y el tipo de campo clicado (`tel`, `mail`), jamas el numero ni el correo.
5. **SHA-256 normalizado solo para identificadores de suscripcion.** Unico caso de hash: el correo de suscripcion (minusculas, `trim`, sin puntos de alias propios del proveedor, UTF-8) para deduplicar en el servidor. El hash se calcula en el servidor, se usa para unicidad y nunca se publica en el dataLayer ni se envia a la herramienta de analitica. En el cliente solo viaja `resultado`. No hay CAPI ni audiencias (seccion 6).
6. **Texto libre = conteo, no contenido.** De la busqueda se registra `longitud_termino` (rango) y `resultado_conteo`, no el termino. Para el combobox, `longitud_termino` en rangos (0, 1, 2-3, 4+).
7. **Cada evento sirve a un KPI y a un requisito.** Si no mueve una decision o una evidencia A2/B2, no se implementa (anti-metricas de vanidad).
8. **Honestidad de frescura.** Todo evento de directorio registra `frescura` (`vigente`, `desactualizado`, `error`), tomado de `meta.frescura` de la respuesta de `lmd/v1` (ADR-Hibrido 3.1), para que ninguna cifra mezcle dato cacheado con dato vigente (consistente con la regla de [[Narrativa-y-UX]] 4.4 y P1-1). `frescura` es el nombre unico vigente: el ADR retira la cabecera `X-LMD-Data-Source` y marca `data_source` como `deprecated`, por lo que no se reconcilia con ellos; la fecha exacta sale de `meta.actualizado_en` (ver `antiguedad_min`). Solo tiene sentido con el fixture/mock retirado (P1-1).
9. **Datos de entidades publicas fuera del alcance.** Medicion solo en `lmd.gob.do` (WordPress). `/transparencia` (Joomla) fuera de alcance; METM (externo) solo se mide como clic de salida, sin etiquetas en METM desde este portal.
10. **Identificador de provincia = codigo ONE.** La provincia se registra siempre con su codigo ONE de 2 digitos (`^[0-9]{2}$`, DS-05 del ADR), nunca con el Term ID interno de METM ni con texto escrito.

---

## 2. Matriz de eventos

Convenciones: nombres `snake_case`, espanol sin tildes, prefijo por dominio, **<= 40 caracteres** (el mas largo, `directorio_cache_vencida_mostrada`, tiene 33). Parametros comunes a todos los eventos (seccion 3): `pagina_tipo`, `plantilla`, `dispositivo` (movil/tablet/escritorio por ancho de ventana), `idioma`, `consentimiento` (siempre `medicion`, porque ningun evento se emite sin consentimiento). Maximo 25 parametros por evento en GA4: el peor caso de esta matriz usa 5 comunes + 8 especificos = 13. Todo valor de cadena <= 100 caracteres. Prioridad: **P0** minimo para A2 5.04.3 y el embudo F1; **P1** completa flujos y pilares; **P2** refinamiento.

Parametros de directorio: `provincia_one` (codigo ONE de 2 digitos como cadena, p. ej. `"25"`, o `todas`; nunca el texto escrito ni el Term ID de METM), `tipo_entidad` (`ayuntamiento` | `junta_distrito`), `entidad_id`, `resultado_conteo` (entero, `total` devuelto por el API), `resultado_pagina` (n mostrados), `frescura` (`vigente` | `desactualizado` | `error`, de `meta.frescura`), `latencia_ms` (entero redondeado a 50 ms).

### 2.1 Directorio (F1, F2; Pilar 3)

| Evento | Disparador | Parametros especificos | Flujo / KPI | Requisito A2/B2 | Prio. |
|---|---|---|---|---|---|
| `directorio_inicio` | Primera interaccion (foco o cambio) con el formulario del directorio en la sesion | `contexto` (`portada` / `pagina_directorio`) | F1; denominador de tasa de exito del directorio | A2 5.04.3 (rutas de clic); 2.01.i.i | P0 |
| `directorio_provincia_seleccion` | `change` del `<select>` de provincia (hoy `provinceSelect.addEventListener('change')` en `home-portal.js`) | `provincia_one` (`todas` si "Todas las provincias") | F1; mapa de demanda por provincia | A2 5.04.3 | P0 |
| `directorio_busqueda` | Resultado de lista renderizado tras >= 2 letras (con debounce; un evento por consulta efectiva, no por tecla) | `provincia_one`, `longitud_termino` (rango), `resultado_conteo`, `frescura`, `latencia_ms`, `pagina_resultados` (1..n) | F1; tiempo hasta resultado; p95 de latencia | A2 5.04.2 (tiempos, tasa de error); 2.01.i.ii.d | P0 |
| `directorio_sin_resultados` | La lista se renderiza con 0 coincidencias (estado "Sin res.") | `provincia_one`, `longitud_termino`, `accion_ofrecida` (`buscar_todas`) | F1; busquedas sin resultado (brecha de contenido, Pilar 3) | A2 7.01.g; B2 3.03.3.a, c | P0 |
| `directorio_buscar_todas` | Clic en "Buscar en todas las provincias" tras sin resultados | `provincia_one_origen` | F1; recuperacion tras sin resultados | A2 7.01.g | P1 |
| `directorio_ver_mas` | Clic en "Ver mas resultados" (paginacion "Mostrando n de N") | `resultado_pagina`, `resultado_conteo` | F1; profundidad de lista | A2 5.04.3 | P2 |
| `directorio_ficha_apertura` | Seleccion de una entidad (Enter, toque, flechas) que abre la ficha en METM (enlace externo) | `provincia_one`, `entidad_id`, `tipo_entidad`, `destino` (`metm_externo`), `metodo` (`teclado` / `puntero`), `ms_hasta_ficha` (desde `directorio_inicio`, redondeado a 500 ms), `frescura` | F1 **evento de exito**; numerador de la tasa de exito provincia a ficha | A2 5.04.1 (tasa de exito); A2 5.04.3; B2 3.03.2.a-b (cambio de contexto: registrar `aviso_pestana`) | P0 |
| `directorio_error_api` | Se renderiza el estado de error (`role="alert"`) o falla el `fetch` (`directory-api`, provincias o entidades) | `endpoint` (`provincias` / `entidades`), `estado_http` (entero o `red`), `frescura` = `error`, `latencia_ms` | F1; tasa de error del directorio; telemetria dual (p95 / 5xx) | A2 5.04.2 (tasa de error); 5.05.j | P0 |
| `directorio_reintento` | Clic en "Reintentar" (`#lmd-dir-retry`) o reintento automatico por evento `online` | `modo` (`manual` / `automatico`), `intento_n`, `exito` (`si` / `no`; se completa tras el reintento, evento de cierre) | F1; recuperacion tras error | A2 5.04.2; 2.01.b.xii | P1 |
| `directorio_cache_vencida_mostrada` | Se muestra el chip "Mostrando la ultima consulta guardada el {fecha}" (`meta.frescura` = `desactualizado`) | `antiguedad_min` (entero, desde `meta.actualizado_en`) | Frescura de dato (seccion 4) | A2 4.01.h (integridad); Pilar 2 | P1 |
| `directorio_reporte_dato` | Clic en "Reportar un dato incorrecto" | `entidad_id`, `campo` (`telefono` / `correo` / `direccion` / `autoridad` / `otro`) | F2; ciclo de calidad; atencion de correcciones | A2 2.01.b.x-xi | P1 |

Nota de implementacion `[Probable]`: como la ficha es externa (METM), el portal solo conoce el clic de salida. No se mide la pagina de la ficha ni `ficha_contacto` desde `lmd.gob.do`; los clics en `tel:` y `mailto:` de la ficha ocurren en METM. Si el dueno decide una ficha interna (P-UX1), se activan los eventos de 2.2 en la ficha. Acordar con METM (proyecto de la LMD) una medicion propia y un identificador de campana compartible `[por confirmar]`.

### 2.2 Contacto y clics de tel / mail (F1, F3; Pilar 3)

| Evento | Disparador | Parametros | Flujo / KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `contacto_clic_tel` | Clic en cualquier `a[href^="tel:"]` del portal (pie, pagina Contacto, ficha de prensa) | `ubicacion` (`pie` / `contacto` / `noticia_prensa` / `otro`), `entidad_id` si aplica | F1, F3; clics de contacto por superficie | A2 4.02.e; A2 5.04.3 | P0 |
| `contacto_clic_mail` | Clic en `a[href^="mailto:"]` | `ubicacion`, `entidad_id` si aplica | F1, F3 | A2 4.02.e; 5.04.3 | P0 |
| `contacto_clic_mapa` | Clic en "Como llegar" o en el mapa de Contacto | `ubicacion` | Contactos | A2 4.02.e (mapa) | P2 |
| `contacto_copiar_direccion` | Clic en "Copiar direccion" (si existe en ficha interna) | `entidad_id` | Contactos | A2 4.02.e | P2 |
| `enlace_externo_clic` | Clic en enlace a dominio distinto de `lmd.gob.do` (menu de interes, redes, datos.gob.do, METM, visor SIG) | `destino_dominio` (solo el dominio, sin ruta ni query), `ubicacion` (`menu_interes` / `pie` / `contenido`), `categoria` (`portal_gobierno` / `red_social` / `datos_abiertos` / `metm` / `visor_sig` / `otro`) | Salidas; fuentes de la Etapa de Rendicion | A2 4.01.c; 2.01.g | P1 |

El numero o correo clicado no se envia (principio 4). `ubicacion` permite medir cuanta demanda de contacto cubre el pie frente a una ficha.

### 2.3 Descargas (F2, F3; Pilares 1-2)

| Evento | Disparador | Parametros | Flujo / KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `descarga_archivo` | Clic en enlace con extension `pdf, xlsx, xls, csv, ods, doc, docx, zip` o clase de descarga | `tipo_archivo` (extension), `categoria` (`organigrama` / `marco_legal` / `dato_abierto` / `noticia_adjunto` / `otro`), `nombre_archivo` (slug del archivo, sin ruta y sin PII, <= 100 caracteres), `tamano_kb` (si esta en el HTML), `ubicacion` | F2, F3; descargas por categoria; Pilar 2 | A2 2.01.b.xiii (descripcion, tamano, fecha, tipo); 4.02.a; A3 (datos abiertos) | P0 |
| `datos_abiertos_clic` | Clic al enlace de la organizacion LMD en datos.gob.do | `conjunto` (`nomina` / `oai` / `icam` / `organizacion`) | F2; consumo de datos abiertos (Pilar 2) | A3 (metadatos y uso); A2 4.01.d-e | P1 |

La medicion mejorada de GA4 (descargas, clics de salida, busqueda en el sitio, scroll, video) se desactiva: duplicaria estos eventos y capturaria URL con query.

### 2.4 Herramientas de pagina (F3; B2)

| Evento | Disparador | Parametros | Flujo / KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `herramienta_imprimir` | Clic en "Imprimir" (`window.print()`) | `pagina_tipo` | F3; uso de herramientas | A2 2.01.e | P1 |
| `herramienta_pdf` | Clic en "Guardar como PDF" | `pagina_tipo`, `mecanismo` (`impresion_navegador` / `servidor`) | F3 | A2 2.01.e | P1 |
| `herramienta_correo` | Clic en "Enviar por correo" (`mailto:` con asunto y URL; no se captura el destinatario) | `pagina_tipo` | F3 | A2 2.01.e | P1 |

Decision del dueno (2026-11-19): **no se miden** eventos de tamano de texto ni de contraste (`texto_tamano_cambio` y `contraste_cambio` quedan retirados), porque pueden inferir una discapacidad (dato sensible). La adopcion de accesibilidad se evidencia con pruebas de usabilidad moderadas (A2 5.04.1, K12-K13), no con telemetria.

### 2.5 Busqueda del sitio (F1 ruta alterna, F3)

| Evento | Disparador | Parametros | Flujo / KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `busqueda_sitio` | Envio del formulario de busqueda del encabezado o de `search.php` | `longitud_termino` (rango), `resultado_conteo`, `origen` (`cabecera` / `pagina_busqueda` / `404`), `filtro` (`todo` / `paginas` / `noticias` / `directorio`) | F1, F3; % de busquedas con resultado | A2 2.01.i.ii.a-d; B2 3.02.4.e | P0 |
| `busqueda_sin_resultados` | `search.php` renderiza 0 resultados | `longitud_termino`, `origen` | Brecha de contenido | A2 2.01.i.ii.d; 7.01.g | P0 |
| `busqueda_consulta_vacia` | Envio con campo vacio (validacion `required`) | `origen` | Calidad del formulario | A2 2.01.i.ii.a | P2 |
| `busqueda_resultado_clic` | Clic en un resultado | `posicion` (1..n), `tipo_resultado`, `resultado_conteo` | F3; relevancia | A2 2.01.i.ii.b | P1 |

El texto buscado no se registra (principio 6). Para analisis de brechas de contenido, el equipo revisa los terminos sin resultado desde los logs de WordPress del servidor bajo control de la LMD y con retencion corta `[por definir con Jurídica]`, no desde la analitica.

### 2.6 Suscripcion (Pilar 4; solo cuando exista, P2-5)

| Evento | Disparador | Parametros | Flujo / KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `suscripcion_vista` | El formulario de suscripcion entra en el viewport | `ubicacion` | Pilar 4; denominador | Ley 172-13 | P2 |
| `suscripcion_envio` | Envio del formulario (cliente) | `tipo` (`boletin` / `alerta_municipio` / `alerta_audiencia`), `consentimiento_marcado` (`si` / `no`) | Pilar 4 | Ley 172-13 | P2 |
| `suscripcion_resultado` | Respuesta del servidor | `resultado` (`pendiente_confirmacion` / `invalido` / `duplicado` / `error`) | Pilar 4 | Ley 172-13 | P2 |
| `suscripcion_confirmada` | Confirmacion de correo (doble opt-in, evento de servidor) | `tipo` | % confirmadas (KPI Pilar 4) | Ley 172-13 | P2 |
| `suscripcion_baja` | Baja desde el enlace del mensaje (evento de servidor) | `tipo` | Tasa de baja | Ley 172-13 | P2 |

El hash SHA-256 normalizado del correo vive solo en el servidor y sirve para deduplicar y para que la baja sea idempotente. Nunca se registra en el dataLayer. Los eventos de servidor (`suscripcion_confirmada`, `suscripcion_baja`) ocurren sin sesion de navegador con consentimiento: no se envian a GA4 (Measurement Protocol queda fuera) y se cuentan en el servidor propio; solo se reportan en GA4 los de cliente tras consentimiento.

### 2.7 Errores, 404 y mantenimiento

| Evento | Disparador | Parametros | Flujo / KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `pagina_404` | Render de `404.php` | `referencia_tipo` (`interna` / `externa` / `directa`), `ruta_normalizada` (sin query; solo ruta) | Enlaces rotos; calidad de navegacion | A2 2.01.b.xii; 6.01.i.ii; 7.01.q | P0 |
| `pagina_404_accion` | Clic en una accion de la 404 | `accion` (`buscar` / `inicio` / `encontrar_municipio` / `mapa_sitio`) | Recuperacion | A2 2.01.b.xii | P1 |
| `pagina_mantenimiento` | Render de la pagina de mantenimiento (503 con `Retry-After`) | `estado_http` = 503 | Disponibilidad | A2 4.01.h; 7.01.y | P1 |
| `error_js` | `window.onerror` / `unhandledrejection` en scripts del tema | `modulo` (`directorio` / `carrusel` / `otro`), `mensaje_clase` (tipo de error, sin stack ni datos) | Calidad; tasa de error | A2 5.04.2 | P1 |
| `aviso_sin_conexion` | Evento `offline` del navegador con aviso visible | `ubicacion` | Estados de UI (F1) | A2 7.01.g | P2 |

Nota: el 404 y el 503 tambien se miden en el servidor (logs de acceso y monitor de disponibilidad), la fuente primaria para p95 y 5xx. El dataLayer es el complemento de experiencia, no la unica fuente. Un evento no puede enviarse si el usuario no ha consentido (incluidas las paginas 404 y 503 de visitantes sin decision): esa cobertura la da el servidor.

### 2.8 Navegacion basica (soporte de A2 5.04.3)

| Evento | Disparador | Parametros | KPI | Requisito | Prio. |
|---|---|---|---|---|---|
| `pagina_vista` | Carga de pagina (SPA no aplica; WordPress) **solo tras consentimiento**; se envia a GA4 como `page_view` nativo con `page_location` y `page_referrer` sin query ni fragmento | `pagina_tipo`, `plantilla`, `ruta_normalizada` | Visitantes, rutas de clic, rebote | A2 5.04.3 | P0 |
| `menu_interes_apertura` | Apertura del panel de enlaces de interes | `dispositivo` | Uso de la cuadricula | A2 4.01.c | P2 |
| `noticia_vista` | Carga de una noticia | `categoria`, `completitud_campos` (n de 5: titulo, fecha, lugar, imagen, fuente) | Pilar 1; % noticias con 5 campos | A2 4.02.d | P1 |
| `consentimiento_decision` | Clic en el banner. **Registro local, no es evento de GA4** | `decision` (`aceptar_medicion` / `solo_necesarias`), `version_texto` | % de consentimiento (K17); QA | Ley 172-13 | P0 |

`consentimiento_decision` corrige el diseno anterior (se registraba siempre, incluso sin consentimiento): ahora **nunca se envia a GA4**, ni antes ni despues de la decision. Solo actualiza el estado de consentimiento en el navegador (fecha, version del texto, decision) y, si la LMD y Jurídica lo aprueban `[Probable]`, incrementa un contador agregado en el servidor propio de la LMD (sin cookie de analitica, sin identificador, sin IP, solo `decision` + `version_texto` + fecha). Si la decision es `solo_necesarias`, no se emite ningun otro evento. K17 se calcula desde ese contador o, sin el, por cobertura estimada (seccion 4).

---

## 3. dataLayer

### 3.1 Esquema

Un solo arreglo `window.dataLayer`, un objeto por evento, con `event` en `snake_case` y `schema_version`. Antes de la decision de consentimiento no se registran listeners de medicion ni se hace `push` de eventos: el unico contenido permitido es el comando local `consent default` (todo `denied`).

```
{
  "event": "<nombre_snake_case>",          // obligatorio, <= 40 caracteres
  "schema_version": "1.0",                 // obligatorio
  "pagina_tipo": "portada|directorio|noticia|pagina|busqueda|404|mantenimiento|otro",
  "plantilla": "<slug de plantilla>",       // sin query ni PII
  "dispositivo": "movil|tablet|escritorio",
  "idioma": "es",
  "consentimiento": "medicion",
  "...parametros del evento": "<tipos de la seccion 2>"
}
```

Reglas de validacion (QA de datos): tipos fijos (enteros como enteros; los indicadores si/no como cadenas `si` / `no`, porque GA4 solo admite cadena o numero); `provincia_one` solo cadena de 2 digitos (`^[0-9]{2}$`) o `todas`; `entidad_id` solo numerico; sin cadenas con `@`, sin telefonos, sin texto libre; `ruta_normalizada` sin `?` ni `#`; longitud maxima de 100 caracteres por valor de cadena y de 40 por nombre de evento o de parametro; maximo 25 parametros por evento; un evento por accion (sin duplicados por rebote de listeners). Un campo no permitido se descarta en el cliente, no se redacta despues.

### 3.2 Ejemplos

Seleccion de provincia (`home-portal.js`, evento `change` del `<select>`):

```json
{
  "event": "directorio_provincia_seleccion",
  "schema_version": "1.0",
  "pagina_tipo": "portada",
  "plantilla": "front-page",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "provincia_one": "25",
  "contexto": "portada"
}
```

Busqueda con resultados:

```json
{
  "event": "directorio_busqueda",
  "schema_version": "1.0",
  "pagina_tipo": "portada",
  "plantilla": "front-page",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "provincia_one": "25",
  "longitud_termino": "2-3",
  "resultado_conteo": 14,
  "resultado_pagina": 10,
  "frescura": "vigente",
  "latencia_ms": 350,
  "pagina_resultados": 1
}
```

Sin resultados:

```json
{
  "event": "directorio_sin_resultados",
  "schema_version": "1.0",
  "pagina_tipo": "directorio",
  "plantilla": "page-directorio",
  "dispositivo": "escritorio",
  "idioma": "es",
  "consentimiento": "medicion",
  "provincia_one": "25",
  "longitud_termino": "4+",
  "accion_ofrecida": "buscar_todas"
}
```

Apertura de ficha hacia METM (evento de exito):

```json
{
  "event": "directorio_ficha_apertura",
  "schema_version": "1.0",
  "pagina_tipo": "portada",
  "plantilla": "front-page",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "provincia_one": "25",
  "entidad_id": 1021,
  "tipo_entidad": "ayuntamiento",
  "destino": "metm_externo",
  "metodo": "puntero",
  "ms_hasta_ficha": 6500,
  "frescura": "vigente"
}
```

Error de API y reintento:

```json
{
  "event": "directorio_error_api",
  "schema_version": "1.0",
  "pagina_tipo": "portada",
  "plantilla": "front-page",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "endpoint": "entidades",
  "estado_http": 503,
  "frescura": "error",
  "latencia_ms": 2000
}
```

```json
{
  "event": "directorio_reintento",
  "schema_version": "1.0",
  "pagina_tipo": "portada",
  "plantilla": "front-page",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "modo": "manual",
  "intento_n": 1
}
```

Clic en telefono (sin el numero):

```json
{
  "event": "contacto_clic_tel",
  "schema_version": "1.0",
  "pagina_tipo": "pagina",
  "plantilla": "page-contacto",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "ubicacion": "contacto"
}
```

Descarga:

```json
{
  "event": "descarga_archivo",
  "schema_version": "1.0",
  "pagina_tipo": "pagina",
  "plantilla": "page-quienes-somos",
  "dispositivo": "escritorio",
  "idioma": "es",
  "consentimiento": "medicion",
  "tipo_archivo": "pdf",
  "categoria": "organigrama",
  "nombre_archivo": "organigrama-lmd",
  "tamano_kb": 1200,
  "ubicacion": "contenido"
}
```

Busqueda del sitio sin resultados:

```json
{
  "event": "busqueda_sin_resultados",
  "schema_version": "1.0",
  "pagina_tipo": "busqueda",
  "plantilla": "search",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "longitud_termino": "4+",
  "origen": "cabecera"
}
```

Suscripcion (cuando exista; solo `resultado`, jamas el correo ni su hash):

```json
{
  "event": "suscripcion_resultado",
  "schema_version": "1.0",
  "pagina_tipo": "portada",
  "plantilla": "front-page",
  "dispositivo": "movil",
  "idioma": "es",
  "consentimiento": "medicion",
  "tipo": "alerta_municipio",
  "resultado": "pendiente_confirmacion"
}
```

Los valores numericos y codigos (25, 1021, 350, 6500, 14) son ilustrativos, no datos reales.

### 3.3 Dimensiones y metricas personalizadas a registrar en GA4

GA4 solo reporta parametros personalizados si se registran como dimension (alcance evento) o metrica personalizada. Limite de una propiedad estandar: 50 dimensiones y 50 metricas de alcance evento (esta matriz usa 40 dimensiones y 8 métricas). Registrar **antes** del lanzamiento; no es retroactivo. Nombre del parametro = nombre de la dimension.

**Dimensiones (alcance evento, 40):** `pagina_tipo`, `plantilla`, `dispositivo`, `idioma`, `contexto`, `provincia_one`, `provincia_one_origen`, `tipo_entidad`, `entidad_id`, `longitud_termino`, `frescura`, `accion_ofrecida`, `destino`, `metodo`, `endpoint`, `estado_http`, `modo`, `exito`, `campo`, `ubicacion`, `destino_dominio`, `categoria`, `tipo_archivo`, `nombre_archivo`, `conjunto`, `mecanismo`, `origen`, `filtro`, `posicion`, `tipo_resultado`, `tipo`, `resultado`, `consentimiento_marcado`, `referencia_tipo`, `ruta_normalizada`, `accion`, `modulo`, `mensaje_clase`, `completitud_campos`, `consentimiento`.

**Metricas personalizadas (alcance evento, 7):** `resultado_conteo` (estandar), `resultado_pagina` (estandar), `pagina_resultados` (estandar), `latencia_ms` (milisegundos), `ms_hasta_ficha` (milisegundos), `antiguedad_min` (estandar), `tamano_kb` (estandar), `intento_n` (estandar). Nota: son 8 parametros numericos; `intento_n` puede reportarse como dimension si se prefiere no gastar metrica `[Probable]`.

**Configuracion de la propiedad (Nivel 3, con aprobacion):** Google Signals desactivado; sin User-ID; personalizacion de anuncios y senales de publicidad desactivadas; medicion mejorada desactivada (los eventos se emiten desde el tema); `send_page_view` desactivado en `config` (el `page_view` lo emite el tema tras consentimiento con URL sanitizada); retencion de datos de evento al minimo necesario `[por definir con Jurídica]`; GA4 no registra ni almacena direcciones IP, por lo que no hay opcion de anonimizacion que activar `[Seguro]`. El ID de medicion se lee de la constante de configuracion, no de `lmd_portal_options`.

---

## 4. KPI

Todo KPI tiene formula, fuente y umbral de frescura. Metas numericas: **por fijar tras 90 dias de medicion**, con excepcion de las dos que fija la norma `[Seguro]` (A2 5.04.1): SUS >= 70% y tasa de exito de tareas >= 80%. Antes de comparar ramas o declarar mejoras: >= 30 eventos de exito por rama y >= 7 dias de datos, con prueba formal (p < 0.05) y no por observacion de tendencias.

### 4.1 Definiciones

| KPI | Formula | Fuente | Meta |
|---|---|---|---|
| **K1. Exito del directorio (provincia a ficha)** | sesiones con `directorio_ficha_apertura` / sesiones con `directorio_inicio` | GA4 (dataLayer, solo sesiones con consentimiento) | Por fijar tras 90 dias. Referencia normativa para las pruebas de tarea: >= 80% (A2 5.04.1) |
| **K2. Tiempo hasta la ficha** | mediana de `ms_hasta_ficha` en `directorio_ficha_apertura` | GA4 | Por fijar tras 90 dias |
| **K3. Tasa de error del directorio** | `directorio_error_api` / (`directorio_busqueda` + `directorio_error_api`) por dia | GA4 + logs del servidor (5xx del endpoint) | Por fijar tras 90 dias |
| **K4. Latencia p95 del directorio** | percentil 95 de `latencia_ms` (cliente) y p95 de TTFB del endpoint (servidor), reportados por separado | GA4 (cliente) y logs/monitor (servidor) | Por fijar tras 90 dias. No se extrapolan las cifras de METM (Perfil 1) |
| **K5. Busquedas sin resultado** | (`directorio_sin_resultados` + `busqueda_sin_resultados`) / (`directorio_busqueda` + `busqueda_sitio`) | GA4 | Por fijar tras 90 dias; se usa como indicador de brecha de contenido |
| **K6. Recuperacion tras error** | `directorio_reintento` con `exito` = `si` / `directorio_error_api` | GA4 | Por fijar tras 90 dias |
| **K7. Tasa de contacto** | sesiones con `contacto_clic_tel` o `contacto_clic_mail` / sesiones con `pagina_vista` en Contacto o pie | GA4 | Por fijar tras 90 dias |
| **K8. Descargas por categoria** | `descarga_archivo` por `categoria` / sesiones | GA4 | Por fijar tras 90 dias |
| **K9. Uso de herramientas** | sesiones con `herramienta_*` / sesiones | GA4 | Por fijar tras 90 dias; no es meta de crecimiento, es evidencia de uso de herramientas de pagina (tamano de texto y contraste no se miden, ver 2.4) |
| **K10. Tasa de 404** | `pagina_404` / `pagina_vista` y por `referencia_tipo` interna | GA4 + logs del servidor | Por fijar tras 90 dias; cualquier 404 de origen interno es defecto (A2 7.01.q) |
| **K11. Suscripcion confirmada** | `suscripcion_confirmada` / `suscripcion_envio` | Servidor propio (no GA4, ver 2.6) | Por fijar tras 90 dias (solo con P2-5) |
| **K12. SUS** | Puntaje System Usability Scale (10 reactivos, escala 0-100) de pruebas moderadas | Prueba de usabilidad (no es telemetria) | **>= 70%**, al menos una vez al ano (A2 5.04.1) `[Seguro]` |
| **K13. Exito de tareas (pruebas)** | tareas completadas / tareas intentadas en pruebas moderadas (tareas: encontrar contacto de un ayuntamiento, descargar un documento, encontrar un dato con fuente) | Prueba de usabilidad | **>= 80%** (A2 5.04.1) `[Seguro]`; K1 es el espejo en produccion, no lo sustituye |
| **K14. % de cifras con fuente y fecha** | cifras publicadas con etiqueta "Datos actualizados al... Fuente..." / cifras publicadas | Auditoria trimestral de contenido (conteo manual o script de QA) | 100% como regla editorial (Pilar 2); verificable |
| **K15. % de noticias con 5 campos** | `noticia_vista` con `completitud_campos` = 5 / `noticia_vista` | GA4 o auditoria de CMS | 100% (A2 4.02.d, Pilar 1) |
| **K16. Disponibilidad y tiempos (A2 5.04.2)** | % de disponibilidad, TTFB, LCP, tiempo de carga p95, tasa de error del sitio | Monitor externo, logs de servidor y Core Web Vitals de campo/lab | Por fijar tras 90 dias (A2:2023 no fija umbrales, exige medir y optimizar) `[Seguro]` |
| **K17. Cobertura de la medicion (consentimiento)** | **Principal:** `aceptar_medicion` / total de decisiones, desde el contador local agregado del servidor propio (no GA4; ver 2.8, sujeto a Jurídica). **Alternativa sin contador:** sesiones con `pagina_vista` en GA4 / sesiones de los logs agregados del servidor en el mismo periodo (cobertura estimada; el hueco incluye rechazos, bloqueadores y bots) | Servidor propio (contador agregado o logs sin PII) + GA4 | Sin meta: es un indicador de sesgo (la medicion solo cubre a quien acepta) |

Reemplazo de K17: la formula anterior leia `consentimiento_decision` en la analitica, lo que obligaba a enviar a GA4 un evento antes del consentimiento (incumple la decision). Ambas formulas actuales se calculan sin enviar nada a Google antes del consentimiento. La alternativa 2 es una estimacion `[Probable]`: no distingue rechazo de bloqueo, y se contrasta con la conciliacion V9.

Todo KPI de analitica se reporta con su cobertura (K17): la medicion es de la poblacion que consiente, no de todo el trafico. Para tamanos de trafico y tendencias globales se usa la fuente del servidor (logs agregados, sin PII).

### 4.2 Umbrales de frescura de los datos mostrados

Principio: sin fuente y fecha, no se publica; si el dato supera el umbral, se muestra "Ultimo dato disponible: {fecha}" o no se muestra ([[Narrativa-y-UX]] 4.4; [[Copy - UVP Voz y Pilares]] 4.5). Los umbrales abajo son **propuestos**; la LMD los ratifica con cada responsable de dato `[por confirmar]`.

| Dato mostrado | Fuente | Frescura esperada (propuesta) | Umbral a partir del cual se marca como desactualizado | Verificacion |
|---|---|---|---|---|
| Resultados del directorio (provincias, entidades) | API `lmd/v1/directorio` consume METM; `Cache-Control: public, max-age=300, stale-while-revalidate=600` `[Seguro]` | <= 5 min en servidor (max-age 300 s); hasta 15 min con stale-while-revalidate (300 + 600 s) | Respuesta con edad > 15 min o servida desde cache local tras error: chip "ultima consulta guardada el {fecha}"; la LRU del cliente (30 entradas) no debe usarse sin marcar la edad | `directorio_cache_vencida_mostrada`, `meta.frescura` y `meta.actualizado_en` de la respuesta, cabecera `Age` |
| Datos de contacto y autoridad de la entidad (ficha en METM) | METM (sistema de la LMD) | Revision documentada cada 90 dias `[Especulando]`, o actualizacion por solicitud "Reportar un dato incorrecto" | > 180 dias sin revision: etiqueta "Contacto sin revisar desde {fecha}" | Fecha de actualizacion por campo (necesidad del architect, [[Narrativa-y-UX]] 5.13) |
| Estadisticas ICAM | datos.gob.do (2018-2026) `[Seguro]` | Segun la periodicidad declarada en el conjunto | Mas de un periodo declarado sin actualizacion (A3: la fecha de ultima actualizacion debe coincidir con la cobertura) | Fecha de metadatos frente a cobertura |
| Nomina, OAI | datos.gob.do | Mensual / trimestral segun cada conjunto `[por confirmar]` | Periodo mensual vencido (nomina) | Idem |
| Cifras institucionales de la portada | Fuente por indicador (con URL) | Segun la periodicidad de la fuente | Sin fecha de corte: la cifra no se publica (regla dura); con fecha > 1 ciclo de la fuente: "Ultimo dato disponible" | K14 (auditoria trimestral) |
| Noticias | CMS | Al menos 1 al mes (A2 4.02.d) | 0 noticias en el mes: la seccion muestra archivo; si nunca hubo, la seccion no se renderiza | K15 |
| Sellos NORTIC | Estado en OGTIC (verificacion manual) | "Verificado el {fecha}" <= 90 dias `[Especulando]` | Vencido segun OGTIC: el sello se oculta | Campo de vigencia en el CPT (P1-1) |

Telemetria dual para el directorio (informe mensual): K3 y K4 se leen junto con p95 de TTFB y 5xx del servidor y con K1. Una caida de K1 con aumento de K3 o K4 se atribuye primero a infraestructura (disponibilidad del API/METM), no al diseno de la interfaz, hasta descartarlo con los logs. No se declara causalidad sin la prueba formal.

### 4.3 Informe al CIGETIC (A2 5.04.3)

Mensual (propuesta): K1-K10, K16-K17 y evolucion; trimestral: K14-K15; anual: K12-K13 (pruebas de usabilidad). Cada informe declara la cobertura de consentimiento, el periodo y los n por metrica. No se declara tendencia con < 7 dias o con < 30 eventos de exito en la serie. `[Seguro]` como contenido minimo de la norma (visitantes, rebote, fuentes de trafico, rutas de clic, 5.04.3).

---

## 5. Plan de verificacion y herramienta

### 5.1 Plan de verificacion (antes de cualquier activacion en produccion)

Todo se prueba primero en un entorno aislado o de staging (no en produccion) `[Seguro]` por las reglas del proyecto. No se afirma validacion en runtime hasta ejecutarla.

| # | Prueba | Metodo | Criterio de aceptacion |
|---|---|---|---|
| V1 | **Sin consentimiento, nada se carga ni se envia** | Perfil limpio del navegador, DevTools > Network y Application: 0 solicitudes a `googletagmanager.com`, `google-analytics.com` o `analytics.google.com`, 0 cookies de analitica (`_ga`, `_ga_*`), 0 entradas de `localStorage` de analitica antes de la decision; ni siquiera pings de Consent Mode | 0 solicitudes y 0 cookies de medicion hasta `aceptar_medicion` (meta P1-8: "0 cookies antes del consentimiento") |
| V2 | **Rechazo y revocacion** | Elegir "Rechazar"; recargar; navegar 5 paginas; luego revocar tras haber aceptado | Sin eventos ni solicitudes a Google tras el rechazo; tras revocar se actualiza `analytics_storage` a `denied`, se borran las cookies `_ga*` y se dejan de emitir eventos |
| V3 | **Paridad de botones del banner** | Revision visual y de teclado | Dos botones con igual peso visual; operable con teclado y lector de pantalla (B2) |
| V4 | **Disparo unico por accion** | Depurador GA4 (DebugView) o Tag Assistant + consola (`dataLayer`) con un guion manual de F1: provincia, escribir, seleccionar, error simulado, reintento | Un solo evento por accion; sin eventos por tecla; orden correcto |
| V5 | **Esquema, limites y PII** | Prueba automatizada (script de navegador, p. ej. Playwright o consola) que recorre los flujos y valida cada objeto del dataLayer con la lista blanca de parametros | 0 campos fuera de la lista; nombres <= 40 caracteres; <= 25 parametros por evento; valores <= 100 caracteres; 0 coincidencias de patron de correo (`@`), de telefono, de texto libre; `ruta_normalizada` y `page_location` sin `?`; `provincia_one` cumple `^[0-9]{2}$` o `todas` |
| V6 | **Escenarios de error** | Simular 503 / sin red (DevTools offline) / cache vieja / lista vacia | `directorio_error_api`, `directorio_reintento`, `aviso_sin_conexion`, `directorio_sin_resultados` se disparan con los parametros esperados (`frescura` correcto) |
| V7 | **Salida a METM** | Elegir una entidad con teclado y con puntero | `directorio_ficha_apertura` se emite antes de abrir la pestana; el metodo (`teclado`/`puntero`) es correcto |
| V8 | **Contacto y descargas** | Clic en `tel:`, `mailto:`, PDF, XLSX | Eventos emitidos sin el numero, el correo ni la ruta completa; sin duplicados de la medicion mejorada |
| V9 | **Conciliacion de totales** | Contrastar durante 7 dias: eventos `pagina_vista` y sesiones frente a los logs agregados del servidor y, para el directorio, `directorio_busqueda` frente a las solicitudes del endpoint | Discrepancia documentada y explicada (consentimiento, bloqueadores); si > 30% sin explicacion, no se publica el KPI |
| V10 | **Rendimiento de la etiqueta** | Medir LCP y TBT antes y despues; revisar dominios de terceros | Sin degradacion significativa; coherente con A2 5.04.2.ii (terceros al minimo) |
| V11 | **Sin fuga de privacidad en el flujo real** | Revisar cabeceras, parametros de URL y referrers hacia terceros; auditar cookies | Ningun dato personal en URL ni en cabeceras; atributo `Secure` y `SameSite` en las cookies que existan |
| V12 | **QA de datos en produccion (primera semana)** | Revisar el informe en tiempo real y eventos duplicados; confirmar en Admin que las dimensiones y metricas de 3.3 estan registradas | Corte y correccion en 48 h si hay incumplimiento |

La cobertura de A2 5.04.3 y de las pruebas de usabilidad (K12, K13) requiere ademas pruebas moderadas con usuarios, que la telemetria no sustituye.

### 5.2 Herramienta: GA4 (decision tomada)

**Decision del dueno (2026-11-19):** se usa **Google Analytics 4**. Sustituye la recomendacion de Matomo. Al ser un servicio de Google no hay alojamiento propio que decidir. Referencia: [[Decision - Aprobacion ADR Sistema 2026-11-19]].

| Aspecto | Resolucion |
|---|---|
| Carga | Tema padre, `gtag.js` con Consent Mode v2, solo tras consentimiento; no Site Kit hasta auditar ese plugin (estado actual desconocido `[Probable]`; verificar a mano) |
| ID de medicion | Constante de configuracion (`LMD_GA4_MEASUREMENT_ID` `[Probable]` como nombre), fuera de `lmd_portal_options` y fuera del codigo versionado; lo entrega la LMD |
| Consentimiento | Banner propio obligatorio (Ley 172-13); por defecto todo `denied`; solo `analytics_storage` pasa a `granted` al aceptar; senales de publicidad siempre `denied` |
| Privacidad | Sin PII ni texto libre; sin User-ID, Google Signals ni remarketing; URL sin query |
| Informes A2 5.04.3 (visitantes, rebote, fuentes, rutas) | Cubre con informes y exploraciones; exportar para el CIGETIC |
| Riesgos asumidos `[Probable]` | Transferencia internacional de datos (Jurídica valida); medicion solo de quien consiente (K17); muestreo y retencion limitados de la version gratuita en exploraciones |
| Activacion | Nivel 3: crear propiedad y obtener el ID de medicion requieren confirmacion del dueno |

La capa dataLayer de la seccion 3 es independiente de la herramienta.

---

## 6. Que NO aplica y por que

| Elemento | Aplica | Razon |
|---|---|---|
| **Meta Conversions API (CAPI)** y Pixel de Meta | No | No hay paid media ni campanas en Meta `[Probable]` (Perfil 2.2). CAPI exige enviar identificadores (correo o telefono con hash) a un tercero para atribucion publicitaria; es incompatible con el principio 5 (el SHA-256 es solo para deduplicar suscripciones en servidor) y con un portal de gobierno sin audiencias de remarketing |
| **Google Ads / conversiones mejoradas / etiquetas de remarketing** | No | Sin inversion publicitaria. Las conversiones mejoradas envian datos de usuario con hash a Google. No se activan audiencias, remarketing ni listas de clientes; `ad_storage`, `ad_user_data` y `ad_personalization` quedan siempre en `denied` |
| **CAC, ROAS, LTV, break-even** | No | No hay costo de adquisicion ni ingresos. El "resultado" es exito de tarea y calidad del servicio (K1, K12, K13) |
| **Atribucion multicanal y parametros UTM de campana pagada** | Parcial | UTM solo para canales propios (boletin, redes oficiales) cuando existan, sin datos personales; sin modelos de atribucion de pago |
| **Pruebas A/B de anuncios** | No | Sin anuncios. Las variantes de CTA de [[Copy - UVP Voz y Pilares]] se evaluan con pruebas de usabilidad (A2 5.04.1), no con trafico de pago |
| **Mapas de calor y grabacion de sesiones** | No (por ahora) | Capturan comportamiento fino y pueden exponer contenido de formularios; riesgo de privacidad sin beneficio verificable en la ola P1 `[Probable]` |
| **Perfilado de usuarios, ID de usuario, fingerprinting** | No | Contrario a los principios 1, 3 y 4 |
| **Eventos de tamano de texto y contraste** | No | Decision del dueno (2026-11-19): pueden inferir una discapacidad; no se miden |
| **Medicion de `/transparencia` y de la pagina de ficha en METM** | Fuera de alcance | `/transparencia` (Joomla) esta fuera de alcance; METM es un sistema aparte (solo se mide el clic de salida) |
| **Cifras de TTFB/CWV de METM como proxy de lmd.gob.do** | No | No se extrapolan; la linea base del portal se mide en el propio portal (K16) |

---

## 7. Dependencias y pendientes

1. Confirmacion del dueno para activar en produccion (Nivel 3): propiedad GA4, ID de medicion como constante de configuracion y configuracion de 3.3.
2. Jurídica: texto del banner, base legal, transferencia internacional de datos a Google, retencion de logs de busqueda y del contador agregado de decisiones (K17).
3. Verificar a mano si Site Kit / GA4 estan activos hoy (Perfil 5.2); si Site Kit esta activo, desactivarlo o auditarlo antes de cargar GA4 desde el tema.
4. Decision P-UX1 (ficha externa en METM, como se indica en este encargo): este documento asume ficha externa; si cambia a interna, se activan los eventos de contacto en la ficha.
5. Acuerdo con METM (equipo de la LMD) sobre medicion de la ficha y de la campana de referencia, sin compartir datos personales.
6. Implementacion (siguiente etapa): cargador condicionado al consentimiento (Consent Mode v2), lista blanca de parametros y ubicacion de los listeners (`home-portal.js` ya expone los puntos de enganche: cambio de provincia, sugerencias, estado vacio, error con `#lmd-dir-retry`, seleccion de ficha); el directorio debe enviar `codigo_one` (DS-05) y exponer `meta.frescura` para alimentar `provincia_one` y `frescura`.
7. Fechas de corte, responsables y umbrales de frescura de 4.2 ratificados por la LMD.
8. Linea base: ninguna meta numerica (salvo SUS >= 70% y exito >= 80%) hasta completar 90 dias de medicion, con >= 30 eventos de exito por analisis y >= 7 dias.
9. Registrar las dimensiones y metricas de 3.3 en GA4 antes de lanzar (no es retroactivo).

Ninguna accion en produccion. Sin secretos ni IDs de medicion.
