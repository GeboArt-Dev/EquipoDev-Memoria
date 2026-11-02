---
tags: [kelor, aprendizaje]
---

# Aprendizaje: site4now no deja leer fuera del sitio y el smoke no ve detrás de Cloudflare Access

Proyecto: [[KOC]]. Origen: [[Fix - secretos-dentro-del-sitio|Fix - secretos-dentro-del-sitio]] (2026-10-29).

- **Permisos en site4now:** la identidad del pool de cada subsitio solo lee su propia carpeta (`h:\root\home\kelor2023-001\www\<sitio>\`). Un archivo en `www\_secretos\` no se puede leer y el panel no permite cambiar permisos. Los archivos de configuración privados van dentro de la carpeta del sitio (IIS no sirve `.config`), protegidos del sync de msdeploy con `-skip:skipAction=Delete`.
- **Upload frente a Copy:** copiar un archivo con el File Manager conserva los permisos de la carpeta de origen; subirlo con Upload hereda los de la carpeta de destino.
- **`appSettings file=` es silencioso:** si el archivo no existe o no se puede leer, .NET lo ignora sin error. Hay que fallar cerrado al leer la clave (como hace `SecretosConfig`) y no tragarse la excepción en la capa de datos.
- **Smoke test detrás de Cloudflare Access:** cualquier comprobación HTTP desde fuera (workflow o curl) recibe la pantalla de login de Cloudflare, no la app. Un 200/401 no prueba nada. Usar un service token de Cloudflare o comprobar a mano.
- **El sync borra `App_Data`** en staging (no viene en el paquete): no guardar allí nada que deba sobrevivir a un despliegue sin `-skip`.
- **No dar por superado un spike que se omitió:** el verde del workflow no sustituía a T-01.
