/*
 * Asistente IA de coreEngine: UI de las pantallas de sesion (Conversaciones, Traductor y Transcriptor de archivos).
 * mount(cfg) con cfg.mode = 'conversaciones' | 'traductor' | 'transcriptor' | 'analisis' | 'ocr'.
 *
 * Basado en "Elffuss Translator" (index.html + diarize.mjs) de KikoCis,
 * https://github.com/KikoCis/elffuss-translator
 * Copyright (c) KikoCis. Licencia Apache-2.0 (http://www.apache.org/licenses/LICENSE-2.0).
 * Modificado para coreEngine: ids con prefijo "trd-", copiloto por fetch al endpoint del servidor (en lugar de
 * window.open/postMessage), surface en iframe sandbox sin scripts, consentimiento y persistencia de turnos.
 * Texto de la licencia en admin/app/modules/asistenteIA/README.md y LICENSE-APACHE-2.0.txt.
 *
 * Se importa bajo demanda desde la vista de sesion (import() dinamico); ningun layout lo referencia.
 * El nucleo (asistente.core.js) se importa con la misma cadena ?v= para invalidar la cache a la vez.
 */
const V = new URL(import.meta.url).search;
const C = await import('./asistente.core.js' + V);
const { $, setStatus, api, getRoot, populateMics, startWave, makeVadAuto, makeSpeakerBook, speakerVec, getDiar, getASR,
        transcribe, dlShow, dlDone, ttsRelease, speak, translate, chromeTranslator, setMuted, getSentiment, getNER } = C;

/* ===================================================================================================
 * Transcriptor de archivos (B2, TASK-022.5): cfg.mode = 'transcriptor'.
 * Elegir un archivo de audio -> decodificar y trocear con VAD en el navegador (AudioFile.decodeChunked: hasta 60 min por trozos con WebCodecs,
 * 30 min sin ellos) -> por segmento: diarizar (hasta 6 hablantes A..F) + Whisper -> mostrar -> enviar TODOS los segmentos a sesion/guardar
 * (reemplaza los anteriores). El audio nunca se envia al servidor. Un archivo terminado se guarda solo; si se cancela, falla la
 * decodificacion o falla el guardado, el boton «Guardar lo transcrito» deja la decision al usuario (guardar reemplaza lo anterior).
 * Reutiliza el nucleo (C.*) y los mismos ids "trd-" del resto de pantallas; todo con DOM y textContent (sin innerHTML con datos).
 * =================================================================================================*/
const TX_MAX_SEG = 5000, TX_MAX_BYTES = 1048576, TX_MAX_TEXT = 4000;   // topes del servidor (specs/api.md): segmentos, texto total, texto por segmento
const TX_STT_MB = { 'whisper-tiny': { q8: 41 }, 'whisper-base': { q8: 80, fp32: 145 }, 'whisper-small': { q8: 249 } };
const txTime = ms => { const t = Math.floor(ms / 1000), h = Math.floor(t / 3600), m = Math.floor(t % 3600 / 60), s = t % 60, p = n => String(n).padStart(2, '0'); return (h ? h + ':' : '') + p(m) + ':' + p(s); };
const txBytes = t => new TextEncoder().encode(t).length;

function mountTranscriptor(cfg) {
  const TRD = C.configure(cfg);
  const nameOf = c => (TRD.langs[c] || c);
  $('title').textContent = TRD.title;
  $('langA').appendChild(new Option(nameOf(TRD.lang), TRD.lang)); $('langA').value = TRD.lang;   // idioma fijado por la transcripcion

  // ── motor de transcripcion: Auto/Tiny/Base/Small, solo los instalados en el catalogo local (sin red a terceros) ──
  const STT_KEY = 'asistente_stt_motor';
  const sttSel = document.createElement('select'); sttSel.id = 'trd-sttMotor';
  const instW = C.whisperInstalled();
  for (const [v, t] of [['auto', 'Auto (según el dispositivo)'], ['tiny', 'Tiny (ligero)'], ['base', 'Base'], ['small', 'Small (más preciso)']]) {
    const o = new Option(v !== 'auto' && !instW.includes(v) ? t + ' — no instalado' : t, v); if (v !== 'auto' && !instW.includes(v)) o.disabled = true; sttSel.appendChild(o); }
  try { const sv = localStorage.getItem(STT_KEY); if (sv && [...sttSel.options].some(o => o.value === sv && !o.disabled)) sttSel.value = sv; } catch {}
  const sttLbl = document.createElement('label'); sttLbl.className = 'fld microw'; sttLbl.append('Motor de transcripción', sttSel);
  const sttUsed = document.createElement('span'); sttUsed.id = 'trd-sttUsed'; sttUsed.setAttribute('aria-live', 'polite'); sttLbl.appendChild(sttUsed);
  const consentLbl = $('consent').closest('label'); consentLbl.parentNode.insertBefore(sttLbl, consentLbl);
  C.setASRPref(sttSel.value);
  sttSel.onchange = () => { C.setASRPref(sttSel.value); sttUsed.textContent = ''; try { localStorage.setItem(STT_KEY, sttSel.value); } catch {} };

  // ── consentimiento de descarga de modelos (primera vez) ──
  async function estimate() {
    try { const p = C.pickWhisper(sttSel.value, await C.detectDevice()); const mb = (TX_STT_MB[p.modelo] || {})[p.dtype];
      return mb ? { stt: '~' + mb + ' MB', total: '~' + (mb + 34) + ' MB' } : { stt: 'tamaño desconocido', total: '—' };
    } catch (e) { return { stt: 'no instalado', total: '~34 MB' }; } }
  async function askConsent() { const est = await estimate(); return new Promise(res => {
    const list = $('dlList'); list.replaceChildren();
    for (const [a, b] of [['Reconocimiento de voz', 'Whisper · ' + sttSel.options[sttSel.selectedIndex].text + ' · ' + est.stt], ['Separar quién habla', 'pyannote + wespeaker · ~32 MB']]) {
      const it = document.createElement('div'); it.className = 'it'; const bb = document.createElement('b'); bb.textContent = a; const sp = document.createElement('span'); sp.textContent = b; it.append(bb, sp); list.appendChild(it); }
    $('dlSize').textContent = est.total;
    const w = $('dlWarn'); if (C.isMobile || C.onBattery) { w.hidden = false; w.textContent = C.isMobile ? 'Móvil: modelo ligero, pero descarga datos y gasta batería. Mejor con Wi-Fi.' : 'Batería (sin cargador): correr el modelo consume energía. Mejor enchufado.'; } else w.hidden = true;
    $('dlModal').hidden = false;
    $('dlYes').onclick = () => { $('dlModal').hidden = true; res(true); };
    $('dlNo').onclick  = () => { $('dlModal').hidden = true; res(false); }; }); }

  // ── estado de la transcripcion en curso ──
  let segs = [], textBytes = 0, unsaved = false, upCtl = null, saving = false, capNote = '', fileName = '';   // fileName: nombre del audio elegido (TASK-022.12)
  const fileEl = $('audioFile'), progEl = $('audioProg'), cancelEl = $('audioCancel'), msgEl = $('audioMsg'), saveEl = $('save');
  const idleMsg = msgEl.textContent;
  const upMsg = (t, isErr = false) => { msgEl.textContent = t; msgEl.classList.toggle('err', isErr); };
  const sleep = ms => new Promise(r => setTimeout(r, ms));
  const setUnsaved = v => { unsaved = v; saveEl.hidden = !v || saving || !segs.length; };
  window.addEventListener('beforeunload', e => { if (unsaved && segs.length) { e.preventDefault(); e.returnValue = ''; } });

  // Segmento mostrado: hablante, tiempos y texto (todo textContent)
  function paintSeg(sg) {
    const em = $('emptyMsg'); if (em) em.remove();
    const el = document.createElement('div'); el.className = 'sub ' + ((sg.Hablante.charCodeAt(0) - 65) % 2 === 0 ? 'a' : 'b');
    const who = document.createElement('div'); who.className = 'who'; who.textContent = 'Hablante ' + sg.Hablante + ' · ' + txTime(sg.InicioMs) + ' – ' + txTime(sg.FinMs);
    const src = document.createElement('div'); src.className = 'src'; src.textContent = sg.Texto;
    el.append(who, src); $('log').appendChild(el); $('log').scrollTop = $('log').scrollHeight; }

  // Un segmento del VAD: diarizar + Whisper. Devuelve false si se alcanzo un tope del servidor (se detiene el proceso).
  let book = null, lastDurMs = 0;
  async function processSeg(sg, signal) {
    if (signal.aborted) throw Object.assign(new Error('Proceso cancelado.'), { code: 'abort' });
    if (segs.length >= TX_MAX_SEG) return false;
    const D = await C.getDiar(); const vec = await speakerVec(D, sg.audio16k); const { label } = book.assign(vec);
    const text = await transcribe(sg.audio16k, TRD.lang);
    if (signal.aborted) throw Object.assign(new Error('Proceso cancelado.'), { code: 'abort' });
    if (!text || text === '__SILENCE__') return true;
    const t = String(text).trim().slice(0, TX_MAX_TEXT); const b = txBytes(t);
    if (!t || textBytes + b > TX_MAX_BYTES) return false;
    const rec = { Hablante: label, InicioMs: Math.max(0, Math.round(sg.startMs)), FinMs: Math.max(Math.round(sg.startMs), Math.round(sg.endMs)), Texto: t };
    segs.push(rec); textBytes += b; paintSeg(rec); lastDurMs = Math.max(lastDurMs, rec.FinMs); setUnsaved(true);
    return true; }

  // Guardado: reemplaza los segmentos de la transcripcion en el servidor
  async function saveAll() {
    if (saving || !segs.length) return false;
    saving = true; saveEl.hidden = true; setStatus('Guardando la transcripción…', 'work');
    try {
      const used = C.ASR_USED; const modelo = used ? String(used.modelo + '-' + used.dtype).replace(/[^A-Za-z0-9._|-]/g, '').slice(0, 64) : '-';
      const r = await api(TRD.urlGuardar, { idTranscripcion: TRD.c, segmentos: segs, DuracionSeg: Math.max(1, Math.ceil((TRD.durationMs || lastDurMs) / 1000)), Modelo: modelo || '-', NombreArchivo: fileName });
      if (!r.ok) { upMsg('No se pudo guardar: ' + ((r.json && r.json.message) || ('error ' + r.status)), true); setStatus('No se pudo guardar la transcripción.', 'err'); return false; }
      setUnsaved(false); upMsg('Transcripción guardada: ' + segs.length + ' segmentos.' + capNote, !!capNote); setStatus('Transcripción guardada.', ''); return true;
    } catch (e) { upMsg('No se pudo guardar (sin conexión).', true); setStatus('No se pudo guardar la transcripción.', 'err'); return false; }
    finally { saving = false; setUnsaved(unsaved); } }
  saveEl.onclick = () => { saveAll(); };

  // Elegir archivo: decodificar por trozos, procesar cada segmento, guardar al terminar
  const upBusy = on => { fileEl.disabled = on; cancelEl.hidden = !on; progEl.hidden = !on; if (!on) progEl.value = 0; };
  cancelEl.onclick = () => { if (upCtl) upCtl.abort(); };
  fileEl.onchange = async () => {
    const file = fileEl.files && fileEl.files[0]; if (!file || upCtl) return;
    if (unsaved && segs.length && !window.confirm('Hay una transcripción sin guardar que se perderá. ¿Continuar con otro archivo?')) { fileEl.value = ''; return; }
    fileName = String(file.name || '').slice(0, 255);   // se conserva tras limpiar el input: tambien lo envia «Guardar lo transcrito» tras cancelar
    upCtl = new AbortController(); const signal = upCtl.signal;
    segs = []; textBytes = 0; lastDurMs = 0; capNote = ''; TRD.durationMs = 0; setUnsaved(false); $('log').replaceChildren(); book = makeSpeakerBook({ tau: 0.5, maxSpeakers: 6 });
    upBusy(true); upMsg('Leyendo el audio…'); setStatus('Procesando el audio…', 'work');
    let capped = false, ok = false;
    try {
      const r = await C.AudioFile.decodeChunked(file, { signal,
        onProgress: (p, ph) => { progEl.value = ph === 'procesando por trozos' ? Math.round(p * 100) : Math.round(p * 50); upMsg('Audio: ' + ph + ' (' + Math.round(p * 100) + ' %)'); },
        onSegment: async sg => { if (capped) return; upMsg('Transcribiendo el segmento ' + (segs.length + 1) + '…'); if (!(await processSeg(sg, signal))) capped = true; } });
      TRD.durationMs = r.durationMs;
      const list = r.segments || [];   // audios de hasta 30 min: decode() devuelve todos los segmentos juntos (sin onSegment)
      for (let i = 0; i < list.length && !capped; i++) {
        progEl.value = 50 + Math.round(i / list.length * 50); upMsg('Transcribiendo el segmento ' + (i + 1) + ' de ' + list.length + '…');
        if (!(await processSeg(list[i], signal))) capped = true; list[i] = null;   // libera el audio ya procesado
      }
      if (!segs.length) { upMsg('No se detectó voz en el audio.', true); setStatus('Sin voz en el audio.', 'err'); return; }
      progEl.value = 100; ok = true;
      if (capped) { capNote = ' Se alcanzó el tope de ' + TX_MAX_SEG + ' segmentos o 1 MB de texto: el resto del audio no se transcribió.'; upMsg(capNote.trim(), true); }
    } catch (e) {
      if (e && e.code === 'abort') { upMsg('Proceso cancelado.' + (segs.length ? ' Puedes guardar lo transcrito hasta ahora.' : '')); setStatus('Proceso cancelado.', ''); }
      else if (e && e.code === 'limit') { upMsg(e.message, true); setStatus(e.message, 'err'); }
      else { const m = String((e && e.message) || e).slice(0, 120); upMsg('No se pudo procesar el audio: ' + m + (segs.length ? ' Puedes guardar lo transcrito hasta ahora.' : ''), true); setStatus('No se pudo procesar el audio.', 'err'); }
    } finally { upCtl = null; fileEl.value = ''; upBusy(false); setUnsaved(unsaved); }
    if (ok) await saveAll();   // archivo completo: se guarda solo (el aviso de consentimiento ya se aceptó al empezar)
  };

  // ── arranque: consentir uso de datos -> (descarga de modelos) -> elegir archivo ──
  { const sync = () => { $('start').disabled = !$('consent').checked; }; $('consent').onchange = sync; sync();
    // Restauracion de formularios / atras-adelante / bfcache: el check puede quedar marcado sin `change` y tras el montaje
    window.addEventListener('pageshow', sync); window.addEventListener('load', sync); setTimeout(sync, 0); }
  let dlDoneBefore = localStorage.getItem('elffuss_tr_dl_done') === '1';
  async function preloadAll() { dlShow('Preparando…'); C.setASRPref(sttSel.value); await C.getASR(); if (C.ASR_USED) sttUsed.textContent = 'Motor: ' + C.ASR_USED.label; await C.getDiar(); dlDone(); }
  $('start').onclick = async () => {
    if (!$('consent').checked) { setStatus('Acepta el aviso de uso de datos para empezar.', 'err'); return; }
    if (!dlDoneBefore) { if (!(await askConsent())) return; }
    $('start').disabled = true; sttSel.disabled = true;
    try { await preloadAll(); dlDoneBefore = true; try { localStorage.setItem('elffuss_tr_dl_done', '1'); } catch {} }
    catch (e) { dlDone(); $('start').disabled = false; sttSel.disabled = false; alert('No se pudieron cargar los modelos: ' + e.message); return; }
    $('setup').hidden = true; $('convo').hidden = false; setStatus('Elige un archivo de audio.', '');
  };
}

