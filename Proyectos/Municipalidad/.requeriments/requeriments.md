# Lineamientos para Codex AI en proyecto WordPress
Este documento define los requisitos técnicos, normativos, de seguridad, rendimiento, SEO y accesibilidad que deben cumplirse en el desarrollo del proyecto.

---

## 🔧 Requisitos técnicos
- WordPress >= 6.0  
- PHP >= 8.1  
- Cumplir con los Estándares de Codificación de WordPress (WPCS)  
- No modificar archivos del núcleo de WordPress  
- Usar únicamente plugins aprobados en la propuesta inicial  
- Compatibilidad con MySQL >= 5.7 o MariaDB >= 10.4  

---

## 🔒 Normativas de seguridad
- Validar y sanitizar todas las entradas de usuario  
- Uso obligatorio de `wp_nonce` en formularios  
- Consultas SQL únicamente mediante `$wpdb->prepare`  
- Cumplir con la normativa RGPD y la Ley de Protección de Datos aplicable  
- Evitar almacenamiento de contraseñas en texto plano  
- Implementar HTTPS en todas las páginas  

---

## 📝 Estilo y documentación
- El código debe incluir comentarios explicativos  
- Nombres de funciones y clases deben ser descriptivos  
- Documentar hooks y filtros utilizados  
- Indentación consistente (4 espacios)  
- Mantener estructura modular y reutilizable  

---

## ⚡ Rendimiento
- Optimizar consultas a la base de datos  
- Uso de transients y caching cuando sea posible  
- Minificar y combinar CSS/JS  
- Evitar carga innecesaria de scripts en páginas no requeridas  
- Imágenes optimizadas (preferiblemente en formato WebP)  
- Compatibilidad con sistemas de caché (ej: WP Super Cache, W3 Total Cache)  

---

## 🌐 SEO
- Uso correcto de etiquetas `<title>` y meta description  
- URLs amigables (permalinks)  
- Etiquetas `alt` en todas las imágenes  
- Estructura semántica con encabezados H1-H6  
- Compatibilidad con plugins SEO (ej: Yoast, RankMath)  
- Generación automática de `sitemap.xml`  

---

## ♿ Accesibilidad
- Cumplir con WCAG 2.1 nivel AA  
- Contraste adecuado en colores  
- Navegación por teclado en menús y formularios  
- Uso de etiquetas ARIA cuando sea necesario  
- Formularios accesibles con labels claros  

---

## 📑 Normativas locales
- Revisar y cumplir la norma:  
  **`requeriments\NORTIC-A2_2023-vPDF12-abril-1.pdf`**  
  *(Norma para el desarrollo y gestión de los portales web y la transparencia de los organismos del Estado Dominicano)*  

---

## 🧩 Plantilla HTML base
Utilizar la plantilla HTML proporcionada:  
**`requeriments\Kit SDD componente y plantilla base [BETA] v.1.0.3`**  
como referencia para componentes básicos del template:
- Header  
- Footer  
- Menús  
- Estructura general de página  

---

## ✅ Consultas y validaciones
- La IA debe validar cada instrucción contra este archivo antes de implementarla  
- La IA debe advertir si una acción contradice estos requisitos  
- La IA debe priorizar soluciones escalables y seguras  