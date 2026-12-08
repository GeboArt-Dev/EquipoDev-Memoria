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
const PORT = 8765 + (TAG === "edge" ? 1 : 0);
const DBG = 9333 + (TAG === "edge" ? 1 : 0);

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

/* ---------- Casos ---------- */
const frase = (base, n) => { let s = ""; while (s.length < n) s += base + " "; return s.slice(0, n).trim(); };
const base = { NFACTURA: "FD-000123            ", FECHA: "01/12/2026", CELULAR: "8095550000", CLIENTE: "María Fernanda Rodríguez", DIRECCION: "Calle Las Palmas #12, Naco, Santo Domingo", ZONA: "Naco", DESCRIPCION: "2 camisas y 1 pantalón", NOTA: "Llamar antes de llegar", TOTAL: 1500, PAGO: 500, RUTA_IMAGEN: "~/Imagenes/Logo2.webp" };
const maximo = { ...base, NFACTURA: "FD-2026-12-0001234 ", CLIENTE: frase("Cliente Con Nombre Muy Largo", 60), DIRECCION: frase("Avenida Winston Churchill esquina Abraham Lincoln edificio torre", 250), ZONA: frase("Piantini Ensanche", 60), DESCRIPCION: frase("Camisas pantalones zapatos", 100), NOTA: frase("Llamar antes de llegar y dejar con el portero", 300), TOTAL: 1234567.89, PAGO: 0.01 };
const CASOS = [
    { id: "dom-cod-parcial", tipo: "DOMICILIO", f: base },
    { id: "dom-pagada", tipo: "DOMICILIO", f: { ...base, PAGO: 1500 } },
    { id: "nacional", tipo: "NACIONAL", f: { ...base, NOTA: "no debe verse", TOTAL: 0, PAGO: 0, DIRECCION: "Santiago - Terminal Metro Express" } },
    { id: "dom-max-cod", tipo: "DOMICILIO", f: maximo },
    { id: "dom-max-pagada", tipo: "DOMICILIO", f: { ...maximo, TOTAL: 1500, PAGO: 1500 } },
    { id: "nac-max", tipo: "NACIONAL", f: { ...maximo, NOTA: "x" } },
    { id: "dom-max-sinespacios", tipo: "DOMICILIO", f: { ...maximo, CLIENTE: "W".repeat(60), DIRECCION: "D".repeat(250), ZONA: "Z".repeat(60), DESCRIPCION: "C".repeat(100), NOTA: "N".repeat(300) } },
    { id: "dom-monto-6cifras", tipo: "DOMICILIO", f: { ...base, TOTAL: 123456, PAGO: 0 } },
    { id: "dom-minimo", tipo: "DOMICILIO", f: { ...base, ZONA: "  ", NOTA: "", DESCRIPCION: "", CELULAR: "", RUTA_IMAGEN: "" } }
];
const TAMANOS = ["3x4", "4x4", "4x6"];
const DIM = { "3x4": [76.2, 101.6], "4x4": [101.6, 101.6], "4x6": [101.6, 152.4] };

