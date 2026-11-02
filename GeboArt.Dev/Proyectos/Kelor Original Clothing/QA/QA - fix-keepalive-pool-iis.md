---
tags: [kelor-original-clothing, qa]
---

# QA - fix keepalive pool IIS (v1.3.2)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]
Contexto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - pool iis compartido se duerme|Aprendizaje - pool iis compartido se duerme]]

Fecha: 2026-10-30. Rama `fix/keepalive-pool-iis` (sin commit), frontend v1.3.2. Flujo /fix: validación de no regresión. Comprobación única, sin esperas largas ni polling.

## Entorno de prueba

- `npm run build` y `node .next/standalone/server.js` (con `.next/static` y `public` copiados al standalone), puerto 4100, `NODE_ENV=production`, `BACKEND_TARGET=remotehost`.
- Backend simulado (mock Node local, puerto 4101): responde `/api/public/config` con `locales` y `defaultLocale`; el resto devuelve 503 para forzar los fallbacks locales (diccionarios, catálogo vacío).
- Proxy contador (puerto 4102) delante del frontend: `KEEPALIVE_URL=http://127.0.0.1:4102/api/keepalive`, `KEEPALIVE_ALLOWED_HOSTS=127.0.0.1:4102`, `KEEPALIVE_INTERVAL_MS=2000`. Cuenta los pings y reenvía a la ruta real.
- No se leyó `.env`. Sin backend real: `/es` y el catálogo se validan con datos vacíos del mock.

## Resultados

| Verificación | Prueba | Resultado |
|---|---|---|
| `npm run test:ci` | 104 suites, 749 tests, todo en verde (37 s) | OK |
| Build | `npm run build` termina bien; ruta `/api/keepalive` dinámica | OK |
| (a) Pings repetidos | Con intervalo 2 s: 5 pings en ventana de 10 s (otra ejecución: 5; con 1 s: 3 en 4 s) | OK |
| (b) `/api/keepalive` | 200, `cache-control: no-store`, `content-type: application/json`, cuerpo `{"ok":true}`; sin `location` ni URLs internas en cabeceras/cuerpo | OK |
| (c) URL inválida | `javascript:`, credenciales, host no permitido (x2): servidor arranca, `/es` 200, 0 pings, un único aviso genérico (`KEEPALIVE_URL rechazada...`) que no imprime la URL ni las credenciales | OK |
| (d) Sin `KEEPALIVE_URL` | 0 pings, 0 avisos, `/es` 200 | OK |
| (e) Resto sin cambios | `/` 307 a `/es`; `/es` 200; `/es/catalogo` 200 (catálogo vacío por mock); `/_next/image` con `Accept: image/jpeg` devuelve `image/webp` (fix 1.3.1 intacto) | OK |
| (f) Cierre | Con keepalive activo, SIGTERM emulado en proceso: salida a 1 ms, código 143, sin quedar colgado por el temporizador (`unref`) | OK |
| Throttle / amplificador | 40 llamadas seguidas a `/api/keepalive` y 5 pings en 10 s: llamadas al backend (`/api/public/config`) = 0 dentro de la ventana de 30 s; 1 por ventana en las demás ejecuciones | OK |

## Revisión de la ruta como amplificador

- `lastUpstreamCallAt` se fija de forma síncrona antes del `await`, por lo que peticiones concurrentes no pasan el throttle a la vez.
- Máximo 1 llamada al backend cada 30 s por proceso, con timeout de 5 s, sin propagar errores ni datos del backend (respuesta fija `{"ok":true}`).
- Destino fijo (`SERVER_API_BASE_URL` + ruta constante): no hay parámetros de entrada que controlen la URL (sin SSRF).
- Límite: la ruta responde sin throttle a las llamadas entrantes (es barata y sin trabajo propio), solo se limita el efecto sobre el backend.

## Observaciones y límites

- Pruebas en Windows: el cierre (f) se verificó emitiendo SIGTERM dentro del proceso, no con una parada real de IIS/httpPlatformHandler. `taskkill` es siempre forzado en Windows.
- No se midió el efecto real sobre el idle timeout del pool (requiere el despliegue con la URL pública detrás de Cloudflare, como indica el comentario de `keepalive.ts`). Pendiente de comprobar en `development-test` tras desplegar: que la primera visita deje de tardar ~12 s tras 20+ min de inactividad.
- Caveat de entorno: la caché de datos de Next (`.next/standalone/.next/cache`) guardó respuestas erróneas de mis primeras pruebas y causó 500 en `/es`; se eliminó ese directorio (artefacto de la prueba) y los 500 desaparecieron. No es un defecto del parche.
- Procesos de prueba (frontend, mock y proxy) detenidos por PID; ningún puerto 4100-4102 queda en escucha.

## Bugs encontrados

Ninguno.

## Veredicto

**APROBADO**
