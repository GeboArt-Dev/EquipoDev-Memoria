---
tags: [smart-logic-solutions, review]
---
# Review - Historico estado empresas (#146)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix: [[Fix - Historico estado empresas]] · QA: [[QA - Historico estado empresas]]

Rama `fix/146-historico-estado` (sin commit), base `origin/development` fd8965c (v2.20.2, al día). Diff revisado: `git diff` + archivos nuevos (`Js/Home_E/Home_Empresas_Estados.js`, `Tests/Empresas/estados-empresa-unico.test.js`). 14 archivos. Fecha: 14/12/2026.

## Verificación ejecutada
- Suite node del CI completa (globs de `backend-iis-deploy.yml`, incluido `Tests/Empresas`): **952/952 en verde**.
- C#: sin cambios en `.cs`/`.sql`. No recompilado por el revisor (QA documenta que MSBuild no resuelve NuGet en local). Revisados a mano los tests C# que leen los archivos tocados: `Test_Etiquetas003_Vista_OrdenDeCargaDeScripts` (`IndexOf("Js/Home_E/Home_Empresas.js")` no colisiona con `Home_Empresas_Estados.js`), claves de `Tutor.js` (`Interno: '2026-12-v2203'` cumple `2026-12-v(2[5-9]\d|2\d{3,})` y `\d+`; `Cliente` sin cambio, sigue cumpliendo `v24[5-9]`), `Test_AnticipoEmpresa_Vista_Indicador_Y_Novedades` sin impacto.

## Puntos revisados
- **Tabla única**: `Home_Empresas_Estados.js` es el único mapa de nombres; `PASOS` del Dashboard ya no lleva `nombre`; el reporte quitó la conversión local `'E. CLIENTE' ? 'ENTREGADA'`. Los mapas que quedan (`estados`, `configEstados`) son solo clase/icono, no nombres. OK.
- **Tipos**: DELIVERY (Asignada, Entregada, Recibida por SLS) y ENVIOS (En camino, En terminal) coinciden con los `PASOS` previos del Dashboard; comunes (Sin asignar, Facturada, Despachada, Liquidada, Anulada). Los renders DELIVERY/ENVIOS usan el tipo correcto en Histórico (`Home_Empresas.js:158`, `:824`) y en reporte (`Empresa_Reporte_EstadoEnvios.js:73`, `:150`, `:207`). OK.
- **null / desconocido**: null → `""`; desconocido → tal cual; `hasOwnProperty` evita claves de prototipo. OK.
- **Orden de carga**: `Home_Empresas.cshtml:382` antes de `Home_Empresas.js` y `Home_Empresas_Dashboard.js`; `EmpresaReporte.cshtml:126` antes de `Empresa_Reporte_EstadoEnvios.js` (el parcial se inyecta por AJAX, los scripts viven en la vista padre). Ningún otro archivo carga estos JS (`Home_A_F_D_Consulta.js` tiene su propio `Cargar_Tabla_Factura_Delivery_Consulta`). OK.
- **Filtros/búsqueda/orden**: `data: "ESTADO_TEXTO"` intacto; filtros por estado van por `estado_id` al SP, no por texto. El render devuelve el mismo HTML para todos los tipos: DataTables quita etiquetas y ahora indexa/ordena por el nombre (antes la celda era solo icono, texto vacío), sin regresión. Sin `exportOptions` en las tablas afectadas. Contadores de impresión siguen sobre `ESTADO_TEXTO` crudo. OK.
- **XSS**: `title="${nombre}"` y el `visually-hidden` interpolan sin escapar; para estados conocidos el valor es una constante; un desconocido pasa crudo. Mismo patrón que el `title="${valor}"` previo y `ESTADO_TEXTO` es un enumerado escrito por los SP (`CASE ... 'LIQUIDADA' ELSE F.ESTADO_TEXTO`), no entrada de usuario. No bloqueante (Menor 1).
- **CI**: glob `Tests/Empresas/*.test.js` con `Test-Path`, mismo patrón que el resto. OK.
- **csproj**: `<Content Include="Js\Home_E\Home_Empresas_Estados.js" />` presente (se publica). OK.
- **AGENTS.md**: novedad 2.20.3 en `Notas_Version.js` en lenguaje sencillo con «Dónde:», `para: ["Cliente","Interno"]`; el aviso usa la clave `notas-2.20.3` cuando hay nota vigente, así que Cliente también lo ve aunque su clave de `NOVEDADES` no cambie. Tests sin versión fija. README con entrada v2.20.3 (9 pruebas nuevas, 952 JS). Sin atribución a IA. OK.

## Hallazgos
- Bloqueantes: 0
- Mayores: 0
- [Menor 1] `CapaPresentacionAdmin/Js/Home_E/Home_Empresas_Estados.js:22` - un estado desconocido se devuelve crudo y se interpola sin escapar en `title` y `<span class="visually-hidden">` (`Home_Empresas.js:158/:163`, `:824/:829`; `Empresa_Reporte_EstadoEnvios.js:73-74`, `:150-151`, `:207`). | Impacto: bajo, valor de BD controlado y patrón previo. | Solución: escapar en el retorno de desconocidos, p. ej. `return String(estado).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; });`, o aplicar `$.fn.dataTable.render.text().display(nombre)` en los renders.
- [Menor 2] `CapaPresentacionAdmin/Js/Home_E/Home_Empresas.js:158` y `:824`, `Js/Empresas/Empresa_Reporte_EstadoEnvios.js:73`, `:150`, `:207` - llamada directa a `nombreEstadoEmpresa` sin respaldo (el Dashboard sí lo tiene); si el script no se publica, `ReferenceError` deja la tabla sin pintar. | Impacto: bajo, orden de carga y csproj cubiertos por test. | Solución: `const nombre = typeof nombreEstadoEmpresa === 'function' ? nombreEstadoEmpresa(valor, 'DELIVERY') : (valor || '');`.
- [Menor 3] `.github/workflows/backend-iis-deploy.yml:266` - el mensaje de `throw` no lista `Tests/Empresas` (ni Recepcion, CierreCaja, Ordenes; previo). | Impacto: cosmético en el log de fallo. | Solución: `throw "Unit tests ($($pruebas -join ', ')) failed with exit code $LASTEXITCODE"`.

## Veredicto
**APROBADO (LISTO PARA MERGE)**. 0 bloqueantes, 0 mayores, 3 menores no bloqueantes. Commit sugerido de tipo `fix(...)` (parche 2.20.3, coherente con la nota). Tras el release del CI, `git pull --tags`.