const MEDIR = `(() => {
  const h = document.querySelector('[data-etq-hoja]'); const marco = h.querySelector('.etq-marco');
  const mr = marco.getBoundingClientRect(); const hr = h.getBoundingClientRect();
  const fuera = [];
  marco.querySelectorAll('*').forEach(el => {
    if (el.closest('[hidden]')) return; const cs = getComputedStyle(el); if (cs.display === 'none') return;
    const r = el.getBoundingClientRect(); if (!r.width && !r.height) return;
    const tol = 0.75;
    if (r.left < mr.left - tol || r.right > mr.right + tol || r.top < mr.top - tol || r.bottom > mr.bottom + tol)
      fuera.push((el.className && el.className.baseVal === undefined ? el.className : el.tagName) + ' [' + Math.round(r.left-mr.left) + ',' + Math.round(r.top-mr.top) + ',' + Math.round(r.right-mr.right) + ',' + Math.round(r.bottom-mr.bottom) + ']');
  });
  const datos = h.querySelector('.etq-datos'); const dr = datos.getBoundingClientRect();
  const recortados = [];
  [...datos.children].forEach(el => { if (el.hidden) return; const r = el.getBoundingClientRect(); if (r.bottom > dr.bottom + 0.75) recortados.push(el.getAttribute('data-etq-bloque') || el.className); });
  const clamps = {};
  h.querySelectorAll('.etq-clamp').forEach(el => { if (el.closest('[hidden]')) return; const lh = parseFloat(getComputedStyle(el).lineHeight) || el.getBoundingClientRect().height; const k = [...el.classList].find(c => c !== 'etq-clamp'); clamps[k] = { lineas: Math.round(el.clientHeight / lh * 10) / 10, truncado: el.scrollHeight > el.clientHeight + 1 }; });
  const textoFuera = []; h.querySelectorAll('[data-etq-min-pt],.etq-pago__monto,.etq-factura__val,.etq-pill,.etq-pago__rot').forEach(e => { if (e.closest('[hidden]')) return; if (e.scrollWidth > e.clientWidth + 1) textoFuera.push((e.getAttribute('data-etq') || e.className) + ' sw=' + e.scrollWidth + ' cw=' + e.clientWidth); });
  const pagos = h.querySelectorAll('[data-etq-bloque="pago"]:not([hidden])').length;
  const visiblesPago = [...h.querySelectorAll('[data-etq-pago]')].filter(e => !e.hidden).map(e => e.getAttribute('data-etq-pago'));
  const pb = h.querySelector('[data-etq-bloque="pago"]'); const pr = !pb.hidden ? pb.getBoundingClientRect() : null;
  const qr = h.querySelector('.etq-qr').getBoundingClientRect(); const esc = getComputedStyle(document.querySelector('[data-etq-ui="escala-nodo"]')).transform;
  const aviso = document.querySelector('[data-etq-ui="aviso"]'); const m = document.querySelector('.etq-modal .modal-body'); const modalContent = document.querySelector('.etq-modal .modal-content');
  const fsMonto = (() => { const e = h.querySelector('[data-etq="monto"]'); return e && !e.closest('[hidden]') ? parseFloat(getComputedStyle(e).fontSize) * 0.75 : null; })();
  const textoDatos = [...h.querySelectorAll('.etq-dir,.etq-cont,.etq-notas')].filter(e => !e.closest('[hidden]')).map(e => Math.round(parseFloat(getComputedStyle(e).fontSize) * 0.75 * 10) / 10);
  const logos = [...h.querySelectorAll('img')].map(i => ({ vis: !i.hidden, ok: i.complete && i.naturalWidth > 0, w: Math.round(i.getBoundingClientRect().width) }));
  return { textoFuera, fuera, recortados, clamps, pagos, visiblesPago, hojaPx: [Math.round(hr.width), Math.round(hr.height)], escala: esc, aviso: aviso.hidden ? '' : aviso.textContent,
    desbordeMarco: marco.scrollHeight > marco.clientHeight + 1 || marco.scrollWidth > marco.clientWidth + 1, desbordeDatos: datos.scrollHeight > datos.clientHeight + 1,
    pagoDentro: pr ? (pr.bottom <= mr.bottom + 0.75 && pr.top >= mr.top - 0.75) : null, montoPt: fsMonto, textoPt: textoDatos, logos,
    scrollModal: modalContent.scrollHeight > modalContent.clientHeight + 1, scrollBody: m.scrollHeight > m.clientHeight + 1,
    botones: document.querySelector('[data-etq-ui="imprimir-texto"]').textContent, qrMm: Math.round(qr.width / (hr.width / parseFloat(h.dataset.mmAncho || 1)) * 10) / 10 };
})()`;

function contarPaginas(buf) {
    const t = buf.toString("latin1");
    const paginas = (t.match(/\/Type\s*\/Page(?![s\w])/g) || []).length;
    const mb = /\/MediaBox\s*\[\s*0\s+0\s+([\d.]+)\s+([\d.]+)\s*\]/.exec(t);
    return { paginas, ancho: mb ? parseFloat(mb[1]) : null, alto: mb ? parseFloat(mb[2]) : null };
}

