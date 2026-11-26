/*
 * Asistente IA de coreEngine: nucleo compartido (API con CSRF, transformers.js local, descarga con progreso,
 * captura de audio/VAD, STT, diarizacion, traduccion y TTS del sistema).
 *
 * Basado en "Elffuss Translator" (index.html + diarize.mjs) de KikoCis,
 * https://github.com/KikoCis/elffuss-translator
 * Copyright (c) KikoCis. Licencia Apache-2.0 (http://www.apache.org/licenses/LICENSE-2.0).
 * Modificado para coreEngine: ids con prefijo "trd-", diarize.mjs integrado en el espacio de nombres Diar,
 * escape corregido en populateMics, transformers.js servido desde vendor/asistente/lib/transformers,
 * extraido de las vistas de sesion del modulo `asistenteIA` (proyecto asistente_ia_v2, TASK-003).
 * Texto de la licencia en admin/app/modules/asistenteIA/README.md y LICENSE-APACHE-2.0.txt; atribucion de
 * terceros en admin/public/vendor/asistente/ATRIBUCION.md.
 *
 * Se carga bajo demanda desde asistente.sesion.js (nunca desde un layout general).
 */

/* ===================================================================================================
 * Configuracion (la entrega la vista en el bloque JSON #asistente-cfg; sin claves ni prompts).
 * =================================================================================================*/
let CFG = {};
export function configure(cfg) { CFG = cfg || {}; return CFG; }
export function cfg() { return CFG; }

const TF_LOCAL = new URL('../lib/transformers/transformers.min.js', import.meta.url).href;
const TF_WASM  = new URL('../lib/transformers/', import.meta.url).href;

/* ===================================================================================================
 * Helpers de DOM (ids con prefijo trd-)
 * =================================================================================================*/
export const $ = id => document.getElementById('trd-' + id);
export const getRoot = () => document.getElementById('trdRoot');
export const setStatus = (t, cls = '') => { const s = $('status'); if (s) { s.textContent = t; s.className = 'status ' + cls; } };
export const rms = a => { let s = 0; for (const v of a) s += v*v; return Math.sqrt(s/a.length); };

// ── API del servidor (JSON + CSRF) ──
function csrfToken() { return window.CSRF_TOKEN || (document.querySelector('meta[name="csrf-token"]') || {}).content || ''; }
export async function api(url, payload) {
  const send = () => fetch(url, { method: 'POST', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrfToken() }, body: JSON.stringify(payload) });
  let r = await send();
  let t = r.headers.get('X-CSRF-Token'); if (t) window.CSRF_TOKEN = t;
  if (r.status === 419) { r = await send(); t = r.headers.get('X-CSRF-Token'); if (t) window.CSRF_TOKEN = t; }   // un reintento con el token sincronizado
  let json = null; try { json = await r.json(); } catch { /* respuesta no JSON */ }
  return { ok: r.ok, status: r.status, json };
}

/* ===================================================================================================
 * device + energia
 * =================================================================================================*/
export let DEVICE = 'wasm', USE_TURBO = false;
export const isMobile = /Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (navigator.maxTouchPoints > 1 && /Mac/.test(navigator.platform));
export let onBattery = false, batteryLevel = 1;
if (navigator.getBattery) { navigator.getBattery().then(b => { const upd = () => { onBattery = !b.charging; batteryLevel = b.level; }; upd(); b.addEventListener('chargingchange', upd); b.addEventListener('levelchange', upd); }).catch(() => {}); }
export const deviceReady = (async () => { try { if (navigator.gpu && await navigator.gpu.requestAdapter()) DEVICE = 'webgpu'; } catch {}
  USE_TURBO = DEVICE === 'webgpu' && !isMobile; })();

/* ===================================================================================================
 * progreso de descarga
 * =================================================================================================*/
export const DL = { files: new Map(), busy: 0 }; const RC = 2*Math.PI*56;
export const fmtMB = b => b >= 1073741824 ? (b/1073741824).toFixed(2) + ' GB' : (b/1048576).toFixed(0) + ' MB';
export function dlProgress(e) { if (!e) return;
  if (e.file && (e.status === 'progress' || e.status === 'download' || e.status === 'done')) { const prev = DL.files.get(e.file) || { loaded: 0, total: 0 };
    DL.files.set(e.file, { loaded: e.status === 'done' ? (e.total || prev.total || prev.loaded) : (e.loaded || prev.loaded), total: e.total || prev.total }); }
  let loaded = 0, total = 0; for (const v of DL.files.values()) { loaded += v.loaded; total += v.total; }
  const pct = total ? Math.min(100, Math.round(loaded/total*100)) : 0;
  $('dlProg').hidden = false; $('dlPct').textContent = pct + '%';
  $('ringFg').style.strokeDasharray = RC; $('ringFg').style.strokeDashoffset = RC*(1 - pct/100);
  $('dlBytes').textContent = total ? `${fmtMB(loaded)} / ${fmtMB(total)}` : fmtMB(loaded);
  $('dlFile').textContent = e.file ? e.file.split('/').pop() : ''; }
export function dlShow(msg) { if (msg) $('dlMsg').textContent = msg; $('dlProg').hidden = false; }
export function dlDone() { $('dlProg').hidden = true; DL.files.clear(); }

/* ===================================================================================================
 * transformers.js (local, vendorizado) + persistencia
 *
 * Origen de los modelos, conmutado POR MODELO (TASK-003.16, hallazgo I-1):
 *  - un modelo es "local" solo si cfg.modelsBase no esta vacio Y cfg.modelRev trae su Clave (el servidor solo la entrega
 *    para modelos instalados y verificados del catalogo). Su id es la Clave y la carga lleva revision = cfg.modelRev[Clave];
 *    remoteHost = origen de la pagina y remotePathTemplate = '<ruta>{model}/{revision}/'. Verificado en 3.8.1: la URL final es
 *    pathJoin(remoteHost, remotePathTemplate con {model} y encodeURIComponent({revision}), <archivo>),
 *    p. ej. https://<origen>/<ruta>/whisper-base/<revision de 40 hex>/preprocessor_config.json (siempre GET).
 *  - cualquier otro modelo conserva el comportamiento anterior: id de repositorio, sin revision y con el remoteHost y el
 *    remotePathTemplate POR DEFECTO de la libreria (se capturan en configEnv y se restauran; este fichero no los nombra).
 *  - env es global y la carga de archivos es asincrona: withModel() fija el origen y serializa la carga completa de un modelo.
 * =================================================================================================*/
