---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Modelo Geoespacial

## Objetivo

Gestionar informaciÃ³n territorial usando PostGIS.

---

# Municipios

## Tabla

municipios_geom

```sql
id uuid

municipio_id uuid

geom geometry(MULTIPOLYGON,4326)
```

---

# Distritos

## Tabla

distritos_geom

```sql
id uuid

distrito_id uuid

geom geometry(MULTIPOLYGON,4326)
```

---

# Obras

## Tabla

obras_geom

```sql
id uuid

obra_id uuid

geom geometry(POINT,4326)
```

---

# Incidencias

## Tabla

incidencias_geom

```sql
id uuid

incidencia_id uuid

geom geometry(POINT,4326)
```

---

# Ãndices

```sql
CREATE INDEX idx_geom
ON municipios_geom
USING GIST(geom);
```

---

# Sistema de Referencia

SRID:

```text
EPSG:4326
```

EstÃ¡ndar compatible con:

- Google Maps
- OpenStreetMap
- Mapbox
