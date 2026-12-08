/* QA visual automatizada de etiquetas de despacho (ADR 003, sustituto parcial de Q-03).
 * Sirve el CSS/JS reales del repo por HTTP, ejecuta Etiqueta_Despacho.js real en Chrome headless (CDP),
 * captura el documento que enviaria al iframe de impresion, y genera PDF + PNG por tamano y caso. */
"use strict";
const http = require("http");
const fs = require("fs");
const path = require("path");
const cp = require("child_process");

const REPO = path.resolve("D:/GeboArt.Dev/Smart Logic Soluctions (SLS)/CapaPresentacionAdmin");
const OUT = __dirname;
const CHROME = process.env.QA_BROWSER || "C:/Program Files/Google/Chrome/Application/chrome.exe";
const TAG = process.env.QA_TAG || "chrome";
const PORT = 8775 + (TAG === "edge" ? 1 : 0);
const DBG = 9343 + (TAG === "edge" ? 1 : 0);

const TIPOS_MIME = { ".css": "text/css", ".js": "application/javascript", ".webp": "image/webp", ".html": "text/html; charset=utf-8", ".png": "image/png" };
let capturado = "";

function partialHtml() {
    let s = fs.readFileSync(path.join(REPO, "Views/Home_Empresas/_Etiqueta_Despacho.cshtml"), "utf8");
    s = s.replace(/@\*[\s\S]*?\*@/g, "").replace(/~\//g, "/");
    return s;
}

const server = http.createServer((req, res) => {
    const url = new URL(req.url, "http://localhost");
    const p = decodeURIComponent(url.pathname);
    if (p === "/vista/Parcial") { res.writeHead(200, { "content-type": "text/html; charset=utf-8" }); return res.end(partialHtml()); }
    if (p === "/__print" && req.method === "POST") {
        let b = ""; req.on("data", (d) => (b += d)); req.on("end", () => { capturado = b; res.writeHead(204); res.end(); }); return;
    }
    if (p === "/__print.html") { res.writeHead(200, { "content-type": "text/html; charset=utf-8" }); return res.end(capturado); }
    if (p === "/harness.html") { res.writeHead(200, { "content-type": "text/html; charset=utf-8" }); return res.end(fs.readFileSync(path.join(OUT, "harness.html"))); }
    const f = path.join(REPO, p);
    if (f.startsWith(REPO) && fs.existsSync(f) && fs.statSync(f).isFile()) {
        res.writeHead(200, { "content-type": TIPOS_MIME[path.extname(f)] || "application/octet-stream", "cache-control": "no-store" });
        return fs.createReadStream(f).pipe(res);
    }
    res.writeHead(404); res.end("404 " + p);
});

/* ---------- CDP minimo ---------- */
function cdpConectar(wsUrl) {
    return new Promise((ok, err) => {
        const ws = new WebSocket(wsUrl); let id = 0; const pend = new Map(); const eventos = [];
        ws.onopen = () => ok({
            send(method, params = {}) { return new Promise((r, j) => { const i = ++id; pend.set(i, { r, j, method }); ws.send(JSON.stringify({ id: i, method, params })); }); },
            on(fn) { eventos.push(fn); }, close() { ws.close(); }
        });
        ws.onerror = err;
        ws.onmessage = (m) => { const d = JSON.parse(m.data); if (d.id && pend.has(d.id)) { const { r, j, method } = pend.get(d.id); pend.delete(d.id); d.error ? j(new Error(method + ": " + d.error.message)) : r(d.result); } else eventos.forEach((f) => f(d)); };
    });
}
const dormir = (ms) => new Promise((r) => setTimeout(r, ms));

async function nuevaPestana() {
    const t = await (await fetch(`http://127.0.0.1:${DBG}/json/new?about:blank`, { method: "PUT" })).json();
    return cdpConectar(t.webSocketDebuggerUrl);
}
async function evaluar(c, expr) {
    const r = await c.send("Runtime.evaluate", { expression: expr, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) throw new Error("JS: " + JSON.stringify(r.exceptionDetails.exception && r.exceptionDetails.exception.description || r.exceptionDetails.text));
    return r.result.value;
}
async function navegar(c, url) {
    await c.send("Page.enable"); await c.send("Runtime.enable"); c.on((d)=>{ if(d.method==="Runtime.exceptionThrown") console.log("PAGE EXC", JSON.stringify(d.params.exceptionDetails.exception&&d.params.exceptionDetails.exception.description||d.params.exceptionDetails.text).slice(0,300)); if(d.method==="Runtime.consoleAPICalled") console.log("CONSOLE", JSON.stringify(d.params.args.map(a=>a.value)).slice(0,200)); });
    const cargado = new Promise((ok) => c.on((d) => { if (d.method === "Page.loadEventFired") ok(); }));
    await c.send("Page.navigate", { url });
    await Promise.race([cargado, dormir(8000)]);
    for (let i = 0; i < 60 && url.includes("harness"); i++) { try { if (await evaluar(c, `document.readyState === "complete" && typeof EtiquetaDespacho !== "undefined"`)) break; } catch (e) {} await dormir(250); }
}

(async () => {
    await new Promise((r) => server.listen(PORT, "127.0.0.1", r));
    const perfil = path.join(OUT, "perfil-dbl-" + TAG);
    fs.rmSync(perfil, { recursive: true, force: true });
    const proc = cp.spawn(CHROME, ["--headless=new", `--remote-debugging-port=${DBG}`, `--user-data-dir=${perfil}`, "--no-first-run", "--disable-gpu", "about:blank"], { stdio: "ignore" });
    for (let i = 0; i < 50; i++) { try { await fetch(`http://127.0.0.1:${DBG}/json/version`); break; } catch { await dormir(200); } }
    const f = { NFACTURA: "FD-000123 ", FECHA: "01/12/2026", CELULAR: "8095550000", CLIENTE: "Maria", DIRECCION: "Calle 1", ZONA: "Naco", DESCRIPCION: "x", NOTA: "n", TOTAL: 1500, PAGO: 500, RUTA_IMAGEN: "~/Imagenes/Logo2.webp" };
    try {
        const c = await nuevaPestana();
        await navegar(c, `http://127.0.0.1:${PORT}/harness.html`);
        const out = [];
        for (let k = 1; k <= 3; k++) {
            await evaluar(c, `window.__error=null; window.__capturado=null; window.__abrir('DOMICILIO', ${JSON.stringify(f)}); true`);
            for (let i = 0; i < 40; i++) { if (await evaluar(c, `!!document.querySelector('[data-etq-ui="imprimir"]') && !document.querySelector('[data-etq-ui="imprimir"]').disabled && document.querySelector('.etq-modal.show')!==null`)) break; await dormir(150); }
            await dormir(400);
            await evaluar(c, `EtiquetaDespacho.Imprimir(); true`);
            for (let i = 0; i < 50; i++) { if (await evaluar(c, `window.__capturado !== null`)) break; await dormir(100); }
            await dormir(600);
            out.push(await evaluar(c, `({ k:${k}, capturado: window.__capturado!==null, tieneLink: /<link[^>]+Etiqueta_Despacho\.css/.test(window.__capturado||''), tieneHoja: /data-etq-hoja/.test(window.__capturado||''), error: window.__error, iframes: document.querySelectorAll('iframe').length, modalAbierto: document.querySelector('.etq-modal.show')!==null })`));
        }
        // doble clic rapido: 2 Imprimir seguidos sin esperar
        await evaluar(c, `window.__error=null; window.__capturado=null; window.__abrir('DOMICILIO', ${JSON.stringify(f)}); true`);
        await dormir(1200);
        await evaluar(c, `EtiquetaDespacho.Imprimir(); EtiquetaDespacho.Imprimir(); true`);
        await dormir(2500);
        out.push(await evaluar(c, `({ rapido:true, capturado: window.__capturado!==null, error: window.__error, iframes: document.querySelectorAll('iframe').length })`));
        console.log(JSON.stringify(out, null, 1));
    } finally { proc.kill(); server.close(); }
})().catch((e) => { console.error("FALLO", e); process.exit(1); });
