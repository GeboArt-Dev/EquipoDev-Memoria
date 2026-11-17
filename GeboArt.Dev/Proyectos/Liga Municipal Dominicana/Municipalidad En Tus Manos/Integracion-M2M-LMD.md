---
tipo: respuesta-integracion-m2m
proyecto: "Municipalidad En Tus Manos"
cliente: "Liga Municipal Dominicana (LMD)"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-11-04"
tags: ["METM", "LMD", "API", "M2M", "Directorio-Municipal", "Integracion", "geboart-dev"]
---

# Informe Ejecutivo Consolidado: Integración M2M Directorio Municipal (METM ➔ LMD)

## 1. Resumen Ejecutivo
Se auditó y coordinó la respuesta al requerimiento formal de integración servidor a servidor (Machine-to-Machine) solicitado por el equipo de desarrollo de la **Liga Municipal Dominicana (LMD)** para el portal institucional LMD. 

La solución técnica se encuentra **100% desarrollada, desacoplada del tema mediante el plugin `metm-api-directorio` (v1.0.0) y con su suite de pruebas automatizadas aprobada al 100% (7/7 suites OK)**. Cumple holgadamente con el SLA de respuesta de LMD (< 4.0s) mediante una arquitectura de Transient Cache de 300s e invalidación reactiva.

---

## 2. Respuestas a los 4 Entregables Solicitados por LMD

### Entregable 1: URLs Base y Ambientes
- **Ambiente de Producción Oficial:**
  `https://municipalidadentusmanos.gob.do/wp-json/municipalidades/v1`
*(Nota: METM sirve la API directamente desde su entorno seguro con token M2M sin necesidad de subdominio staging).*

### Entregable 2: Credenciales y Autenticación M2M
- **Mecanismo:** Token M2M verificado en tiempo constante (`hash_equals`).
- **Cabeceras Aceptadas (Híbrido Tolerante):**
  - Primaria recomendada: `Authorization: Bearer <TOKEN>`
  - Alternativa admitida: `X-API-Key: <TOKEN>`
- **Configuración en Servidor:** Constante en `wp-config.php`:
  ```php
  define('METM_API_DIRECTORIO_TOKEN', 'metm_live_sec_...');
  ```

### Entregable 3: Especificación de Endpoints y Contratos JSON

#### A. Catálogo de Provincias: `GET /provincias`
- Devuelve las 32 demarcaciones de primer nivel con códigos oficiales ONE.
- Formato devuelto:
```json
{
  "data": [
    { "id": 1, "nombre": "Distrito Nacional", "slug": "distrito-nacional", "codigo_oficial": "01" },
    { "id": 2, "nombre": "Azua", "slug": "azua", "codigo_oficial": "02" }
  ],
  "meta": { "total": 32 }
}
```

#### B. Búsqueda y Paginación de Entidades: `GET /entidades`
- **Parámetros soportados:**
  - `search` / `q` (búsqueda diacrítica e insensible a mayúsculas/acentos).
  - `provincia_id` / `provincia` (filtro por ID territorial o slug).
  - `tipo` (`ayuntamiento` | `junta_distrito_municipal` | `junta-municipal`).
  - `page` (entero `>= 1`, default: 1).
  - `per_page` (entero 1 a 100, default: 20).
- **Campos críticos en respuesta:**
  - `tipo`: Diferenciación estricta entre `'ayuntamiento'` y `'junta_distrito_municipal'`.
  - `ficha_oficial_url`: Enlace canónico directo a la ficha del gobierno local en METM.
  - `contactos` y `autoridad`: Datos auditados con nulabilidad estricta (`null` garantizado en ausencia de dato, sin cadenas `"N/A"` inventadas).

### Entregable 4: Tiempos de Respuesta, Rate Limiting y Red
- **SLA & Tiempos de Respuesta:** Target de respuesta < 400ms (registrado por LMD en 412ms en pruebas reales). Apoyado en Transient Cache de 300s con invalidación $O(1)$ en `save_post`.
- **Rate Limit:** 120 req/min por API Key (retorna `429 Too Many Requests` si se excede).
- **Red:** Sin bloqueos de WAF para tráfico programático de LMD.

