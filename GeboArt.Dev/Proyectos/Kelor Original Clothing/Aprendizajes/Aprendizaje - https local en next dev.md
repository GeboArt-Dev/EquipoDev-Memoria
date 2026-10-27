---
tags: [kelor, aprendizaje]
tipo: aprendizaje
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Aprendizaje: HTTPS local en `next dev` (Next.js 16, Turbopack)

- **Fecha**: 2026-10-26
- **Archivos**: `frontend/scripts/dev-https.mjs`, `frontend/next.config.js`, script `dev` en `package.json`.

## Qué había y qué fallaba
- `next dev --experimental-https` reutilizaba un certificado de mkcert de `certificates/` válido solo para `localhost`, `127.0.0.1` y `::1`. El acceso por la IP de red (`https://10.0.9.3:3000`, la dirección "Network" que muestra Next) fallaba en el TLS.
- `next.config.js` ponía `NODE_TLS_REJECT_UNAUTHORIZED=0` en desarrollo, lo que desactiva la verificación TLS de todas las llamadas del servidor. Node avisa de que es inseguro.

## Solución
`npm run dev` ejecuta `scripts/dev-https.mjs`, que:
1. Comprueba que el certificado cubra `localhost`, `127.0.0.1`, `::1` y las IPv4 de red. Si no, lo regenera con mkcert.
2. Crea `certificates/dev-ca-bundle.pem` con la CA de mkcert y `iis_express.pem`.
3. Lanza `next dev` con `--experimental-https-key`, `--experimental-https-cert` y `--experimental-https-ca <bundle>`.

## Lecciones
- **Next sustituye `NODE_EXTRA_CA_CERTS`:** al pasar key/cert, Next asigna a `NODE_EXTRA_CA_CERTS` del proceso servidor el valor de `--experimental-https-ca` (ver `next/dist/cli/next-dev.js`). Si no se pasa esa opción, la variable queda vacía aunque se haya definido en el entorno.
- **curl de Git para Windows usa Schannel**, que exige comprobar la revocación. Los certificados de mkcert no tienen CRL, así que para probarlos hace falta `--ssl-no-revoke`. Los navegadores no tienen este problema.
- **Antes de lanzar un servidor de prueba**, mirar qué proceso ocupa el puerto. En esta sesión se detuvo por error el servidor del dueño al limpiar el puerto 3000. Solo hay que detener procesos propios, identificados por PID.

Proyecto: [[KOC]]
