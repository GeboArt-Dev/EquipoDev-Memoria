---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - LocalMenu no debe cambiar tema

Fecha: 2026-05-27

## EXPLORE
- Revisar `frontend/components/localemenu.tsx` y `frontend/components/themetoggle.tsx`.
- Validar si al abrir menú se monta `ThemeToggle` y ejecuta sincronización de tema.
- Confirmar que el primer montaje no debe mutar apariencia global.

## PLAN
- Mantener `LocalMenu (GlobalIcon)` como acción de apertura/cierre de menú exclusivamente.
- Ajuste mínimo en `ThemeToggle` para que el tema inicial sea el tema actual del documento, no el del sistema, cuando no hay preferencia guardada.
- Preservar comportamiento de cambio automático por sistema solo después de que el componente conozca que no hay preferencia y sin forzar mutación al abrir menú.

## IMPLEMENT
- Modificar `getInitialTheme()` en `frontend/components/themetoggle.tsx` para usar como fuente primaria el estado real del documento.
- Evitar que el primer render de `ThemeToggle` altere la clase `dark` por abrir `LocalMenu`.
- Mantener intacta la interacción explícita del botón `Tema`.

## VALIDACION
- Verificar por inspección de código que `LocalMenu` solo alterna `open`.
- Verificar que `ThemeToggle` no fuerce dark/light al primer montaje por apertura de menú.
- Ejecutar lint puntual del archivo si aplica.

## COMMIT
- Pendiente de tu confirmación.

## UPDATE README
- Actualizar `frontend/README.*` con entrada técnica del cambio tras confirmar validación.
