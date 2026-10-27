---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Arquitectura de Datos

## Objetivo

Centralizar la informaciÃ³n municipal de los 393 gobiernos locales.

---

## Componentes

### PostgreSQL

Datos transaccionales.

### PostGIS

InformaciÃ³n geoespacial.

### Redis

Cache distribuido.

### Elasticsearch

BÃºsqueda avanzada.

---

## Fuentes

- SISMAP
- ONE
- JCE
- DIGEIG
- Hacienda
- CÃ¡mara de Cuentas

---

## Principios

- Fuente Ãºnica de verdad
- Datos auditables
- Datos versionables
- IntegraciÃ³n por APIs
