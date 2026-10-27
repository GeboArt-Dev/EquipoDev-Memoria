---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Indexing Strategy

## PostgreSQL

Todas las FK deberÃ¡n tener Ã­ndices.

---

## PostGIS

Usar:

GIST

para geometrÃ­as.

---

## Elasticsearch

IndexaciÃ³n por:

- Municipio
- Provincia
- AÃ±o
- Tipo de Documento
