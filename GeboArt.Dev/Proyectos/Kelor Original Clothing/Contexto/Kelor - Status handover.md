---
tags: [kelor, handover]
origen: "STATUS_HANDOVER.md"
tipo: contexto
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Status de Alineación con Propuesta (Handover)

Este documento detalla el estado actual del proyecto `kelororiginalclothing.com` en contraste con la propuesta comercial original **PDMW2600000003**. El objetivo es identificar las dependencias, herramientas y funcionalidades que fueron propuestas al cliente, pero que **aún faltan por instalar o implementar**.

## 1. Tecnologías y Librerías Pendientes (Frontend)
Según la propuesta (pág. 4) y la revisión del `package.json`, faltan las siguientes integraciones tecnológicas:

- **Animaciones (Experiencia Premium):** Falta instalar e implementar `framer-motion`.
- **Gestión de Estado Global:** Falta instalar `zustand` o `@reduxjs/toolkit` (actualmente no hay dependencias de estado en `package.json`).
- **Testing y QA:** Faltan por completo las herramientas de testing propuestas (`jest` y `@testing-library/react`). La fase de pruebas parece no haber iniciado.
- **Internacionalización (i18n):** La propuesta recomienda `i18next`. Aunque hay una carpeta `dictionaries` para un approach manual, si se apega estrictamente a la propuesta, falta la librería.
- **Optimización de Imágenes (CDN):** Falta configurar el proveedor final de imágenes propuesto (`Cloudinary` o `ImageKit`).

## 2. Funcionalidades Estratégicas Pendientes
Según la sección "Sugerencias estratégicas" (pág. 5) de la propuesta:

- **Dashboard de métricas:** Falta la implementación del panel administrativo para visualizar "productos más vistos, clics y conversiones". No hay rutas ni componentes para este dashboard en el código actual.
- **Modo catálogo + tienda (Out-of-stock):** Se debe asegurar la lógica que muestra "próximamente" en productos sin stock para mantener el tráfico y SEO. Faltan detalles de si esto está cubierto en el backend/frontend.
- **Accesibilidad (WCAG):** Falta realizar las pruebas de contraste, tabulaciones y lectores de pantalla (Aria-labels) que aseguren la usabilidad universal prometida.

## 3. Configuración del Repositorio (GitHub)
La propuesta menciona especificaciones claras para la organización en GitHub (pág. 5):

- **Issue templates:** Faltan las plantillas predefinidas en `.github/ISSUE_TEMPLATE` para reportar bugs o solicitar mejoras.
- **GitHub Projects:** Es necesario confirmar si el cliente tiene acceso al tablero Kanban acordado.

## Próximos Pasos (Sugeridos)
1. **Instalar y configurar dependencias clave** en el frontend (`npm i framer-motion zustand jest...`).
2. **Desarrollar el Dashboard de métricas**, que es uno de los valores agregados más importantes de la propuesta.
3. **Establecer el entorno de Testing**, ya que la propuesta estipula una fase dedicada exclusivamente a esto (Fase 7 - Pruebas y QA).

---
Proyecto: [[KOC]]
