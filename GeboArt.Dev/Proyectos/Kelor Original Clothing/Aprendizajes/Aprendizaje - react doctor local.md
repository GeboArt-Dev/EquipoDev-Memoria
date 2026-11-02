---
tags: [kelor-original-clothing, aprendizaje]
---

# Aprendizaje - React Doctor en local

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]

- El frontend no declara `react-doctor` en `package.json`; los scripts y el hook usan `npx react-doctor@latest`. El hook de commit avisa de regresiones pero no bloquea, y el PR lo revisa con el check de React Doctor.
- Para revisarlo antes de subir: `npx --offline react-doctor --scope changed --base development` (usa la copia de la caché de `npx`; el dueño la dejó instalada el 2026-11-02).
- Las excepciones justificadas se documentan con `// react-doctor-disable-next-line <regla>` y un comentario que explique por qué.
