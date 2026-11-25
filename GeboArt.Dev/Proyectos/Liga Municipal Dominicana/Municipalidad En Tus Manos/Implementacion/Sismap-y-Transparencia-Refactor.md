# Implementación: Sismap Municipal & Optimización de Transparencia

- **Fecha**: 2026-11-25
- **Estado**: Implementado en Local (A la espera de confirmación del usuario para publicación)
- **Branch**: Development

## 1. Ajustes en Página de Transparencia (`/transparencia/`)
1. **DGCP Oficial**: Enlace actualizado exactamente a `https://comunidad.comprasdominicana.gob.do/STS/DGCP/Login.aspx`.
2. **Eliminación de Búsqueda**: Removida la barra de búsqueda de documentos al no disponer de repositorio documental cargado.
3. **Botón PowerBI Compacto**: Reducido de tamaño (`btn-sm`) e integrado en la cabecera junto al título «Tableros Analíticos y Paneles de Datos en Vivo».
4. **Métricas Territoriales Reales**: Sustituido el KPI genérico de «100% Disponibilidad» por las «10 Regiones Únicas de Planificación (RUP Ley 345-22)».
5. **Aclaratoria de API REST**: Se identificaron los endpoints con el badge de requerimiento de autorización previa.

## 2. Automatización SISMAP Municipal
1. **Servicio Centralizado**: `inc/api/services/class-sismap-service.php` (`METM_Sismap_Service`).
   - URLs oficiales:
     - Ayuntamientos: `https://sismap.gob.do/Municipal/Ranking/RankingView?tipoOrganismoID=17`
     - Juntas Distritales: `https://sismap.gob.do/Municipal/Ranking/RankingView?tipoOrganismoID=16`
   - Cache con transients de 24 horas (`DAY_IN_SECONDS`).
   - WP-Cron recurrente diario: `metm_sismap_sync_cron`.
   - Normalización de nombres de municipios y distritos (tolerancia a acentos, mayúsculas y prefijos D.M./Ayuntamiento).
2. **Tarjeta UI Modular**: `parts/shared/card-sismap-ranking.php`.
   - Ubicada en la pestaña **GESTIÓN** de `parts/single-ayuntamiento.php` y `parts/single-junta-municipal.php`.
   - Muestra puntuación porcentual destacada, semáforo de desempeño, posición nacional (`#X de 158` o `#X de 235`), barra de progreso y botón directo al ranking oficial.
3. **Pruebas Unitarias**: Registrado `tests/test-sismap-service.php`, totalizando 30 suites de pruebas ejecutadas al 100% OK.
