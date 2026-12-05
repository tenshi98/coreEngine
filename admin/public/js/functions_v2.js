/*******************************************************************************
 * functions_v2.js
 * -----------------------------------------------------------------------------
 * Version optimizada de `functions.js`. Es un reemplazo directo (drop-in):
 * conserva el nombre y la firma de TODAS las funciones publicas que usan las
 * vistas PHP y mantiene su ambito global (las vistas usan onclick="...").
 *
 * Cambios aplicados:
 *   1. Robustez : Options nunca es null; JSON.parse protegido; guardas de null
 *                 en getElementById; UpdateContentId tambien muestra el mensaje
 *                 de error que devuelve el backend.
 *   2. DRY      : optSet(), parseJsonSeguro(), mensajeDeError(), notiBubble(),
 *                 initDataTables() (antes estaba 3 veces), ejecutarCallFNC(),
 *                 aplicarOpcionesModal/Objeto/liberarFormulario() y
 *                 sendAjaxForm() (unifica SendDataForms/SendDataFormsFiles).
 *   3. Limpieza : se eliminan `_refuerzosBloqueo`, el handler de cierre NO
 *                 delegado, el bloque de botones comentado y la escritura
 *                 muerta `select.dataset.valorPrevio`.
 *   4. Rendim.  : addElement ya no re-inicializa Select2 de los clones previos
 *                 (era O(n^2)).
 *   5. Calidad  : sin variables globales implicitas (`Valor`), parseInt con
 *                 radix y control de NaN, escapeHtml completo, logs de traza
 *                 silenciados y activables con window.DEBUG_FNCS = true.
 *   6. UX/A11y  : openPopupModal bloquea el scroll, marca aria y gestiona el
 *                 foco; un unico punto de cierre para los PopupModal.
 *
 * Para depurar en consola:  window.DEBUG_FNCS = true;
 ******************************************************************************/
