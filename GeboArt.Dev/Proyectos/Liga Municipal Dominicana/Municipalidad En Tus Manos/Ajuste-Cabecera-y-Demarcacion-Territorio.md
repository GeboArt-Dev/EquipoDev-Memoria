# 🏛️ DEPURACIÓN DE CABECERA Y REUBICACIÓN DE DEMARCACIÓN (v4.3.53)
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha:** 25 de Noviembre de 2026  
**Equipo Técnico:** Frontend Developer, Backend Developer, QA Engineer, AI COO  

---

### 1. Cambios de Diseño y UX Implementados

#### A. Eliminación del Badge Redundante
- Se retiró `.badge-entity-type` (*"DISTRITO MUNICIPAL"* / *"MUNICIPIO"*) de la cabecera en `parts/single-ayuntamiento.php` y `parts/single-junta-municipal.php`.
- El título del post ya especifica formalmente qué tipo de entidad es (ej: *"Hato Viejo (D.M.)"* o *"Municipio de Oviedo"*).

#### B. Cabecera Despejada y Elegante
- Se retiró el botón de Google Maps de la cabecera territorial.
- La cabecera ahora muestra exclusivamente el **escudo heráldico** y el **nombre oficial de la entidad**, perfectamente centrados verticalmente (`margin: 0;`).

#### C. Reubicación del Enlace de Demarcación Perimetral
- El enlace de Google Maps que dibuja los límites territoriales perimetrales se trasladó a su lugar natural: la **pestaña TERRITORIO**, dentro de la tarjeta **"Localización geográfica"**.
- Se incorporó un botón estilizado accesible `.btn-map-demarcation`:
  - Texto: *"Ver demarcación y límites en Google Maps"* con iconos `<i class="fas fa-map-marked-alt"></i>` y `<i class="fas fa-external-link-alt"></i>`.
  - Abre en una pestaña nueva la delimitación geográfica oficial de Google Maps.

---

### 2. Release Publicado
- **Versión:** `v4.3.53`
- **GitHub Release:** https://github.com/Liga-Municipal-Dominicana/municipalidad/releases/tag/v4.3.53
- **Pruebas:** 28/28 suites unitarias pasando en verde (100% OK).