(async () => {
    await new Promise((r) => server.listen(PORT, "127.0.0.1", r));
    const perfil = path.join(OUT, "perfil-" + TAG);
    fs.rmSync(perfil, { recursive: true, force: true });
    const proc = cp.spawn(CHROME, ["--headless=new", `--remote-debugging-port=${DBG}`, `--user-data-dir=${perfil}`, "--no-first-run", "--no-default-browser-check", "--disable-gpu", "--hide-scrollbars", "about:blank"], { stdio: "ignore" });
    for (let i = 0; i < 50; i++) { try { await fetch(`http://127.0.0.1:${DBG}/json/version`); break; } catch { await dormir(200); } }
    const resultados = [];
    fs.mkdirSync(path.join(OUT, "pdf"), { recursive: true }); fs.mkdirSync(path.join(OUT, "png"), { recursive: true }); fs.mkdirSync(path.join(OUT, "html"), { recursive: true });
    try {
        for (const tam of TAMANOS) for (const caso of CASOS) {
            const nombre = `${TAG}-${tam}-${caso.id}`;
            const c = await nuevaPestana();
            await c.send("Emulation.setDeviceMetricsOverride", { width: 1366, height: 768, deviceScaleFactor: 2, mobile: false });
            await navegar(c, `http://127.0.0.1:${PORT}/harness.html`);
            await evaluar(c, `localStorage.setItem('sls_etiqueta_despacho_tamano', ${JSON.stringify(tam)}); true`);
            await evaluar(c, `window.__abrir(${JSON.stringify(caso.tipo)}, ${JSON.stringify(caso.f)}); true`);
            for (let i = 0; i < 40; i++) { if (await evaluar(c, `document.querySelector('.etq-modal.show') !== null && document.querySelector('[data-etq-ui="imprimir"]') && !document.querySelector('[data-etq-ui="imprimir"]').disabled`)) break; await dormir(150); }
            await dormir(600);
            const m = await evaluar(c, MEDIR);
            const shot = await c.send("Page.captureScreenshot", { format: "png" });
            fs.writeFileSync(path.join(OUT, "png", `${nombre}-modal.png`), Buffer.from(shot.data, "base64"));
            // Impresion: el modulo real escribe el iframe y llama print(); el harness captura ese documento
            await evaluar(c, `window.__capturado = null; EtiquetaDespacho.Imprimir(); true`);
            for (let i = 0; i < 50; i++) { if (await evaluar(c, `window.__capturado !== null`)) break; await dormir(150); }
            const doc = await evaluar(c, `window.__capturado`);
            const guardado = await evaluar(c, `localStorage.getItem('sls_etiqueta_despacho_tamano')`);
            c.close();
            const resultado = { nombre, tam, caso: caso.id, medicion: m, guardado, capturaImpresion: !!doc };
            if (doc) {
                fs.writeFileSync(path.join(OUT, "html", `${nombre}-impresion.html`), doc);
                await fetch(`http://127.0.0.1:${PORT}/__print`, { method: "POST", body: doc });
                const p = await nuevaPestana();
                const [w, h] = DIM[tam]; const pxW = Math.ceil(w / 25.4 * 96), pxH = Math.ceil(h / 25.4 * 96);
                await p.send("Emulation.setDeviceMetricsOverride", { width: pxW, height: pxH, deviceScaleFactor: 4, mobile: false });
                await p.send("Emulation.setEmulatedMedia", { media: "print" });
                await navegar(p, `http://127.0.0.1:${PORT}/__print.html`);
                await dormir(500);
                const pdf = await p.send("Page.printToPDF", { preferCSSPageSize: true, printBackground: true });
                const buf = Buffer.from(pdf.data, "base64");
                fs.writeFileSync(path.join(OUT, "pdf", `${nombre}.pdf`), buf);
                const info = contarPaginas(buf);
                const png = await p.send("Page.captureScreenshot", { format: "png", clip: { x: 0, y: 0, width: pxW, height: pxH, scale: 1 } });
                fs.writeFileSync(path.join(OUT, "png", `${nombre}-impresion.png`), Buffer.from(png.data, "base64"));
                resultado.pdf = { ...info, esperadoAncho: Math.round(w / 25.4 * 72 * 10) / 10, esperadoAlto: Math.round(h / 25.4 * 72 * 10) / 10 };
                resultado.impresion = await evaluar(p, MEDIR.replace("[data-etq-ui=\"escala-nodo\"]", "body").replace(/document\.querySelector\('\.etq-modal \.modal-body'\)/, "document.body").replace(/document\.querySelector\('\.etq-modal \.modal-content'\)/, "document.body").replace(/document\.querySelector\('\[data-etq-ui="aviso"\]'\)/, "{hidden:true}").replace(/document\.querySelector\('\[data-etq-ui="imprimir-texto"\]'\)\.textContent/, "''"));
                p.close();
            }
            resultados.push(resultado);
            const r = resultado;
            console.log(`${nombre}: textoFuera=${m.textoFuera.length} fueraModal=${m.fuera.length} recortados=${m.recortados.length} pagos=${m.pagos} paginas=${r.pdf && r.pdf.paginas} pdf=${r.pdf && r.pdf.ancho}x${r.pdf && r.pdf.alto} fueraImpr=${r.impresion && r.impresion.fuera.length}`);
        }
    } finally {
        fs.writeFileSync(path.join(OUT, `resultados-${TAG}.json`), JSON.stringify(resultados, null, 1));
        proc.kill(); server.close();
    }
})().catch((e) => { console.error("FALLO", e); process.exit(1); });