(function () {
    'use strict';

    /**********************************************************/
    //Log de traza: solo se muestra si se activa window.DEBUG_FNCS = true
    function logFNCS(...args) { if (window.DEBUG_FNCS) { console.log(...args); } }

    /**********************************************************/
    //Aviso de un problema real (siempre visible)
    function warnFNCS(...args) { console.warn(...args); }

    /**********************************************************/
    //Indica si una opcion viene informada.
    //Se usa la comparacion laxa ( != ) a proposito: mantiene la semantica del
    //original, donde 0, false y [] se consideran "vacios".
    function optSet(Options, key) {
        return Options != null &&
               typeof Options[key] !== 'undefined' &&
               Options[key] != null &&
               Options[key] != '';
    }

    /**********************************************************/
    // Devuelve el token CSRF ACTUAL de la pagina.
    // Se lee en CADA peticion (no se "cocina" al cargar) para que, si la
    // sesion lo rota (login/logout o una prueba como csrfTest), no quede obsoleto.
    function currentCsrfToken() {
        if (typeof window === 'undefined') { return ''; }
        if (window.CSRF_TOKEN) { return window.CSRF_TOKEN; }
        var meta = document.querySelector('meta[name="csrf-token"]');
        return (meta && meta.content) ? meta.content : '';
    }

    /**********************************************************/
    //Parsea la respuesta del backend sin romper el flujo si no es JSON
    //(p. ej. una pagina de error HTML o una sesion expirada)
    function parseJsonSeguro(texto) {
        if (texto == null || texto === '') { return null; }
        try {
            return JSON.parse(texto);
        } catch (error) {
            warnFNCS('functions: la respuesta no es JSON valido', error);
            return null;
        }
    }

    /**********************************************************/
    //Construye un mensaje legible a partir de la respuesta de error del backend
    function mensajeDeError(jqXHR) {
        //Sin respuesta no hay mensaje que extraer
        if (!jqXHR || !jqXHR.responseText) { return ''; }
        //Se parsea de forma segura
        const jsonData = parseJsonSeguro(jqXHR.responseText);
        if (!jsonData) { return ''; }
        //Variable
        let message = '';
        //se verifica si resultado es un array
        if (Array.isArray(jsonData.data)) {
            // data es un array
            jsonData.data.forEach(item => {
                if (item && item.message) {
                    message += item.message + '<br>';
                }
            });
        //si hay datos
        } else if (jsonData.data) {
            // data escalar: se combina con message; si es un objeto (p. ej.
            // flags {'csrf': true, 'Token': ...} de un 419) NO se concatena
            // el objeto (evita mostrar "[object Object]" al usuario)
            if (typeof jsonData.data === 'object') {
                message = jsonData.message || 'Error desconocido';
            } else {
                message = jsonData.message && jsonData.message != jsonData.data
                    ? `${jsonData.message}<br>${jsonData.data}`
                    : jsonData.data;
            }
        //si no lo es solo se muestra
        } else {
            // No existe data
            message = jsonData.message || 'Error desconocido';
        }
        // Fallback por si queda vacio
        if (!message) { message = 'Error desconocido'; }
        //Devuelvo
        return message;
    }

    /**********************************************************/
    //Notificacion de error con el formato comun (antes repetido 3 veces)
    function notiBubble(mensaje, type, esHtml) {
        //Configuracion comun
        const config = {
            position: "top-end",
            timer: 5000,
            showConfirmButton: false,
            timerProgressBar: true,
            icon: type
        };
        //El mensaje puede venir con etiquetas (html) o como texto plano
        if (esHtml) { config.html = mensaje; } else { config.text = mensaje; }
        //Se muestra
        Swal.fire(config);
    }

    /**********************************************************/
    //Inicializa las tablas de datos dentro de un contenedor.
    //Antes este mismo bloque estaba duplicado en SendDataOptions,
    //UpdateContentId y main.js (con distinta configuracion).
    function initDataTables(Contexto) {
        //Si la libreria no esta cargada no se hace nada (antes lanzaba error)
        if (typeof simpleDatatables === 'undefined' || !simpleDatatables) { return; }
        //Contenedor por defecto: el documento completo
        const contenedor = Contexto || document;
        const datatables = contenedor.querySelectorAll('.datatable');
        datatables.forEach(datatable => {
            try {
                //Carga incremental: se lee antes de que el plugin reemplace el <table>
                const cfgMas = leerConfigCargaIncremental(datatable);
                const dtInst = new simpleDatatables.DataTable(datatable, {
                    perPage: 100,
                    perPageSelect: [5, 10, 25, 50, 100, ["Todas", -1]],
                    labels: {
                        placeholder: "Buscar...",
                        searchTitle: "Buscar dentro de la tabla",
                        perPage: "entradas por página",
                        pageTitle: "Página {page}",
                        noRows: "No se encontraron entradas",
                        noResults: "No hay resultados que coincidan con tu consulta de búsqueda",
                        info: "Mostrando {start} a {end} de {rows} entradas"
                    }
                });
                if (cfgMas) { iniciarCargaIncremental(dtInst, cfgMas); }
            } catch (error) {
                //Si una tabla ya estaba inicializada no se corta el refresco del resto
                warnFNCS('initDataTables: no se pudo inicializar la tabla', error);
            }
        });
    }

    /**********************************************************/
    //CARGA INCREMENTAL de tablas (mas alla de N_MaxItems).
    //La tabla del servidor declara data-more-url (ruta .../search), data-has-more
    //("1" = quedan filas) y data-next-offset. Al llegar a la ultima pagina, o con
    //los botones "Cargar mas"/"Cargar todo", se pide el siguiente bloque por POST
    //(mismo filtro guardado por guardarFiltrosExport + _offset + _rows=1) y las filas
    //entran por dt.insert(), de modo que busqueda, orden y paginado siguen vivos.
    const CARGA_MAX_BLOQUES = 400; //tope de seguridad de "Cargar todo"
    const tablasIncrementales = new WeakSet();

    function leerConfigCargaIncremental(tabla) {
        if (!tabla || !tabla.getAttribute) { return null; }
        const urlAttr = tabla.getAttribute('data-more-url') || '';
        if (!urlAttr || tabla.getAttribute('data-has-more') !== '1') { return null; }
        if (tablasIncrementales.has(tabla)) { return null; }
        //Solo mismo origen y http/https (mismo criterio que exportExcelServer)
        let url = '';
        try {
            const resuelta = new URL(urlAttr, location.href);
            if (resuelta.origin !== location.origin ||
                (resuelta.protocol !== 'http:' && resuelta.protocol !== 'https:')) {
                throw new Error('origen no permitido');
            }
            url = resuelta.pathname + resuelta.search;
        } catch (e) {
            warnFNCS('carga incremental: data-more-url no valida');
            return null;
        }
        tablasIncrementales.add(tabla);
        return {
            url: url,
            urlAttr: urlAttr,
            //GET para rutas updateList (sin /search); POST con filtro para /search
            get: String(tabla.getAttribute('data-more-method') || '').toUpperCase() === 'GET',
            hasMore: true,
            next: parseInt(tabla.getAttribute('data-next-offset'), 10) || 0,
            loading: false
        };
    }

    //Filtro vigente de la lista (instantanea guardada al buscar); '' si no hay
    function filtroCargaIncremental(cfg) {
        const mapa = window.EXPORT_FILTERS || {};
        const claves = [cfg.urlAttr.replace(/search$/, ''), cfg.url.replace(/search$/, '')];
        for (let i = 0; i < claves.length; i++) {
            if (typeof mapa[claves[i]] === 'string') { return mapa[claves[i]]; }
        }
        return '';
    }

    //Pide un bloque y lo inserta en el plugin. Devuelve una promesa<bool> (true = ok)
    function cargarMasFilas(dt, cfg, barra) {
        if (cfg.loading || !cfg.hasMore) { return Promise.resolve(false); }
        cfg.loading = true;
        actualizarBarraCarga(dt, cfg, barra);
        const filtro = cfg.get ? '' : filtroCargaIncremental(cfg);
        const cuerpo = (filtro ? filtro + '&' : '') + '_offset=' + encodeURIComponent(cfg.next) + '&_rows=1';
        const enviar = function (intento) {
            const cabeceras = {
                'X-CSRF-Token': currentCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            };
            const opciones = { method: cfg.get ? 'GET' : 'POST', credentials: 'same-origin', headers: cabeceras };
            let destino = cfg.url;
            if (cfg.get) {
                destino += (destino.indexOf('?') === -1 ? '?' : '&') + cuerpo;
            } else {
                cabeceras['Content-Type'] = 'application/x-www-form-urlencoded';
                opciones.body = cuerpo;
            }
            return fetch(destino, opciones).then(function (resp) {
                if (resp.status === 419 && intento === 0) {
                    return resp.text().then(function (texto) {
                        const j = parseJsonSeguro(texto);
                        const nuevo = resp.headers.get('X-CSRF-Token') ||
                                      ((j && j.data && j.data.Token) ? j.data.Token : '');
                        if (!nuevo) { throw new Error('La sesión expiró. Recarga la página e inténtalo de nuevo.'); }
                        adoptarTokenCsrf(nuevo);
                        return enviar(1);
                    });
                }
                if (!resp.ok) {
                    return resp.text().then(function (texto) {
                        const j = parseJsonSeguro(texto);
                        throw new Error((j && typeof j.message === 'string' && j.message) ? j.message : 'No se pudieron cargar más datos.');
                    });
                }
                return resp.text().then(function (texto) {
                    return { html: texto, hasMore: resp.headers.get('X-Has-More') === '1',
                             next: parseInt(resp.headers.get('X-Next-Offset'), 10) };
                });
            });
        };
        return enviar(0).then(function (res) {
            //Filas del fragmento -> arreglo de celdas (HTML) que acepta dt.insert()
            const tmp = document.createElement('tbody');
            tmp.innerHTML = res.html;
            const filas = Array.prototype.map.call(tmp.rows, function (tr) {
                return Array.prototype.map.call(tr.cells, function (td) { return td.innerHTML; });
            });
            if (filas.length) { dt.insert({ data: filas }); }
            cfg.hasMore = res.hasMore && filas.length > 0;
            cfg.next    = isNaN(res.next) ? cfg.next + filas.length : res.next;
            return true;
        }).catch(function (error) {
            notiBubble(error && error.message ? error.message : 'No se pudieron cargar más datos.', 'error', false);
            return false;
        }).then(function (ok) {
            cfg.loading = false;
            actualizarBarraCarga(dt, cfg, barra);
            return ok;
        });
    }

    function actualizarBarraCarga(dt, cfg, barra) {
        if (!barra) { return; }
        if (!cfg.hasMore) { barra.remove(); return; }
        const total = (dt && dt.data && dt.data.data) ? dt.data.data.length : 0;
        const info  = barra.querySelector('[data-more-info]');
        if (info) {
            info.textContent = total + ' filas cargadas, hay más datos. El buscador de la tabla solo '
                             + 'busca entre las filas cargadas; use "Filtrar" para buscar en toda la base.';
        }
        barra.querySelectorAll('button').forEach(function (b) { b.disabled = cfg.loading; });
    }

    function iniciarCargaIncremental(dt, cfg) {
        const contenedor = dt && dt.wrapperDOM;
        if (!contenedor || !contenedor.parentNode) { return; }
        const barra = document.createElement('div');
        barra.className = 'd-flex flex-wrap align-items-center gap-2 mt-2';
        barra.innerHTML = '<span class="small text-muted flex-grow-1" data-more-info></span>'
            + '<button type="button" class="btn btn-sm btn-outline-primary" data-more-one><i class="bi bi-arrow-down-circle"></i> Cargar más</button>'
            + '<button type="button" class="btn btn-sm btn-outline-secondary" data-more-all><i class="bi bi-arrow-down-square"></i> Cargar todo</button>';
        contenedor.parentNode.insertBefore(barra, contenedor.nextSibling);
        barra.querySelector('[data-more-one]').addEventListener('click', function () {
            cargarMasFilas(dt, cfg, barra);
        });
        barra.querySelector('[data-more-all]').addEventListener('click', function () {
            let n = 0;
            const siguiente = function () {
                if (!cfg.hasMore || ++n > CARGA_MAX_BLOQUES) { return; }
                return cargarMasFilas(dt, cfg, barra).then(function (ok) { if (ok) { return siguiente(); } });
            };
            siguiente();
        });
        //Auto: al llegar a la ultima pagina se pide el siguiente bloque
        const alFinal = function () {
            const paginas = dt.pages ? dt.pages.length : 0;
            if (cfg.hasMore && !cfg.loading && paginas > 0 && dt._currentPage >= paginas) {
                cargarMasFilas(dt, cfg, barra);
            }
        };
        dt.on('datatable.page', alFinal);
        dt.on('datatable.perpage', alFinal);
        actualizarBarraCarga(dt, cfg, barra);
    }

    /**********************************************************/
    //Muestra/oculta modales y vistas colapsadas (mismo orden que el original)
    function aplicarOpcionesModal(Options) {
        if (optSet(Options, 'showModal')) { $(Options.showModal).modal('show'); }
        if (optSet(Options, 'closeModal')) { $(Options.closeModal).modal('hide'); }
        if (optSet(Options, 'colapseDiv')) { $('.collapse').collapse("toggle"); }
    }

    /**********************************************************/
    //Muestra/oculta objetos
    function aplicarOpcionesObjeto(Options) {
        if (optSet(Options, 'showObject')) { $(Options.showObject).show(); }
        if (optSet(Options, 'closeObject')) { $(Options.closeObject).hide(); }
    }

    /**********************************************************/
    //Devuelve un objeto de bloqueo (boton deshabilitado) a su estado inicial
    function liberarFormulario(Options) {
        if (optSet(Options, 'changeValForm')) { Options.changeValForm.valor = false; }
    }

    /**********************************************************/
    //Ejecuta la funcion global indicada en Options.callFNC.
    //Soporta: sin argumentos, con un argumento (objeto/string) o con varios
    //argumentos si Options.callFNCData es un array.
    function ejecutarCallFNC(Options, origen) {
        //Sin funcion no se hace nada
        if (!optSet(Options, 'callFNC')) { return; }
        //Obtengo la funcion global
        const functionObj = window[Options.callFNC];
        //Verifico que exista (evita romper las opciones siguientes)
        if (typeof functionObj !== 'function') {
            warnFNCS((origen || 'functions') + ': no existe la funcion global "' + Options.callFNC + '"');
            return;
        }
        //Evaluo si hay datos relacionados
        if (Array.isArray(Options.callFNCData)) {
            //llamo a la funcion con varios datos
            functionObj.apply(null, Options.callFNCData);
        } else if (optSet(Options, 'callFNCData')) {
            //llamo a la funcion con datos
            functionObj(Options.callFNCData);
        } else {
            //llamo a la funcion sin datos
            functionObj();
        }
    }

    /**********************************************************/
    //CSRF: extrae el token vigente de una respuesta HTTP 419 (cabecera o cuerpo)
    function tokenDesdeRespuesta419(jqXHR) {
        //Sin respuesta no hay token que extraer
        if (!jqXHR) { return ''; }
        //1) Cabecera X-CSRF-Token (emitida por Response::json y por CsrfToken::guard)
        if (jqXHR.getResponseHeader) {
            const porCabecera = jqXHR.getResponseHeader('X-CSRF-Token');
            if (porCabecera) { return porCabecera; }
        }
        //2) Cuerpo JSON: data.Token
        if (jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.Token) {
            return jqXHR.responseJSON.data.Token;
        }
        const cuerpo = parseJsonSeguro(jqXHR.responseText);
        return (cuerpo && cuerpo.data && cuerpo.data.Token) ? cuerpo.data.Token : '';
    }

    /**********************************************************/
    //CSRF: adopta un token nuevo devuelto por el servidor y refresca los
    //campos ocultos _token de todos los formularios del documento.
    function adoptarTokenCsrf(nuevoTok) {
        //Sin token no hay nada que sincronizar
        if (!nuevoTok || typeof window === 'undefined') { return; }
        //Se actualiza la fuente usada por currentCsrfToken() y el prefilter
        window.CSRF_TOKEN = nuevoTok;
        //Se refrescan los inputs ocultos _token inyectados (data-csrf="1")
        if (window.injectCsrfFields) { window.injectCsrfFields(document); }
    }

    /**********************************************************/
    //CSRF: actualiza el _token YA embebido en los datos de la peticion
    //(cadena serializada o FormData). El servidor lee $_POST['_token'] ANTES
    //que la cabecera, asi que un valor viejo en el cuerpo invalidaria el
    //reintento aunque la cabecera X-CSRF-Token este actualizada.
    function refrescarTokenEnDatos(data, tok) {
        //Sin datos o sin token no se hace nada
        if (!data || !tok) { return data; }
        //Cadena serializada: se reemplaza el valor de _token si existe
        if (typeof data === 'string') {
            return (data.indexOf('_token=') !== -1)
                ? data.replace(/(_token=)[^&]*/, '$1' + encodeURIComponent(tok))
                : data;
        }
        //FormData: se actualiza la entrada si esta presente
        if (typeof FormData !== 'undefined' && data instanceof FormData) {
            if (data.has('_token')) { data.set('_token', tok); }
            return data;
        }
        //Objeto plano: se sobreescribe el campo
        if (typeof data === 'object') { data._token = tok; }
        return data;
    }

    /**********************************************************/
    //Exportar a Excel: guarda una instantanea (urlencoded, sin _token) del
    //cuerpo enviado a una ruta .../search. La clave es la ruta sin el sufijo
    //"search" (conserva la barra final). exportExcelServer() reenvia esa
    //instantanea, no el formulario editado despues de filtrar.
    function guardarFiltrosExport(Metodo, Direccion, Informacion) {
        try {
            if (String(Metodo || '').toUpperCase() !== 'POST') { return; }
            const ruta = String(Direccion || '');
            if (!/\/search$/.test(ruta)) { return; }
            let cuerpo = '';
            if (typeof Informacion === 'string') {
                cuerpo = Informacion;
            } else if (typeof FormData !== 'undefined' && Informacion instanceof FormData) {
                const params = new URLSearchParams();
                Informacion.forEach(function (valor, clave) {
                    //Los archivos no son filtros
                    if (typeof valor === 'string') { params.append(clave, valor); }
                });
                cuerpo = params.toString();
            } else if (Informacion && typeof Informacion === 'object') {
                cuerpo = $.param(Informacion);
            }
            //El _token no se guarda: se envia siempre el vigente por cabecera
            cuerpo = cuerpo.replace(/(^|&)_token=[^&]*/g, '').replace(/^&/, '');
            window.EXPORT_FILTERS = window.EXPORT_FILTERS || {};
            window.EXPORT_FILTERS[ruta.replace(/search$/, '')] = cuerpo;
        } catch (error) {
            warnFNCS('guardarFiltrosExport: no se pudo guardar la instantanea', error);
        }
    }

    /**********************************************************/
    //Envia el formulario por AJAX.
    //Centraliza SendDataForms y SendDataFormsFiles (eran el mismo codigo con
    //processData/contentType como unica diferencia).
    //Incluye auto-sanacion CSRF: si el backend responde 419 con el token
    //vigente, se adopta y se reintenta UNA vez de forma transparente (evita
    //que el usuario tenga que recargar la pagina tras una reconstruccion de
    //sesion en el servidor).
    function sendAjaxForm(esArchivo, Metodo, Direccion, Informacion, Options) {
        //log
        logFNCS('SendDataForms: ingreso');
        //Exportar a Excel: instantanea de los filtros del ultimo /search
        guardarFiltrosExport(Metodo, Direccion, Informacion);
        //Primer intento
        enviarFormulario(0);

        function enviarFormulario(intento) {
            //Configuracion base
            const config = { method: Metodo, url: Direccion, data: Informacion };
            //Los formularios con archivos no deben procesar ni serializar los datos
            if (esArchivo) {
                config.processData = false;
                config.contentType = false;
            }
            //consulto los datos
            $.ajax(config).done(function (data, textStatus, jqXHR) {
                //Se ejecutan las opciones
                SendDataOptions(Options, jqXHR);
            }).fail(function (jqXHR, textStatus, errorThrown) {
                //Auto-sanacion CSRF: solo en el primer intento y solo si el
                //backend devolvio un token vigente distinto al que se envio
                if (intento === 0 && jqXHR && jqXHR.status === 419) {
                    const nuevoTok = tokenDesdeRespuesta419(jqXHR);
                    if (nuevoTok) {
                        //Se adopta el token y se refresca el cuerpo de la peticion
                        adoptarTokenCsrf(nuevoTok);
                        Informacion = refrescarTokenEnDatos(Informacion, nuevoTok);
                        //Se reintenta una unica vez (sin notificar error al usuario)
                        logFNCS('SendDataForms: 419 CSRF, reintento con token actualizado');
                        enviarFormulario(1);
                        return;
                    }
                }
                //Se ejecutan los errores
                SendDataErrors(Options, jqXHR);
            });
        }
    }

    /**********************************************************/
    //Se agrega elemento
    function addElement(IDobjTo, IDobjclone, Node, select2, modalID, NInt){
        //se instancian los objetos a clonar
        const objTo    = document.getElementById(IDobjTo);
        const objclone = document.getElementById(IDobjclone);
        //Verifico que existan (antes lanzaba TypeError si la vista cambiaba)
        if (!objTo || !objclone) {
            warnFNCS('addElement: no existe "' + IDobjTo + '" o "' + IDobjclone + '"');
            return;
        }
        //se clonan los div
        const clone = objclone.cloneNode(true);
        clone.id = Node + NInt;
        //inserto dentro del div deseado
        objTo.appendChild(clone);
        //Si hay que reactivar los select
        if (select2) {
            try {
                //Solo se inicializa el select del clon. Antes se re-inicializaban
                //todos los clones anteriores en cada llamada (O(n^2), y Select2
                //reconstruye el DOM en cada init).
                $(clone).find("select")
                        .addClass(select2 + NInt)
                        .select2({
                            dropdownParent: modalID ? $("#" + modalID) : $(document.body),
                            width: "100%",
                            language: "es"
                        });
            } catch (error) {
                console.error(error);
            }
        }
    }

    /**********************************************************/
    //Se ejecuta formulario
    function SendDataForms(Metodo, Direccion, Informacion, Options) {
        sendAjaxForm(false, Metodo, Direccion, Informacion, Options);
    }

    /**********************************************************/
    //Se ejecuta formulario para archivos
    function SendDataFormsFiles(Metodo, Direccion, Informacion, Options) {
        sendAjaxForm(true, Metodo, Direccion, Informacion, Options);
    }

    /**********************************************************/
    //Avisos no fatales de una respuesta JSON {data:{avisos:[...]}} (vacio si no hay)
    function avisosDeRespuesta(jqXHR) {
        const json = parseJsonSeguro(jqXHR ? jqXHR.responseText : '');
        const lista = json && json.data && Array.isArray(json.data.avisos) ? json.data.avisos : [];
        return lista.filter(a => a !== null && a !== '');
    }

    /**********************************************************/
    //Se ejecutan las opciones
    function SendDataOptions(Options, jqXHR) {
        //Blindaje: permite llamarla sin opciones
        Options = Options || {};
        //log
        logFNCS('SendDataForms: ok');
        //Limpia el formulario
        if (optSet(Options, 'ClearForm')) {
            const formulario = document.getElementById(Options.ClearForm);
            if (formulario) { formulario.reset(); }
            else { warnFNCS('SendDataOptions: no existe el formulario "' + Options.ClearForm + '"'); }
        }
        //redirige a otra ventana
        if (optSet(Options, 'Destino')) { window.location = Options.Destino; }
        //redirige a otra ventana desde una respuesta
        if (optSet(Options, 'DestinoFrom')) {
            //obtengo la respuesta (protegida: antes un HTML de error cortaba el flujo)
            const jsonData = parseJsonSeguro(jqXHR ? jqXHR.responseText : '');
            if (jsonData) { window.location = Options.DestinoFrom + jsonData.message; }
            else { warnFNCS('SendDataOptions: respuesta invalida para DestinoFrom'); }
        }
        //Permite cargar informacion en un div
        if (optSet(Options, 'UpdateDiv')) {
            //Se recorre el array
            Options.UpdateDiv.forEach(element => {
                //Ejecuto
                const Div2     = element.Div;
                const URL2     = element.fromData;
                const Options2 = {};
                if (optSet(element, 'refreshTbl')) {
                    Options2.refreshTables = element.refreshTbl;
                }
                if (optSet(element, 'callFNC')) {
                    Options2.callFNC = element.callFNC;
                }
                //se propaga los datos de la funcion
                if (optSet(element, 'callFNCData')) {
                    Options2.callFNCData = element.callFNCData;
                }
                //Se envian los datos al formulario
                UpdateContentId(Div2, URL2, Options2);
            });
        }
        //Permite cargar informacion en un div desde una respuesta
        if (optSet(Options, 'UpdateDivFrom')) {
            const destino = document.getElementById(Options.UpdateDivFrom);
            if (destino) { destino.innerHTML = jqXHR.responseText; }
            else { warnFNCS('SendDataOptions: no existe el div "' + Options.UpdateDivFrom + '"'); }
        }
        //Mostrar Notificacion
        if (optSet(Options, 'showNoti')) {
            //Si la respuesta trae data.avisos (avisos no fatales), la notificacion pasa a "warning" y los lista
            const avisos = avisosDeRespuesta(jqXHR);
            if (avisos.length) {
                const lista = avisos.map(a => '<li>' + escapeHtml(String(a)) + '</li>').join('');
                Swal.fire({icon: 'warning', title: 'Notificación con avisos', html: Options.showNoti + '<ul class="text-start mt-2">' + lista + '</ul>'});
            } else {
                Swal.fire({icon: 'success', title: 'Notificación', html: Options.showNoti});
            }
        }
        //Mueve a otro tab
        if (optSet(Options, 'triggerTab')) { $(Options.triggerTab).tab('show'); }
        //Se muestra/oculta el modal y las vistas colapsadas
        aplicarOpcionesModal(Options);
        //Se refrescan las tablas
        if (optSet(Options, 'refreshTables')) { initDataTables(); }
        //se llama a otra funcion
        ejecutarCallFNC(Options, 'SendDataOptions');
        //Se muestra/oculta el objeto
        aplicarOpcionesObjeto(Options);
        //Se abre nueva pestaña
        if (optSet(Options, 'openNewTab')) { window.open(Options.openNewTab, '_blank'); }
        //Se cambia el valor de una variable
        liberarFormulario(Options);
    }

    /**********************************************************/
    //Se ejecutan las opciones de error
    //(los parametros textStatus/errorThrown del original no se usaban)
    function SendDataErrors(Options, jqXHR) {
        //Blindaje: permite llamarla sin opciones
        Options = Options || {};
        //log
        logFNCS('SendDataForms: error');
        //Se muestra/oculta el modal y las vistas colapsadas
        aplicarOpcionesModal(Options);
        //Se muestra/oculta el objeto
        aplicarOpcionesObjeto(Options);
        //Se cambia el valor de una variable
        liberarFormulario(Options);
        /******************************/
        // Se verifica la respuesta
        const message = mensajeDeError(jqXHR);
        //se muestra el mensaje (o el aviso generico si no hay datos)
        if (message) { notiBubble(message, 'error', true); }
        else { notiBubble('No existen datos.', 'error', false); }
    }

    /**********************************************************/
    //Se actualiza contenido del div
    function UpdateContentId(Div, URL, Options = null) {
        //Blindaje: el parametro es opcional, pero el callback usa Options.x
        Options = Options || {};
        //Un refresco sin filtro (.../updateList) invalida el filtro guardado: la carga
        //incremental y la exportacion no deben reutilizar una busqueda ya quitada
        try {
            const rutaLista = String(URL).split('?')[0];
            if (window.EXPORT_FILTERS && /\/updateList$/.test(rutaLista)) {
                delete window.EXPORT_FILTERS[rutaLista.replace(/updateList$/, '')];
            }
        } catch (e) { /* sin efecto */ }
        $(Div).load(URL, function (responseTxt, statusTxt, xhr) {
            if (statusTxt == "success") {
                //log
                logFNCS('UpdateContentId: success');
                //Mueve a otro tab
                if (optSet(Options, 'triggerTab')) { $(Options.triggerTab).tab('show'); }
                //Se muestra/oculta el modal y las vistas colapsadas
                aplicarOpcionesModal(Options);
                //Se refrescan las tablas
                if (optSet(Options, 'refreshTables')) { initDataTables(); }
                //se llama a otra funcion
                ejecutarCallFNC(Options, 'UpdateContentId');
                //Se muestra/oculta el objeto
                aplicarOpcionesObjeto(Options);
                //Se cambia el valor de una variable
                liberarFormulario(Options);
            }
            if (statusTxt == "error") {
                //log
                logFNCS('UpdateContentId: error');
                //Mismo criterio de mensaje que SendDataErrors: si el backend
                //devuelve un detalle se muestra; si no, el estado HTTP.
                const message = mensajeDeError(xhr);
                if (message) { notiBubble(message, 'error', true); }
                else { notiBubble(xhr.status + ": " + xhr.statusText, 'error', false); }
            }
        });
    }

    /**********************************************************/
    //Se redirecciona
    function showConfirmRedirect(Icono, Titulo, BtnText, Destino) {
        Swal.fire({
            icon: Icono,
            title: Titulo,
            confirmButtonColor: "#81A1C1",
            confirmButtonText: "<i class='bi bi-check-circle'></i> "+BtnText,
            showCancelButton: true,
            cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
            cancelButtonColor: "#EA5757",
            reverseButtons: true,
        }).then((result) => {
            //Si se confirma
            if (result.isConfirmed) {
                window.location = Destino;
            }
        });
    }

    /**********************************************************/
    //Se ejecuta formulario para archivos
    function appendFiles(Formulario, InputFile, NFiles) {
        //Variable vacia
        var data = new FormData();

        //Recorro y agrego los elementos del formulario
        var form_data = $(Formulario).serializeArray();
        $.each(form_data, function (key, input) {
            data.append(input.name, input.value);
        });

        //Indico el input a usar
        var file_data = $('input[name="'+InputFile+'"]')[0].files;

        //Verifico el numero de archivos
        if(NFiles == 1){
            //Si es solo uno
            data.append(InputFile, file_data[0]);
        }else{
            //Si sin varios
            for (var i = 0; i < file_data.length; i++) {
                data.append(InputFile+"[]", file_data[i]);
            }
        }

        //Devuelvo
        return data;
    }

    /**********************************************************/
    //devolver el valor
    function return_value(value) {
        //parseInt con radix y sin crear una variable global implicita (antes
        //`Valor = parseInt(value)` contaminaba window)
        const valor = parseInt(value, 10);
        //Si no es un numero se muestra 0 en lugar de "NaN"
        return "$ " + (Number.isNaN(valor) ? 0 : valor).toLocaleString('es-CL');
    }

    /**********************************************************/
    //Exportar a Excel real (.xlsx generado en el servidor).
    //btn: boton con data-export-url (ruta POST .../exportExcel) y
    //data-export-filename (respaldo del nombre). Reenvia la instantanea de
    //filtros del ultimo /search (cuerpo vacio si no hay: vistas sin /search).
    //fetch no pasa por $.ajaxSetup: el token CSRF se envia explicito y, ante
    //419, se adopta el token vigente y se reintenta UNA vez.
    function exportExcelServer(btn) {
        if (!btn || !btn.getAttribute) { return; }
        const urlAttr = btn.getAttribute('data-export-url') || '';
        //Solo mismo origen y http/https: se resuelve con el parser del navegador
        //(cubre `/\host`, `\\host`, `//host`, esquemas javascript:/data:, vacio)
        let url = '';
        try {
            const resuelta = new URL(urlAttr, location.href);
            if (!urlAttr || resuelta.origin !== location.origin ||
                (resuelta.protocol !== 'http:' && resuelta.protocol !== 'https:')) {
                throw new Error('origen no permitido');
            }
            url = resuelta.pathname + resuelta.search;
        } catch (e) {
            warnFNCS('exportExcelServer: data-export-url ausente o no valida');
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Exportar a Excel', text: 'La URL de exportación no es válida.' });
            }
            return;
        }
        //Bloqueo de doble clic
        if (btn.disabled || (typeof ejecutandoForm !== 'undefined' && ejecutandoForm && ejecutandoForm.valor)) { return; }
        const respaldo = String(btn.getAttribute('data-export-filename') || 'exportacion')
                            .replace(/[^A-Za-z0-9_-]/g, '') || 'exportacion';
        const claveFiltros = url.replace(/\/exportExcel(\/.*)?$/, '') + '/';
        const filtros = (window.EXPORT_FILTERS && typeof window.EXPORT_FILTERS[claveFiltros] === 'string')
                        ? window.EXPORT_FILTERS[claveFiltros] : '';

        const liberar = function () {
            btn.disabled = false;
            if (typeof ejecutandoForm !== 'undefined' && ejecutandoForm) { ejecutandoForm.valor = false; }
        };
        const avisar = function (icono, mensaje) {
            //Texto plano (no html): el mensaje del servidor no se interpreta
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: icono, title: 'Exportar a Excel', text: mensaje });
            } else {
                warnFNCS('exportExcelServer: ' + mensaje);
            }
        };
        const nombreDesde = function (disposicion) {
            const m = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposicion || '');
            let nombre = '';
            if (m) { try { nombre = decodeURIComponent(m[1]); } catch (e) { nombre = m[1]; } }
            nombre = nombre.replace(/[^A-Za-z0-9._-]/g, '');
            return nombre || (respaldo + '.xlsx');
        };

        btn.disabled = true;
        if (typeof ejecutandoForm !== 'undefined' && ejecutandoForm) { ejecutandoForm.valor = true; }

        const enviar = function (intento) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-Token': currentCsrfToken(),
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: filtros
            }).then(function (resp) {
                //419: token vigente en cabecera o cuerpo JSON; reintento unico
                if (resp.status === 419 && intento === 0) {
                    return resp.text().then(function (texto) {
                        const cuerpo = parseJsonSeguro(texto);
                        const nuevo = resp.headers.get('X-CSRF-Token') ||
                                      ((cuerpo && cuerpo.data && cuerpo.data.Token) ? cuerpo.data.Token : '');
                        if (!nuevo) { return { error: 'La sesión expiró. Recarga la página e inténtalo de nuevo.' }; }
                        adoptarTokenCsrf(nuevo);
                        return enviar(1);
                    });
                }
                const tipo = (resp.headers.get('Content-Type') || '').toLowerCase();
                if (!resp.ok || tipo.indexOf('application/json') !== -1) {
                    return resp.text().then(function (texto) {
                        const cuerpo = parseJsonSeguro(texto);
                        const msg = (cuerpo && typeof cuerpo.message === 'string' && cuerpo.message)
                                    ? cuerpo.message : 'No se pudo generar el archivo.';
                        return { error: msg };
                    });
                }
                return resp.blob().then(function (blob) {
                    return {
                        blob: blob,
                        nombre: nombreDesde(resp.headers.get('Content-Disposition')),
                        truncado: resp.headers.get('X-Export-Truncated') === '1'
                    };
                });
            });
        };

        enviar(0).then(function (res) {
            if (res.error) { avisar('error', res.error); return; }
            const urlBlob = URL.createObjectURL(res.blob);
            const enlace  = document.createElement('a');
            enlace.href     = urlBlob;
            enlace.download = res.nombre;
            document.body.appendChild(enlace);
            enlace.click();
            document.body.removeChild(enlace);
            setTimeout(function () { URL.revokeObjectURL(urlBlob); }, 1000);
            if (res.truncado) {
                avisar('warning', 'El resultado superó el máximo de filas y el archivo se truncó. Acota los filtros para exportar todo.');
            }
        }).catch(function (error) {
            warnFNCS('exportExcelServer: fallo de red', error);
            avisar('error', 'No se pudo generar el archivo.');
        }).then(liberar);
    }

    /**********************************************************/
    //Marca una única opción (desmarca explícitamente el resto; no depende del navegador)
    function _marcarOpcion(select, opcion) {
        for (var i = 0; i < select.options.length; i++) {
            select.options[i].selected = (select.options[i] === opcion);
        }
        select.selectedIndex = opcion ? opcion.index : -1;
    }

    /**********************************************************/
    //Busca una opción por su value (comparando como texto)
    function _buscarOpcion(select, valor) {
        for (var i = 0; i < select.options.length; i++) {
            if (String(select.options[i].value) === String(valor)) {
                return select.options[i];
            }
        }
        return null;
    }

    /**********************************************************/
    //Autoselecciona una opción de un <select> por su id y lo bloquea
    /**
     * @param {string} id             id del <select> (sin "#")
     * @param {string} valor          value de la opción a marcar (por defecto "1")
     * @param {number} indiceRespaldo índice a usar si no existe esa opción (0 = primera)
     * @returns {boolean}             true si encontró y bloqueó el select
     */
    function seleccionarOpcionYBloquear(id, valor, indiceRespaldo) {
        valor          = (valor === undefined) ? "1" : valor;
        indiceRespaldo = (indiceRespaldo === undefined) ? 0 : indiceRespaldo;

        // 1) Localizo el select por su id
        var select = document.getElementById(id);
        if (!select) {
            warnFNCS('seleccionarOpcionYBloquear: no existe el <select> con id "' + id + '"');
            return false;
        }

        // 2) Marco la opción pedida (o el índice de respaldo)
        var opcion = _buscarOpcion(select, valor) ||
                     select.options[indiceRespaldo] ||
                     select.options[0] || null;
        if (opcion) {
            _marcarOpcion(select, opcion);
        }

        // 3) Bloqueo el selector para impedir el cambio
        select.style.pointerEvents = 'none';
        select.setAttribute('aria-disabled', 'true');
        select.classList.add('select-bloqueado');

        // 4) Aviso del cambio a los listeners (Select2 escucha "change" en el <select>)
        select.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
    }

    /**********************************************************/
    //Reestablece (desbloquea) el select para permitir volver a cambiarlo
    /**
     * @param {string} id     id del <select> (sin "#")
     * @param {mixed}  valor  (opcional) value a dejar seleccionado:
     *                        - undefined (por defecto) => mantiene la selección actual
     *                        - null                    => limpia la selección (selectedIndex = -1)
     *                        - "1" | "2" | ...         => selecciona ese value si existe
     * @returns {boolean}     true si encontró y desbloqueó el select
     */
    function reestablecerSelect(id, valor) {
        var select = document.getElementById(id);
        if (!select) {
            warnFNCS('reestablecerSelect: no existe el <select> con id "' + id + '"');
            return false;
        }

        // 1) Desbloqueo
        select.style.pointerEvents = '';
        select.removeAttribute('aria-disabled');
        select.classList.remove('select-bloqueado');

        // 2) Ajusto la selección según el parámetro recibido
        if (valor === null) {
            _marcarOpcion(select, null);          // limpiar selección
        } else if (valor !== undefined) {
            var opcion = _buscarOpcion(select, valor);
            if (opcion) { _marcarOpcion(select, opcion); }
        }
        // Si valor === undefined, se deja la opción que estaba seleccionada

        // 3 Aviso del cambio (Select2 vuelve a quedar operativo)
        select.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
    }

    /**********************************************************/
    //Normaliza una URL evitando las barras duplicadas (respeta el "//" de
    //"http://"). Se usa desde el JS inline del widget widget_fileExplorer()
    //de vendors/application/functions/UIWidgetsCommon.php
    function normalizarURL(u){ return u.replace(/([^:])\/\/+/g,'$1/'); }
    /**********************************************************/
    //Escapa caracteres conflictivos para insertar texto en HTML/atributos
    //(antes solo escapaba & y <, lo que rompía atributos con comillas)
    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /**********************************************************/
    /* ============================================================
       PopupModal
       ============================================================ */
    //Estado privado de los PopupModal
    let popupsAbiertos = 0;   //cuantos overlays estan abiertos
    let overflowPrevio = '';  //valor de body.style.overflow antes de bloquear
    const pilaFoco     = [];  //elementos con foco antes de abrir cada popup

    //Bloquea el scroll del documento (se libera al cerrar el ultimo popup)
    function bloquearScroll() {
        if (popupsAbiertos === 0) {
            overflowPrevio = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
        }
        popupsAbiertos++;
    }

    //Libera el scroll del documento
    function liberarScroll() {
        if (popupsAbiertos > 0) { popupsAbiertos--; }
        if (popupsAbiertos === 0) { document.body.style.overflow = overflowPrevio; }
    }

    //Cierra un overlay concreto (unico punto de cierre) y restaura el foco
    function cerrarOverlay(overlay) {
        if (!overlay || !overlay.classList.contains('show')) { return; }
        overlay.classList.remove('show');
        liberarScroll();
        //Devuelvo el foco al elemento que lo tenia antes de abrir
        const previo = pilaFoco.pop();
        if (previo && previo !== document.body && typeof previo.focus === 'function') {
            try { previo.focus({ preventScroll: true }); } catch (error) { previo.focus(); }
        }
    }

    /* ABRIR PopupModal */
    function openPopupModal(idModal) {
        const popupModal = document.getElementById(idModal);
        if (!popupModal) {
            warnFNCS('openPopupModal: no existe el modal "' + idModal + '"');
            return;
        }
        //Guardo el foco actual para devolverlo al cerrar
        pilaFoco.push(document.activeElement);
        //Se muestra
        popupModal.classList.add('show');
        //Accesibilidad basica (antes no se marcaba nada)
        popupModal.setAttribute('role', 'dialog');
        popupModal.setAttribute('aria-modal', 'true');
        bloquearScroll();
        //Foco al contenido del popup
        const contenedor = popupModal.querySelector('.PopupModal') || popupModal;
        if (!contenedor.hasAttribute('tabindex')) { contenedor.setAttribute('tabindex', '-1'); }
        try { contenedor.focus({ preventScroll: true }); } catch (error) { contenedor.focus(); }
    }

    /* CERRAR PopupModal */
    function closePopupModal(idModal) {
        const popupModal = document.getElementById(idModal);
        if (!popupModal) {
            warnFNCS('closePopupModal: no existe el modal "' + idModal + '"');
            return;
        }
        cerrarOverlay(popupModal);
    }

    /**********************************************************/
    /* CERRAR AL HACER CLICK FUERA DEL MODAL */
    document.querySelectorAll('.PopupModal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) { cerrarOverlay(overlay); }
        });
    });

    /* CERRAR CON ESCAPE */
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') { return; }
        document.querySelectorAll('.PopupModal-overlay.show').forEach(function (overlay) {
            cerrarOverlay(overlay);
        });
    });

    /* BOTONES DE CIERRE (delegado: cubre tambien las vistas cargadas con .load()) */
    document.addEventListener('click', function (event) {
        //El target puede no ser un Element (documento, nodo de texto, etc.)
        const target = event.target;
        if (!target || typeof target.closest !== 'function') { return; }
        //Busco el boton de cierre
        const button = target.closest('[data-modal-close]');
        if (!button) { return; }
        //Si esta dentro de un modal de Bootstrap se delega en Bootstrap
        const modal = button.closest('.modal');
        if (modal) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const bootstrapModal = bootstrap.Modal.getInstance(modal);
                if (bootstrapModal) { bootstrapModal.hide(); }
            } else {
                warnFNCS('functions: Bootstrap no esta disponible para cerrar el modal');
            }
            return;
        }
        //Si esta dentro de un PopupModal se cierra el overlay
        const popupModal = button.closest('.PopupModal-overlay');
        if (popupModal) { cerrarOverlay(popupModal); }
    });

    /**********************************************************/
    //Copia el texto indicado al portapapeles (requiere contexto seguro: HTTPS o localhost)
    function copiarTexto(texto) {
        navigator.clipboard.writeText(texto)
            .then(() => {
                console.log('Texto copiado correctamente');
                notiBubble('Texto copiado correctamente.', 'success', false);
            })
            .catch((error) => {
                console.error('No fue posible copiar el texto:', error);
                notiBubble('No fue posible copiar el texto.', 'error', false);
            });
    }

    /**********************************************************/
    //API publica: se expone en window para poder usarla desde las vistas PHP
    //(onclick="...", addEventListener, etc.). Los helpers nuevos quedan privados.
    window.addElement                 = addElement;
    window.SendDataForms              = SendDataForms;
    window.SendDataFormsFiles         = SendDataFormsFiles;
    window.SendDataOptions            = SendDataOptions;
    window.SendDataErrors             = SendDataErrors;
    window.UpdateContentId            = UpdateContentId;
    window.showConfirmRedirect        = showConfirmRedirect;
    window.appendFiles                = appendFiles;
    window.return_value               = return_value;
    window.exportExcelServer          = exportExcelServer;
    window._marcarOpcion              = _marcarOpcion;
    window._buscarOpcion              = _buscarOpcion;
    window.seleccionarOpcionYBloquear = seleccionarOpcionYBloquear;
    window.reestablecerSelect         = reestablecerSelect;
    window.normalizarURL              = normalizarURL;
    window.escapeHtml                 = escapeHtml;
    window.openPopupModal             = openPopupModal;
    window.closePopupModal            = closePopupModal;
    //Nuevo helper publico: permite que main.js reutilice la configuracion de
    //tablas en lugar de mantener su propia copia (llamado dentro de DOMContentLoaded)
    window.initDataTables             = initDataTables;
    window.copiarTexto                = copiarTexto;

    /**********************************************************/
    //CSRF: inyecta el token en todas las peticiones y formularios.
    //- Encabezado X-CSRF-Token global para jQuery ($.ajax / SendDataForms).
    //- Campo oculto _token en todos los formularios (respaldo para envios nativos
    //  y para serialize()/FormData que no pasan por el encabezado).
    (function initCsrf() {
        //Nombre del campo oculto (debe coincidir con ConfigAPP::APP['csrfTokenName'])
        const FIELD = '_token';
        //Encabezado por defecto (se refresca por peticion con el prefilter de abajo)
        if (typeof $ !== 'undefined' && $.ajaxSetup) {
            $.ajaxSetup({ headers: { 'X-CSRF-Token': currentCsrfToken() } });
        }
        //Prefilter global: inyecta el token ACTUAL en TODAS las peticiones jQuery
        // (cubre SendDataForms, $.ajax directo de las vistas, etc.) y, si la
        // respuesta trae un token nuevo, lo adopta (p. ej. tras csrfTest, que rota).
        if (typeof $ !== 'undefined' && $.ajaxPrefilter) {
            $.ajaxPrefilter(function (opts) {
                const verb = String(opts.type || opts.method || 'GET').toUpperCase();
                if (verb === 'GET' || verb === 'HEAD' || verb === 'OPTIONS') { return; }
                const tok = currentCsrfToken();
                if (tok) {
                    opts.headers = opts.headers || {};
                    opts.headers['X-CSRF-Token'] = tok;
                    if (opts.data && typeof opts.data === 'object' && !(window.FormData && opts.data instanceof window.FormData)) {
                        opts.data._token = tok;
                    }
                }
                //Si la respuesta trae un token nuevo, se adopta (exito o error)
                const prev = opts.success;
                opts.success = function (data, textStatus, jqXHR) {
                    const newTok = (jqXHR && jqXHR.getResponseHeader && jqXHR.getResponseHeader('X-CSRF-Token'))
                                || (data && data.data && data.data.Token);
                    if (newTok && typeof window !== 'undefined') { window.CSRF_TOKEN = newTok; }
                    if (typeof prev === 'function') { prev.apply(this, arguments); }
                };
                //Auto-sanacion en error: cuando el backend responde 419 con el
                //token vigente (reconstruccion de sesion en el servidor), se
                //adopta aqui para que el SIGUIENTE envio del usuario ya no falle
                //(cubre los $.ajax directos de las vistas, que no usan sendAjaxForm)
                const prevErr = opts.error;
                opts.error = function (xhr, textStatus, errorThrown) {
                    if (xhr && xhr.status === 419) {
                        const newTok = (xhr.getResponseHeader && xhr.getResponseHeader('X-CSRF-Token'))
                                    || (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.Token);
                        if (newTok && typeof window !== 'undefined') {
                            window.CSRF_TOKEN = newTok;
                            if (window.injectCsrfFields) { window.injectCsrfFields(document); }
                        }
                    }
                    if (typeof prevErr === 'function') { prevErr.apply(this, arguments); }
                };
            });
        }
        //Agrega/actualiza el campo oculto del formulario con el token ACTUAL
        function ensureField(form) {
            if (!form || form.nodeName !== 'FORM') { return; }
            let input = form.querySelector('input[data-csrf="1"]');
            if (!input) {
                input  = document.createElement('input');
                input.type   = 'hidden';
                input.name   = FIELD;
                input.setAttribute('data-csrf', '1');
                form.appendChild(input);
            }
            //Siempre se refresca: evita un token viejo si la sesion lo roto
            input.value = currentCsrfToken();
        }
        //Agrega el campo a los formularios indicados (por defecto, todos los del documento)
        window.injectCsrfFields = function (root) {
            const scope = root || document;
            if (!scope.querySelectorAll) { return; }
            scope.querySelectorAll('form').forEach(ensureField);
        };
        //Inyeccion inicial (soporta scripts cargados antes o despues del DOM)
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => window.injectCsrfFields(document));
        } else {
            window.injectCsrfFields(document);
        }
        //Inyeccion justo antes del submit (fase de captura: corre antes de los
        //handlers de las vistas, de modo que serialize() ya incluye el token).
        //Cubre tambien formularios creados dinamicamente (modales, fragmentos).
        document.addEventListener('submit', (e) => ensureField(e.target), true);
    })();

    /**********************************************************/
    //IDEMPOTENCIA (ADR-0034): clave de operacion por escritura.
    //Cada operacion (verbo + url + cuerpo) recibe una clave UUID que viaja en la
    //cabecera X-Idempotency-Key. El doble clic, el reintento por red y el
    //reintento tras 419 REUTILIZAN la misma clave (el servidor ejecuta una sola
    //vez y reproduce la respuesta); al terminar con exito la clave se descarta,
    //de modo que repetir despues la misma accion a proposito crea una operacion nueva.
    //El servidor ignora las rutas de lectura (listados, filtros, vistas).
    //Para excluir una llamada: $.ajax({ idempotent: false, ... }).
    (function initIdempotency() {
        if (typeof $ === 'undefined' || !$.ajaxPrefilter) { return; }
        const HEADER = 'X-Idempotency-Key';
        const FIELDS = ['_token', '_idem'];
        const TTL    = 10 * 60 * 1000;
        const pending = {};   //huella -> { key, t }
        //UUID v4 (crypto cuando existe; respaldo con getRandomValues/Math.random)
        function newKey() {
            if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                return window.crypto.randomUUID();
            }
            const b = new Uint8Array(16);
            if (window.crypto && window.crypto.getRandomValues) { window.crypto.getRandomValues(b); }
            else { for (let i = 0; i < 16; i++) { b[i] = Math.floor(Math.random() * 256); } }
            b[6] = (b[6] & 0x0f) | 0x40; b[8] = (b[8] & 0x3f) | 0x80;
            const h = Array.prototype.map.call(b, x => ('0' + x.toString(16)).slice(-2)).join('');
            return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
        }
        //Cuerpo normalizado (sin los campos de seguridad) para la huella
        function bodyOf(data) {
            if (data == null) { return ''; }
            if (typeof data === 'string') {
                return data.split('&').filter(p => FIELDS.indexOf(decodeURIComponent((p.split('=')[0] || '').replace(/\+/g, ' '))) === -1).join('&');
            }
            if (window.FormData && data instanceof window.FormData) {
                const out = [];
                data.forEach(function (v, k) {
                    if (FIELDS.indexOf(k) !== -1) { return; }
                    out.push(k + '=' + ((window.File && v instanceof window.File) ? v.name + ':' + v.size : v));
                });
                return out.join('&');
            }
            if (typeof data === 'object') {
                const copy = Object.assign({}, data);
                FIELDS.forEach(f => { delete copy[f]; });
                try { return JSON.stringify(copy); } catch (e) { return ''; }
            }
            return String(data);
        }
        //Huella corta (djb2) de verbo + url + cuerpo
        function fingerprint(verb, url, body) {
            const txt = verb + ' ' + url + ' ' + body;
            let h = 5381;
            for (let i = 0; i < txt.length; i++) { h = ((h << 5) + h + txt.charCodeAt(i)) | 0; }
            return verb + ' ' + url + ' ' + (h >>> 0).toString(16) + ':' + txt.length;
        }
        $.ajaxPrefilter(function (opts, orig, jqXHR) {
            const verb = String(opts.type || opts.method || 'GET').toUpperCase();
            if (verb === 'GET' || verb === 'HEAD' || verb === 'OPTIONS') { return; }
            if (opts.idempotent === false) { return; }
            if (opts.headers && opts.headers[HEADER]) { return; }
            //Se limpian claves antiguas
            const now = Date.now();
            Object.keys(pending).forEach(k => { if (now - pending[k].t > TTL) { delete pending[k]; } });
            //Clave estable por intencion
            const fp = fingerprint(verb, String(opts.url || ''), bodyOf(orig && orig.data !== undefined ? orig.data : opts.data));
            if (!pending[fp]) { pending[fp] = { key: newKey(), t: now }; }
            opts.headers = opts.headers || {};
            opts.headers[HEADER] = pending[fp].key;
            //Exito: la operacion termino, la clave se descarta
            jqXHR.done(function () { delete pending[fp]; });
        });
    })();
})();
