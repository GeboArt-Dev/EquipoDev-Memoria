---
tags: [Municipalidad, review, rendimiento]
fecha: 2026-11-04
estado: aprobado-alcance-local
---
# Review - Rendimiento de recursos frontend
[[Municipalidad En Tus Manos 1]]

## Veredicto
Sin hallazgos bloqueantes en el parche acotado revisado. Aprobado para commit local; no constituye aprobación de despliegue ni certificación de WordPress en ejecución.

## Revisión independiente
- Diff PHP: parent-style conserva handle como alias dependiente de style; no duplica URL CSS.
- Bootstrap CDN 5.1.3 conserva global y proveedor; mainjs, app y filtros declaran dependencia explícita. Webpack trata Bootstrap como externo.
- Google Charts se registra en get_footer, antes de wp_footer, con el mismo contexto how_i_am que su único consumidor en footer. Incluye páginas y fichas que establecen ese contexto.
- Build ejecutado por reviewer: npm run build:js, webpack satisfactorio. Bundle 78935 a 401 bytes sin comprimir; source map contiene main.js y externo Bootstrap, no implementación duplicada.
- node --check del build y webpack; coherencia versión paquete/lock/root 4.3.30; git diff --check sin errores.
- No cambio de consultas, datos, autenticación ni endpoints; no se introducen entradas externas ni secretos. Dependencias y código existente fuera del diff no fueron auditados integralmente.

## QA y límites
QA independiente informó harness PHP, lint, build y ejecución VM del bundle aprobados. Los tests aislados no sustituyen smoke en navegador. metm.local no responde y no se desplegó parche. La mediana TTFB pública de 3 GET fue 10.039 s, sin atribución causal a PHP; no se midió mejora posterior ni Core Web Vitals.

## Siguiente prioridad
Investigar servidor, caché y consultas para explicar TTFB; validar mapas, filtros, fichas, gráficos, menús y descargo en WordPress activo antes de producción.
