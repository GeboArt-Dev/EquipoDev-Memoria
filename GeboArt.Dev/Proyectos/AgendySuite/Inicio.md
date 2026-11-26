---
tags: [AgendySuite, inicio]
---

# AgendySuite - Inicio

Indice del proyecto. Ficha operativa y semaforo general: [[Proyectos/AgendySuite/AgendySuite]].

## Revelacion
- [[Revelacion/Revelacion - Auditoria tecnica cPanel y portabilidad]] - auditoria backend/infra y portabilidad (2026-11-21, backend-dev)
- [[Revelacion/Revelacion - Hosting gratuito produccion]] - decision de hosting gratuito para produccion, pipeline de promocion aprobada y cutover (2026-11-21, architect)
- [[Revelacion/Auditoria-Arquitectura-cPanel]] - auditoria de arquitectura cPanel (2026-11-18)
- [[Revelacion/Auditoria-Backend-cPanel]] - auditoria backend cPanel (2026-11-18)

## Implementacion
- [[Implementacion/Reporte-Implementacion-cPanel]]
- [[Implementacion/Implementacion - footer-bloques-simple]] - frontend ADR 013 F1-F7: Politicas internas en 3 pasos, DocumentFooter con FooterResuelto unico, v0.3.0 (2026-11-25, frontend-dev)

## Specs
- [[Specs/Spec - Migracion hosting Oracle Free]] - migracion de produccion a Oracle Cloud Always Free con pipeline solo de lo aprobado (2026-11-21, product-owner, pendiente de aprobacion)
- [[Specs/Spec - footer-bloques-simple]] - biblioteca simple de bloques de texto y su insercion en los 3 espacios del footer de cotizaciones y facturas (2026-11-25, product-owner, pendiente de aprobacion)

## UX
- [[UX/UX - footer-bloques-simple]] - Politicas internas en 3 zonas (bloques, espacios del pie por Cotizaciones/Facturas, frase central) con vista previa fiel del footer (2026-11-25, ux-designer, spec v2.1)
- [[UX/UX - auditoria-pdf-cotizacion]] - auditoria visual del PDF real CT260000020 (v0.3.2) como cliente final: cortes de seccion, descuento por linea invisible, contraste de comentarios, falta aceptacion/firma; 16 mejoras y top 5 (2026-11-26, ux-designer)

## ADR
- [[ADR/ADR 013 - footer-bloques-simple]] - tablas PA002 (bloques) y PA003 (asignaciones nota/espacio/orden), frase central en PA001, API /api/configuracion/footer, footer resuelto unico para vista interna/PDF/publica y migracion idempotente desde notas legacy (2026-11-25, architect, Aprobado)

## Fixes
- [[Fixes/Fix - Precio abierto en productos]] - flag precio_abierto en productos/servicios y validación en cotizaciones/facturas (2026-11-25)
- [[Implementacion - footer-bloques-precio-abierto-breadcrumbs]]
- [[Fixes/Fix - backend footer-bloques]] - backend ADR 013 B1-B8: PA002/PA003, API /api/configuracion/footer, migracion legacy y desviaciones del contrato (2026-11-25, backend-dev)
- [[Fixes/Fix - IDOR actualizar factura]] - empresa de ActualizarFactura/EmitirFactura tomada del JWT, no del body (2026-11-26, backend-dev)
- [[Fixes/Fix - PDF cortado en Drive]] - PDF de cotizacion truncado a 1 pagina A4 (jsPDF addImage sin paginar, frontend) (2026-11-26, backend-dev)
- [[Fixes/Fix - PDF carta y comentario de items]] - PDF en tamano carta, comentario de item mas ancho y regla nota/descripcion del maestro (backend pendiente: producto_descripcion), v0.3.2 (2026-11-26, frontend-dev)
- [[Fixes/Fix - auditoria-tecnica-pdf-cotizacion]] - auditoria de solo lectura del PDF real CT260000020: imagen JPEG sin texto, cortes partidos en Observaciones/Totales, sin cabecera en p.2, 3 mejoras priorizadas (2026-11-26, frontend-dev)

## QA
- [[QA/QA - footer-bloques-precio-abierto-breadcrumbs]] - APROBADO (2026-11-25, qa-engineer)
- [[QA/QA - footer-bloques-simple]] - APROBADO condicionado (integracion BD y navegador pendientes), ADR 013 v0.3.0 (2026-11-25, qa-engineer)
- [[QA/QA - pdf-cortado-drive]] - APROBADO (hallazgo Medio: pagina final casi en blanco por desborde minimo; prueba real Chrome headless), v0.3.1 (2026-11-26, qa-engineer)
- [[QA/QA - pdf-carta-comentario-items]] - APROBADO (hallazgos Bajos: @page global, a11y de tabla; JOIN sin BD real), v0.3.2 (2026-11-26, qa-engineer)

## Review
- [[Review/Revision - footer-bloques-precio-abierto-breadcrumbs]] - CAMBIOS REQUERIDOS, corregidos en v0.2.0 (2026-11-25, code-reviewer)
