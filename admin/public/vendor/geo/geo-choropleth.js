/**
 * geo-choropleth.js — Mapas coropléticos de Chile sobre Leaflet (global L).
 * Portado de chile-geo (packages/maps/src/maps/{geometry,data}.ts). JS plano, sin build.
 * Cargado bajo demanda por UIWidgetsMaps; ver projects/geografia-chile/specs/technical.md §4.
 * Los textos de datos se pintan solo con textContent / nodos DOM, nunca con innerHTML.
 */
(function (window) {
  'use strict';

  window.__GeoCache = window.__GeoCache || {};
  var GeoChoropleth = window.GeoChoropleth = window.GeoChoropleth || {};

  var NIVELES = ['comunas', 'regiones'];
  var MSG_ERROR = 'No fue posible cargar el mapa.';

  /* ---- TASK-002.5: metricColor y normalizedValue ---- */
  function normalizedValue(value, maximum) {
    if (!isFinite(value) || maximum <= 0) { return 0; }
    return Math.max(0, value) / maximum;
  }

  function metricColor(value, maximum, fallback) {
    if (maximum <= 0) { return fallback; }
    var ratio = normalizedValue(value, maximum);
    return 'hsl(' + Math.round(210 - ratio * 190) + ', 72%, ' + Math.round(62 - ratio * 16) + '%)';
  }

  /* ---- TASK-002.6: prepareDataSeries ---- */
  function prepareDataSeries(arrData, features) {
    var known = {};
    (features || []).forEach(function (f) {
      if (f && f.properties) { known[f.properties.cut] = true; }
    });
    var byId = new Map();
    var data = arrData || {};
    Object.keys(data).forEach(function (cut) {
      if (!known[cut]) {
        console.warn('[GeoChoropleth] CUT desconocido ignorado: ' + cut);
        return;
      }
      var v = Number(data[cut]);
      byId.set(cut, isFinite(v) ? Math.max(0, v) : 0);
    });
    var maximum = 0;
    byId.forEach(function (v) { if (v > maximum) { maximum = v; } });
    return { byId: byId, maximum: maximum };
  }

  /* ---- TASK-002.7: getBounds ---- */
  function getBounds(features) {
    var b = { minX: Infinity, minY: Infinity, maxX: -Infinity, maxY: -Infinity };
    function ring(r) {
      for (var i = 0; i < r.length; i++) {
        var x = r[i][0], y = r[i][1];
        if (x < b.minX) { b.minX = x; }
        if (x > b.maxX) { b.maxX = x; }
        if (y < b.minY) { b.minY = y; }
        if (y > b.maxY) { b.maxY = y; }
      }
    }
    (features || []).forEach(function (f) {
      var g = f && f.geometry;
      if (!g) { return; }
      var polys = g.type === 'Polygon' ? [g.coordinates] : (g.type === 'MultiPolygon' ? g.coordinates : []);
      polys.forEach(function (poly) { poly.forEach(ring); });
    });
    return b;
  }

  /* ---- TASK-002.8: loadGeo con caché ---- */
  function loadGeo(nivel, base) {
    if (NIVELES.indexOf(nivel) === -1) {
      return Promise.reject(new Error('Nivel geográfico no válido: ' + nivel));
    }
    if (!window.__GeoCache[nivel]) {
      var url = String(base || '').replace(/\/+$/, '') + '/vendor/geo/' + nivel + '.geojson';
      window.__GeoCache[nivel] = fetch(url).then(function (res) {
        if (!res.ok) { throw new Error('HTTP ' + res.status + ' al cargar ' + url); }
        return res.json();
      });
      window.__GeoCache[nivel].catch(function () { delete window.__GeoCache[nivel]; });
    }
    return window.__GeoCache[nivel];
  }

  /* ---- TASK-002.9: render ---- */
  function render(map, fc, opts) {
    opts = opts || {};
    var prepared = prepareDataSeries(opts.arrData, fc.features);
    var prefijo = opts.filtroRegion ? String(opts.filtroRegion) : '';
    var layer = L.geoJSON(fc, {
      filter: function (f) {
        return !prefijo || String(f.properties.cut).indexOf(prefijo) === 0;
      },
      style: function (f) {
        var v = prepared.byId.has(f.properties.cut) ? prepared.byId.get(f.properties.cut) : 0;
        return {
          fillColor: metricColor(v, prepared.maximum, '#e9ecef'),
          color: '#495057', weight: 1, fillOpacity: 0.75
        };
      }
    }).addTo(map);
    return { layer: layer, prepared: prepared };
  }

  function nombreDe(props) {
    return props.Comuna || props.Region || props.cut;
  }

  /* ---- TASK-002.10: bindInteraction ---- */
  function bindInteraction(layer, prepared, opts) {
    opts = opts || {};
    var seleccionada = null;
    layer.eachLayer(function (l) {
      var props = l.feature.properties;
      var cut = props.cut;
      var nombre = nombreDe(props);
      var valor = prepared.byId.has(cut) ? prepared.byId.get(cut) : 0;

      var tip = document.createElement('div');
      var b = document.createElement('strong');
      b.textContent = nombre;
      tip.appendChild(b);
      tip.appendChild(document.createElement('br'));
      tip.appendChild(document.createTextNode(valor + (opts.unidad ? ' ' + opts.unidad : '')));
      l.bindTooltip(tip, { sticky: true });

      l.on('click', function () {
        if (opts.seleccionable) {
          if (seleccionada && seleccionada !== l) { layer.resetStyle(seleccionada); }
          l.setStyle({ weight: 3, color: '#000' });
          seleccionada = l;
        }
        if (opts.onClick && typeof window[opts.onClick] === 'function') {
          window[opts.onClick](cut, nombre, valor);
        }
      });
    });
  }

  /* ---- TASK-002.11: addLegend ---- */
  function addLegend(map, prepared, opts) {
    opts = opts || {};
    var control = L.control({ position: 'bottomright' });
    control.onAdd = function () {
      var div = L.DomUtil.create('div', 'info legend');
      div.style.background = 'rgba(255,255,255,.9)';
      div.style.padding = '6px 8px';
      div.style.borderRadius = '4px';
      div.style.fontSize = '12px';
      if (opts.titulo) {
        var t = document.createElement('div');
        t.style.fontWeight = 'bold';
        t.textContent = opts.titulo;
        div.appendChild(t);
      }
      var rampa = document.createElement('div');
      rampa.style.height = '10px';
      rampa.style.width = '140px';
      rampa.style.background = 'linear-gradient(to right, ' +
        metricColor(0, 1, '#e9ecef') + ', ' + metricColor(1, 1, '#e9ecef') + ')';
      div.appendChild(rampa);
      var etiquetas = document.createElement('div');
      etiquetas.style.display = 'flex';
      etiquetas.style.justifyContent = 'space-between';
      var a = document.createElement('span');
      a.textContent = '0';
      var z = document.createElement('span');
      z.textContent = String(prepared.maximum);
      etiquetas.appendChild(a);
      etiquetas.appendChild(z);
      div.appendChild(etiquetas);
      return div;
    };
    control.addTo(map);
    return control;
  }

  /* ---- Utilidades de mapa base (mount / picker) ---- */
  function baseMap(el) {
    var map = L.map(el);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    var modal = el.closest ? el.closest('.modal') : null;
    if (modal) {
      modal.addEventListener('shown.bs.modal', function () { map.invalidateSize(); });
    }
    return map;
  }

  function fit(map, layer) {
    var bb = layer.getBounds();
    if (bb && bb.isValid()) { map.fitBounds(bb); } else { map.setView([-35.7, -71.5], 4); }
  }

  function fail(el, err) {
    if (window.console) { console.error('[GeoChoropleth]', err); }
    if (el) { el.textContent = MSG_ERROR; }
  }

  /* ---- TASK-002.12: mount ---- */
  function mount(opts) {
    opts = opts || {};
    var el = document.getElementById(opts.ID_Map);
    if (!el) { return Promise.resolve(null); }
    try {
      var map = baseMap(el);
      return loadGeo(opts.nivel || 'comunas', opts.BASE || opts.base).then(function (fc) {
        var r = render(map, fc, opts);
        bindInteraction(r.layer, r.prepared, opts);
        addLegend(map, r.prepared, opts);
        fit(map, r.layer);
        return map;
      }).catch(function (err) {
        if (map && map.remove) { map.remove(); }
        fail(el, err);
        return null;
      });
    } catch (err) {
      fail(el, err);
      return Promise.resolve(null);
    }
  }

  /* ---- TASK-002.13: picker ---- */
  function byId(id) {
    return document.getElementById(String(id || '').replace(/^#/, ''));
  }

  function setSelect(id, value) {
    var s = byId(id);
    if (!s) { return; }
    s.value = value;
    if (window.jQuery) { window.jQuery(s).val(value).trigger('change'); }
    else { s.dispatchEvent(new Event('change', { bubbles: true })); }
  }

  function buscarCut(arrCutMap, cut) {
    if (!arrCutMap) { return null; }
    if (Array.isArray(arrCutMap)) {
      for (var i = 0; i < arrCutMap.length; i++) {
        if (String(arrCutMap[i][0]) === cut) { return arrCutMap[i]; }
      }
      return null;
    }
    var v = arrCutMap[cut];
    return v ? [cut, v[0], v[1]] : null;
  }

  function picker(opts) {
    opts = opts || {};
    var el = document.getElementById(opts.ID_Map);
    if (!el) { return Promise.resolve(null); }
    try {
      var map = baseMap(el);
      return loadGeo(opts.nivel || 'comunas', opts.BASE || opts.base).then(function (fc) {
        var layer = L.geoJSON(fc, {
          filter: function (f) {
            return !opts.filtroRegion || String(f.properties.cut).indexOf(String(opts.filtroRegion)) === 0;
          },
          style: function () {
            return { fillColor: '#e9ecef', color: '#495057', weight: 1, fillOpacity: 0.6 };
          }
        }).addTo(map);
        var seleccionada = null;
        var input = byId(opts.inputCut);

        function marcar(l) {
          l.setStyle({ fillColor: '#0d6efd', weight: 3, color: '#000', fillOpacity: 0.8 });
          seleccionada = l;
        }
        function limpiar() {
          if (seleccionada) { layer.resetStyle(seleccionada); }
          seleccionada = null;
          if (input) { input.value = ''; }
          setSelect(opts.selectCiudad, '');
          setSelect(opts.selectComuna, '');
        }

        layer.eachLayer(function (l) {
          var props = l.feature.properties;
          var cut = String(props.cut);
          var tip = document.createElement('div');
          tip.textContent = nombreDe(props);
          l.bindTooltip(tip, { sticky: true });
          if (opts.valorInicial && String(opts.valorInicial) === cut) { marcar(l); }
          l.on('click', function () {
            if (seleccionada === l) { limpiar(); return; }
            if (seleccionada) { layer.resetStyle(seleccionada); }
            marcar(l);
            if (input) { input.value = cut; }
            var fila = buscarCut(opts.arrCutMap, cut);
            if (fila) {
              setSelect(opts.selectCiudad, fila[1]);
              if (cut.length > 2 && fila[2]) { setSelect(opts.selectComuna, fila[2]); }
            }
          });
        });
        fit(map, layer);
        return map;
      }).catch(function (err) {
        if (map && map.remove) { map.remove(); }
        fail(el, err);
        return null;
      });
    } catch (err) {
      fail(el, err);
      return Promise.resolve(null);
    }
  }

  GeoChoropleth.metricColor = metricColor;
  GeoChoropleth.normalizedValue = normalizedValue;
  GeoChoropleth.prepareDataSeries = prepareDataSeries;
  GeoChoropleth.getBounds = getBounds;
  GeoChoropleth.loadGeo = loadGeo;
  GeoChoropleth.render = render;
  GeoChoropleth.bindInteraction = bindInteraction;
  GeoChoropleth.addLegend = addLegend;
  GeoChoropleth.mount = mount;
  GeoChoropleth.picker = picker;
})(window);
