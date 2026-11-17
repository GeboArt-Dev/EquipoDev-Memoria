# ADR: Normalización Contextual y Dinámica de Medios WhatsApp en Tema Municipalidad

- **Proyecto**: Municipalidad En Tus Manos (METM) - Liga Municipal Dominicana
- **Fecha**: 2026-11-16
- **Estado**: Aprobado por Arquitectura / Listo para Desarrollo
- **Ubicación en Código**: `wp-content/themes/municipalidad/inc/media-sanitizer.php`
- **Autor**: architect & operations-director (Tête Creative Agency / Equipo-Dev)

---

## 1. Ajuste Taxonómico: Descarte de Prefijos Rígidos
Se elimina cualquier prefijo estático como `evidencia-`. En la plataforma METM se cargan imágenes para múltiples naturalezas de contenido: noticias, comunicados, obras, eventos, servicios institucionales, páginas y banners.

Se establece una **Estrategia Contextual en Cascada (Dynamic Context Cascade)**:

```mermaid
flowchart TD
    A["Detectada imagen de WhatsApp"] --> B{"¿Tiene Post Padre asociado?"}
    B -- "Sí" --> C{"¿El post tiene título o slug?"}
    C -- "Sí" --> D["Formato Semántico SEO:<br><b>[cpt]-[slug_resumido]-[fecha]-[hash4].[ext]</b>"]
    C -- "No (Borrador vacío)" --> E["Formato ID:<br><b>[cpt]-post-[id]-[fecha]-[hash4].[ext]</b>"]
    B -- "No (Subida suelta en Medios)" --> F["Formato Institucional Neutro:<br><b>metm-media-[fecha]-[hash4].[ext]</b>"]
```

---

## 2. Reglas de Nomenclatura Dinámica

### Caso 1: Subida dentro de un Post/CPT con Título (Caso habitual)
- **Estructura**: `[cpt_singular]-[slug_titulo_recortado]-[fecha_ymd]-[hash4].[ext]`
- **Mapeo de Tipos**:
  - `noticias` / `post` ➔ `noticia`
  - `obras` ➔ `obra`
  - `eventos` ➔ `evento`
  - `servicios` ➔ `servicio`
  - `page` ➔ `pagina`
- **Ejemplos**:
  - `noticia-inauguracion-parque-municipal-20260920-a7f2.jpeg`
  - `obra-aceras-y-contenes-barahona-20260920-c4e1.jpeg`

### Caso 2: Subida dentro de un Post en borrador sin título
- **Estructura**: `[cpt_singular]-item-[post_id]-[fecha_ymd]-[hash4].[ext]`
- **Ejemplo**: `noticia-item-4028-20260920-a7f2.jpeg`

### Caso 3: Subida directa en la Biblioteca de Medios (`upload.php`)
- **Estructura**: `metm-media-[fecha_ymd]-[hora_hms]-[hash4].[ext]`
- **Ejemplo**: `metm-media-20260920-111532-a7f2.jpeg`

---

## 3. Solución para el Pasivo Histórico: Herramienta Nativa en el Tema

Se descarta el uso de plugins de terceros para no generar bloat ni dependencias. La solución histórica se incorpora en el propio tema `municipalidad`:

1. **Subpágina en el Menú de METM**:
   `admin.php?page=metm-media-cleaner`
2. **Fase 1 - Escaneo Previo (Dry-Run)**:
   Muestra el conteo de imágenes de WhatsApp en la base de datos y una tabla de previsualización:
   `Nombre Actual` ➔ `Nombre Propuesto según Post Padre` (sin alterar nada aún).
3. **Fase 2 - Normalización Transaccional por Lotes (Batch AJAX)**:
   Procesa de 15 en 15 imágenes para evitar timeouts de PHP:
   - Renombra archivo original en `/uploads/`.
   - Renombra cada thumbnail derivado registrado en metadatos.
   - Actualiza `_wp_attached_file` y `_wp_attachment_metadata`.
   - Actualiza las URLs incrustadas en `post_content`.
4. **Soporte WP-CLI para Sysadmin**:
   `wp metm normalize-whatsapp --dry-run`
   `wp metm normalize-whatsapp --batch=50`
