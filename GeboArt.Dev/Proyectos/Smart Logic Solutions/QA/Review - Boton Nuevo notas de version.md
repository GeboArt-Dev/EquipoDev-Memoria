---
tags: [SLS, review]
tipo: review
fecha: 2026-12-04
version: 2.2.0
veredicto: APROBADO
---

# Review - Botón Nuevo notas de versión

Proyecto: [[SLS]] · Implementación: [[Implementacion - Boton Nuevo notas de version]]

> Revisión emitida por el subagente `code-reviewer` (solo lectura); persistida por el orquestador.

## Vuelta 1: **CAMBIOS REQUERIDOS**
Verificación: MSBuild Debug 0 errores; tests C# 53/53; `node --test` Etiquetas+Notas 32/32.

- [Bloqueante] `Js/Notas_Version.js:89,96`: no comprueba `window.SLS_ACTUANDO`; en "Actuar como" marca `notas-<versión>` como visto para el usuario suplantado. Solución: como `Tutor.js:477`, no consultar ni marcar si `SLS_ACTUANDO`.
- [Mayor] `Views/Shared/_Menu.cshtml:229` + `Notas_Version.js:54-56`: "SLS vX.Y.Z" queda `hidden` sin notas o sin JS; antes siempre visible (soporte). Solución: siempre visible; sin notas, texto no clicable.
- [Mayor] `Tests/WhatsAppUnitTests.cs:1484`: el test exige nota para la `AppVersion` actual; `bump-version.ps1` sube versión en CI antes de los tests → romperá el pipeline en futuros fix/feat. Solución: comprobar solo que exista alguna entrada de notas válida.
- [Menor] `Notas_Version.js:86-88`: al cerrar el modal el foco cae en `body`. Solución: devolver foco a `$ver` en `hidden.bs.modal`.
- [Menor] `Notas_Version.js:97`: destella también para Delivery aunque la nota 2.2.0 es de etiquetas. Solución: campo opcional `audiencia` por nota.

## Vuelta 2: **APROBADO**
MSBuild Debug: Build succeeded, 0 Warning(s), 0 Error(s). Tests C# 53/53; node 34/34.
- `SLS_ACTUANDO`: no consulta ni marca (`Notas_Version.js` l.53, 85, 93).
- "SLS vX.Y.Z" siempre visible (`_Menu.cshtml:229` deshabilitado; `Notas_Version.js:54` habilita con nota); foco devuelto (l.84).
- Test C# desacoplado de `AppVersion` (nota fija 2.2.0).
- Audiencia: `debeDestellar` (l.40-44) con `window.SLS_TIPO_USUARIO` (`_Layout.cshtml:31`), tests node Cliente/Delivery.
- Etiquetas en un solo ítem: `Notas_Version.js:21-26`, `Tutor.js:442/444` (pedido del dueño).

## Vuelta 3 (feedback del dueño: no se veía): **APROBADO**
MSBuild 0 Warning(s), 0 Error(s); C# 53/53; node 34/34.
- "SLS vX.Y.Z" `<span>` plano (`_Menu.cshtml:229`); pastilla ámbar `fa-gift` con pulso y reduced-motion.
- Caché: `VersionArchivosFilter.Archivo` (`Filters/VersionArchivosFilter.cs:127-139`, preexistente desde 8c2ef4f): rutas fijas, `MapPath` impide salir del sitio, hash cacheado en `ConcurrentDictionary`, fallback a `Version`.
- Fail-open (`Notas_Version.js:93-98`): una sola consulta por carga; en "Actuar como" muestra sin marcar (POST protegido l.85).
- Nota de producto: sin `audiencia` en 2.2.0, también destella para Delivery.

## Vuelta 4 (estilo del dueño, icono info, modal único de Tutor): **APROBADO**
MSBuild 0 Warning(s), 0 Error(s); C# 53/53 (`WhatsAppUnitTests.cs:1472`); node 34/34.
- XSS: `esc()` (`Tutor.js:10`) en notas y fallback `CAMBIOS`; `Notas_Version.js` ya no genera HTML.
- Clave antigua `novedades-2026-12-v220-<tipo>` (7d0d60c) nunca desplegada: sin repetición.
- "Actuar como": sin marcar ni evento (`Tutor.js:477` y `hidden.bs.modal`; `Notas_Version.js:64`).
- Orden de carga `_Layout.cshtml:281-282` correcto; `fa-circle-info` existe (FA6, ya usado en `Delivery/Mensajero.cshtml:201`).
- 21px / 0.6rem: decisión del dueño.
- [Menor, abierto] `Notas_Version.js:49-51`: con un tipo fuera de `CAMBIOS` la pastilla aparece pero no abre nada. Sin impacto hoy (solo Cliente/Interno/Delivery tienen layout).

## Vuelta 5 (botón circular (i), siempre visible, destello hasta ver): **APROBADO**
MSBuild 0 Warning(s), 0 Error(s); C# 53/53; node 36/36.
- Tooltip `placement: "top"`, `container: "body"`, se oculta antes de abrir el modal.
- Halo sin recorte (`Site.css:12131` sin overflow; padding 6px). Reduced-motion: `sls-nuevo-brillo` solo `box-shadow`.
- Menor (vuelta 4) y Nit aplicados después: botón eliminado si `SLS_TIPO_USUARIO` ∉ {Cliente, Interno, Delivery}; tests de `placement`, `sls-nuevo-brillo` y guarda de tipo. Recompilado: 0 Error(s), C# 53/53, node 36/36.

## Vuelta 6 (icono `fa-info`, estado gris visto, punto rojo): **APROBADO**
MSBuild 0 Warning(s), 0 Error(s); C# 53/53; node 38/38.
- Tooltip se actualiza al cambiar de estado: `aplicarTexto` (`Notas_Version.js:63-68`) hace `dispose` y recrea (Bootstrap 5.3.8).
- `fa-info` existe (FA Free 6.5.1 en el bundle).
- Contraste: icono #ced4da sobre #343a40 ≈ 9:1; borde #6c757d ≈ 2.2:1 (no bloquea, el glifo identifica el control).
- Punto rojo `::after` cabe en el padding del pie, sin recorte. XSS OK. Guarda de tipo (`Notas_Version.js:56`) resuelta.
- [Nit, abierto] `Tests/WhatsAppUnitTests.cs:1486` podría comprobar `fa-info`, `.sls-notas-nuevo-btn--nuevo::after` y `tooltip("dispose")`.

Sin problemas (vuelta 1): XSS (`.text()`, `data-version` codificado por Razor), clave ≤ 60 (`CN_Tutorial.cs:33`), `RECORRIDO_PROGRESO` sin efectos laterales, `[ValidarSesion]`, carga en `_Layout`, accesibilidad, CSS con prefijo `sls-notas-*`, csproj, CI, README, "Inicio E." en `Tutor.js`.