/* ===================================================================================================
 * Analisis de texto (B4, TASK-033.11..033.14): cfg.mode = 'analisis'.
 * Texto guardado de la sesion -> tarea (sentimiento | entidades | resumen) con modelos locales en el navegador (asistente.tools.js, import()
 * dinamico de cfg.toolsUrl con el mismo ?v=) -> mostrar -> guardar en sesion/guardar {idAnalisis, Resultado, Modelo} (reemplaza el anterior).
 * Mismos ids "trd-" de la vista; todo con DOM y textContent (sin innerHTML con datos). Modelos solo desde la ruta local del modulo (cfg.modelsBase).
 * =================================================================================================*/
const AN_DL_MB = { sentimiento: '~172 MB', entidades: '~182 MB' };   // tamaño aproximado (specs/technical.md §9.3)
const AN_TIPOS = { PER: 'Personas', ORG: 'Organizaciones', LOC: 'Lugares', DATE: 'Fechas' };
const AN_ETQ = { negativo: 'Negativo', neutro: 'Neutro', positivo: 'Positivo' };

async function mountAnalisis(cfg) {
  const TRD = C.configure(cfg);
  $('title').textContent = TRD.title;
  const T = await import(cfg.toolsUrl);   // mismo ?v= que sesion.js: tools.js importa el nucleo con la misma cadena
  const tarea = String(cfg.tarea || ''), modelo = T.ANALISIS_MODELO[tarea] || '';
  const runEl = $('run'), cancelEl = $('audioCancel'), saveEl = $('save'), progEl = $('audioProg'), msgEl = $('audioMsg'), logEl = $('log');
  const upMsg = (t, isErr = false) => { msgEl.textContent = t; msgEl.classList.toggle('err', isErr); };

  // ── arranque: consentimiento + modelo instalado en el catalogo local + consentimiento de descarga (una vez) ──
  const hayBase = !!(cfg.modelsBase && String(cfg.modelsBase).trim());
  const instalado = !modelo || (hayBase && !!(cfg.modelRev || {})[modelo]);   // sin modelo en ANALISIS_MODELO (resumen) no se comprueba aqui
  const dlKey = 'asistente_an_dl_' + (modelo || tarea);
  let dlBefore = false; try { dlBefore = localStorage.getItem(dlKey) === '1'; } catch {}
  const sync = () => { $('start').disabled = !$('consent').checked || !instalado; };
  $('consent').onchange = sync; sync();
  // Al volver a la pantalla (atras/adelante, bfcache o restauracion de formularios) el navegador puede dejar el check marcado sin evento
  // `change` y despues de este montaje: se vuelve a sincronizar el boton Empezar
  window.addEventListener('pageshow', sync); window.addEventListener('load', sync); setTimeout(sync, 0);
  if (!instalado) setStatus('El modelo no está descargado: pide a un administrador que lo descargue en el catálogo de modelos.', 'err');
  function askConsent() { return new Promise(res => {
    const list = $('dlList'); list.replaceChildren();
    // Resumen (TASK-033.18): el LLM es cfg.modeloLocal (nombre y «~N MB» del catalogo); sentimiento y entidades sin cambios
    let nom = tarea === 'entidades' ? 'Entidades (NER multilingüe)' : 'Sentimiento multilingüe', mb = AN_DL_MB[tarea] || '';
    if (tarea === 'resumen') { const mbN = Math.round(Number(cfg.modeloLocalMB) || 0); nom = String(cfg.modeloLocalNombre || cfg.modeloLocal || 'Modelo de lenguaje local'); mb = mbN > 0 ? '~' + mbN + ' MB' : ''; }
    const it = document.createElement('div'); it.className = 'it'; const bb = document.createElement('b'); bb.textContent = nom;
    const sp = document.createElement('span'); sp.textContent = mb; it.append(bb, sp); list.appendChild(it);
    $('dlSize').textContent = mb;
    const w = $('dlWarn'); if (C.isMobile || C.onBattery) { w.hidden = false; w.textContent = C.isMobile ? 'Móvil: descarga datos y gasta batería. Mejor con Wi-Fi.' : 'Batería (sin cargador): correr el modelo consume energía. Mejor enchufado.'; } else w.hidden = true;
    $('dlModal').hidden = false;
    $('dlYes').onclick = () => { $('dlModal').hidden = true; res(true); };
    $('dlNo').onclick  = () => { $('dlModal').hidden = true; res(false); }; }); }
  $('start').onclick = async () => {
    if (!$('consent').checked) { setStatus('Acepta el aviso de uso de datos para empezar.', 'err'); return; }
    if (!instalado) { setStatus('El modelo no está descargado: pide a un administrador que lo descargue en el catálogo de modelos.', 'err'); return; }
    if (modelo && !dlBefore) { if (!(await askConsent())) return; dlBefore = true; try { localStorage.setItem(dlKey, '1'); } catch {} }
    $('setup').hidden = true; $('convo').hidden = false; setStatus('Pulsa Analizar.', '');
  };

  // ── Analizar (TASK-033.12): progreso, cancelacion y resultado en memoria ──
  let resultado = null, ctl = null, saving = false, saved = false;
  const busy = on => { runEl.disabled = on; cancelEl.hidden = !on; progEl.hidden = !on; if (!on) progEl.value = 0; };
  // El boton queda visible tras guardar (deshabilitado y con la confirmacion): si se ocultaba, el usuario no veia que habia guardado
  const updSave = () => { saveEl.hidden = !resultado; saveEl.disabled = saving || saved; saveEl.textContent = saving ? 'Guardando…' : (saved ? 'Resultado guardado ✓' : 'Guardar resultado'); };
  cancelEl.onclick = () => { if (ctl) ctl.abort(); };
  runEl.onclick = async () => {
    if (ctl) return;
    ctl = new AbortController(); const signal = ctl.signal;
    resultado = null; saved = false; updSave(); paintResultado(null); busy(true); upMsg('Analizando…'); setStatus('Analizando el texto…', 'work');
    try {
      const r = await T.analizarTexto(tarea, cfg.texto, { signal, onProgress: (h, t) => { progEl.value = Math.round(h / t * 100); upMsg('Analizando el trozo ' + h + ' de ' + t + '…'); } });
      resultado = r; paintResultado(r); upMsg('Análisis terminado. Puedes guardar el resultado.'); setStatus('Análisis terminado.', '');
    } catch (e) {
      if (e && e.name === 'AbortError') { upMsg('Análisis cancelado.'); setStatus('Análisis cancelado.', ''); }
      else { const m = String((e && e.message) || e).slice(0, 160); upMsg('No se pudo analizar: ' + m, true); setStatus('No se pudo analizar el texto.', 'err'); }
    } finally { ctl = null; busy(false); updSave(); }
  };

  // ── Mostrar el resultado (TASK-033.13): todo textContent ──
  const mk = (tag, cls, txt) => { const e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined) e.textContent = txt; return e; };
  function paintResultado(r) {
    logEl.replaceChildren(); const em = $('emptyMsg');
    if (!r) { if (em) logEl.appendChild(em); return; }
    if (em) em.hidden = true;
    if (r.truncado) logEl.appendChild(mk('div', 'sub b', '⚠ Texto largo: se analizaron ' + r.analizados + ' de ' + r.trozos + ' trozos.'));
    if (r.tarea === 'sentimiento') {
      const el = mk('div', 'sub a'); el.appendChild(mk('div', 'who', 'Sentimiento global: ' + (AN_ETQ[r.sentimiento] || r.sentimiento || '—')));
      const c = r.conteo || {}; el.appendChild(mk('div', 'src', 'Negativo: ' + (c.negativo || 0) + ' · Neutro: ' + (c.neutro || 0) + ' · Positivo: ' + (c.positivo || 0) + ' (trozos: ' + r.analizados + ')'));
      logEl.appendChild(el);
      (r.detalle || []).forEach((s, i) => logEl.appendChild(mk('div', 'sub b', 'Trozo ' + (i + 1) + ': ' + (AN_ETQ[s] || s || 'sin resultado'))));
    } else if (r.tarea === 'entidades') {
      const ents = Array.isArray(r.entidades) ? r.entidades : [];
      if (!ents.length) { logEl.appendChild(mk('div', 'sub a', 'No se encontraron entidades.')); return; }
      const grupos = new Map(); for (const e of ents) { if (!grupos.has(e.t)) grupos.set(e.t, []); grupos.get(e.t).push(e.v); }
      for (const [t, vs] of grupos) { const el = mk('div', 'sub a'); el.appendChild(mk('div', 'who', (AN_TIPOS[t] || t) + ' (' + vs.length + ')')); el.appendChild(mk('div', 'src', vs.join(', '))); logEl.appendChild(el); }
    } else if (typeof r.resumen === 'string') {   // resumen: clave `resumen` (a confirmar por TASK-033.9)
      const el = mk('div', 'sub a'); el.appendChild(mk('div', 'who', 'Resumen')); el.appendChild(mk('div', 'src', r.resumen)); logEl.appendChild(el);
    }
  }

  // ── Guardar (TASK-033.14): POST sesion/guardar {idAnalisis, Resultado, Modelo}; reemplaza el anterior ──
  const MSG = { 400: 'Datos no válidos', 403: 'Sin permiso para guardar', 413: 'El resultado es demasiado grande', 429: 'Demasiadas peticiones, espera un momento' };
  saveEl.onclick = async () => {
    if (saving || !resultado) return;
    try { T.resultadoJSON(resultado); } catch (e) { upMsg('No se puede guardar: ' + e.message, true); setStatus('El resultado supera 1 MB.', 'err'); return; }
    saving = true; updSave(); setStatus('Guardando el resultado…', 'work');
    try {
      const r = await api(cfg.urlGuardar, { idAnalisis: cfg.c, Resultado: resultado, Modelo: T.ANALISIS_MODELO[resultado.tarea] || modelo || '-' });
      if (!r.ok) { const m = (r.json && r.json.message) || MSG[r.status] || ('error ' + r.status); upMsg('No se pudo guardar: ' + m, true); setStatus('No se pudo guardar el resultado.', 'err'); return; }
      saved = true; setStatus('Resultado guardado.', ''); msgEl.classList.remove('err'); msgEl.textContent = 'Resultado guardado. ';
      const a = document.createElement('a'); a.href = cfg.urlListado; a.textContent = 'Ver el listado de análisis'; msgEl.appendChild(a);
    } catch (e) { upMsg('No se pudo guardar (sin conexión).', true); setStatus('No se pudo guardar el resultado.', 'err'); }
    finally { saving = false; updSave(); }
  };
}

