---
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, adr]
adaptado: 2026-10-26
---

# ADR-003

## Título

Cloud Agnostic

## Estado

Aceptado

---

## Contexto

Las plataformas gubernamentales suelen tener períodos extensos de operación y múltiples cambios tecnológicos.

---

## Decisión

Evitar el acoplamiento con servicios exclusivos de un proveedor.

---

## Estrategia

Utilizar:

- Docker

- Kubernetes

- PostgreSQL

- Kafka

- Keycloak

---

## Compatibilidad

### Nube Pública

- AWS

- Azure

- GCP

### Nube Privada

- OpenStack

### Datacenter Propio

- Infraestructura Institucional

---

## Beneficios

- Libertad tecnológica.

- Negociación flexible.

- Portabilidad.