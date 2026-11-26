---
tags: [AgendySuite, implementacion]
fecha: 2026-11-25
autor: frontend-dev
version: "0.3.0"
---
# Implementación frontend - footer por bloques simple (ADR 013, F1-F7)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · ADR: [[ADR 013 - footer-bloques-simple]] · UX: [[UX - footer-bloques-simple]] · Spec: [[Spec - footer-bloques-simple]] · Backend: [[Fix - backend footer-bloques]]

## Archivos
- Nuevos: `frontend/src/components/politicas/{PoliticasInternas,BibliotecaBloques,BloqueModal,ConfirmarEliminarBloque,ConfirmarSalida,EspacioPie,AgregarBloqueMenu,FraseCentralInput,BarraCambiosPendientes,Dialogo}.tsx`, `politicas/estilos.ts`, `frontend/src/utils/footerBorradorLocal.ts`, `frontend/src/__tests__/footer_bloques_simple.test.mjs`, `frontend/src/__tests__/fixtures/footer_resolver.json`.
- Modificados: `utils/documentoUtils.ts` (ESPACIOS_FOOTER, FooterResuelto, resolverFooterLocal, normalizarFrase, contarCaracteres, operaciones de composición, validaciones; se elimina el código ADR 012 salvo el parser legado), `components/DocumentFooter.tsx` (props `footer` / `legacyNotas`), `services/api.ts` (7 funciones del footer), `app/empresas/page.tsx`, `app/cotizaciones/[id]`, `app/facturas/[id]`, `app/v/cotizacion/[token]`, `package.json`/`package-lock.json` (0.3.0), `README.md`, tests de ADR 012 reescritos (`footer_bloques_politicas`, `descuento_porcentaje_footer`, `qa_footer_precio_abierto_breadcrumbs`).

## Resultados
- `node --test frontend/src/__tests__/` 95/95 en verde. `npm run build` OK. `tsc --noEmit` limpio. ESLint: archivos nuevos sin errores; los 5 archivos tocados ya existentes (empresas, cotizaciones/[id], facturas/[id], v/cotizacion, api.ts) tienen los mismos conteos que HEAD (preexistentes).

## Decisiones de implementación
- Diálogos con `<dialog>` nativo (foco atrapado, Esc, foco de retorno); menú Agregar bloque con roles menu/menuitem, flechas, Esc y búsqueda con más de 8 bloques; sin librerías nuevas.
- Footer de documentos: el `FooterResuelto` se pide junto a las demás cargas (Promise.all) para que PDF/impresión lo incluyan; si falla, toast y footer solo con créditos.
- Importación única D-5 en `PoliticasInternas`: lee `localStorage`, crea bloques sin asignar (omite plantillas neutras y duplicados; >1.000 caracteres se avisa y no se importa), luego borra la clave.
- Los ajustes (días de validez, formato de moneda) quedan en una franja propia con su botón "Guardar ajustes" porque el pie se guarda con su barra; los campos `notas_*` ya no se envían ni se leen.
- Fixture compartida `fixtures/footer_resolver.json` para paridad TS/Go (el test Go aún debe consumirla).

## Pendiente / límites
- El diálogo de salida cubre el cambio de pestaña de Mi empresa y `beforeunload`; la navegación por sidebar/breadcrumbs usa Link de Next y no se intercepta.
- QA manual de impresión/PDF y vista pública contra backend real pendiente (qa-engineer).
