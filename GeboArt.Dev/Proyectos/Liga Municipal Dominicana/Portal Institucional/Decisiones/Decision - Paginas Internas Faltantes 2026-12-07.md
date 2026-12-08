---
tags: [portal-institucional-lmd, decision]
fecha: 2026-12-07
---
# Decisión - Páginas Internas Faltantes y Anatomía Común

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - paginas-internas-faltantes]] · UX: [[UX - paginas-internas-faltantes]]

Decisiones cerradas el **2026-12-07** para desbloquear el diseño UX (`ux-designer`), la arquitectura (`architect`) y la implementación en la rama `Development` sin esperar insumos documentales externos (que solo condicionan la publicación final de contenido en producción, Nivel 3).

---

## Decisiones directas del dueño

1. **Máxima autoridad (`Familia 1C`):** El cargo oficial es **`Secretario General`**.
   - Página única: **`Conoce al Secretario General`**, slug `/sobre-nosotros/conoce-al-secretario-general/` (manteniendo el campo de título configurable en plantilla, con valor confirmado `Secretario General`).
   - En la migración a producción (Nivel 3), `/secretario-general/` y `/despacho-del-presidente/` se consolidan/redirigen en 1 salto (301) hacia `/sobre-nosotros/conoce-al-secretario-general/`.
2. **`Dependencias` e `ICAM` (`Familia 1B` / `Familia 2B`):** **`ICAM` es un servicio interno** (permanece en Familia 2B, `/servicios/icam/`).
   - No se crea ni publica página `Dependencias` en el menú actual (NORTIC A2 4.02.a condicional / A2 4.01.h cero secciones vacías).
   - La plantilla `Familia 1B` conserva el soporte reutilizable por si en el futuro existen organismos supervisados.
3. **Etiqueta en menú principal:** **`Contacto`** (confirmado por el dueño).
4. **Rutas `/extensiones/` y `/foro/`:**
   - **`/extensiones/` se retira** (salir de navegación pública y despublicar / 301 a `/contacto/` cuando se ejecute Nivel 3 en producción, mitigando exposición de datos personales bajo Ley 172-13).
   - **`/foro/` se mantiene** (permanece en navegación y portal; unificar `/Comunidad/Foro/` -> `/foro/` en 1 salto; las reglas de moderación quedan registradas únicamente como observación operativa para NORTIC E1:2026, sin retirar la ruta).

---

## Decisiones investigadas y tomadas

5. **Ubicación de `Datos abiertos`:** Bajo **`Servicios` (nivel II del menú principal)**, reforzado desde la tarjeta de portada y desde `plantilla-transparencia.php`, sin tocar `/transparencia/` (Joomla).
   - *Base normativa:* NORTIC A2:2023 4.01.a/4.02 fija los ítems de nivel I y 3.02.g limita a 2 niveles; NORTIC A3-2:2018 (R09) resguarda `/transparencia/index.php/datos-abiertos` en Joomla sin alterarlo hasta renovar A3 (2027-04-01).
6. **Enlaces legales en la columna `INFÓRMESE` del pie (`child/footer.php` y padre):** Mostrar todos los enlaces asignados y publicados de `enlaces_legales.*` en este orden:
   1. `Términos de uso`
   2. `Política de privacidad`
   3. `Política de cookies`
   4. `Preguntas frecuentes`
   5. `Mapa del sitio`
   6. `Accesibilidad` (`Declaración de accesibilidad`, únicamente cuando deje de estar en borrador tras pruebas reales)
   7. `Cómo publicamos los datos`
   - Cualquier ítem sin página publicada o asignada se omite por completo (cero `href="#"`).
   - `Preferencias de privacidad` solo aparece cuando el banner de consentimiento (ADR 007) esté activo.
   - *Base normativa:* A2 3.02.f, 4.02.g-h, 6.01.i, B2 1.04 y `UX - cabecera-pie-migas-y-herramientas.md` §4.4-4.5.
7. **Canal de corrección de datos (provisional editable, sin SLA inventado):** Enlace configurable desde WordPress que apunta por defecto a la página **`Contacto`** (o a `info@lmd.gob.do` de `Datos Institucionales Oficiales.md` si no está asignada): *"¿Hay algo incorrecto en esta página? Avísenos mediante la página de Contacto."*
   - El plazo de respuesta en `Cómo publicamos los datos` es un campo opcional que se omite mientras el CIGETIC no fije un SLA oficial.

---

## Impacto en artefactos
- Actualizada [[Spec - paginas-internas-faltantes]] (`estado: lista para UX y ADR (decisiones cerradas 2026-12-07)`).
- Sin cambios en el repositorio de código; listo para `ux-designer` (`[[UX - paginas-internas-faltantes]]`) y `architect`.