const HAS_BASE = () => !!(CFG.modelsBase && String(CFG.modelsBase).trim());
const isLocal = (clave) => HAS_BASE() && !!(CFG.modelRev || {})[clave];
// N-1 (DP-15): un modelo que no es local no se pide a terceros; se exige instalado en el catalogo o se lanza un error claro.
const requireLocal = (clave) => { if (!isLocal(clave)) throw new Error('El modelo ' + clave + ' no está instalado en el catálogo local: pide a un administrador que lo descargue (no se descarga de terceros).'); };
// Clave del catalogo -> repositorio usado hoy (solo para los modelos que no son locales).
const MODEL_REPO = {
  'whisper-tiny': 'onnx-community/whisper-tiny',
  'whisper-base': 'onnx-community/whisper-base',
  'whisper-small': 'onnx-community/whisper-small',
  'silero-vad': 'onnx-community/silero-vad',
  'pyannote-segmentation-3.0': 'onnx-community/pyannote-segmentation-3.0',
  'wespeaker-voxceleb-resnet34-LM': 'onnx-community/wespeaker-voxceleb-resnet34-LM',
};
export function mid(clave) {
  if (isLocal(clave)) return clave;
  if (MODEL_REPO[clave]) return MODEL_REPO[clave];
  if (/^opus-mt-[a-z]{2,3}-[a-z]{2,3}$/.test(clave)) return 'Xenova/' + clave;
  return clave;
}
// Opciones de from_pretrained/pipeline para una Clave: anade la revision del catalogo solo si el modelo es local.
export function mdl(clave, opts = {}) {
  if (!isLocal(clave)) return opts;
  return { ...opts, revision: CFG.modelRev[clave] };
}
let ENV_DEF = null;   // remoteHost y remotePathTemplate por defecto de la libreria
function configEnv(env) {
  ENV_DEF = { host: env.remoteHost, tpl: env.remotePathTemplate };
  env.allowLocalModels = false; env.useBrowserCache = true;
  const wasm = env.backends && env.backends.onnx && env.backends.onnx.wasm;   // en el navegador es el env de onnxruntime-web
  if (wasm) {
    wasm.wasmPaths = TF_WASM;
    // D-03: multihilo solo si la pantalla llego aislada (COOP/COEP); si no, un hilo y sin error.
    wasm.numThreads = self.crossOriginIsolated ? Math.min(4, navigator.hardwareConcurrency || 1) : 1;
  }
}
function setOrigin(env, clave) {
  if (isLocal(clave)) {
    env.remoteHost = location.origin + '/';
    env.remotePathTemplate = String(CFG.modelsBase).trim().replace(/^\/+/, '').replace(/\/*$/, '/') + '{model}/{revision}/';
  } else { env.remoteHost = ENV_DEF.host; env.remotePathTemplate = ENV_DEF.tpl; }
}
let ENVQ = Promise.resolve();   // cola: una carga de modelo a la vez (env es global)
export function withModel(clave, load) {
  const run = async () => { const TF = await tf(); setOrigin(TF.env, clave); return load(); };
  const p = ENVQ.then(run, run);
  ENVQ = p.catch(() => {});
  return p;
}
let TFmod = null;
export async function tf() { if (!TFmod) { TFmod = await import(TF_LOCAL); configEnv(TFmod.env); } return TFmod; }
export const persistReady = (async () => { try { if (navigator.storage && navigator.storage.persist) { const already = navigator.storage.persisted ? await navigator.storage.persisted() : false; const ok = already || await navigator.storage.persist(); return ok; } } catch (e) {} return false; })();

/* ===================================================================================================
 * captura de audio + VAD
 * =================================================================================================*/
export function resample(data, inRate, outRate) { if (inRate === outRate) return data; const ratio = inRate/outRate, len = Math.round(data.length/ratio), out = new Float32Array(len);
  for (let i = 0; i < len; i++) { const idx = i*ratio, i0 = Math.floor(idx), i1 = Math.min(i0 + 1, data.length - 1), f = idx - i0; out[i] = data[i0]*(1 - f) + data[i1]*f; } return out; }
export function flatten(chunks) { let n = 0; for (const c of chunks) n += c.length; const out = new Float32Array(n); let o = 0; for (const c of chunks) { out.set(c, o); o += c.length; } return out; }

// micrófono (corrección: las etiquetas se insertan como texto con new Option, no con innerHTML)
export async function populateMics() { try { const devs = await navigator.mediaDevices.enumerateDevices(); const ins = devs.filter(d => d.kind === 'audioinput'); const sel = $('micDev'); if (!sel) return; const cur = sel.value;
  sel.replaceChildren(new Option('Por defecto', ''));
  ins.forEach((d, i) => sel.appendChild(new Option(d.label || ('Micrófono ' + (i + 1)), d.deviceId)));
  if (cur) sel.value = cur; } catch (e) {} }

// onda de voz
export function startWave(id, stream, isActive) {
  const cv = $(id); if (!cv) return; const AC = window.AudioContext || window.webkitAudioContext; const ac = new AC(); const an = ac.createAnalyser(); an.fftSize = 128; an.smoothingTimeConstant = 0.75;
  ac.createMediaStreamSource(stream).connect(an); const bins = an.frequencyBinCount, data = new Uint8Array(bins), N = 32;
  const accent = (getComputedStyle(getRoot()).getPropertyValue('--accent').trim()) || '#b79268';
  const cx = cv.getContext('2d'); let quiet = 0, frames = 0, warned = false;
  const draw = () => { if (!isActive()) { cx.clearRect(0, 0, cv.width, cv.height); try { ac.close(); } catch {} return; }
    an.getByteFrequencyData(data); const W = cv.width, H = cv.height, bw = W/N; cx.clearRect(0, 0, W, H); let peak = 0;
    for (let i = 0; i < N; i++) { const idx = Math.min(bins - 1, Math.floor(Math.pow(i/N, 1.35)*bins)); const val = data[idx]; if (val > peak) peak = val; const v = Math.min(1, (val/255)*1.9);
      const h = Math.max(3, v*H), x = i*bw + bw*0.26, w = bw*0.48, y = (H - h)/2, r = w/2;
      cx.fillStyle = accent; cx.globalAlpha = 0.4 + v*0.6; cx.beginPath(); cx.roundRect ? cx.roundRect(x, y, w, h, r) : cx.rect(x, y, w, h); cx.fill(); }
    cx.globalAlpha = 1; frames++; if (peak < 10) quiet++; else quiet = 0;
    if (!warned && frames >= 90 && quiet >= 88) { warned = true; setStatus('La onda no se mueve: el navegador no recibe audio. Revisa los permisos del micrófono o elige otro.', 'err'); }
    requestAnimationFrame(draw); };
  draw();
}

// VAD por energia (RMS) del bucle de captura original: devuelve el procesador de cada bloque de audio.
//  SR: frecuencia del AudioContext; isBusy(): medio-duplex (descarta el bloque); onSegment(audio16k): habla completa.
export function makeVad(SR, { isBusy, onSegment }) {
  let buf = [], voiced = false, silence = 0, speechLen = 0;
  return (d) => {
    if (isBusy()) { buf = []; voiced = false; silence = 0; speechLen = 0; return; }   // medio-dúplex
    const r = rms(d);
    if (r > 0.015) { voiced = true; silence = 0; buf.push(new Float32Array(d)); speechLen += d.length; }
    else if (voiced) { buf.push(new Float32Array(d)); silence += d.length;
      if (silence > SR*0.7) { const seg = flatten(buf); buf = []; const sl = speechLen; voiced = false; silence = 0; speechLen = 0;
        if (sl > SR*0.4) onSegment(resample(seg, SR, 16000)); } }
  };
}

// ── VAD Silero (TASK-012.4) ──
// Modelo 'silero-vad' del catalogo (onnx/model.onnx fp32). Entradas: input [1,N] float32 a 16 kHz, sr int64 escalar, state [2,1,128];
// salidas: output (probabilidad de voz) y stateN. Con 16 kHz el modelo espera bloques de 512 muestras (32 ms).
// Solo se usa si el modelo es LOCAL (instalado en el catalogo): si no lo es, o si falla la carga/inferencia, se conserva el VAD por energia
// (makeVad) y no se pide nada a terceros.
const VAD_FRAME = 512;
let vadP = null;
export function vadAvailable() { return isLocal('silero-vad'); }
// El repositorio onnx-community/silero-vad NO trae config.json (solo onnx/*.onnx, LICENSE y README): AutoModel necesita
// config: { model_type: 'custom' } (ejemplo oficial huggingface/transformers.js-examples, conversational-webgpu/src/worker.js).
// Sin red a terceros: si el modelo no es local no se pide nada (ni a Hugging Face).
export async function getVAD() { if (vadP) return vadP;
  if (!vadAvailable()) throw new Error('El detector de voz (silero-vad) no esta instalado en el catalogo local.');
  vadP = (async () => { await persistReady; const TF = await tf(); dlShow('Descargando detector de voz…');
    const model = await withModel('silero-vad', () => TF.AutoModel.from_pretrained(mid('silero-vad'), mdl('silero-vad', { config: { model_type: 'custom' }, dtype: 'fp32', device: 'wasm', progress_callback: dlProgress })));
    dlDone(); return { model, Tensor: TF.Tensor };
  })().catch(e => loadFailed(e, () => { vadP = null; })); return vadP; }

// Procesador de bloques con la misma firma que makeVad(SR, {isBusy, onSegment}) y los mismos criterios de segmento
// (silencio de cierre 0.7 s, voz minima 0.4 s, medio-duplex). Solo cambia la decision voz/silencio: probabilidad Silero >= threshold.
//  V: salida de getVAD(); onError(e): se llama una vez si la inferencia falla (el llamador vuelve al VAD por energia).
export function makeVadSilero(SR, { isBusy, onSegment, onError }, V, threshold = 0.5) {
  const { model, Tensor } = V; const sr = new Tensor('int64', [16000n], []);
  const newState = () => new Tensor('float32', new Float32Array(2*128), [2, 1, 128]);
  let state = newState(), pend = new Float32Array(0), buf = [], voiced = false, silence = 0, speechLen = 0, failed = false;
  let chain = Promise.resolve(), gen = 0;
  const reset = () => { state = newState(); pend = new Float32Array(0); buf = []; voiced = false; silence = 0; speechLen = 0; gen++; };
  const frames = async (mine) => {
    while (pend.length >= VAD_FRAME) {
      const fr = pend.slice(0, VAD_FRAME); pend = pend.slice(VAD_FRAME);
      const res = await model({ input: new Tensor('float32', fr, [1, VAD_FRAME]), sr, state });
      if (mine !== gen) return;   // reset por medio-duplex mientras se infería
      state = res.stateN; const p = res.output.data[0];
      if (p >= threshold) { voiced = true; silence = 0; buf.push(fr); speechLen += VAD_FRAME; }
      else if (voiced) { buf.push(fr); silence += VAD_FRAME;
        if (silence > 16000*0.7) { const seg = flatten(buf), sl = speechLen; buf = []; voiced = false; silence = 0; speechLen = 0; if (sl > 16000*0.4) onSegment(seg); } }
    }
  };
  return (d) => {
    if (failed) return;
    if (isBusy()) { reset(); return; }   // medio-duplex
    const x = resample(new Float32Array(d), SR, 16000); const j = new Float32Array(pend.length + x.length); j.set(pend); j.set(x, pend.length); pend = j;
    const mine = gen;
    chain = chain.then(() => frames(mine)).catch(e => { if (!failed) { failed = true; if (onError) onError(e); } });
  };
}

// VAD de la sesion: arranca con el de energia (disponible al instante) y cambia a Silero cuando el modelo esta listo.
// Si Silero no esta instalado, no carga o falla en la inferencia, sigue o vuelve al de energia. engine() dice cual esta activo.
export function makeVadAuto(SR, opts) {
  const energy = makeVad(SR, opts); let silero = null, state = 'energia';
  if (vadAvailable()) getVAD().then(V => { silero = makeVadSilero(SR, { ...opts, onError: () => { silero = null; state = 'energia'; console.warn('[vad] Silero fallo, VAD por energia'); } }, V); state = 'silero'; })
    .catch(e => console.warn('[vad] Silero no disponible, VAD por energia:', e && e.message));
  const proc = (d) => (silero || energy)(d); proc.engine = () => state; return proc;
}

/* ===================================================================================================
 * Audio subido (TASK-025.1): decodificar un archivo a mono 16 kHz y trocearlo con VAD. Todo ocurre en el navegador: el audio
 * NUNCA se envia al servidor (solo el texto de cada turno, como con el microfono).
 * Tope (I-9, DP-06): 30 min y 100 MB; antes de decodificar se lee la duracion (loadedmetadata) y se estima la memoria
 * (duracion x 16000 x canales x 4 bytes <= 256 MB, con 2 canales como peor caso al no conocerse antes de decodificar);
 * si se excede no se decodifica y se devuelve un error con .code = 'limit' y el mensaje para el usuario.
 * =================================================================================================*/
const AF_SR = 16000, AF_FRAME = 512;                       // 512 muestras a 16 kHz = 32 ms (igual que Silero)
const AF_SEG_MAX = AF_SR * 30;                             // un segmento no pasa de 30 s (ventana de Whisper)
const AF_CLOSE = AF_SR * 0.7, AF_MIN_VOICE = AF_SR * 0.4;  // mismos criterios que makeVad: cierre tras 0.7 s de silencio, voz minima 0.4 s
const AF_TRAIL = 10;                                       // fotogramas de silencio final que se conservan en el segmento (~0.3 s)
const AF_EXT = ['wav', 'mp3', 'm4a', 'ogg', 'webm'];
export const AUDIO_ACCEPT = '.wav,.mp3,.m4a,.ogg,.webm,audio/wav,audio/x-wav,audio/mpeg,audio/mp4,audio/x-m4a,audio/ogg,audio/webm';
const afErr = (code, message) => { const e = new Error(message); e.code = code; return e; };
const afYield = () => new Promise(r => setTimeout(r, 0));
const afAbort = signal => { if (signal && signal.aborted) throw afErr('abort', 'Subida cancelada.'); };

// Segmentador en flujo: recibe PCM mono a 16 kHz por bloques (push) y entrega cada segmento de voz {audio16k, startMs, endMs}
// con sus tiempos en ms desde el inicio del archivo (onSegment puede devolver una promesa: da contrapresion). classify(fr) -> bool|Promise<bool> decide voz/silencio por fotograma.
function afSegmenter(onSegment, classify) {
  let pend = new Float32Array(0), pos = 0, buf = [], bufStart = 0, voiced = false, silence = 0, speechLen = 0, lastVoiceEnd = 0;
  const reset = () => { buf = []; voiced = false; silence = 0; speechLen = 0; };
  async function close() {
    const out = speechLen >= AF_MIN_VOICE
      ? { audio16k: flatten(buf.slice(0, buf.length - Math.max(0, Math.ceil(silence / AF_FRAME) - AF_TRAIL))), startMs: Math.round(bufStart / 16), endMs: Math.round(lastVoiceEnd / 16) } : null;
    reset(); if (out) await onSegment(out);
  }
  async function frame(fr) {
    const v = await classify(fr), start = pos; pos += AF_FRAME;
    if (v) { if (!voiced) { voiced = true; bufStart = start; buf = []; speechLen = 0; } buf.push(fr); silence = 0; speechLen += AF_FRAME; lastVoiceEnd = pos; }
    else if (voiced) { buf.push(fr); silence += AF_FRAME; if (silence > AF_CLOSE) await close(); }
    if (voiced && (buf.length + 1) * AF_FRAME > AF_SEG_MAX) await close();
  }
  return {
    async push(x) {
      const j = new Float32Array(pend.length + x.length); j.set(pend); j.set(x, pend.length);
      let i = 0; while (j.length - i >= AF_FRAME) { await frame(j.slice(i, i + AF_FRAME)); i += AF_FRAME; }
      pend = j.slice(i);
    },
    async flush() { if (voiced) await close(); pend = new Float32Array(0); },
  };
}

// Clasificador de fotogramas: Silero si el modelo es local (si falla vuelve a energia); si no, energia (RMS > 0.015 como makeVad).
async function afClassifier() {
  const energy = fr => rms(fr) > 0.015; let engine = 'energia';
  if (vadAvailable()) {
    try {
      const { model, Tensor } = await getVAD(); const sr = new Tensor('int64', [16000n], []);
      let state = new Tensor('float32', new Float32Array(2 * 128), [2, 1, 128]), failed = false;
      engine = 'silero';
      const c = async fr => {
        if (failed) return energy(fr);
        try { const r = await model({ input: new Tensor('float32', fr, [1, AF_FRAME]), sr, state }); state = r.stateN; return r.output.data[0] >= 0.5; }
        catch (e) { failed = true; console.warn('[audio] Silero fallo, VAD por energia:', e && e.message); return energy(fr); }
      };
      c.engine = () => failed ? 'energia' : engine; return c;
    } catch (e) { console.warn('[audio] Silero no disponible, VAD por energia:', e && e.message); }
  }
  const c = fr => energy(fr); c.engine = () => 'energia'; return c;
}

// Remuestreo en flujo (interpolacion lineal con arrastre entre bloques): solo si el navegador no respeta AudioContext({sampleRate:16000}).
function afResampler(inRate) {
  if (inRate === AF_SR) return x => x;
  const ratio = inRate / AF_SR; let carry = new Float32Array(0), next = 0;
  return x => {
    const d = new Float32Array(carry.length + x.length); d.set(carry); d.set(x, carry.length); const out = [];
    let p = next; while (p + 1 < d.length) { const i0 = Math.floor(p), f = p - i0; out.push(d[i0] * (1 - f) + d[i0 + 1] * f); p += ratio; }
    const keep = Math.floor(p); carry = d.slice(keep); next = p - keep; return Float32Array.from(out);
  };
}

// ── Decodificacion por trozos (TASK-025.6, DP-06): lectura por bloques del archivo; solo el contenedor se interpreta aqui ──
// Contenedores con demux propio (sin dependencias nuevas): WAV PCM/float y MP3 (este ultimo decodificado con AudioDecoder de WebCodecs).
// Ogg, M4A y WebM no tienen demux: esos archivos de mas de 30 min degradan al tope de 30 min con mensaje.
const AF_READ = 1048576;   // bloque de lectura del archivo: la memoria queda acotada por bloque, cola del decodificador y un segmento (<= 30 s)
const afRead = async (file, o, n) => new Uint8Array(await file.slice(o, Math.min(file.size, o + n)).arrayBuffer());
const afAscii = (b, o, n) => String.fromCharCode(...b.subarray(o, o + n));

// Mezcla a mono y remuestrea a 16 kHz el audio de cada bloque; segmenta y cuenta lo pendiente (contrapresion).
function afSink(seg, inRate) { const rs = afResampler(inRate); return mono => seg.push(rs(mono)); }

async function afWavHeader(file) {
  const h = await afRead(file, 0, 12); if (h.length < 12 || afAscii(h, 0, 4) !== 'RIFF' || afAscii(h, 8, 4) !== 'WAVE') return null;
  let o = 12, fmt = null;
  while (o + 8 <= file.size) {
    const ch = await afRead(file, o, 8), id = afAscii(ch, 0, 4), dv = new DataView(ch.buffer), sz = dv.getUint32(4, true);
    if (id === 'fmt ') { const f = await afRead(file, o + 8, Math.min(sz, 40)), fv = new DataView(f.buffer);
      fmt = { tag: fv.getUint16(0, true), ch: fv.getUint16(2, true), rate: fv.getUint32(4, true), align: fv.getUint16(12, true), bits: fv.getUint16(14, true) };
      if (fmt.tag === 0xFFFE && f.length >= 26) fmt.tag = fv.getUint16(24, true);   // WAVE_FORMAT_EXTENSIBLE: subformato
    }
    else if (id === 'data') { if (!fmt) return null; const start = o + 8, len = (sz === 0 || sz === 0xFFFFFFFF || start + sz > file.size) ? file.size - start : sz; return { ...fmt, start, len }; }
    o += 8 + sz + (sz & 1);
  }
  return null;
}
// Convierte un bloque de muestras PCM entrelazadas (alineado a `align` bytes) a mono float [-1,1].
function afWavMono(u8, f) {
  const frames = Math.floor(u8.length / f.align), out = new Float32Array(frames), dv = new DataView(u8.buffer, u8.byteOffset, u8.byteLength), B = f.bits >> 3;
  const rd = (p) => f.tag === 3 ? (B === 8 ? dv.getFloat64(p, true) : dv.getFloat32(p, true))
    : B === 1 ? (dv.getUint8(p) - 128) / 128 : B === 2 ? dv.getInt16(p, true) / 32768
    : B === 3 ? (((dv.getUint8(p) | (dv.getUint8(p + 1) << 8) | (dv.getInt8(p + 2) << 16))) / 8388608) : dv.getInt32(p, true) / 2147483648;
  for (let i = 0; i < frames; i++) { let a = 0; for (let c = 0; c < f.ch; c++) a += rd(i * f.align + c * B); out[i] = a / f.ch; }
  return out;
}
// Cabecera MP3 (MPEG 1/2/2.5, capa III): {len, rate, ch, samples} o null si no es una cabecera valida.
const MP3_BR = { 1: [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320], 2: [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160] };
const MP3_SR = { 3: [44100, 48000, 32000], 2: [22050, 24000, 16000], 0: [11025, 12000, 8000] };
function afMp3Header(b, o) {
  if (o + 4 > b.length || b[o] !== 0xFF || (b[o + 1] & 0xE0) !== 0xE0) return null;
  const ver = (b[o + 1] >> 3) & 3, layer = (b[o + 1] >> 1) & 3, bi = b[o + 2] >> 4, si = (b[o + 2] >> 2) & 3, pad = (b[o + 2] >> 1) & 1;
  if (ver === 1 || layer !== 1 || bi === 0 || bi === 15 || si === 3) return null;   // solo capa III
  const rate = MP3_SR[ver][si], br = MP3_BR[ver === 3 ? 1 : 2][bi] * 1000, v1 = ver === 3;
  return { len: Math.floor((v1 ? 144 : 72) * br / rate) + pad, rate, ch: ((b[o + 3] >> 6) & 3) === 3 ? 1 : 2, samples: v1 ? 1152 : 576 };
}

export const AudioFile = {
  LIMITS: { maxMin: 30, maxBytes: 100 * 1048576, maxBytesChunked: 200 * 1048576, maxMemBytes: 256 * 1048576, maxChannels: 2 },
  SR: AF_SR,

  // Extension/MIME admitidos (wav, mp3, m4a, ogg, webm)
  isSupported(file) { const ext = String((file && file.name) || '').split('.').pop().toLowerCase(); return !!file && (AF_EXT.includes(ext) || /^audio\//.test(file.type || '')); },

  // Duracion en segundos leida de los metadatos (sin decodificar). NaN si no se puede leer. Los webm/ogg de MediaRecorder declaran
  // Infinity: se fuerza el final con currentTime para que el navegador calcule la duracion real.
  probe(file) {
    return new Promise(res => {
      let a, url, done = false, timer;
      const fin = v => { if (done) return; done = true; clearTimeout(timer); try { a.removeAttribute('src'); a.load(); } catch (e) {} try { URL.revokeObjectURL(url); } catch (e) {} res(v); };
      try {
        a = new Audio(); a.preload = 'metadata'; url = URL.createObjectURL(file); timer = setTimeout(() => fin(NaN), 15000);
        a.onerror = () => fin(NaN);
        a.onloadedmetadata = () => { if (a.duration === Infinity) { a.ontimeupdate = () => { if (Number.isFinite(a.duration)) fin(a.duration); }; a.currentTime = 1e101; } else fin(Number.isFinite(a.duration) ? a.duration : NaN); };
        a.src = url;
      } catch (e) { fin(NaN); }
    });
  },

  // Comprobacion previa (sin decodificar): {ok, message}. maxMin permite a TASK-025.6 subir el tope a 60 con decodificacion por trozos.
  // maxBytes (TASK-025.7): tope de tamano por modo; 100 MB por defecto, 200 MB solo en decodeChunked (Transcriptor).
  check(file, durSec, maxMin, maxBytes) {
    const L = AudioFile.LIMITS, lim = maxMin || L.maxMin, mb = maxBytes || L.maxBytes, msgDur = 'El audio supera ' + lim + ' minutos en este navegador; divídelo en partes.';
    if (!AudioFile.isSupported(file)) return { ok: false, message: 'Formato no admitido: usa un archivo .wav, .mp3, .m4a, .ogg o .webm.' };
    if (file.size > mb) return { ok: false, message: 'El archivo supera ' + Math.round(mb / 1048576) + ' MB; divídelo en partes.' };
    if (!Number.isFinite(durSec) || durSec <= 0) return { ok: false, message: 'No se pudo leer la duración del audio: el formato no es compatible con este navegador.' };
    if (durSec > lim * 60) return { ok: false, message: msgDur };
    if (lim === L.maxMin && durSec * AF_SR * L.maxChannels * 4 > L.maxMemBytes) {
      // estimacion de memoria: duracion x 16000 x canales x 4 bytes <= 256 MB (peor caso de 2 canales)
      return { ok: false, message: msgDur };
    }
    return { ok: true, message: '' };
  },

  // Decodifica y trocea. opts: {signal, onProgress(0..1, fase), maxMin}. Devuelve {segments:[{audio16k,startMs,endMs}], durationMs, engine}.
  // Errores con .code: 'limit' (tope superado, no se decodifica), 'abort' (cancelado), 'decode' (el navegador no pudo decodificar).
  async decode(file, opts = {}) {
    const { signal, onProgress } = opts; afAbort(signal);
    const dur = Number.isFinite(opts.durSec) ? opts.durSec : await AudioFile.probe(file); afAbort(signal);
    const chk = AudioFile.check(file, dur, opts.maxMin, opts.maxBytes); if (!chk.ok) throw afErr('limit', chk.message);
    const AC = window.AudioContext || window.webkitAudioContext; if (!AC) throw afErr('decode', 'Este navegador no puede decodificar audio.');
    const classify = await afClassifier(); afAbort(signal);
    let ctx, ab, data = null;
    try {
      try { ctx = new AC({ sampleRate: AF_SR }); } catch (e) { ctx = new AC(); }   // si no admite sampleRate se remuestrea en flujo
      if (onProgress) onProgress(0, 'decodificando');
      const raw = await file.arrayBuffer(); afAbort(signal);
      ab = await new Promise((ok, ko) => { const p = ctx.decodeAudioData(raw, ok, ko); if (p && p.catch) p.catch(ko); });   // raw se transfiere: no se conserva
    } catch (e) {
      try { ctx && ctx.close && ctx.close(); } catch (e2) {}
      if (e && e.code === 'abort') throw e;
      throw afErr('decode', 'No se pudo decodificar el audio (formato o códec no compatible con este navegador).');
    }
    try { ctx.close && ctx.close(); } catch (e) {}
    afAbort(signal);
    const segments = [], seg = afSegmenter(s => segments.push(s), classify), rs = afResampler(ab.sampleRate);
    const nCh = ab.numberOfChannels, total = ab.length, sRate = ab.sampleRate, BLOCK = sRate * 10;   // bloques de 10 s: el mono se mezcla al vuelo (sin copia completa)
    try {
      data = []; for (let c = 0; c < nCh; c++) data.push(ab.getChannelData(c));
      for (let o = 0; o < total; o += BLOCK) {
        afAbort(signal); const n = Math.min(BLOCK, total - o), m = new Float32Array(n);
        for (let c = 0; c < nCh; c++) { const ch = data[c]; for (let i = 0; i < n; i++) m[i] += ch[o + i]; }
        if (nCh > 1) for (let i = 0; i < n; i++) m[i] /= nCh;
        await seg.push(rs(m)); if (onProgress) onProgress(Math.min(1, (o + n) / total), 'detectando voz'); await afYield();
      }
      await seg.flush();
    } finally { data = null; ab = null; }
    return { segments, durationMs: Math.round(total / sRate * 1000), engine: classify.engine() };
  },

  // Decodificacion por trozos con tope de 60 min (solo Transcriptor B2, DP-06). Entrega los segmentos igual que decode(); con
  // opts.onSegment(seg) (puede ser async) los segmentos se entregan segun salen y no se acumulan (memoria acotada).
  // Audios de hasta 30 min usan decode() (tope 200 MB). Sin WebCodecs (AudioDecoder) o con un codec no soportado se aplica el tope
  // de 30 min con mensaje explicativo; ogg/m4a/webm de mas de 30 min se rechazan con mensaje propio (.code = 'limit').
  async decodeChunked(file, opts = {}) {
    const { signal, onProgress } = opts, L = AudioFile.LIMITS; afAbort(signal);
    const dur = await AudioFile.probe(file); afAbort(signal);
    const chk = AudioFile.check(file, dur, 60, L.maxBytesChunked); if (!chk.ok) throw afErr('limit', chk.message);
    if (dur <= L.maxMin * 60) return AudioFile.decode(file, { ...opts, durSec: dur, maxBytes: L.maxBytesChunked });
    const degrade = why => { throw afErr('limit', 'El audio supera 30 minutos en este navegador (' + why + '); divídelo en partes.'); };
    const head = await afRead(file, 0, 4); afAbort(signal);
    const isWav = afAscii(head, 0, 4) === 'RIFF', isMp3 = afAscii(head, 0, 3) === 'ID3' || (head[0] === 0xFF && (head[1] & 0xE0) === 0xE0);
    // TASK-025.8: Ogg, M4A y WebM de mas de 30 min se rechazan sin decodificar ni cortar (no hay demux propio)
    if (!isWav && !isMp3) throw afErr('limit', 'Los audios Ogg, M4A y WebM de más de 30 minutos no se admiten en este navegador: conviértelo a WAV o MP3, o divídelo en partes.');
    if (typeof AudioDecoder === 'undefined') degrade('WebCodecs no está disponible');
    const classify = await afClassifier(); afAbort(signal);
    const segments = [], seg = afSegmenter(opts.onSegment || (s => { segments.push(s); }), classify);
    const tick = async done => { if (onProgress) onProgress(Math.min(1, done / file.size), 'procesando por trozos'); await afYield(); };
    try {
      if (isWav) {
        const f = await afWavHeader(file);
        if (!f || ![1, 3].includes(f.tag) || ![8, 16, 24, 32, 64].includes(f.bits) || !f.ch || !f.align) degrade('WAV con un formato no admitido');
        const sink = afSink(seg, f.rate), step = Math.max(f.align, Math.floor(AF_READ / f.align) * f.align);
        for (let o = 0; o < f.len; o += step) { afAbort(signal); await sink(afWavMono(await afRead(file, f.start + o, Math.min(step, f.len - o)), f)); await tick(f.start + o + step); }
      } else {
        // MP3: se localiza el primer fotograma (tras ID3v2), se configura AudioDecoder y se le pasa cada fotograma como EncodedAudioChunk
        let o = 0; if (afAscii(head, 0, 3) === 'ID3') { const t = await afRead(file, 0, 10); o = 10 + (((t[6] & 0x7F) << 21) | ((t[7] & 0x7F) << 14) | ((t[8] & 0x7F) << 7) | (t[9] & 0x7F)); }
        let buf = await afRead(file, o, AF_READ), bo = 0, first = null;
        while (!first && bo + 4 <= buf.length) { first = afMp3Header(buf, bo); if (!first) bo++; }
        if (!first) degrade('no se encontró audio MP3 válido');
        const dcfg = { codec: 'mp3', sampleRate: first.rate, numberOfChannels: first.ch };
        let ok = false; try { ok = !!(await AudioDecoder.isConfigSupported(dcfg)).supported; } catch (e) {}
        if (!ok) degrade('el códec MP3 no está soportado por este navegador');
        const sink = afSink(seg, first.rate); let outQ = Promise.resolve(), pending = 0, fail = null;
        const dec = new AudioDecoder({
          error: e => { fail = e; },
          output: ad => {   // se copia a mono y se cierra enseguida (AudioData ocupa memoria nativa)
            try { const n = ad.numberOfFrames, nc = ad.numberOfChannels, m = new Float32Array(n), t = new Float32Array(n);
              for (let c = 0; c < nc; c++) { ad.copyTo(t, { planeIndex: c, format: 'f32-planar' }); for (let i = 0; i < n; i++) m[i] += t[i] / nc; }
              pending++; outQ = outQ.then(() => sink(m)).catch(e => { fail = e; }).then(() => { pending--; });
            } catch (e) { fail = e; } finally { try { ad.close(); } catch (e) {} }
          },
        });
        dec.configure(dcfg);
        let ts = 0, base = o; const rate = first.rate;
        try {
          for (;;) {
            afAbort(signal); if (fail) throw fail;
            while (bo + 4 <= buf.length) {
              const hd = afMp3Header(buf, bo); if (!hd) { bo++; continue; }   // basura o ID3 final: resincroniza
              if (bo + hd.len > buf.length) break;                              // fotograma incompleto: se completa con el bloque siguiente
              dec.decode(new EncodedAudioChunk({ type: 'key', timestamp: Math.round(ts * 1e6), data: buf.subarray(bo, bo + hd.len) }));
              ts += hd.samples / rate; bo += hd.len;
              while ((dec.decodeQueueSize > 40 || pending > 40) && !fail) { afAbort(signal); await afYield(); }   // contrapresion
            }
            if (base + buf.length >= file.size) break;   // fin del archivo (un ultimo fotograma incompleto se descarta)
            base += bo; if (base >= file.size) break;
            const more = await afRead(file, base, AF_READ); if (!more.length) break;
            buf = more; bo = 0; await tick(base);
          }
          await dec.flush(); await outQ; if (fail) throw fail;
        } finally { try { dec.close(); } catch (e) {} }
      }
      await seg.flush();
    } catch (e) {
      if (e && (e.code === 'abort' || e.code === 'limit')) throw e;
      throw afErr('decode', 'No se pudo decodificar el audio por trozos: ' + String((e && e.message) || e).slice(0, 100));
    }
    return { segments, durationMs: Math.round(dur * 1000), engine: classify.engine() };
  },
};

/* ===================================================================================================
 * STT (Whisper): los modelos se descargan al primer uso, nunca al abrir la pantalla
 * =================================================================================================*/
// Una carga memoizada que RECHAZA no debe quedarse memorizada: se vacia la variable (el siguiente intento vuelve a cargar),
// se oculta el modal de descarga (salvo que otra carga siga en curso) y se relanza el mismo error.
function loadFailed(e, reset) { reset(); if (DL.busy === 0) dlDone(); throw e; }
// ── Eleccion de Whisper segun dispositivo (TASK-012.5) ──
// Catalogo sembrado: whisper-tiny q8, whisper-base q8/fp32, whisper-small q8 (solo q8: no hay fp32 de tiny/small).
export async function detectDevice() { await deviceReady;
  const mem = typeof navigator.deviceMemory === 'number' ? navigator.deviceMemory : null;   // GB redondeados (max 8); null en Firefox/Safari
  return { device: DEVICE, mobile: isMobile, memoryGB: mem, cores: navigator.hardwareConcurrency || null, battery: onBattery }; }
// Whisper instalados = los que tienen Clave en cfg.modelRev con cfg.modelsBase (isLocal). Sin red a terceros (RT-002/RT-009): un Whisper
// no instalado NUNCA se pide a Hugging Face, ni con catalogo vacio; se rechaza con un error claro.
export function whisperInstalled() { return ['base', 'tiny', 'small'].filter(x => isLocal('whisper-' + x)); }
// sel: 'auto' | 'tiny' | 'base' | 'small'. Devuelve { modelo (Clave), dtype, device }. Lanza Error si el elegido (o ninguno, en Auto) esta instalado.
//  - Manual: respeta el modelo elegido tal cual; si no esta instalado, error (no se sustituye en silencio); solo se ajusta dtype/device.
//  - Auto: movil o poca memoria/CPU -> tiny; escritorio con WebGPU y >= 8 GB -> small; resto -> base; si el elegido no esta instalado,
//    se usa uno instalado (base, tiny, small, por ese orden); si no hay ninguno, error.
export function pickWhisper(sel, info) { sel = String(sel || 'auto');
  const gpu = info.device === 'webgpu' && !info.mobile;
  const plan = (nombre) => { const modelo = 'whisper-' + nombre;
    if (nombre === 'base') return gpu ? { modelo, dtype: 'fp32', device: 'webgpu' } : { modelo, dtype: 'q8', device: 'wasm' };
    return { modelo, dtype: 'q8', device: gpu && nombre === 'small' ? 'webgpu' : 'wasm' }; };
  const inst = whisperInstalled();
  if (!inst.length) throw new Error('No hay ningun modelo Whisper instalado en el catalogo local. Pide al administrador que lo instale en el modulo Asistente IA (no se descarga de terceros).');
  if (sel === 'tiny' || sel === 'base' || sel === 'small') {
    if (!inst.includes(sel)) throw new Error('El modelo Whisper ' + sel + ' no esta instalado (instalados: ' + inst.join(', ') + '). Elige otro motor o instalalo en el catalogo.');
    return plan(sel); }
  const low = info.mobile || (info.memoryGB !== null && info.memoryGB <= 2) || (info.cores !== null && info.cores <= 2);
  let n = low ? 'tiny' : (gpu && info.memoryGB !== null && info.memoryGB >= 8 ? 'small' : 'base');
  if (!inst.includes(n)) n = inst[0];
  return plan(n); }

export let ASR_USED = null;   // { modelo, dtype, device, label } del ultimo motor cargado (enlace vivo)
let asrPref = 'auto'; export function setASRPref(v) { asrPref = String(v || 'auto'); } export function getASRPref() { return asrPref; }
const asrMap = new Map();   // "<sel>" resuelto -> promesa del pipeline
const ASR_NAME = { 'whisper-tiny': 'Whisper Tiny', 'whisper-base': 'Whisper Base', 'whisper-small': 'Whisper Small' };
export async function getASR(sel) { sel = String(sel || asrPref); const info = await detectDevice(); const p = pickWhisper(sel, info); const key = p.modelo + '|' + p.dtype + '|' + p.device;
  if (asrMap.has(key)) { const r = asrMap.get(key); r.then(() => { ASR_USED = r.plan; }).catch(() => {}); return r; }
  const run = async () => { await persistReady; const { pipeline } = await tf(); dlShow('Descargando reconocimiento de voz…');
    const load = (q) => { if (!isLocal(q.modelo)) throw new Error('El modelo ' + q.modelo + ' no esta instalado: no se descarga de terceros.');   // defensa: nunca pedir un Whisper remoto
      return withModel(q.modelo, () => pipeline('automatic-speech-recognition', mid(q.modelo), mdl(q.modelo, { dtype: q.dtype, device: q.device, progress_callback: dlProgress }))); };
    let used = p, asr;
    try { asr = await load(p); }
    catch (e) { if (p.device !== 'webgpu') throw e;   // WebGPU falla -> mismo modelo en wasm q8 (todos los Whisper del catalogo tienen q8)
      console.warn('[asr] ' + p.modelo + ' webgpu fallo, wasm:', e.message); DL.files.clear(); used = { modelo: p.modelo, dtype: 'q8', device: 'wasm' }; asr = await load(used); }
    used = { ...used, label: (ASR_NAME[used.modelo] || used.modelo) + ' · ' + used.dtype + ' · ' + used.device }; ASR_USED = used; r.plan = used; return asr; };
  const r = run().catch(e => loadFailed(e, () => { asrMap.delete(key); })); asrMap.set(key, r); return r; }
function _rms(a) { let s = 0; for (let i = 0; i < a.length; i++) s += a[i]*a[i]; return Math.sqrt(s/a.length); }
function _normalize(a) { let peak = 0; for (let i = 0; i < a.length; i++) { const v = Math.abs(a[i]); if (v > peak) peak = v; } if (peak > 1e-4) { const g = Math.min(12, 0.97/peak); if (g > 1.03) for (let i = 0; i < a.length; i++) a[i] *= g; } return a; }
const _HALU = /^(gracias\.?|muchas gracias\.?|subt[ií]tulos.*|thanks for watching\.?|thank you\.?|you|bye\.?|\.|·|\s)+$/i;
export async function transcribe(audio16k, lang) { const asr = await getASR(); if (audio16k.length < 4000) return '';
  if (_rms(audio16k) < 0.0008) return '__SILENCE__'; _normalize(audio16k);
  const out = await asr(audio16k, { language: lang, task: 'transcribe', temperature: 0, no_repeat_ngram_size: 3 });
  let t = (out && out.text || '').trim(); if (!t || _HALU.test(t)) return ''; return t; }

/* ===================================================================================================
 * diarize.mjs (Elffuss Translator, Apache-2.0) integrado. Espacio de nombres propio (Diar).
 * =================================================================================================*/
export const Diar = (() => {
  // diarize.mjs — diarización por turnos 100% en el navegador (ONNX).
  // pyannote-segmentation-3.0 (fronteras habla/silencio) → wespeaker resnet34 (embeddings) →
  // clustering greedy por coseno con filtrado de singletons. Devuelve turnos etiquetados por hablante.
  // LÍMITE: separar voces SIMULTÁNEAS en un único canal mono NO es fiable.
  async function loadDiarizer(TF, { device = 'wasm' } = {}) {
    requireLocal('pyannote-segmentation-3.0'); requireLocal('wespeaker-voxceleb-resnet34-LM');
    TF.env.allowLocalModels = false;
    const seg  = await withModel('pyannote-segmentation-3.0', () => TF.AutoModelForAudioFrameClassification.from_pretrained(mid('pyannote-segmentation-3.0'), mdl('pyannote-segmentation-3.0', { device })));
    const segP = await withModel('pyannote-segmentation-3.0', () => TF.AutoProcessor.from_pretrained(mid('pyannote-segmentation-3.0'), mdl('pyannote-segmentation-3.0')));
    const emb  = await withModel('wespeaker-voxceleb-resnet34-LM', () => TF.AutoModel.from_pretrained(mid('wespeaker-voxceleb-resnet34-LM'), mdl('wespeaker-voxceleb-resnet34-LM', { device })));
    const embP = await withModel('wespeaker-voxceleb-resnet34-LM', () => TF.AutoProcessor.from_pretrained(mid('wespeaker-voxceleb-resnet34-LM'), mdl('wespeaker-voxceleb-resnet34-LM')));
    return { seg, segP, emb, embP };
  }
  const cos = (a, b) => { let dt = 0, na = 0, nb = 0; for (let i = 0; i < a.length; i++) { dt += a[i]*b[i]; na += a[i]*a[i]; nb += b[i]*b[i]; } return dt / (Math.sqrt(na)*Math.sqrt(nb) || 1); };
  const rmsD = (a) => { let s = 0; for (const v of a) s += v*v; return Math.sqrt(s/a.length); };
  async function embed(D, slice) {
    if (slice.length < 8000) { const q = new Float32Array(8000); q.set(slice); slice = q; }
    const o = await D.emb(await D.embP(slice));
    const t = o.embeddings || o.logits || Object.values(o)[0];
    return Array.from(t.data);
  }
  // Embedding de hablante de un clip (Float32 16 kHz) — para diarización ONLINE (etiquetar turno a turno).
  async function speakerVec(D, audio) { return embed(D, audio); }
  function cosine(a, b) { return cos(a, b); }
  // Nº de hablantes (A1-4, F2 RF-004): K variable de 2 a 6 (códigos A..F). Un valor no numérico cae al tope (6); fuera de rango se acota.
  const MIN_SPEAKERS = 2, MAX_SPEAKERS = 6;
  const clampSpeakers = (n) => { n = Math.floor(Number(n)); return Number.isFinite(n) ? Math.min(MAX_SPEAKERS, Math.max(MIN_SPEAKERS, n)) : MAX_SPEAKERS; };
  // Umbral de similitud coseno (0..1); un valor no numérico cae al umbral por defecto.
  const clampTau = (t, dflt) => { t = Number(t); return Number.isFinite(t) ? Math.min(1, Math.max(0, t)) : dflt; };
  // Clasificador online de hablante: acumula centroides y asigna cada intervención a A/B/… (A..F).
  // Los códigos se asignan por orden de aparición y no cambian durante la sesión (estables); `maxSpeakers` (2-6) y `tau` son configurables.
  function makeSpeakerBook({ tau = 0.5, maxSpeakers = MAX_SPEAKERS } = {}) {
    tau = clampTau(tau, 0.5); maxSpeakers = clampSpeakers(maxSpeakers);
    const cents = []; // {v, n, label}
    return {
      assign(vec) {
        let bi = -1, bv = -2;
        for (let i = 0; i < cents.length; i++) { const s = cos(vec, cents[i].v); if (s > bv) { bv = s; bi = i; } }
        if (bi >= 0 && bv >= tau) { const c = cents[bi]; for (let k = 0; k < c.v.length; k++) c.v[k] = (c.v[k]*c.n + vec[k])/(c.n+1); c.n++; return { label: c.label, sim: +bv.toFixed(2), isNew: false }; }
        if (cents.length >= maxSpeakers) { const c = cents[bi]; return { label: c.label, sim: +bv.toFixed(2), isNew: false }; }
        const label = String.fromCharCode(65 + cents.length); cents.push({ v: vec.slice(), n: 1, label }); return { label, sim: bi >= 0 ? +bv.toFixed(2) : 0, isNew: true };
      },
      count() { return cents.length; },
    };
  }
  // audio: Float32Array mono 16 kHz (diarización por lotes; el asistente usa la versión online, se conserva por fidelidad)
  async function diarize(D, audio, { joinTau = 0.55, mergeTau = 0.5, minSpeechRms = 0.015, win = 1.0, step = 0.5, maxSpeakers = MAX_SPEAKERS } = {}) {
    joinTau = clampTau(joinTau, 0.55); mergeTau = clampTau(mergeTau, 0.5); maxSpeakers = clampSpeakers(maxSpeakers);
    const out = await D.seg(await D.segP(audio));
    const rp = D.segP.post_process_speaker_diarization(out.logits, audio.length)[0] || [];
    let regions = rp.filter(s => (s.end - s.start) >= 0.3).map(s => [+s.start, +s.end]).sort((a, b) => a[0]-b[0]);
    if (!regions.length) regions = [[0, audio.length/16000]];
    const atoms = [];
    for (const [rs, re] of regions) {
      for (let t = rs; t < re - 0.15; t += step) {
        const s = t, e = Math.min(t + win, re);
        if (e - s < 0.6) continue;
        const sl = audio.slice(Math.floor(s*16000), Math.ceil(e*16000));
        if (rmsD(sl) < minSpeechRms) continue;
        atoms.push({ s, e, emb: await embed(D, sl) });
      }
    }
    if (!atoms.length) return [];
    const C = [], N = [], DUR = [];
    for (const a of atoms) {
      let bi = -1, bv = -2;
      for (let i = 0; i < C.length; i++) { const s = cos(a.emb, C[i]); if (s > bv) { bv = s; bi = i; } }
      if (bi >= 0 && bv >= joinTau) { for (let k = 0; k < C[bi].length; k++) C[bi][k] = (C[bi][k]*N[bi] + a.emb[k])/(N[bi]+1); N[bi]++; DUR[bi] += (a.e - a.s); a.c = bi; }
      else { C.push(a.emb.slice()); N.push(1); DUR.push(a.e - a.s); a.c = C.length - 1; }
    }
    let real = C.map((c, i) => ({ i, c, n: N[i], dur: DUR[i] })).filter(r => r.n >= 2 && r.dur >= 1.0);
    if (!real.length) real = C.map((c, i) => ({ i, c, n: N[i], dur: DUR[i] })).sort((a, b) => b.dur - a.dur).slice(0, 1);
    for (let i = 0; i < real.length; i++) for (let j = i+1; j < real.length; j++) {
      if (real[j] && cos(real[i].c, real[j].c) >= mergeTau) { real[i].n += real[j].n; real[j] = null; }
    }
    real = real.filter(Boolean).sort((a, b) => b.n - a.n).slice(0, maxSpeakers);
    const order = []; const labelOf = new Map();
    const nearest = (e) => { let bi = 0, bv = -2; for (let k = 0; k < real.length; k++) { const s = cos(e, real[k].c); if (s > bv) { bv = s; bi = k; } } return { k: bi, sim: bv }; };
    // etiquetas A..F (nunca S<n>); tope maxSpeakers (≤ 6): los grupos sobrantes se fusionan con el más cercano ya etiquetado
    for (const a of atoms) { const { k } = nearest(a.emb); if (!labelOf.has(k) && order.length < maxSpeakers) { order.push(k); labelOf.set(k, String.fromCharCode(64 + order.length)); } }
    for (let k = 0; k < real.length; k++) if (!labelOf.has(k)) {
      let bj = order[0], bv = -2;
      for (const j of order) { const s = cos(real[k].c, real[j].c); if (s > bv) { bv = s; bj = j; } }
      labelOf.set(k, labelOf.get(bj));
    }
    const turns = [];
    for (const a of atoms) { const { k, sim } = nearest(a.emb); const spk = labelOf.get(k);
      const last = turns[turns.length - 1];
      if (last && last.speaker === spk && a.s - last.end <= step + 0.3) { last.end = a.e; last.sim = Math.max(last.sim, +sim.toFixed(2)); }
      else turns.push({ start: +a.s.toFixed(2), end: +a.e.toFixed(2), speaker: spk, sim: +sim.toFixed(2) });
    }
    return turns;
  }
  return { loadDiarizer, speakerVec, cosine, makeSpeakerBook, diarize, MIN_SPEAKERS, MAX_SPEAKERS };
})();
export const { loadDiarizer, speakerVec, makeSpeakerBook } = Diar;

// diarizador (descarga al primer uso)
let diarP = null; export async function getDiar() { if (!diarP) diarP = (async () => { dlShow('Descargando el separador de voces…'); return await loadDiarizer(await tf(), { device: DEVICE }); })().catch(e => loadFailed(e, () => { diarP = null; })); return diarP; }

/* ===================================================================================================
 * traducción (Translator API de Chrome o opus-mt con pivote por en; caché de pipelines)
 * =================================================================================================*/
const trCache = new Map();
export async function chromeTranslator(src, tgt) { const T = self.Translator || self.translation; if (!T) return null; const key = 'ct' + src + tgt; if (trCache.has(key)) return trCache.get(key);
  try { const av = T.availability ? await T.availability({ sourceLanguage: src, targetLanguage: tgt }) : 'available'; if (av === 'unavailable') return null;
    const t = await (T.create ? T.create({ sourceLanguage: src, targetLanguage: tgt }) : T.createTranslator({ sourceLanguage: src, targetLanguage: tgt })); trCache.set(key, t); return t; } catch { return null; } }
// NLLB-200 (TASK-038.3): un unico modelo local del catalogo traduce directo entre los 10 idiomas, sin pivote por en. Cache del pipeline por promesa.
const NLLB_CLAVE = 'nllb-200-distilled-600M';
async function nllb(src, tgt, text) { if (src === tgt) return text;
  const s = nllbCode(src), t = nllbCode(tgt); if (!s || !t) throw new Error('NLLB no soporta el par ' + src + '→' + tgt + '.');
  requireLocal(NLLB_CLAVE);   // N-1 (DP-15): si no esta instalado se lanza el aviso, nunca se pide a terceros
  const id = mid(NLLB_CLAVE); if (!trCache.has(id)) {
    const p = (async () => { const { pipeline } = await tf(); DL.busy++; dlShow('Descargando modelo de traducción NLLB…');
      try { return await withModel(NLLB_CLAVE, () => pipeline('translation', id, mdl(NLLB_CLAVE, { dtype: 'q8', progress_callback: dlProgress }))); }
      finally { if (--DL.busy === 0) dlDone(); } })();
    trCache.set(id, p); p.catch(() => { trCache.delete(id); }); }
  const r = await (await trCache.get(id))(text, { src_lang: s, tgt_lang: t }); return r[0].translation_text; }
async function opus(src, tgt, text) { if (src === tgt) return text;
  // N-1 (DP-15): los opus-mt del par deben ser locales (ambos del pivote) antes de descargar o cargar nada.
  if (src === 'en' || tgt === 'en') requireLocal(`opus-mt-${src}-${tgt}`); else { requireLocal(`opus-mt-${src}-en`); requireLocal(`opus-mt-en-${tgt}`); }
  const { pipeline } = await tf();
  const hop = async (a, b, txt) => { const clave = `opus-mt-${a}-${b}`; const id = mid(clave); if (!trCache.has(id)) { DL.busy++; dlShow(`Descargando modelo de traducción ${a}→${b}…`);
    try { trCache.set(id, await withModel(clave, () => pipeline('translation', id, mdl(clave, { dtype: 'fp32', progress_callback: dlProgress })))); }
    finally { if (--DL.busy === 0) dlDone(); } }   /* oculta siempre (éxito o error), salvo que otra carga siga en curso */
    const r = await trCache.get(id)(txt); return r[0].translation_text; };
  /* H-1 (DP-15): los errores se propagan (ya no se devuelve '[mensaje]'); los consumidores avisan y no guardan traduccion. */
  if (src === 'en' || tgt === 'en') return await hop(src, tgt, text); return await hop('en', tgt, await hop(src, 'en', text)); }
// Idioma del modulo -> codigo FLORES-200 de NLLB (TASK-038.2). Cubre los 10 idiomas de la vista; nllbCode devuelve '' si no hay mapeo.
export const NLLB_LANG = { es: 'spa_Latn', en: 'eng_Latn', fr: 'fra_Latn', de: 'deu_Latn', it: 'ita_Latn', pt: 'por_Latn', ca: 'cat_Latn', nl: 'nld_Latn', ru: 'rus_Cyrl', uk: 'ukr_Cyrl' };
export const nllbCode = (lang) => NLLB_LANG[lang] || '';
// engine: 'opus' (predeterminado: Translator API de Chrome si esta, si no opus-mt con pivote por en) | 'nllb' (modelo local NLLB directo, sin Translator API).
// Contrato compartido: se conserva translate(src, tgt, text) y el motor va como 4o parametro opcional (no cambia a los consumidores actuales).
export async function translate(src, tgt, text, engine) { if (engine === 'nllb') return await nllb(src, tgt, text);
  const ct = await chromeTranslator(src, tgt); if (ct) { try { return await ct.translate(text); } catch {} } return await opus(src, tgt, text); }

/* ===================================================================================================
 * sentimiento y entidades por turno (TASK-030.5, RF-007): modelos locales del catalogo, cargados al primer uso
 * =================================================================================================*/
export const NLP_MAX_CHARS = 2000;   // tope de texto que se envia al modelo (y de JSON de Entidades que acepta el servidor)
const nlpCache = new Map();
async function nlpPipeline(task, clave) { requireLocal(clave);   // N-1 (DP-15): si no esta instalado se lanza el aviso, nunca se pide a terceros
  const id = mid(clave); if (!nlpCache.has(id)) {
    const p = (async () => { const { pipeline } = await tf(); DL.busy++; dlShow('Descargando modelo de ' + (task === 'text-classification' ? 'sentimiento' : 'entidades') + '…');
      try { return await withModel(clave, () => pipeline(task, id, mdl(clave, { dtype: 'q8', progress_callback: dlProgress }))); }
      finally { if (--DL.busy === 0) dlDone(); } })();
    nlpCache.set(id, p); p.catch(() => { nlpCache.delete(id); }); }
  return nlpCache.get(id); }
const nlpClip = (text) => String(text == null ? '' : text).trim().slice(0, NLP_MAX_CHARS);
// Estrellas del modelo ("1 star".."5 stars") -> 'negativo' (1-2), 'neutro' (3), 'positivo' (4-5); '' si no hay texto o la etiqueta no es reconocible.
export async function getSentiment(text) { const t = nlpClip(text); if (!t) return '';
  const clf = await nlpPipeline('text-classification', 'sentimiento-multilingue'); const r = await clf(t, { top_k: 1 });
  const top = Array.isArray(r) ? (Array.isArray(r[0]) ? r[0][0] : r[0]) : r; const m = /([1-5])/.exec(String((top && top.label) || '')); if (!m) return '';
  const n = +m[1]; return n <= 2 ? 'negativo' : (n === 3 ? 'neutro' : 'positivo'); }
// Entidades [{t:'PER'|'ORG'|'LOC'|'DATE', v:'texto'}]: une los sub-tokens (##) y los tokens contiguos B-/I- del mismo tipo; sin repetidos y como maximo 20.
export async function getNER(text) { const t = nlpClip(text); if (!t) return [];
  const ner = await nlpPipeline('token-classification', 'ner-multilingue'); const toks = (await ner(t)) || [];
  const out = [], seen = new Set(); let cur = null, last = -2;
  const flush = () => { if (cur) { const v = cur.v.trim(); const k = cur.t + '|' + v.toLowerCase(); if (v && !seen.has(k)) { seen.add(k); out.push({ t: cur.t, v }); } cur = null; } };
  for (const k of toks) { const lab = String(k.entity_group || k.entity || ''); const m = /^(B|I)-(.+)$/.exec(lab); if (!m) { flush(); continue; }
    const word = String(k.word || ''), sub = word.startsWith('##'), piece = sub ? word.slice(2) : word, idx = typeof k.index === 'number' ? k.index : last + 1;
    if (cur && cur.t === m[2] && (sub || (m[1] === 'I' && idx === last + 1))) cur.v += sub ? piece : ' ' + piece;
    else { flush(); cur = { t: m[2], v: piece }; }
    last = idx; }
  flush(); return out.slice(0, 20); }

/* ===================================================================================================
 * LLM local (TASK-037.14): copiloto y resumen en el navegador con el pipeline text-generation de transformers.js.
 * El servidor entrega los `messages` ya armados (modo local, ADR-0030) y el modelo SOLO se carga del catalogo local
 * (requireLocal: nunca de terceros). Se carga al primer uso y se reutiliza. Los errores son controlados (Error con
 * `code`: 'no_local' modelo no instalado, 'load' fallo de carga o de dispositivo, 'gen' fallo al generar, 'parse'
 * salida que no es JSON): en modo auto, sesion.js cae a remoto con 'no_local' o 'load'.
 * =================================================================================================*/
export const localModelReady = (clave) => isLocal(clave);   // el servidor solo entrega modelRev de modelos instalados y verificados
export const LLM_MAX_NEW_TOKENS = 768;   // tope duro de tokens generados (se recorta cualquier valor pedido)
const llmErr = (code, message) => { const e = new Error(message); e.code = code; return e; };
const llmCache = new Map();
async function llmPipeline(clave) {
  if (!isLocal(clave)) throw llmErr('no_local', 'El modelo local ' + clave + ' no está instalado en el catálogo: pide a un administrador que lo descargue.');
  const id = mid(clave);
  if (!llmCache.has(id)) {
    const p = (async () => { await persistReady; await deviceReady; const { pipeline } = await tf(); DL.busy++; dlShow('Descargando modelo de lenguaje…');
      try { return await withModel(clave, () => pipeline('text-generation', id, mdl(clave, { dtype: 'q4f16', device: DEVICE, progress_callback: dlProgress }))); }
      catch (e) { throw llmErr('load', 'No se pudo cargar el modelo local (' + String((e && e.message) || e).slice(0, 160) + ').'); }
      finally { if (--DL.busy === 0) dlDone(); } })();
    llmCache.set(id, p); p.catch(() => { llmCache.delete(id); }); }
  return llmCache.get(id); }
// Extrae el primer objeto JSON de la salida del modelo (admite bloque ```json y texto alrededor); null si no hay JSON valido.
export function parseLocalJson(text) {
  const t = String(text == null ? '' : text).replace(/```(?:json)?/gi, '');
  for (let i = t.indexOf('{'); i !== -1; i = t.indexOf('{', i + 1)) {
    let depth = 0, inStr = false, esc = false;
    for (let j = i; j < t.length; j++) { const c = t[j];
      if (inStr) { if (esc) esc = false; else if (c === '\\') esc = true; else if (c === '"') inStr = false; continue; }
      if (c === '"') inStr = true; else if (c === '{') depth++; else if (c === '}' && --depth === 0) {
        try { const o = JSON.parse(t.slice(i, j + 1)); if (o && typeof o === 'object' && !Array.isArray(o)) return o; } catch {}
        break; } } }
  return null; }
// messages: [{role:'system'|'user', content}] del servidor. Devuelve el objeto JSON parseado ({advice,surface} o {resumen,acta});
// opts.maxTokens (1..LLM_MAX_NEW_TOKENS) y opts.signal no son obligatorios. Lanza Error con `code` (ver arriba).
export async function runLocalChat(messages, clave, opts = {}) {
  if (!Array.isArray(messages) || !messages.length) throw llmErr('gen', 'No hay mensajes que enviar al modelo local.');
  const gen = await llmPipeline(clave);
  const max = Math.max(1, Math.min(LLM_MAX_NEW_TOKENS, Math.floor(+opts.maxTokens) || 512));
  let out;
  try { out = await gen(messages.map(m => ({ role: String(m.role), content: String(m.content) })), { max_new_tokens: max, do_sample: false, return_full_text: false }); }
  catch (e) { throw llmErr('gen', 'El modelo local no pudo responder (' + String((e && e.message) || e).slice(0, 160) + ').'); }
  let text = out && out[0] ? out[0].generated_text : '';
  if (Array.isArray(text)) { const last = text[text.length - 1]; text = last && last.content; }
  const json = parseLocalJson(text);
  if (!json) throw llmErr('parse', 'El modelo local devolvió una respuesta que no es JSON.');
  return json; }

/* ===================================================================================================
 * TTS: voz del sistema, medio-dúplex (ttsBusy y muted son enlaces vivos exportados)
 * =================================================================================================*/
const speechLocale = {es:'es-ES',en:'en-US',fr:'fr-FR',de:'de-DE',it:'it-IT',pt:'pt-PT',ca:'ca-ES',nl:'nl-NL',ru:'ru-RU',uk:'uk-UA'};
export let ttsBusy = false;
let ttsToken = 0, ttsGuard = null;
// La voz esta DESACTIVADA por defecto: solo se activa si el usuario la activo y confirmo el aviso de descarga
// (clave 'elffuss_tr_voice_on' = '1'). La clave antigua 'elffuss_tr_muted' ya no se lee (no distingue eleccion explicita).
export let muted = true;
try { muted = localStorage.getItem('elffuss_tr_voice_on') !== '1'; } catch {}
let ttsUsed = false;   // true solo si se ha tocado speechSynthesis (con la voz desactivada nunca se toca)
export function setMuted(v) { muted = !!v; }
export function speak(text, lang) { if (muted) return; ttsUsed = true; try { const tok = ++ttsToken; speechSynthesis.cancel(); const u = new SpeechSynthesisUtterance(text);
  const loc = speechLocale[lang] || lang; u.lang = loc; u.rate = 1;
  const vs = speechSynthesis.getVoices() || []; const v = vs.find(x => x.lang && x.lang.toLowerCase().replace('_', '-').startsWith(loc.toLowerCase().slice(0, 2))); if (v) u.voice = v;
  ttsBusy = true;
  // Perro guardián: si onend/onerror NO llega (pestaña oculta a media frase), ttsBusy quedaría en true para siempre.
  clearTimeout(ttsGuard);
  ttsGuard = setTimeout(() => { ttsBusy = false; }, Math.min(30000, 1500 + text.length*95));
  const done = () => { if (tok === ttsToken) setTimeout(() => { if (tok === ttsToken) { ttsBusy = false; clearTimeout(ttsGuard); } }, 400); };
  u.onend = done; u.onerror = done; speechSynthesis.speak(u); } catch (e) { ttsBusy = false; clearTimeout(ttsGuard); } }
export function ttsRelease() { if (ttsUsed) { try { speechSynthesis.cancel(); } catch {} } modelStop(); clearTimeout(ttsGuard); ttsToken++; ttsBusy = false; }

/* ===================================================================================================
 * TTS por modelo local: Supertonic-3 (TASK-039.2, 039.9, 039.3; D-11 revisada, ADR-0032, spike TASK-039.8 OK).
 * Pipeline `text-to-speech` de la transformers.js vendorizada con el modelo `tts-local` del catalogo (mismo origen local que el
 * resto de modelos: modelsBase + modelRev; sin modelo instalado lanza un error claro y NUNCA cae a un CDN). Sin fonemizador.
 * Valores del spike (specs/technical.md §9.4): device wasm, dtype encoder fp32 + denoiser q8 + vocoder fp32, steps 5, speed 1.05,
 * bloques de <= 300 caracteres, salida mono de 44,1 kHz. Solo las 10 voces predefinidas (OpenRAIL-M: sin clonacion ni estilos de terceros).
 * El audio es contenido generado por una maquina: la pantalla del Traductor lo indica con una nota fija (TASK-039.4).
 * =================================================================================================*/
export const TTS_LANGS = ['es', 'en', 'fr', 'it', 'pt', 'de', 'nl', 'ru', 'uk'];
export const TTS_VOICES = ['F1', 'F2', 'F3', 'F4', 'F5', 'M1', 'M2', 'M3', 'M4', 'M5'];
export const TTS_MODEL = 'tts-local';
export const TTS_STEPS = 5, TTS_SPEED = 1.05, TTS_CHUNK_MAX = 300;
const TTS_DTYPE = { text_encoder: 'fp32', latent_denoiser: 'q8', voice_decoder: 'fp32' };
const ttsErr = (code, message) => { const e = new Error(message); e.code = code; return e; };
export const ttsModelReady = () => isLocal(TTS_MODEL);
// URL del mismo origen de una voz predefinida: la misma que compone la libreria para los demas archivos del modelo.
function ttsVoiceUrl(voice) {
  return location.origin + '/' + String(CFG.modelsBase).trim().replace(/^\/+/, '').replace(/\/*$/, '/') + TTS_MODEL + '/' + encodeURIComponent(CFG.modelRev[TTS_MODEL]) + '/voices/' + voice + '.bin'; }
let ttsPipeP = null;
// Carga (una vez) el pipeline desde el modelo local. Falla con Error de `code` no_local o load; no deja promesa fallida en cache.
export async function loadTts() {
  if (!ttsModelReady()) throw ttsErr('no_local', 'El modelo de voz ' + TTS_MODEL + ' no está instalado en el catálogo local: pide a un administrador que lo descargue (no se descarga de terceros).');
  if (!ttsPipeP) {
    ttsPipeP = (async () => { await persistReady; const { pipeline } = await tf(); DL.busy++; dlShow('Descargando modelo de voz…');
      try { return await withModel(TTS_MODEL, () => pipeline('text-to-speech', mid(TTS_MODEL), mdl(TTS_MODEL, { device: 'wasm', dtype: TTS_DTYPE, progress_callback: dlProgress }))); }
      catch (e) { throw ttsErr('load', 'No se pudo cargar el modelo de voz (' + String((e && e.message) || e).slice(0, 160) + ').'); }
      finally { if (--DL.busy === 0) dlDone(); } })();
    ttsPipeP.catch(() => { ttsPipeP = null; }); }
  return ttsPipeP; }
// Sintetiza UN bloque envuelto como <lang>texto</lang>. Devuelve {samples: Float32Array mono, sampling_rate: 44100}.
export async function synthChunk(text, lang, voice) {
  if (!TTS_LANGS.includes(lang)) throw ttsErr('lang', 'El idioma "' + String(lang) + '" no tiene voz del modelo (solo ' + TTS_LANGS.join(', ') + '): usa la voz del sistema.');
  if (!TTS_VOICES.includes(voice)) throw ttsErr('voice', 'Voz "' + String(voice) + '" no válida: solo las predefinidas ' + TTS_VOICES.join(', ') + '.');
  const t = String(text == null ? '' : text).replace(/[<>]/g, ' ').trim();   // sin < ni >: el texto no puede abrir ni cerrar etiquetas de idioma
  if (!t) throw ttsErr('empty', 'No hay texto que sintetizar.');
  const tts = await loadTts();
  let out;
  try { out = await tts('<' + lang + '>' + t + '</' + lang + '>', { speaker_embeddings: ttsVoiceUrl(voice), num_inference_steps: TTS_STEPS, speed: TTS_SPEED }); }
  catch (e) { throw ttsErr('synth', 'La síntesis de voz falló (' + String((e && e.message) || e).slice(0, 160) + ').'); }
  const samples = out && (out.audio || out.samples);
  if (!samples || !samples.length) throw ttsErr('synth', 'La síntesis de voz no devolvió audio.');
  return { samples, sampling_rate: out.sampling_rate || 44100 }; }

// Trocea el texto en bloques de <= max caracteres cortando por frases; una frase mayor que el tope se parte en la ultima coma o espacio.
export function splitTtsChunks(text, max = TTS_CHUNK_MAX) {
  const t = String(text == null ? '' : text).replace(/\s+/g, ' ').trim(); if (!t) return [];
  const sentences = t.match(/[^.!?…。]+(?:[.!?…。]+["'”’)\]]*\s*|$)/g) || [t];
  const pieces = [];
  for (let s of sentences) { s = s.trim(); while (s.length > max) {
    let cut = Math.max(s.lastIndexOf(', ', max - 1), s.lastIndexOf('; ', max - 1)); if (cut < max / 3) cut = s.lastIndexOf(' ', max); if (cut < 1) cut = max - 1;
    pieces.push(s.slice(0, cut + 1).trim()); s = s.slice(cut + 1).trim(); }
    if (s) pieces.push(s); }
  const chunks = []; let cur = '';
  for (const p of pieces) { if (cur && (cur + ' ' + p).length > max) { chunks.push(cur); cur = p; } else cur = cur ? cur + ' ' + p : p; }
  if (cur) chunks.push(cur);
  return chunks; }

// Reproduccion por AudioContext cancelable. modelSession agrupa lo que stopSpeakModel debe soltar.
let modelSession = null;
function modelStop() {
  const s = modelSession; modelSession = null; if (!s) return;
  s.cancelled = true; clearTimeout(s.guard);
  try { if (s.src) { s.src.onended = null; s.src.stop(); } } catch {}
  try { if (s.ctx && s.ctx.state !== 'closed') s.ctx.close(); } catch {}
  if (s.wake) s.wake(); }
// Corta el audio y la cola, cierra el AudioContext y libera el medio duplex (ttsRelease).
export function stopSpeakModel() { modelStop(); ttsRelease(); }
// Lee `text` con el modelo local bloque a bloque y en orden (el siguiente se sintetiza mientras suena el anterior).
// Resuelve true si termino y false si se cancelo (stopSpeakModel, otra lectura o ttsRelease); un fallo de sintesis libera recursos y rechaza.
export async function speakModel(text, lang, voice) {
  if (muted) return false;
  const chunks = splitTtsChunks(text); if (!chunks.length) return false;
  stopSpeakModel();
  const AC = window.AudioContext || window.webkitAudioContext; if (!AC) throw ttsErr('audio', 'Este navegador no puede reproducir audio con AudioContext.');
  const s = { cancelled: false, ctx: new AC(), src: null, guard: null, wake: null }; modelSession = s;
  const tok = ++ttsToken;
  const finish = () => { if (modelSession === s) modelSession = null; try { if (s.ctx.state !== 'closed') s.ctx.close(); } catch {}
    if (tok === ttsToken) setTimeout(() => { if (tok === ttsToken) { ttsBusy = false; clearTimeout(ttsGuard); } }, 400); };
  try {
    try { await s.ctx.resume(); } catch {}
    let next = synthChunk(chunks[0], lang, voice); next.catch(() => {});
    for (let i = 0; i < chunks.length; i++) {
      const audio = await next; if (s.cancelled) return false;
      if (i + 1 < chunks.length) { next = synthChunk(chunks[i + 1], lang, voice); next.catch(() => {}); }
      const buf = s.ctx.createBuffer(1, audio.samples.length, audio.sampling_rate); buf.copyToChannel(audio.samples, 0);
      const src = s.ctx.createBufferSource(); src.buffer = buf; src.connect(s.ctx.destination); s.src = src;
      ttsBusy = true; clearTimeout(ttsGuard); ttsGuard = setTimeout(() => { ttsBusy = false; }, Math.min(60000, 4000 + buf.duration * 1000));
      await new Promise(res => { s.wake = res; src.onended = res; clearTimeout(s.guard); s.guard = setTimeout(res, buf.duration * 1000 + 3000); src.start(); });
      s.wake = null; clearTimeout(s.guard); if (s.cancelled) return false; }
    return true;
  } catch (e) { s.cancelled = true; throw e; }
  finally { finish(); } }

// TASK-039.3: motor de voz para un idioma. pref: 'sistema' | 'modelo' | '' (sin preferencia). Devuelve {engine: 'sistema'|'modelo', notice}.
// Solo los idiomas de TTS_LANGS pueden usar el modelo (el catalan y el resto usan speechSynthesis, con aviso); el modelo requiere `tts-local`
// instalado. Con preferencia manda la preferencia si es viable; sin ella, el modelo se usa cuando el idioma no tiene voz del sistema.
export function systemVoiceFor(lang) {
  try { const loc = String(speechLocale[lang] || lang).toLowerCase().slice(0, 2); const vs = speechSynthesis.getVoices() || [];
    return vs.some(x => x.lang && x.lang.toLowerCase().replace('_', '-').startsWith(loc)); } catch { return false; } }
export function chooseVoice(lang, pref = '') {
  const inModel = TTS_LANGS.includes(lang), ready = inModel && ttsModelReady(), sys = systemVoiceFor(lang);
  if (pref === 'modelo') {
    if (ready) return { engine: 'modelo', notice: '' };
    return { engine: 'sistema', notice: inModel ? 'El modelo de voz no está instalado: se usa la voz del sistema.' : 'El idioma ' + lang + ' no tiene voz del modelo: se usa la voz del sistema.' }; }
  if (pref === 'sistema') return { engine: 'sistema', notice: '' };
  if (ready && !sys) return { engine: 'modelo', notice: '' };
  if (!inModel) return { engine: 'sistema', notice: 'El idioma ' + lang + ' no tiene voz del modelo: se usa la voz del sistema.' };
  return { engine: 'sistema', notice: sys ? '' : 'No hay voz del sistema para ' + lang + ' ni modelo de voz instalado.' }; }
