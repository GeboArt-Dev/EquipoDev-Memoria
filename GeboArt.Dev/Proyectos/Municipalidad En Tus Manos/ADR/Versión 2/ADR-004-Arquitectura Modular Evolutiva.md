---
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, adr]
adaptado: 2026-10-26
---

# Arquitectura Modular Evolutiva

## Estado
Aceptado

---
## Fecha
2026-10-23

---
## Decisores

- Arquitecto Principal
- Equipo-Dev

---
# Contexto

Municipalidad Inteligente 5.0 es una plataforma nacional de gobierno local que deberá gestionar:

- Municipios
- Distritos Municipales
- Autoridades
- Presupuestos
- Transparencia
- Indicadores
- Obras
- Participación Ciudadana
- Incidencias
- Información Geoespacial (GIS)
- Inteligencia Artificial

La plataforma se desarrollará inicialmente por un único responsable técnico apoyado por agentes de IA especializados en distintas áreas del ciclo de vida del software.

No existen equipos autónomos responsables de dominios independientes.

La carga estimada de la plataforma, aunque significativa para una aplicación gubernamental, no justifica una arquitectura distribuida compleja desde las primeras fases.

---

# Problema

Una arquitectura basada en microservicios desde el inicio introduce complejidades operativas adicionales:

- API Gateway
- Service Discovery
- Distributed Tracing
- Circuit Breakers
- Messaging Infrastructure
- Distributed Transactions
- Eventual Consistency
- Orquestación de despliegues múltiples
- Observabilidad distribuida

Estas responsabilidades aumentan el costo de mantenimiento y operación sin aportar beneficios proporcionales al contexto actual del proyecto.

---

# Decisión

La plataforma será desarrollada utilizando un modelo de:

## Monolito Modular Orientado a Dominios

La solución se desplegará inicialmente como una única aplicación ejecutable.

Internamente estará organizada en módulos totalmente desacoplados que representen dominios de negocio claramente definidos.

El diseño debe permitir que cualquier módulo pueda ser extraído posteriormente como microservicio sin modificar significativamente la lógica de negocio.

---

# Principios de Implementación

## Separación por Dominios

Cada dominio tendrá límites claramente definidos.

Ejemplos:

```text
municipios
autoridades
transparencia
presupuestos
indicadores
participacion
incidencias
obras
gis
ia
auth
auditoria
```

---

## Encapsulamiento

Cada módulo será propietario de:

- Entidades
- Casos de uso
- Servicios
- DTOs
- Repositorios
- Eventos

Ningún módulo podrá acceder directamente a la implementación interna de otro módulo.

---

## Comunicación Interna

La comunicación entre módulos deberá realizarse mediante:

- Interfaces
- Casos de uso públicos
- Eventos de dominio

No se permitirá acoplamiento directo entre servicios internos.

Incorrecto:

```typescript
MunicipiosService
  -> llama directamente
PresupuestoService
```

Correcto:

```typescript
MunicipiosModule
  -> publica evento
PresupuestoModule
  -> consume evento
```

---

## Diseño para Extracción Futura

Cada módulo debe diseñarse bajo el supuesto de que eventualmente podría convertirse en un microservicio independiente.

Por ello:

- No se compartirán entidades entre dominios.
- No se compartirán repositorios.
- Las dependencias serán mínimas.
- Se favorecerán contratos explícitos.

---

# Arquitectura Objetivo Inicial

```text

┌─────────────────────────────────┐
│                                 │
│      Municipalidad Core         │
│                                 │
├─────────────────────────────────┤
│ Municipios                      │
│ Autoridades                     │
│ Transparencia                   │
│ Presupuestos                    │
│ Indicadores                     │
│ Participación                   │
│ Obras                           │
│ GIS                             │
│ Auditoría                       │
│ Seguridad                       │
│                                 │
└─────────────────────────────────┘

              │
              │
              ▼

┌─────────────────────────────────┐
│       Servicio IA Externo       │
└─────────────────────────────────┘

```

---

# Componentes Separados desde el Inicio

Se aprueba una excepción para componentes con requerimientos muy diferentes al resto de la plataforma.

## Servicio de Inteligencia Artificial

La capa de IA se implementará como servicio independiente.

### Justificación

- Consumo intensivo de recursos.
- Dependencia de modelos externos.
- Ciclo de despliegue independiente.
- Escalabilidad específica.
- Posible uso de GPU.

Arquitectura:

```text
municipalidad-core
        │
        ▼
municipalidad-ai
```

---

## Infraestructura de Búsqueda

El motor de búsqueda será independiente del núcleo de negocio.

Tecnologías aprobadas:

```text
Elasticsearch
OpenSearch
```

### Justificación

La indexación y búsqueda poseen características operativas distintas a las bases transaccionales.

---

# Tecnologías Aprobadas

## Backend

```text
NestJS
TypeScript
```

## Base de Datos

```text
PostgreSQL
PostGIS
```

## Caché
```text
Redis
```
## Búsqueda
```text
Elasticsearch
```

## Autenticación
```text
Keycloak
```

## Contenedores
```text
Docker
```
## Orquestación

```text
Kubernetes
```

---

# Estrategia Evolutiva

## Fase 1

### Fundación

Arquitectura:

```text

Monolito Modular

```

Objetivo:

Velocidad de desarrollo.

---

## Fase 2

### Escalabilidad Interna

Arquitectura:

```text
Monolito Modular
+
Eventos de Dominio
```

Objetivo:

Reducir acoplamiento.

---

## Fase 3

### Extracción Selectiva

Posibles candidatos:

```text
IA
GIS
Notificaciones
```

Objetivo:

Escalado independiente.

---

## Fase 4

### Arquitectura Híbrida

Arquitectura:

```text
Core Modular
+
Servicios Especializados
```

Objetivo:

Balance entre simplicidad y escalabilidad.

---

# Criterios para Adoptar Microservicios

Un módulo sólo podrá migrarse a microservicio cuando exista evidencia objetiva de al menos una de las siguientes condiciones:

- Necesidad de escalado independiente.
- Cuello de botella comprobado.
- Equipo autónomo responsable.
- Requerimientos tecnológicos incompatibles con el núcleo.
- Despliegues significativamente más frecuentes que el resto del sistema.

---

# Beneficios Esperados

## Técnicos

- Menor complejidad operativa.
- Menor costo de infraestructura.
- Despliegues simplificados.
- Depuración más sencilla.
- Mayor velocidad de desarrollo.

## Organizacionales

- Adecuado para un único desarrollador.
- Compatible con agentes IA especializados.
- Curva de aprendizaje reducida.
- Menor riesgo arquitectónico.

## Estratégicos

- Evolución gradual.
- Escalabilidad futura.
- Conservación de independencia tecnológica.
- Reducción del riesgo de sobreingeniería.

---

# Consecuencias

## Positivas

- Simplicidad operacional.
- Desarrollo acelerado.
- Menor costo.
- Flexibilidad evolutiva.

## Negativas

- Despliegue único.
- Escalado menos granular en etapas tempranas.
- Necesidad de disciplina arquitectónica para mantener límites de dominio.

---

# Resultado

Se adopta una Arquitectura Modular Evolutiva basada en Monolito Modular, con capacidad de migración progresiva hacia servicios independientes cuando los requerimientos del negocio y la operación lo justifiquen.

La plataforma evitará la adopción prematura de microservicios y privilegiará la simplicidad, mantenibilidad y velocidad de evolución.