/* ===================================================================================================
 * OCR de imagen (B5, TASK-036.11..036.14): cfg.mode = 'ocr'.
 * Imagen elegida en el navegador -> ocrImagen (asistente.tools.js, tesseract.js vendorizado + datos de idioma `ocr-motor` del catalogo local)
 * -> mostrar el texto. La imagen no sale del navegador. Mismos ids "trd-" de la vista; todo con DOM y textContent.
 * =================================================================================================*/
async function mountOcr(cfg) {
  const TRD = C.configure(cfg);
  $('title').textContent = TRD.title;
  const T = await import(cfg.toolsUrl);   // mismo ?v= que sesion.js
  const fileEl = $('file'), runEl = $('run'), cancelEl = $('audioCancel'), saveEl = $('save'), progEl = $('audioProg'), msgEl = $('audioMsg'), logEl = $('log');
  const upMsg = (t, isErr = false) => { msgEl.textContent = t; msgEl.classList.toggle('err', isErr); };

  // ── arranque (TASK-036.11): consentimiento + `ocr-motor` instalado en el catalogo local ──
  const instalado = T.ocrDisponible();
  const sync = () => { $('start').disabled = !$('consent').checked || !instalado; };
  $('consent').onchange = sync; sync();
  window.addEventListener('pageshow', sync); window.addEventListener('load', sync); setTimeout(sync, 0);   // restauracion de formularios / bfcache
  if (!instalado) setStatus('El modelo no está descargado: pide a un administrador que lo descargue en el catálogo de modelos.', 'err');
  $('start').onclick = () => {
    if (!$('consent').checked) { setStatus('Acepta el aviso de uso de datos para empezar.', 'err'); return; }
    if (!instalado) { setStatus('El modelo no está descargado: pide a un administrador que lo descargue en el catálogo de modelos.', 'err'); return; }
    $('setup').hidden = true; $('convo').hidden = false; setStatus('Elige una imagen y pulsa Reconocer texto.', '');
  };

  // ── Reconocer (TASK-036.12): validar, progreso, cancelacion; texto y nombre en memoria ──
  let texto = '', nombre = '', ctl = null, saving = false, saved = false;
  const busy = on => { runEl.disabled = on; fileEl.disabled = on; cancelEl.hidden = !on; progEl.hidden = !on; if (!on) progEl.value = 0; };
  const updSave = () => { saveEl.hidden = !texto || saving || saved; };
  fileEl.onchange = () => { const f = fileEl.files && fileEl.files[0]; const err = f ? T.validarImagen(f) : ''; if (err) { upMsg(err, true); setStatus(err, 'err'); } else { upMsg(f ? f.name : 'Imagen PNG, JPG, WEBP o BMP de hasta 10 MB.'); setStatus('Pulsa Reconocer texto.', ''); } };
  cancelEl.onclick = () => { if (ctl) ctl.abort(); };
  runEl.onclick = async () => {
    if (ctl || saving) return;
    const f = fileEl.files && fileEl.files[0];
    if (!f) { upMsg('Elige una imagen.', true); setStatus('Elige una imagen.', 'err'); return; }
    const err = T.validarImagen(f); if (err) { upMsg(err, true); setStatus(err, 'err'); return; }
    ctl = new AbortController(); const signal = ctl.signal;
    texto = ''; nombre = ''; saved = false; updSave(); paintTexto(''); busy(true); upMsg('Reconociendo…'); setStatus('Reconociendo el texto…', 'work');
    try {
      const r = await T.ocrImagen(f, { signal, onProgress: (p, st) => { progEl.value = Math.round(Math.max(0, Math.min(1, p)) * 100); upMsg('Reconociendo… ' + progEl.value + ' %' + (st ? ' (' + st + ')' : '')); } });
      texto = r.texto; nombre = f.name; paintTexto(texto); upMsg('Reconocimiento terminado. Puedes guardar el texto.'); setStatus('Reconocimiento terminado.', '');
    } catch (e) {
      if (e && e.name === 'AbortError') { upMsg('Reconocimiento cancelado.'); setStatus('Reconocimiento cancelado.', ''); }
      else { const m = String((e && e.message) || e).slice(0, 160); upMsg('No se pudo reconocer: ' + m, true); setStatus('No se pudo reconocer el texto.', 'err'); }
    } finally { ctl = null; busy(false); updSave(); }
  };

  // ── Mostrar el texto (TASK-036.13): textContent, saltos de linea conservados, sustituye al anterior ──
  function paintTexto(t) {
    logEl.replaceChildren(); const em = $('emptyMsg');
    if (!t) { if (em) { em.hidden = false; logEl.appendChild(em); } return; }
    if (em) em.hidden = true;
    const el = document.createElement('div'); el.className = 'sub a'; el.style.whiteSpace = 'pre-wrap'; el.textContent = t; logEl.appendChild(el);
  }

  // ── Guardar (TASK-036.14): POST sesion/guardar {idOcr, Texto, Modelo, NombreArchivo}; reemplaza el anterior ──
  const MSG = { 400: 'Datos no válidos', 403: 'Sin permiso para guardar', 413: 'El texto es demasiado grande', 429: 'Demasiadas peticiones, espera un momento' };
  saveEl.onclick = async () => {
    if (saving || saved || ctl || !texto) return;
    saving = true; updSave(); setStatus('Guardando el texto…', 'work');
    try {
      const r = await api(cfg.urlGuardar, { idOcr: cfg.c, Texto: texto, Modelo: 'ocr-motor|spa-eng', NombreArchivo: String(nombre || '').slice(0, 255) });
      if (!r.ok) { const m = (r.json && r.json.message) || MSG[r.status] || ('error ' + r.status); upMsg('No se pudo guardar: ' + m, true); setStatus('No se pudo guardar el texto.', 'err'); return; }
      saved = true; setStatus('Texto guardado.', ''); msgEl.classList.remove('err'); msgEl.textContent = 'Texto guardado. ';
      const a = document.createElement('a'); a.href = cfg.urlListado; a.textContent = 'Ver el listado de OCR'; msgEl.appendChild(a);
    } catch (e) { upMsg('No se pudo guardar (sin conexión).', true); setStatus('No se pudo guardar el texto.', 'err'); }
    finally { saving = false; updSave(); }
  };
}

