---
tags: [AgendySuite, qa]
fecha: 2026-11-25
---
# QA - Estructura de totales documentales
Proyecto: [[AgendySuite]]

Veredicto: comprobaciones funcionales y build aprobadas; cierre visual integral pendiente.

- npm run build en frontend: PASS, TypeScript y 33 paginas generadas.
- node --test frontend/src/__tests__/document_totals.test.mjs frontend/src/__tests__/descuento_porcentaje_footer.test.mjs frontend/src/__tests__/notas_observaciones_item.test.mjs desde raiz: 30/30 PASS.
- npx eslint src/components/DocumentTotals.tsx src/utils/documentoUtils.ts src/__tests__/document_totals.test.mjs: PASS.
- npm run lint global: FAIL, 549 errores y 10317 warnings. Incluye dist_cpanel/.next generado y deuda en paginas, hooks y API. No se corrigio deuda fuera del alcance.
- Siete integraciones inspeccionadas: nuevas/editar/vista cotizacion y factura, vista publica cotizacion. Usan calculos existentes, tasa proviene del detalle u override exento; notas modificatorias mantienen rama anterior.
- Render React prueba orden/signos, caso exacto 99000/60000/39000/7020/46020, ceros y tasa unica/mixta/exenta/desconocida. Total persistido se conserva.
- CUA no disponible (native pipe ausente). Preview aislado headless Edge escritorio muestra alineacion derecha, separadores, etiqueta verde/importe gris/total morado. Captura movil no concluyente por viewport minimo de Edge headless; no certificar responsive desde captura recortada. No se verifico app autenticada, backend real ni PDF exportado.
- Hallazgo previo fuera de alcance: frontend/src/app/facturas/editar/[id]/page.tsx:163 carga tasa_itbis con d.tasa_itbis || 18, convirtiendo cero a 18; el nuevo rotulo refleja ese estado existente. Se informa sin modificar fiscalidad.

No cambios QA en codigo. Sin commit ni deploy. Requiere reviewer independiente.