export function mount(cfg) {
  if (cfg.mode === 'transcriptor') return mountTranscriptor(cfg);
  if (cfg.mode === 'analisis') return mountAnalisis(cfg).catch(e => { console.error(e); try { setStatus('No se pudo preparar el análisis: ' + String((e && e.message) || e).slice(0, 160), 'err'); } catch {} });
  if (cfg.mode === 'ocr') return mountOcr(cfg).catch(e => { console.error(e); try { setStatus('No se pudo preparar el OCR: ' + String((e && e.message) || e).slice(0, 160), 'err'); } catch {} });
  if (cfg.mode !== 'conversaciones' && cfg.mode !== 'traductor') throw new Error('asistente.sesion: modo no soportado: ' + cfg.mode);
  const TRD = C.configure(cfg);
  const isTrad = cfg.mode === 'traductor';

  /* ===================================================================================================
   * Asistente IA (index.html de Elffuss Translator adaptado)
   * =================================================================================================*/
  const LANGS = Object.entries(TRD.langs);
  const root = getRoot();
  const nameOf = c => (TRD.langs[c] || c);

  // Selects de idioma: una sola opción, fijada por la conversación (se construyen con DOM, sin innerHTML)
  for (const [id, code] of [['langA', TRD.langA], ['langB', TRD.langB]]) { if (!$(id)) continue; $(id).appendChild(new Option(nameOf(code), code)); $(id).value = code; }
  $('title').textContent = TRD.title;
  if (!window.isSecureContext) setStatus('Esta página no es un contexto seguro: el micrófono requiere HTTPS o localhost.', 'err');

  // ── consentimiento de descarga de modelos (se construye con DOM: sin innerHTML con datos) ──
  // Tamaños del catálogo sembrado (specs/technical.md §9.1, variantes q8/fp32 que carga pickWhisper): dependen del motor que se usará.
  const STT_MB = { 'whisper-tiny': { q8: 41 }, 'whisper-base': { q8: 80, fp32: 145 }, 'whisper-small': { q8: 249 } };
  const DIAR_MB = 34;   // pyannote + wespeaker (~32) + silero (~2)
  async function estimate() {
    try { const p = C.pickWhisper(sttSel.value, await C.detectDevice()); const mb = (STT_MB[p.modelo] || {})[p.dtype];
      return mb ? { stt: '~' + mb + ' MB', total: '~' + (mb + DIAR_MB) + ' MB' } : { stt: 'tamaño desconocido', total: '—' };
    } catch (e) { return { stt: 'no instalado', total: '~' + DIAR_MB + ' MB' }; } }
  async function askConsent() { const est = await estimate(); return new Promise(res => {
    const list = $('dlList'); list.replaceChildren();
    const items = [['Reconocimiento de voz', 'Whisper · ' + sttSel.options[sttSel.selectedIndex].text + ' · ' + est.stt], ['Separar quién habla', 'pyannote + wespeaker · ~32 MB']];
    if (isTrad) items.push(['Traducción', 'on-device del navegador']);
    for (const [a, b] of items) {
      const it = document.createElement('div'); it.className = 'it';
      const bb = document.createElement('b'); bb.textContent = a; const sp = document.createElement('span'); sp.textContent = b;
      it.append(bb, sp); list.appendChild(it);
    }
    $('dlSize').textContent = est.total;
    const w = $('dlWarn');
    if (C.isMobile || C.onBattery) { w.hidden = false; w.textContent = C.isMobile ? 'Móvil: modelo ligero, pero descarga datos y gasta batería. Mejor con Wi-Fi.' : 'Batería (sin cargador): correr el modelo consume energía. Mejor enchufado.'; } else w.hidden = true;
    $('dlModal').hidden = false;
    $('dlYes').onclick = () => { $('dlModal').hidden = true; res(true); };
    $('dlNo').onclick  = () => { $('dlModal').hidden = true; res(false); }; }); }

  // ── motor de transcripción (TASK-012.6): selector Auto/Tiny/Base/Small + etiqueta del motor usado ──
  // Se construye con DOM junto al selector de micrófono. Auto = detectDevice() del núcleo; Tiny/Base/Small respetan la elección.
  const STT_KEY = 'asistente_stt_motor';
  const sttSel = document.createElement('select'); sttSel.id = 'trd-sttMotor';
  // Sin red a terceros: solo se pueden elegir motores instalados en el catálogo local (core: whisperInstalled()); el resto se muestra
  // deshabilitado. «Auto» elige entre los instalados.
  const instW = C.whisperInstalled();
  for (const [v, t] of [['auto', 'Auto (según el dispositivo)'], ['tiny', 'Tiny (ligero)'], ['base', 'Base'], ['small', 'Small (más preciso)']]) {
    const o = new Option(v !== 'auto' && !instW.includes(v) ? t + ' — no instalado' : t, v); if (v !== 'auto' && !instW.includes(v)) o.disabled = true; sttSel.appendChild(o); }
  try { const sv = localStorage.getItem(STT_KEY); if (sv && [...sttSel.options].some(o => o.value === sv && !o.disabled)) sttSel.value = sv; } catch {}
  const sttLbl = document.createElement('label'); sttLbl.className = 'fld microw'; sttLbl.append('Motor de transcripción', sttSel);
  const sttUsed = document.createElement('span'); sttUsed.id = 'trd-sttUsed'; sttUsed.setAttribute('aria-live', 'polite'); sttLbl.appendChild(sttUsed);
  // Ubicación: tras el label del micrófono; si no existe, antes del consentimiento o del botón Empezar; último recurso, al final de la tarjeta.
  const micSel = $('micDev'); const micLbl = micSel && micSel.closest('label');
  const anchor = (micLbl && micLbl.parentNode) ? micLbl.nextSibling : null;
  if (micLbl && micLbl.parentNode) micLbl.parentNode.insertBefore(sttLbl, anchor);
  else { const ref = ($('consent') && $('consent').closest('label')) || $('start'); const host = ref ? ref.parentNode : ($('setup') && ($('setup').querySelector('.setupcard') || $('setup')));
    if (host) host.insertBefore(sttLbl, ref && ref.parentNode === host ? ref : null); }
  C.setASRPref(sttSel.value);
  sttSel.onchange = () => { C.setASRPref(sttSel.value); sttUsed.textContent = ''; try { localStorage.setItem(STT_KEY, sttSel.value); } catch {} };

  // ── micrófono ──
  populateMics(); try { navigator.mediaDevices.addEventListener('devicechange', populateMics); } catch (e) {}

  // ── Conversaciones: hablantes A..F con nombre editable (A1-4, TASK-026.7). Un chip por hablante detectado; al renombrar se llama a
  //    sesion/hablante {c, speaker, name} y, si el servidor lo acepta, el nombre se refleja en el chip y en los turnos ya pintados.
  //    Todo con DOM y textContent (sin innerHTML). `cfg.speakerNames` (opcional) precarga nombres ya guardados. El Traductor no usa chips. ──
  const SPK_MAX = 60;                                  // tope de Nombre en el servidor
  const spkNames = Object.create(null); const spkChips = new Map(); let spkBar = null;
  const spkLabel = c => spkNames[c] || ('Hablante ' + c);
  const urlHablante = TRD.urlHablante || String(TRD.urlTurno || '').replace(/\/guardarTurno$/, '/hablante');
  const spkClean = v => String(v == null ? '' : v).replace(/<[^>]*>/g, '').replace(/[\x00-\x1F\x7F]/g, '').trim().slice(0, SPK_MAX);
  function paintSpeaker(c) {
    const ch = spkChips.get(c); if (ch) ch.btn.textContent = spkLabel(c);
    for (const w of $('log').querySelectorAll('.who[data-spk="' + c + '"]')) w.textContent = spkLabel(c) + ' · ' + (w.dataset.lang || '');
  }
  async function saveSpeakerName(c, name) {
    try {
      const r = await api(urlHablante, { c: TRD.c, speaker: c, name });
      if (!r.ok) { setStatus('No se pudo guardar el nombre: ' + ((r.json && r.json.message) || ('error ' + r.status)), 'err'); return false; }
      return true;
    } catch (e) { setStatus('No se pudo guardar el nombre (sin conexión).', 'err'); return false; }
  }
  function editSpeaker(c) {
    const ch = spkChips.get(c); if (!ch || ch.editing) return; ch.editing = true;
    const inp = document.createElement('input'); inp.type = 'text'; inp.maxLength = SPK_MAX; inp.value = spkNames[c] || ''; inp.placeholder = 'Hablante ' + c;
    inp.setAttribute('aria-label', 'Nombre del hablante ' + c);
    let done = false;
    const close = () => { ch.editing = false; if (inp.parentNode) inp.replaceWith(ch.btn); };
    const commit = async () => {
      if (done) return; done = true;
      const name = spkClean(inp.value);
      if (!name || name === spkNames[c]) { close(); return; }   // vacío o sin cambios: se conserva el nombre actual (el servidor no admite nombres vacíos)
      inp.disabled = true;
      if (await saveSpeakerName(c, name)) { spkNames[c] = name; paintSpeaker(c); }
      close();
    };
    inp.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); commit(); } else if (e.key === 'Escape') { done = true; close(); } };
    inp.onblur = commit;
    ch.btn.replaceWith(inp); inp.focus(); inp.select();
  }
  function ensureChip(c) {
    if (isTrad || !/^[A-F]$/.test(c) || spkChips.has(c)) return;
    if (!spkBar) { spkBar = document.createElement('div'); spkBar.id = 'trd-spkChips'; spkBar.className = 'fine'; spkBar.setAttribute('role', 'group'); spkBar.setAttribute('aria-label', 'Hablantes'); $('log').before(spkBar); }
    const btn = document.createElement('button'); btn.type = 'button'; btn.className = 'toggle'; btn.style.marginRight = '6px';
    btn.title = 'Renombrar al hablante ' + c; btn.textContent = spkLabel(c); btn.onclick = () => editSpeaker(c);
    spkBar.appendChild(btn); spkChips.set(c, { btn, editing: false });
  }
  if (!isTrad && TRD.speakerNames && typeof TRD.speakerNames === 'object') {
    for (const [k, v] of Object.entries(TRD.speakerNames)) { const n = typeof v === 'string' ? spkClean(v) : ''; if (/^[A-F]$/.test(k) && n) { spkNames[k] = n; ensureChip(k); } }
  }

  // ── subtítulos (sin innerHTML: todo textContent) ──
  function addSub(label, from) { const em = $('emptyMsg'); if (em) em.remove();
    const el = document.createElement('div'); el.className = 'sub ' + ((label.charCodeAt(0) - 65) % 2 === 0 ? 'a' : 'b');   // A,C,E a la izquierda; B,D,F a la derecha
    const who = document.createElement('div'); who.className = 'who'; who.dataset.spk = label; who.dataset.lang = from.toUpperCase(); who.textContent = (isTrad ? 'Hablante ' + label : spkLabel(label)) + ' · ' + from.toUpperCase();
    ensureChip(label);
    const src = document.createElement('div'); src.className = 'src';
    if (isTrad) { const tr = document.createElement('div'); tr.className = 'tr'; tr.textContent = '…'; el.append(who, src, tr); }
    else el.append(who, src);
    $('log').appendChild(el); $('log').scrollTop = $('log').scrollHeight; return el; }

  // ── persistencia de turnos (servidor) ──
  // Guardado EN ORDEN sin bloquear la transcripcion: con la cola, dos turnos pueden terminar casi a la vez y sus POST
  // concurrentes podrian llegar al servidor invertidos. Cada guardado espera al anterior (cadena de promesas).
  let saveQ = Promise.resolve();
  // Tiempos del turno (A1-2): ms relativos al inicio de la sesion, medidos al llegar el segmento del VAD (antes de la cola de STT)
  const SESSION_T0 = Date.now(); const segTimes = new WeakMap();
  function markSegment(audio16k, sr) { const endMs = Math.max(0, Date.now() - SESSION_T0); const durMs = Math.round(audio16k.length / (sr || 16000) * 1000);
    segTimes.set(audio16k, { startMs: Math.max(0, endMs - durMs), endMs }); }
  function saveOrdered(label, text, translation, times) { const p = saveQ.then(() => saveTurn(label, text, translation, times)); saveQ = p.catch(() => {}); return p; }
  async function saveTurn(label, text, translation, times) {
    try {
      const payload = isTrad ? { c: TRD.c, speaker: label, text, translation }
        : (translation ? { c: TRD.c, speaker: label, text, translation } : { c: TRD.c, speaker: label, text });
      if (times && times.startMs !== undefined) { payload.startMs = times.startMs; payload.endMs = times.endMs; }
      const nlp = times && times.nlp;   // sentimiento y entidades del turno (A1-7), viajan junto a los tiempos
      if (nlp && nlp.sentiment) payload.sentiment = nlp.sentiment;
      if (nlp && nlp.entities && nlp.entities.length) payload.entities = nlp.entities;
      const r = await api(TRD.urlTurno, payload);
      if (!r.ok) { setStatus('No se pudo guardar el turno: ' + ((r.json && r.json.message) || ('error ' + r.status)), 'err'); return false; }
      return true;
    } catch (e) { setStatus('No se pudo guardar el turno (sin conexión).', 'err'); return false; }
  }

  // ── modo conversación ──
  let convOn = false, convCtx = null, convStream = null, convProc = null, convBook = null, convPaused = false;
  let lastAudioTs = 0, convWatch = null;
  let convStarting = false; let uploading = false;   // uploading: audio subido en curso (sin TTS en el Traductor)
  async function convStart() {
    if (convStarting || convOn) return;          // doble clic / rearranque solapado → un solo grafo
    convStarting = true;
    convPaused = false;
    try { await convStartInner(); } finally { convStarting = false; }
  }
  async function convStartInner() {
    let stream; const dev = $('micDev')?.value; const c = { echoCancellation: true, noiseSuppression: true, autoGainControl: true }; if (dev) c.deviceId = { exact: dev };
    try { stream = await navigator.mediaDevices.getUserMedia({ audio: c }); populateMics(); }
    catch (e) { setStatus('Permite el micrófono para empezar.', 'err'); return; }
    convOn = true; convStream = stream;
    // Conversaciones: hasta 6 hablantes (A..F) y el libro se conserva al pausar/reanudar para que los códigos (y sus nombres) sigan siendo los mismos
    if (isTrad || !convBook) convBook = makeSpeakerBook({ tau: 0.5, maxSpeakers: isTrad ? 2 : 6 });
    $('toggle').textContent = 'Parar'; $('toggle').classList.remove('paused');
    setStatus('Escuchando… hablad por turnos', 'work');
    const AC = window.AudioContext || window.webkitAudioContext; convCtx = new AC(); const src = convCtx.createMediaStreamSource(stream);
    const proc = convCtx.createScriptProcessor(4096, 1, 1); convProc = proc; src.connect(proc); proc.connect(convCtx.destination);
    startWave('wave', stream, () => convOn);
    // Perro guardián del grafo de audio: si deja de llegar audio mientras decimos «escuchando», se reconstruye.
    lastAudioTs = Date.now();
    clearInterval(convWatch);
    convWatch = setInterval(() => {
      if (!convOn) return;
      if (document.hidden) return;   // en 2º plano de verdad: no tocar
      if (convPaused) { convPaused = false; setStatus('Recuperando el micrófono…', 'work'); convStop(); convStart(); return; }
      if (Date.now() - lastAudioTs < 5000) return;
      console.warn('[asistenteIA] grafo de audio muerto; reconstruyendo');
      setStatus('Recuperando el micrófono…', 'work');
      convStop(); convStart();
    }, 2500);
    const SR = convCtx.sampleRate;
    // Solo se descarta audio mientras suena la voz del traductor (anti-eco, y solo si el usuario la activo); NUNCA por estar
    // procesando un turno anterior: los segmentos se encolan (convHandle). Conversaciones no sintetiza voz: nunca descarta.
    // VAD Silero local si esta instalado y cargado (TASK-027.9); si no, el de energia, sin error visible. El motor en uso se registra en consola.
    const vad = makeVadAuto(SR, { isBusy: () => isTrad && C.ttsBusy, onSegment: convHandle }); let vadEng = '';
    proc.onaudioprocess = (e) => { lastAudioTs = Date.now(); if (!convOn) return; const eg = vad.engine(); if (eg !== vadEng) { vadEng = eg; console.info('[asistenteIA] VAD en uso:', eg); } vad(e.inputBuffer.getChannelData(0)); };
  }
  function convStop() { convOn = false; if (isTrad) ttsRelease(); turnQ.length = 0; convPaused = false; clearInterval(convWatch); convWatch = null; $('toggle').textContent = 'Reanudar'; $('toggle').classList.add('paused');
    try { convProc && (convProc.onaudioprocess = null, convProc.disconnect()); } catch {}
    try { convCtx && convCtx.state !== 'closed' && convCtx.close(); } catch {}
    try { convStream && convStream.getTracks().forEach(t => t.stop()); } catch {}
    convProc = null; convCtx = null; convStream = null;
    setStatus('En pausa. Pulsa Reanudar para seguir.', ''); }
  // Cola FIFO de segmentos (un solo consumidor, ambos modos): cada intervencion se transcribe (y traduce) en orden, sin
  // esperar al otro hablante ni descartar audio mientras se procesa el anterior. Tope: si el STT va por detras y se
  // acumulan MAX_TURNQ segmentos, se descarta el mas antiguo pendiente y se avisa en pantalla (sin crecimiento ilimitado).
  const MAX_TURNQ = 8; const turnQ = []; let turnRun = false;
  function addNotice(msg) { const el = document.createElement('div'); el.className = 'sub b'; el.textContent = '⚠ ' + msg; $('log').appendChild(el); $('log').scrollTop = $('log').scrollHeight; }
  async function convHandle(audio16k) {
    markSegment(audio16k, 16000);
    turnQ.push(audio16k);
    if (turnQ.length > MAX_TURNQ) { turnQ.shift(); setStatus('Cola de turnos llena: se descartó la intervención más antigua pendiente.', 'err'); addNotice('Se descartó una intervención: el reconocimiento de voz va por detrás de la conversación.'); }
    if (turnRun) return; turnRun = true;
    try { while (turnQ.length) await convProcess(turnQ.shift()); } finally { turnRun = false; } }
  async function convProcess(audio16k) {
    try { const D = await getDiar(); const vec = await speakerVec(D, audio16k); const { label } = convBook.assign(vec);
      const isA = label !== 'B'; const from = $('lang' + (isA ? 'A' : 'B')).value;   // C..F hablan el idioma A de la conversación (DP-12; el servidor deriva igual)
      if (isTrad) {
        const to = $('lang' + (isA ? 'B' : 'A')).value;
        setStatus(`Hablante ${label} → traduciendo…`, 'work');
        const text = await transcribe(audio16k, from); if (!text || text === '__SILENCE__') { setStatus('Escuchando…', ''); return; }
        const el = addSub(label, from); el.querySelector('.src').textContent = text;
        let out = '';
        try { out = await translate(from, to, text, curEngine()); trdWarned = false; } catch (e) { trdFailNotice(e); }   // H-1/H-8: sin traduccion no se pinta ni se lee; el turno se guarda con Traduccion vacia
        if (out) { el.querySelector('.tr').textContent = out; $('log').scrollTop = $('log').scrollHeight; if (!uploading) speakTurn(out, to); }   // con audio subido no se lee en voz alta
        setStatus('Escuchando… (separo las voces por turnos)', '');
        saveOrdered(label, text, out, segTimes.get(audio16k));   // sin await: no bloquea la cola; el guardado va en orden
      } else {
        setStatus(`Hablante ${label} → transcribiendo…`, 'work');
        const text = await transcribe(audio16k, from); if (!text || text === '__SILENCE__') { setStatus('Escuchando…', ''); return; }
        const el = addSub(label, from); el.querySelector('.src').textContent = text;
        const tr = await trdTranslate(from, text);   // '' si la traduccion esta apagada, el turno ya esta en el idioma destino o falla
        if (tr) { const d = document.createElement('div'); d.className = 'tr'; d.textContent = tr; el.appendChild(d); }
        const nlp = await nlpAnalyze(text, el);   // null si el analisis esta apagado; pinta los chips del turno
        $('log').scrollTop = $('log').scrollHeight; setStatus('Escuchando… (separo las voces por turnos)', '');
        persistAndAsk(label, text, tr, nlp ? { ...segTimes.get(audio16k), nlp } : segTimes.get(audio16k));   // sin await: no bloquea la cola; guarda en orden y luego consulta al copiloto
      }
    } catch (e) { setStatus('error: ' + String(e.message || e).slice(0, 50), 'err'); } }
  $('toggle').onclick = () => convOn ? convStop() : convStart();

  // ── Conversaciones: traduccion por turno (A1-3). Interruptor apagado por defecto; traduce al idioma destino elegido los turnos
  //    dichos en el otro idioma (los que ya estan en el destino no se traducen) y envia `translation` en guardarTurno.
  //    Sin traductor del navegador ni modelos opus-mt instalados (cfg.modelRev) no se activa y avisa. ──
  const TRD_MAX = 2000;   // tope de Traduccion en el servidor
  let trdOn = false;
  let trdWarned = false;   // aviso de fallo de traduccion una sola vez hasta la siguiente traduccion correcta
  const trdFailNotice = e => { if (trdWarned) return; trdWarned = true; addNotice('No se pudo traducir el turno: ' + String((e && e.message) || e).slice(0, 80)); };
  // ── Motor de traduccion del Traductor (TASK-038.5): select #trd-engine (opus | nllb), recordado en localStorage. NLLB solo si esta instalado en el
  //    catalogo local (cfg.modelRev); si no, la opcion se deshabilita y se usa opus (predeterminado). El motor se lee en cada turno. ──
  const ENGINE_KEY = 'elffuss_tr_engine', NLLB_KEY = 'nllb-200-distilled-600M';
  const engineEl = isTrad ? $('engine') : null;
  const nllbOk = !!(TRD.modelsBase && String(TRD.modelsBase).trim() && (TRD.modelRev || {})[NLLB_KEY]);
  const curEngine = () => (engineEl && engineEl.value === 'nllb' && nllbOk) ? 'nllb' : 'opus';
  if (engineEl) {
    const on = [...engineEl.options].find(o => o.value === 'nllb');
    if (on && !nllbOk) { on.disabled = true; on.textContent += ' — no instalado'; }
    try { const sv = localStorage.getItem(ENGINE_KEY); if (sv === 'nllb' && nllbOk) engineEl.value = 'nllb'; } catch {}
    engineEl.onchange = () => { try { localStorage.setItem(ENGINE_KEY, curEngine()); } catch {} };
  }
  // ── Voz de lectura del Traductor (TASK-039.5): select #trd-ttsEngine (sistema | modelo) y #trd-ttsVoice (F1..F5, M1..M5), recordados en localStorage
  //    (asistente_tts_engine, asistente_tts_voice). chooseVoice decide el motor por idioma (el catalan y los idiomas sin voz del modelo usan siempre la voz
  //    del sistema); si el modelo no esta instalado o falla la sintesis, se avisa y se usa la voz del sistema. Avisos con textContent (addNotice). ──
  const TTS_ENGINE_KEY = 'asistente_tts_engine', TTS_VOICE_KEY = 'asistente_tts_voice';
  const ttsEngEl = isTrad ? $('ttsEngine') : null, ttsVoiceEl = isTrad ? $('ttsVoice') : null;
  const ttsOk = C.ttsModelReady();
  const curTtsEngine = () => (ttsEngEl && ttsEngEl.value === 'modelo' && ttsOk) ? 'modelo' : 'sistema';
  const curTtsVoice = () => { const v = ttsVoiceEl ? ttsVoiceEl.value : ''; return C.TTS_VOICES.includes(v) ? v : C.TTS_VOICES[0]; };
  if (ttsEngEl) {
    try { const sv = localStorage.getItem(TTS_ENGINE_KEY); if (sv === 'modelo' && ttsOk) ttsEngEl.value = 'modelo'; } catch {}
    if (ttsVoiceEl) { try { const sv = localStorage.getItem(TTS_VOICE_KEY); if (C.TTS_VOICES.includes(sv)) ttsVoiceEl.value = sv; } catch {} }
    const paintTts = () => { if (ttsVoiceEl) ttsVoiceEl.disabled = curTtsEngine() !== 'modelo'; };
    ttsEngEl.onchange = () => { try { localStorage.setItem(TTS_ENGINE_KEY, curTtsEngine()); } catch {} paintTts(); };
    if (ttsVoiceEl) ttsVoiceEl.onchange = () => { try { localStorage.setItem(TTS_VOICE_KEY, curTtsVoice()); } catch {} };
    paintTts();
  }
  const ttsNoticed = new Set();   // cada aviso de voz se muestra una sola vez
  const ttsNotice = msg => { if (!msg || ttsNoticed.has(msg)) return; ttsNoticed.add(msg); addNotice(msg); };
  function speakTurn(text, lang) {
    if (C.muted) return;
    const pick = C.chooseVoice(lang, curTtsEngine());
    ttsNotice(pick.notice);
    if (pick.engine === 'modelo') {
      C.speakModel(text, lang, curTtsVoice()).catch(e => {
        ttsNotice('La voz del modelo falló (' + String((e && e.message) || e).slice(0, 80) + '): se usa la voz del sistema.');
        speak(text, lang); });
      return; }
    C.stopSpeakModel(); speak(text, lang); }
  const trdOnEl = isTrad ? null : $('trdOn'), trdTgtEl = isTrad ? null : $('trdTgt'), trdWarnEl = isTrad ? null : $('trdWarn');   // Conversaciones usa un solo idioma: sin controles de traduccion en la vista (null)
  const trdSrcOf = tgt => tgt === TRD.langA ? TRD.langB : TRD.langA;
  const trdKeys = (s, t) => (s === 'en' || t === 'en') ? ['opus-mt-' + s + '-' + t] : ['opus-mt-' + s + '-en', 'opus-mt-en-' + t];
  async function trdAvailable(tgt) {
    const src = trdSrcOf(tgt);
    try { if (await chromeTranslator(src, tgt)) return true; } catch (e) {}
    const rev = TRD.modelRev || {};
    return !!(TRD.modelsBase && String(TRD.modelsBase).trim()) && trdKeys(src, tgt).every(k => !!rev[k]);
  }
  async function trdTranslate(from, text) {
    if (!trdOn || from === trdTgtEl.value) return '';
    const to = trdTgtEl.value;
    setStatus('Traduciendo…', 'work');
    try {
      const out = String(await translate(from, to, text) || '').trim();
      trdWarned = false;
      return out.slice(0, TRD_MAX);
    } catch (e) { trdFailNotice(e); return ''; }
  }
  if (trdOnEl && trdTgtEl && trdWarnEl) {
    for (const code of [TRD.langA, TRD.langB]) trdTgtEl.appendChild(new Option(nameOf(code), code));
    trdTgtEl.value = TRD.langB;
    const trdWarn = t => { trdWarnEl.textContent = t; trdWarnEl.hidden = !t; };
    const trdApply = async () => {
      trdOn = false; trdWarn('');
      if (trdOnEl.checked) {
        if (await trdAvailable(trdTgtEl.value)) trdOn = true;
        else { trdOnEl.checked = false; trdWarn('El modelo de traducción no está descargado (ni hay traductor del navegador): pide a un administrador que lo descargue en el catálogo de modelos. La traducción sigue desactivada.'); }
      }
      trdTgtEl.disabled = !trdOnEl.checked;
    };
    trdOnEl.checked = false; trdOnEl.onchange = trdApply; trdTgtEl.onchange = trdApply;
  }

  // ── Conversaciones: sentimiento y entidades por turno (A1-7, TASK-030.8). Interruptor APAGADO por defecto (cada modelo cuesta una
  //    descarga). Al activarlo se comprueba que los modelos `sentimiento-multilingue` y `ner-multilingue` esten instalados en el catalogo
  //    (cfg.modelRev); si falta alguno se avisa. Los chips se pintan con textContent (nunca innerHTML) y el resultado se envia en
  //    guardarTurno como `sentiment` y `entities`. Un fallo del analisis no impide guardar el turno. ──
  const NLP_KEYS = { s: 'sentimiento-multilingue', e: 'ner-multilingue' };
  const NLP_ENT_MAX = 2000;   // tope en bytes del JSON de Entidades en el servidor
  const NLP_TXT = { positivo: 'Positivo', neutro: 'Neutro', negativo: 'Negativo' };
  const NLP_COLOR = { positivo: '#2e7d32', neutro: '#757575', negativo: '#c62828' };
  let nlpOn = false, nlpSent = false, nlpEnt = false, nlpWarned = false;
  const nlpFailNotice = e => { if (nlpWarned) return; nlpWarned = true; addNotice('No se pudo analizar el turno (sentimiento/entidades): ' + String((e && e.message) || e).slice(0, 80)); };
  const nlpModelOk = k => !!(TRD.modelsBase && String(TRD.modelsBase).trim()) && !!(TRD.modelRev || {})[k];
  const nlpOnEl = isTrad ? null : document.createElement('input');
  const nlpWarnEl = isTrad ? null : document.createElement('p');
  if (nlpOnEl) {
    nlpOnEl.type = 'checkbox'; nlpOnEl.id = 'trd-nlpOn'; nlpOnEl.checked = false;
    const nlpSpan = document.createElement('span'); nlpSpan.append(nlpOnEl, ' Sentimiento y entidades por turno');
    const nlpLbl = document.createElement('label'); nlpLbl.className = 'fld'; nlpLbl.htmlFor = 'trd-nlpOn'; nlpLbl.appendChild(nlpSpan);
    nlpWarnEl.className = 'fine'; nlpWarnEl.id = 'trd-nlpWarn'; nlpWarnEl.hidden = true; nlpWarnEl.setAttribute('aria-live', 'polite');
    const refNlp = trdWarnEl || $('toggle'); if (refNlp && refNlp.parentNode) { refNlp.after(nlpLbl, nlpWarnEl); }
    const nlpWarn = t => { nlpWarnEl.textContent = t; nlpWarnEl.hidden = !t; };
    nlpOnEl.onchange = () => {
      nlpOn = false; nlpSent = false; nlpEnt = false; nlpWarn('');
      if (!nlpOnEl.checked) return;
      nlpSent = nlpModelOk(NLP_KEYS.s); nlpEnt = nlpModelOk(NLP_KEYS.e);
      if (!nlpSent && !nlpEnt) { nlpOnEl.checked = false; nlpWarn('Los modelos de sentimiento y de entidades no están descargados: pide a un administrador que los descargue en el catálogo de modelos. El análisis sigue desactivado.'); return; }
      nlpOn = true;
      if (!nlpSent || !nlpEnt) nlpWarn('Falta el modelo de ' + (nlpSent ? 'entidades' : 'sentimiento') + ' en el catálogo: solo se analizará ' + (nlpSent ? 'el sentimiento' : 'las entidades') + '.');
    };
  }
  // Chips del turno: un <div class="nlp"> con un <span> por sentimiento y por entidad (todo textContent)
  function nlpChip(text, title, color) { const c = document.createElement('span'); c.className = 'nlp-chip'; c.textContent = text; if (title) c.title = title;
    c.style.cssText = 'display:inline-block;margin:4px 6px 0 0;padding:1px 8px;border-radius:10px;font-size:.72rem;border:1px solid ' + (color || 'currentColor') + ';' + (color ? 'color:' + color + ';' : ''); return c; }
  function nlpPaint(el, nlp) { if (!el || !nlp || (!nlp.sentiment && !(nlp.entities && nlp.entities.length))) return;
    const box = document.createElement('div'); box.className = 'nlp';
    if (nlp.sentiment) box.appendChild(nlpChip(NLP_TXT[nlp.sentiment] || nlp.sentiment, 'Sentimiento', NLP_COLOR[nlp.sentiment]));
    for (const e of (nlp.entities || [])) box.appendChild(nlpChip(e.v, e.t, ''));
    el.appendChild(box); }
  // Recorta la lista para que su JSON no pase del tope del servidor
  function nlpFit(list) { const out = list.slice(); while (out.length && new Blob([JSON.stringify(out)]).size > NLP_ENT_MAX) out.pop(); return out; }
  async function nlpAnalyze(text, el) {
    if (!nlpOn) return null;
    const res = { sentiment: '', entities: [] };
    setStatus('Analizando sentimiento y entidades…', 'work');
    if (nlpSent) { try { res.sentiment = await getSentiment(text); nlpWarned = false; } catch (e) { nlpFailNotice(e); } }
    if (nlpEnt) { try { res.entities = nlpFit(await getNER(text)); nlpWarned = false; } catch (e) { nlpFailNotice(e); } }
    nlpPaint(el, res); return res; }

  // ── Traductor: voz (lectura en voz alta) DESACTIVADA por defecto; al activarla se avisa de la descarga adicional ──
  function askVoiceConsent() {
    const titulo = 'Activar la voz', msg = 'Al activar la voz el navegador puede descargar datos adicionales (el paquete de voz/idioma necesario para leer la traducción en voz alta). La traducción y los subtítulos funcionan igual sin voz. ¿Activar la voz?';
    if (window.Swal && typeof window.Swal.fire === 'function') {
      return window.Swal.fire({ title: titulo, text: msg, icon: 'question', showCancelButton: true, confirmButtonText: 'Activar', cancelButtonText: 'Cancelar' })
        .then(r => !!r.isConfirmed);
    }
    return new Promise(res => { $('voiceMsg').textContent = msg; $('voiceModal').hidden = false; $('voiceYes').focus();
      $('voiceYes').onclick = () => { $('voiceModal').hidden = true; res(true); };
      $('voiceNo').onclick  = () => { $('voiceModal').hidden = true; res(false); }; }); }
  if (isTrad) {
    const paintMute = () => { $('mute').textContent = C.muted ? '🔇 Voz desactivada' : '🔊 Voz activada';
      $('mute').classList.toggle('paused', C.muted);
      $('mute').title = C.muted ? 'Voz desactivada: traduce y subtitula, pero no habla. Pulsa para activarla (puede descargar datos adicionales).' : 'Desactivar la voz: sigue traduciendo y mostrando subtítulos, pero sin hablar'; };
    $('mute').onclick = async () => {
      if (C.muted) { if (!(await askVoiceConsent())) { paintMute(); return; }   // cancelar: sigue desactivada
        setMuted(false); try { localStorage.setItem('elffuss_tr_voice_on', '1'); } catch {} }
      else { setMuted(true); try { localStorage.removeItem('elffuss_tr_voice_on'); } catch {} ttsRelease(); }
      paintMute(); };
    paintMute();
  }

  // ── Conversaciones: copiloto (fetch al endpoint del servidor; sustituye window.open + postMessage) ──
  let copilotOn = false, pickedSkill = ((TRD.skills || [])[0] || {}).id || '', copBusy = false, copPending = null;
  async function persistAndAsk(label, text, translation, times) { await saveOrdered(label, text, translation, times); if (copilotOn) copilotAsk(label, text); }
  function showAdvice(text, isErr = false) {
    const box = $('advice'); const t = text ? String(text).trim() : '';
    if (!t) return;
    box.hidden = false; box.querySelector('.box').classList.toggle('err', !!isErr); box.querySelector('.t').textContent = t;
  }
  // Motor usado (remoto | local · modelo) en la etiqueta del cuadro del copiloto; texto plano
  const urlSanear = String(TRD.urlCopilot || '').replace(/\/copilot$/, '/copilotSanear');
  function engineTag(t) { const k = $('advice').querySelector('.k'); if (k) k.textContent = 'Copiloto · ' + t; }
  // Error del modelo local: el servidor ya decidio local; en modo automatico no hay ruta de vuelta a remoto desde el navegador (hueco para el architect)
  function localErrMsg(e) { const m = String((e && e.message) || e).slice(0, 200); return e && (e.code === 'no_local' || e.code === 'load') ? 'El modelo local no está disponible en este dispositivo: ' + m : m; }
  // Modo auto (copilotMode 3): solo no_local y load del modelo local justifican volver a remoto; gen y parse no (el modelo cargo, no se reenvia el texto al proveedor sin que se pida)
  const autoFallback = e => Number(TRD.copilotMode) === 3 && !!e && (e.code === 'no_local' || e.code === 'load');
  async function copilotAsk(label, text) {
    if (!copilotOn) return;
    if (copBusy) { copPending = { label, text }; return; }   // una consulta a la vez; la última pendiente se envía después
    copBusy = true;
    try {
      const r = await api(TRD.urlCopilot, { c: TRD.c, skill: pickedSkill, speaker: label, text });
      if (!copilotOn) return;
      if (copPending) return;   // ya hay un turno mas nuevo esperando: este consejo seria de datos viejos; el finally lanza la consulta pendiente
      const d = r.ok && r.json ? r.json.data : null;
      if (d && d.mode === 'local') {
        // Modo local (TASK-037.15): el servidor devuelve los messages; el LLM corre en el navegador y la surface se sanea en el servidor (copilotSanear)
        engineTag('local · ' + String(d.model || ''));
        showAdvice('Generando con el modelo local…');
        let o;
        try { o = await C.runLocalChat(d.messages, d.model, { maxTokens: 400 }); }
        catch (e) {
          if (!copilotOn || copPending) return;
          // Modo auto (3, TASK-037.31): si el dispositivo no puede cargar el modelo (no_local | load) se repite la consulta por la ruta remota; gen/parse y los modos 1 y 2 no caen a remoto
          if (!autoFallback(e)) { showAdvice(localErrMsg(e), true); return; }
          const r2 = await api(TRD.urlCopilot, { c: TRD.c, skill: pickedSkill, speaker: label, text, remote: 1 });
          if (!copilotOn || copPending) return;
          const d2 = r2.ok && r2.json ? r2.json.data : null;
          if (d2 && d2.mode !== 'local' && typeof d2.advice === 'string') { engineTag('remoto (el dispositivo no puede cargar el modelo local)'); showAdvice(d2.advice); if (d2.surface) showSurface(d2.surface); }
          else showAdvice((r2.json && r2.json.message) || ('El copiloto respondió con error ' + r2.status), true);
          return;
        }
        if (!copilotOn || copPending) return;
        showAdvice(typeof o.advice === 'string' && o.advice.trim() ? o.advice : 'El modelo local no devolvió consejo.');
        if (typeof o.surface === 'string' && o.surface.trim()) {
          const rs = await api(urlSanear, { surface: o.surface });
          if (copilotOn && !copPending && rs.ok && rs.json && rs.json.data && rs.json.data.surface) showSurface(rs.json.data.surface);
        }
      } else if (d) { engineTag('remoto'); showAdvice(d.advice); if (d.surface) showSurface(d.surface); }
      else showAdvice((r.json && r.json.message) || ('El copiloto respondió con error ' + r.status), true);
    } catch (e) { showAdvice('Sin conexión con el copiloto.', true); }
    finally { copBusy = false; if (copPending) { const p = copPending; copPending = null; copilotAsk(p.label, p.text); } }
  }
  function copilotReset() { copilotOn = false; copPending = null; $('copilot').classList.remove('on'); $('copilot').classList.add('paused'); $('copilot').textContent = 'Skills en vivo'; $('advice').hidden = true; closeSurface(); }
  function openSkillPicker() {
    const g = $('skGrid'); g.replaceChildren();
    // Aviso segun copilotMode (TASK-037.33): 1 proveedor, 2 dispositivo (el texto no sale del navegador), 3 ambos; sin copilotMode se comporta como 1
    const cm = Number(TRD.copilotMode) === 2 ? 2 : Number(TRD.copilotMode) === 3 ? 3 : 1;
    const warnMsg = cm === 2
      ? 'Al activar una skill, el texto de la conversación guardada se procesa con el modelo local de este dispositivo: el texto no sale del navegador. El audio no se envía.'
      : cm === 3
        ? 'Al activar una skill, el texto de la conversación guardada se procesa con el modelo local de este dispositivo si está listo; si no puede usarse, se envía desde el servidor al proveedor de IA configurado. El audio no se envía.'
        : 'Al activar una skill, el texto de la conversación guardada se envía desde el servidor al proveedor de IA configurado. El audio no se envía.';
    $('skWarn').textContent = TRD.copilotReady
      ? warnMsg
      : 'El copiloto está desactivado o sin configurar (Configuración de la plataforma → Asistente IA). Pide a un administrador que lo configure.';
    if (!TRD.skills.length) { $('skWarn').textContent = 'No hay skills activas. Pide a un administrador que active alguna en el mantenedor de skills.'; }
    for (const sk of TRD.skills) {
      const b = document.createElement('button'); b.className = 'skitem'; b.type = 'button'; b.disabled = !TRD.copilotReady;
      const ico = document.createElement('span'); ico.className = 'ico' + (/^bi-[a-z0-9-]+$/.test(sk.icon || '') ? ' bi ' + sk.icon : '');
      const txt = document.createElement('span'); txt.className = 'txt';
      const nm = document.createElement('b'); nm.textContent = sk.name;
      const ds = document.createElement('span'); ds.className = 'd'; ds.textContent = sk.desc;
      txt.append(nm, ds); b.append(ico, txt);
      b.onclick = () => { $('skPick').hidden = true; pickedSkill = sk.id; copilotOn = true; $('copilot').classList.add('on'); $('copilot').classList.remove('paused'); $('copilot').textContent = 'Cerrar skill: ' + sk.name; };
      g.appendChild(b);
    }
    $('skPick').hidden = false;
  }
  // ── superficie proyectada: HTML ya saneado por el servidor; iframe sandbox="" (sin scripts ni same-origin) ──
  function showSurface(html) { $('surfFrame').srcdoc = String(html); root.classList.add('withsurface'); }
  function closeSurface() { root.classList.remove('withsurface'); $('surfFrame').srcdoc = ''; }
  if (!isTrad) {
    $('skCancel').onclick = () => { $('skPick').hidden = true; };
    $('copilot').onclick = () => { if (copilotOn) { copilotReset(); return; } openSkillPicker(); };
    $('surfClose').onclick = closeSurface;
  }

  // ── Conversaciones: cerrar y resumir (A1-1). Remoto: {resumen, acta} ya guardados; local: messages → LLM del navegador →
  //    sesion/resumenGuardar (TASK-037.15). Botón y panel se construyen con DOM (sin innerHTML con datos). ──
  if (!isTrad) {
    const urlResumen = TRD.urlResumen || String(TRD.urlCopilot || '').replace(/\/copilot$/, '/resumen');
    const urlGuardar = String(TRD.urlCopilot || '').replace(/\/copilot$/, '/resumenGuardar');
    const btnRes = document.createElement('button');
    btnRes.id = 'trd-resumir'; btnRes.type = 'button'; btnRes.className = 'toggle'; btnRes.textContent = 'Cerrar y resumir';
    btnRes.title = 'Detiene la escucha y pide al copiloto un resumen y un acta de la conversación guardada';
    $('toggle').after(btnRes);
    const panel = document.createElement('div');
    panel.id = 'trd-resumenPanel'; panel.className = 'advice'; panel.hidden = true;
    $('log').before(panel);
    function paintResumen(parts, isErr = false) {
      panel.replaceChildren();
      for (const [k, t] of parts) {
        const box = document.createElement('div'); box.className = 'box' + (isErr ? ' err' : ''); box.style.marginBottom = '6px';
        const kk = document.createElement('span'); kk.className = 'k'; kk.textContent = k;
        const tt = document.createElement('span'); tt.className = 't'; tt.style.whiteSpace = 'pre-wrap'; tt.textContent = t;
        box.append(kk, tt); panel.appendChild(box);
      }
      panel.hidden = false;
    }
    btnRes.onclick = async () => {
      if (btnRes.disabled) return;
      btnRes.disabled = true;
      if (convOn) convStop();                       // cerrar la escucha; con Reanudar la sesión sigue funcionando
      setStatus('Generando resumen y acta…', 'work');
      try {
        await saveQ;                                // los turnos en vuelo ya están guardados en el servidor
        const r = await api(urlResumen, { c: TRD.c });
        const d = r.ok && r.json && r.json.data ? r.json.data : null;
        if (d && typeof d.resumen === 'string' && typeof d.acta === 'string') {
          paintResumen([['Resumen', d.resumen], ['Acta', d.acta]]);
          setStatus('Resumen y acta guardados.', '');
        } else if (d && d.mode === 'local') {
          // Modo local (TASK-037.15): el LLM del navegador genera {resumen, acta} y se guardan con sesion/resumenGuardar (el servidor sanea)
          setStatus('Generando resumen y acta con el modelo local…', 'work');
          let o;
          try { o = await C.runLocalChat(d.messages, d.model, { maxTokens: 700 }); }
          catch (e) {
            // Modo auto (3, TASK-037.32): no_local | load repiten la peticion con remote:1 (el servidor genera y guarda; no se llama a resumenGuardar); gen/parse y modos 1 y 2, error claro
            if (!autoFallback(e)) { paintResumen([['Error', localErrMsg(e)]], true); setStatus('No se pudo generar el resumen.', 'err'); return; }
            setStatus('El dispositivo no puede cargar el modelo local: generando el resumen en remoto…', 'work');
            const r2 = await api(urlResumen, { c: TRD.c, remote: 1 });
            const d2 = r2.ok && r2.json && r2.json.data ? r2.json.data : null;
            if (d2 && typeof d2.resumen === 'string' && typeof d2.acta === 'string') { paintResumen([['Resumen', d2.resumen], ['Acta', d2.acta]]); setStatus('Resumen y acta guardados (remoto: el dispositivo no puede cargar el modelo local).', ''); }
            else { paintResumen([['Error', (r2.json && r2.json.message) || ('No se pudo generar el resumen (error ' + r2.status + ').')]], true); setStatus('No se pudo generar el resumen.', 'err'); }
            return;
          }
          if (typeof o.resumen !== 'string' || typeof o.acta !== 'string' || !o.resumen.trim() || !o.acta.trim()) {
            paintResumen([['Error', 'El modelo local no devolvió un resumen y un acta válidos. Inténtalo de nuevo.']], true); setStatus('No se pudo generar el resumen.', 'err'); return; }
          const rg = await api(urlGuardar, { c: TRD.c, resumen: o.resumen, acta: o.acta });
          if (rg.ok) { paintResumen([['Resumen', o.resumen], ['Acta', o.acta]]); setStatus('Resumen y acta guardados (modelo local).', ''); }
          else { paintResumen([['Error', (rg.json && rg.json.message) || ('No se pudo guardar el resumen (error ' + rg.status + ').')]], true); setStatus('No se pudo guardar el resumen.', 'err'); }
        } else if (r.status === 503) {
          paintResumen([['Aviso', (r.json && r.json.message) || 'El copiloto está desactivado o sin configurar. La sesión sigue funcionando.']], true);
          setStatus('Copiloto no disponible.', 'err');
        } else {
          paintResumen([['Error', (r.json && r.json.message) || ('No se pudo generar el resumen (error ' + r.status + ').')]], true);
          setStatus('No se pudo generar el resumen.', 'err');
        }
      } catch (e) {
        paintResumen([['Error', 'Sin conexión con el copiloto.']], true);
        setStatus('No se pudo generar el resumen.', 'err');
      } finally { btnRes.disabled = false; }
    };
  }

  // ── Conversaciones: subir un audio grabado (A1-5, TASK-025.3). El archivo se decodifica y trocea en el navegador (C.AudioFile) y
  //    cada segmento sigue el mismo flujo que el micrófono: diarizar → transcribir → (traducir) → guardar el turno, con los tiempos
  //    del archivo (startMs/endMs). El audio no se envía al servidor. Mientras se procesa, el micrófono queda en pausa. ──
  if ($('audioFile')) {   // Conversaciones y Traductor (TASK-027.11: en el Traductor cada segmento se transcribe y traduce, sin voz sintetizada)
    const fileEl = $('audioFile'), progEl = $('audioProg'), cancelEl = $('audioCancel'), msgEl = $('audioMsg');
    const idleMsg = msgEl.textContent; let upCtl = null;
    const upMsg = (t, isErr = false) => { msgEl.textContent = t; msgEl.classList.toggle('err', isErr); };
    const upBusy = on => { uploading = on; fileEl.disabled = on; cancelEl.hidden = !on; progEl.hidden = !on; $('toggle').disabled = on; const b = $('resumir'); if (b) b.disabled = on; if (!on) progEl.value = 0; };
    const sleep = ms => new Promise(r => setTimeout(r, ms));
    cancelEl.onclick = () => { if (upCtl) upCtl.abort(); };
    fileEl.onchange = async () => {
      const file = fileEl.files && fileEl.files[0]; if (!file || upCtl) return;
      upCtl = new AbortController(); const signal = upCtl.signal; let total = 0;
      if (convOn) convStop();                       // el micrófono y el archivo no se mezclan en la misma conversación
      upBusy(true); upMsg('Leyendo el audio…'); setStatus('Procesando el audio subido…', 'work');
      try {
        while (turnRun) await sleep(100);           // un turno del micrófono en vuelo termina antes de empezar con el archivo
        turnRun = true;                             // el archivo es el único consumidor mientras dura la subida
        try {
          const r = await C.AudioFile.decode(file, { signal, onProgress: (p, ph) => { progEl.value = Math.round(p * 50); upMsg('Audio: ' + ph + ' (' + Math.round(p * 100) + ' %)'); } });
          total = r.segments.length;
          if (!total) { upMsg('No se detectó voz en el audio.', true); setStatus('Sin voz en el audio subido.', 'err'); return; }
          convBook = makeSpeakerBook({ tau: 0.5, maxSpeakers: isTrad ? 2 : 6 });   // hablantes nuevos para este archivo (Conversaciones: hasta 6; Traductor: A y B)
          for (let i = 0; i < total; i++) {
            if (signal.aborted) throw Object.assign(new Error('Subida cancelada.'), { code: 'abort' });
            const sg = r.segments[i]; segTimes.set(sg.audio16k, { startMs: sg.startMs, endMs: sg.endMs });
            progEl.value = 50 + Math.round(i / total * 50); upMsg('Transcribiendo el turno ' + (i + 1) + ' de ' + total + '…');
            await convProcess(sg.audio16k); r.segments[i] = null;   // libera el audio del turno ya procesado
          }
        } finally { turnRun = false; }
        await saveQ;                                // los turnos en vuelo ya están guardados en el servidor
        progEl.value = 100; upMsg('Audio procesado: ' + total + ' intervenciones. La transcripción está guardada.'); setStatus('Audio subido procesado.', '');
      } catch (e) {
        await saveQ;
        if (e && e.code === 'abort') { upMsg('Subida cancelada. Se conservan los turnos ya guardados.'); setStatus('Subida cancelada.', ''); }
        else if (e && e.code === 'limit') { upMsg(e.message, true); setStatus(e.message, 'err'); }
        else { const m = String((e && e.message) || e).slice(0, 120); upMsg('No se pudo procesar el audio: ' + m, true); setStatus('No se pudo procesar el audio.', 'err'); }
      } finally { upCtl = null; fileEl.value = ''; upBusy(false); if (!msgEl.textContent) upMsg(idleMsg); }
    };
  }

  // ── flujo de arranque: consentir uso de datos → (descarga de modelos) → conversar ──
  { const sync = () => { $('start').disabled = !$('consent').checked; }; $('consent').onchange = sync; sync();
    // Restauracion de formularios / atras-adelante / bfcache: el check puede quedar marcado sin `change` y tras el montaje
    window.addEventListener('pageshow', sync); window.addEventListener('load', sync); setTimeout(sync, 0); }
  let dlDoneBefore = localStorage.getItem('elffuss_tr_dl_done') === '1';   // ya descargado antes → no preguntar
  async function preloadAll() {
    dlShow('Preparando…');
    C.setASRPref(sttSel.value);
    await getASR();
    if (C.ASR_USED) sttUsed.textContent = 'Motor: ' + C.ASR_USED.label;
    await getDiar();
    if (isTrad) {
      // calentar traducción SOLO con la Translator API de Chrome (on-device). Si no está, la traducción se hace perezosa luego.
      try { await Promise.race([(async () => { const t = await chromeTranslator($('langA').value, $('langB').value); if (t) await t.translate('hola'); })(), new Promise(r => setTimeout(r, 5000))]); } catch (e) {}
    }
    dlDone();
  }
  $('start').onclick = async () => {
    const a = $('langA').value, b = $('langB') ? $('langB').value : a;   // Conversaciones: un solo idioma (sin langB)
    if (!$('consent').checked) { setStatus('Acepta el aviso de uso de datos para empezar.', 'err'); return; }
    if (isTrad && a === b) { alert('Elige dos idiomas distintos.'); return; }
    if (!dlDoneBefore) { if (!(await askConsent())) return; }   // solo pregunta la primera vez
    $('start').disabled = true; sttSel.disabled = true;
    try { await preloadAll(); dlDoneBefore = true; try { localStorage.setItem('elffuss_tr_dl_done', '1'); } catch {} }
    catch (e) { dlDone(); $('start').disabled = false; sttSel.disabled = false; alert('No se pudieron cargar los modelos: ' + e.message); return; }
    $('pairLabel').textContent = a === b ? nameOf(a) : nameOf(a) + '  ⇄  ' + nameOf(b);
    $('setup').hidden = true; $('convo').hidden = false;
    convStart();
  };

  // ── ahorro de energía ──
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      if (isTrad) ttsRelease();   // al ocultarse, soltar el TTS: su onend no llegaría y el medio-dúplex dejaría la app sorda
      if (convOn && convCtx && convCtx.state === 'running') { try { convCtx.suspend(); } catch {} convPaused = true; setStatus('Pausado en segundo plano — ahorro de batería.', 'work'); }
    } else if (convOn && convPaused) {
      if (isTrad) ttsRelease();
      convPaused = false;
      if (!convCtx || convCtx.state === 'closed') { setStatus('Reanudando…', 'work'); convOn = false; convStart(); }
      else {
        convCtx.resume().then(() => {
          if (convCtx && convCtx.state === 'running') { lastAudioTs = Date.now(); setStatus('Reanudado. Escuchando…', ''); }
          else { setStatus('Reanudando…', 'work'); convStop(); convStart(); }
        }).catch(() => { setStatus('Reanudando…', 'work'); convStop(); convStart(); });
      }
    }
  });
}
