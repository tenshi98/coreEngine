<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

?>
<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12" data-aos="fade-up" data-aos-delay="600" data-aos-offset="200" data-aos-duration="500">

    <div class="card">
        <div class="card-body pt-3">

            <ul class="nav nav-tabs nav-tabs-bordered d-grid d-md-flex justify-content-md-between">
                <li class="nav-item flex-fill"><button class="nav-link w-100 active" data-bs-toggle="tab" data-bs-target="#resumen"><i class="bi bi-card-list"></i> Resumen</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_1"><i class="bi bi-pencil-square"></i> Editar Datos Basicos</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_2"><i class="bi bi-bookmark-check"></i> Editar Contacto</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_3"><i class="bi bi-person-square"></i> Editar Representante</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_4"><i class="bi bi-puzzle"></i> Editar APIS</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_5"><i class="bi bi-pencil-square"></i> Editar Configuracion</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_6"><i class="bi bi-image"></i> Cambiar Imagen</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_7"><i class="bi bi-shield-lock"></i> Seguridad y sesión</button></li>
            </ul>
            <div class="tab-content pt-2">

                <div class="tab-pane fade show active" id="resumen">
                    <?php require_once('sistemaOpciones-Resumen-Update.php'); ?>
                </div>

                <div class="tab-pane fade" id="resumen-edit_1">

                    <form id="FormEditData_1" name="FormEditData_1" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                                <?php
                                //se dibujan los inputs
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Datos Basicos', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder'  => 'Nombre',     'Name'  => 'Sistema_Nombre',    'Value'  => ($data['rowData']['Sistema_Nombre'] ?? ''),    'Required'  => 2]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 2,  'Placeholder'  => 'Email',      'Name'  => 'Sistema_Email',     'Value'  => ($data['rowData']['Sistema_Email'] ?? ''),     'Required'  => 1, 'Icon'     => 'bx bx-mail-send']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 11, 'Placeholder'  => 'Rut',        'Name'  => 'Sistema_Rut',       'Value'  => ($data['rowData']['Sistema_Rut'] ?? ''),       'Required'  => 1, 'Icon'     => 'bi bi-person-circle']);
                                $data['Fnc_FormInputs']->formSelectDepend([           'Placeholder1' => 'Ciudad',     'Name1' => 'Sistema_idCiudad',  'Value1' => ($data['rowData']['Sistema_idCiudad'] ?? ''),  'Required1' => 1, 'arrData1' => $data['arrCiudad'],
                                                                                      'Placeholder2' => 'Comuna',     'Name2' => 'Sistema_idComuna',  'Value2' => ($data['rowData']['Sistema_idComuna'] ?? ''),  'Required2' => 1, 'arrData2' => $data['arrComuna']]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder'  => 'Dirección',  'Name'  => 'Sistema_Direccion', 'Value'  => ($data['rowData']['Sistema_Direccion'] ?? ''), 'Required'  => 1, 'Icon'     => 'bi bi-geo-alt-fill']);
                                $data['Fnc_FormInputs']->formSelectFilter([           'Placeholder'  => 'Tema',       'Name'  => 'Sistema_idTema',    'Value'  => ($data['rowData']['Sistema_idTema'] ?? ''),    'Required'  => 2, 'arrData'  => $data['arrTemas'], 'BASE' => $BASE]);

                                //Se condiciona el uso de Whatsapp
                                if($data['UserData']["sistemaUsoWhatsapp"] === 2){
                                    $data['Fnc_FormInputs']->formPostData(4, 4, 'bi bi-exclamation-circle', 0, 'El numero debe ingresarse iniciando con 56, sin el simbolo + y sin espacios ni separaciones');
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder'  => 'Fono Noti Whatsapp',  'Name' => 'Sistema_NotiWhatsapp',  'Value' => ($data['rowData']['Sistema_NotiWhatsapp'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-telephone-fill']);
                                }

                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Social', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'X (Twitter)', 'Name' => 'Social_X',         'Value' => ($data['rowData']['Social_X'] ?? ''),         'Required' => 1, 'Icon' => 'bi bi-x']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Facebook',    'Name' => 'Social_Facebook',  'Value' => ($data['rowData']['Social_Facebook'] ?? ''),  'Required' => 1, 'Icon' => 'bi bi-facebook']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Instagram',   'Name' => 'Social_Instagram', 'Value' => ($data['rowData']['Social_Instagram'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-instagram']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Linkedin',    'Name' => 'Social_Linkedin',  'Value' => ($data['rowData']['Social_Linkedin'] ?? ''),  'Required' => 1, 'Icon' => 'bi bi-linkedin']);

                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idSistema','Value' => $data['rowData']['idSistema'],'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

                <div class="tab-pane fade" id="resumen-edit_2">

                    <form id="FormEditData_2" name="FormEditData_2" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                                <?php
                                //se dibujan los inputs
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Datos de Contacto', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Nombre', 'Name' => 'Contacto_Nombre',   'Value' => ($data['rowData']['Contacto_Nombre'] ?? ''), 'Required' => 1]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Fono 1', 'Name' => 'Contacto_Fono1',    'Value' => ($data['rowData']['Contacto_Fono1'] ?? ''),  'Required' => 1, 'Icon' => 'bi bi-telephone-fill']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Fono 2', 'Name' => 'Contacto_Fono2',    'Value' => ($data['rowData']['Contacto_Fono2'] ?? ''),  'Required' => 1, 'Icon' => 'bi bi-telephone-fill']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Fax',    'Name' => 'Contacto_Fax',      'Value' => ($data['rowData']['Contacto_Fax'] ?? ''),    'Required' => 1, 'Icon' => 'bi bi-telephone-fill']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 2,  'Placeholder' => 'Email',  'Name' => 'Contacto_Email',    'Value' => ($data['rowData']['Contacto_Email'] ?? ''),  'Required' => 1, 'Icon' => 'bx bx-mail-send']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Web',    'Name' => 'Contacto_Web',      'Value' => ($data['rowData']['Contacto_Web'] ?? ''),    'Required' => 1, 'Icon' => 'ri-edge-fill']);

                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idSistema',      'Value' => $data['rowData']['idSistema'],      'Required' => 2]);
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'Sistema_Nombre', 'Value' => $data['rowData']['Sistema_Nombre'], 'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

                <div class="tab-pane fade" id="resumen-edit_3">

                    <form id="FormEditData_3" name="FormEditData_3" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                                <?php
                                //se dibujan los inputs
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Datos del Representante', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Nombre', 'Name' => 'RepresentanteNombre',  'Value' => ($data['rowData']['RepresentanteNombre'] ?? ''), 'Required' => 1]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 11, 'Placeholder' => 'Rut',    'Name' => 'RepresentanteRut',     'Value' => ($data['rowData']['RepresentanteRut'] ?? ''),    'Required' => 1, 'Icon' => 'bi bi-person-circle']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Fono 1', 'Name' => 'RepresentanteFono',    'Value' => ($data['rowData']['RepresentanteFono'] ?? ''),   'Required' => 1, 'Icon' => 'bi bi-telephone-fill']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 2,  'Placeholder' => 'Email',  'Name' => 'RepresentanteEmail',   'Value' => ($data['rowData']['RepresentanteEmail'] ?? ''),  'Required' => 1, 'Icon' => 'bx bx-mail-send']);

                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idSistema',      'Value' => $data['rowData']['idSistema'],      'Required' => 2]);
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'Sistema_Nombre', 'Value' => $data['rowData']['Sistema_Nombre'], 'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

                <div class="tab-pane fade" id="resumen-edit_4">

                    <form id="FormEditData_4" name="FormEditData_4" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                                <?php
                                //se dibujan los inputs
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'APIS', 'Clase' => 'box-title text-color-red-dark']);
                                //Se condiciona el motor de mapas
                                switch ($data['UserData']["Config_motorMap"]) {
                                    case 1:$data['Fnc_FormInputs']->formInput(['FormType' => 1, 'Placeholder' => 'API GoogleMaps', 'Name' => 'Config_API_GoogleMaps', 'Value' => ($data['rowData']['Config_API_GoogleMaps'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-puzzle']); break;
                                }
                                //Se condiciona el uso de Whatsapp
                                if($data['UserData']["sistemaUsoWhatsapp"] === 2){
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'API Whatsapp Token',       'Name' => 'Config_WhatsappToken',       'Value' => ($data['rowData']['Config_WhatsappToken'] ?? ''),      'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'API Whatsapp Instance Id', 'Name' => 'Config_WhatsappInstanceId',  'Value' => ($data['rowData']['Config_WhatsappInstanceId'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                }
                                //Se condiciona el uso de IA
                                if($data['UserData']["Config_IA_Uso"] === 2){
                                    //se dibujan los inputs
                                    $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Uso de IA', 'Clase' => 'box-title text-color-red-dark']);
                                    $data['Fnc_FormInputs']->formSelectFilter([           'Placeholder' => 'Provider',     'Name' => 'Config_IA_Provider',   'Value' => ($data['rowData']['Config_IA_Provider'] ?? ''), 'Required' => 1, 'arrData'  => $data['arrIAProvider'], 'BASE' => $BASE]);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'API Key',      'Name' => 'Config_IA_ApiKey',     'Value' => ($data['rowData']['Config_IA_ApiKey'] ?? ''),   'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'API Model',    'Name' => 'Config_IA_Model',      'Value' => ($data['rowData']['Config_IA_Model'] ?? ''),    'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'API Base URL', 'Name' => 'Config_IA_Base_URL',   'Value' => ($data['rowData']['Config_IA_Base_URL'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Nombre IA',    'Name' => 'Config_IA_Name',       'Value' => ($data['rowData']['Config_IA_Name'] ?? ''),     'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Tono IA',      'Name' => 'Config_IA_Tone',       'Value' => ($data['rowData']['Config_IA_Tone'] ?? ''),     'Required' => 1, 'Icon' => 'bi bi-puzzle']);
                                    $Title = 'Uso Memoria Cache IA';
                                    $Info  = 'Uso de memoria de cache en la Inteligencia Artificial (solo Gemini)';
                                    $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_IA_UsoCache',  'Value' => ($data['rowData']['Config_IA_UsoCache'] ?? ''),  'Required' => 1,'Color' => 3]);
                                }
                                $arrAsistenteProviders = []; foreach (SystemConfigService::ASISTENTE_PROVIDERS as $k => $n) { $arrAsistenteProviders[] = ['ID' => $k, 'Nombre' => $n]; }
                                // Modo del copiloto (1 remoto, 2 local, 3 auto) y modelo local (catalogo tarea generacion; si el controlador no publica el catalogo se ofrecen los LLM sembrados)
                                $arrAsistenteModos = [['ID' => 1, 'Nombre' => 'Remoto (proveedor externo)'], ['ID' => 2, 'Nombre' => 'Local (en el navegador)'], ['ID' => 3, 'Nombre' => 'Automatico (local si esta instalado, si no remoto)']];
                                $arrAsistenteModelos = [];
                                foreach (($data['arrAsistenteModelosLocales'] ?? [['Clave' => 'llm-qwen2.5-0.5b', 'Nombre' => 'Qwen2.5-0.5B-Instruct'], ['Clave' => 'llm-smollm2-360m', 'Nombre' => 'SmolLM2-360M-Instruct']]) as $m) {
                                    $arrAsistenteModelos[] = ['ID' => $m['Clave'], 'Nombre' => $m['Nombre'].' ('.$m['Clave'].')'.((isset($m['EstadoDescarga']) && (int) $m['EstadoDescarga'] !== 3) ? ' - no instalado' : '')];
                                }
                                //Se condiciona el uso del copiloto del Asistente IA
                                if(($data['rowData']['AsistenteIA_Uso'] ?? 1) == 2){
                                    $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Asistente IA (copiloto)', 'Clase' => 'box-title text-color-red-dark']);
                                    $data['Fnc_FormInputs']->formSelect([ 'Placeholder' => 'Modo del copiloto', 'DataInfo' => 'Remoto: las consultas van al servicio de IA configurado abajo. Local: el modelo corre en el navegador del usuario (hay que instalarlo antes en el catalogo de modelos). Automatico: usa el local si esta instalado y si no, el remoto. Se envia siempre junto con el modelo local.', 'Name' => 'AsistenteIA_Modo', 'Value' => ($data['rowData']['AsistenteIA_Modo'] ?? 1), 'Required' => 1, 'arrData' => $arrAsistenteModos]);
                                    $data['Fnc_FormInputs']->formSelect([ 'Placeholder' => 'Modelo local', 'DataInfo' => 'Modelo de lenguaje que se ejecuta en el navegador en modo local o automatico. Con modo Local debe estar ya instalado; con Automatico puede guardarse sin instalar y entonces se usa el remoto.', 'Name' => 'AsistenteIA_ModeloLocal', 'Value' => ($data['rowData']['AsistenteIA_ModeloLocal'] ?? 'llm-qwen2.5-0.5b'), 'Required' => 1, 'arrData' => $arrAsistenteModelos]);
                                    $data['Fnc_FormInputs']->formSelect([ 'Placeholder' => 'Provider',        'DataInfo' => 'Formato de la peticion y la respuesta que usa tu servicio de IA. Chat Completions (generico): estandar tipo OpenAI (OpenAI, Azure, Groq, Ollama, LM Studio...); autenticacion Bearer y respuesta en choices[0].message.content. Anthropic (Claude): API de Anthropic (cabecera x-api-key); la respuesta se lee sola. JSON generico: para un servicio propio que recibe model/system/prompt y devuelve cualquier JSON; obliga a indicar la Ruta de respuesta.', 'Name' => 'AsistenteIA_Provider',     'Value' => ($data['rowData']['AsistenteIA_Provider'] ?? ''), 'Required' => 1, 'arrData' => $arrAsistenteProviders]);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Endpoint (URL completa)', 'DataInfo' => 'Direccion http(s) a la que el sistema envia cada consulta del copiloto. Ej: https://api.openai.com/v1/chat/completions o https://api.anthropic.com/v1/messages', 'Name' => 'AsistenteIA_Endpoint',  'Value' => ($data['rowData']['AsistenteIA_Endpoint'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-link-45deg']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Modelo',                'DataInfo' => 'Nombre exacto del modelo de IA a usar, segun el proveedor. Ej: gpt-4o-mini, claude-sonnet-4-5, llama3', 'Name' => 'AsistenteIA_Model',     'Value' => ($data['rowData']['AsistenteIA_Model'] ?? ''),    'Required' => 1, 'Icon' => 'bi bi-cpu']);
                                    $Info = (($data['rowData']['AsistenteIA_ApiKeyMask'] ?? '') !== '') ? 'Clave guardada ('.htmlspecialchars($data['rowData']['AsistenteIA_ApiKeyMask'], ENT_QUOTES, 'UTF-8').'). Dejar vacio para conservarla' : 'Sin clave guardada';
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 3,  'Placeholder' => 'API Key',               'Name' => 'AsistenteIA_ApiKey',    'Value' => '', 'DataInfo' => $Info, 'Required' => 1, 'Icon' => 'bi bi-key']);
                                    $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12, 'Placeholder' => 'Borrar API Key guardada', 'DataInfo' => 'Elimina la clave guardada al guardar', 'Name' => 'AsistenteIA_ApiKeyBorrar', 'Value' => 1, 'Required' => 1,'Color' => 3]);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder' => 'Ruta de respuesta (solo JSON generico)', 'DataInfo' => 'Solo se usa con el provider JSON generico; los demas la ignoran. Indica en que parte del JSON que devuelve el servicio esta el texto de la respuesta, separando los niveles con punto. Ej: si devuelve {"data":{"reply":"Hola"}} la ruta es data.reply. Si queda vacia o no coincide, el copiloto no mostrara respuesta.', 'Name' => 'AsistenteIA_ResponsePath', 'Value' => ($data['rowData']['AsistenteIA_ResponsePath'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-signpost']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Timeout (segundos, 1-120)',  'DataInfo' => 'Tiempo maximo de espera de la respuesta del servicio de IA. Pasado ese tiempo la consulta se cancela con error.', 'Name' => 'AsistenteIA_Timeout',   'Value' => ($data['rowData']['AsistenteIA_Timeout'] ?? 20),   'Required' => 1, 'Icon' => 'bi bi-stopwatch']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Max tokens (1-8192)',       'DataInfo' => 'Largo maximo de cada respuesta de la IA (1 token es aprox. 3/4 de palabra). Mas tokens = respuestas mas largas y mas costo.', 'Name' => 'AsistenteIA_MaxTokens', 'Value' => ($data['rowData']['AsistenteIA_MaxTokens'] ?? 700), 'Required' => 1, 'Icon' => 'bi bi-hash']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 5,  'Placeholder' => 'Temperatura (0-2)',        'DataInfo' => 'Creatividad de la IA. Cerca de 0: respuestas precisas y repetibles; valores altos: mas variadas y menos predecibles. Recomendado 0.3.', 'Name' => 'AsistenteIA_Temperature','Value' => ($data['rowData']['AsistenteIA_Temperature'] ?? '0.3'), 'Required' => 1, 'Icon' => 'bi bi-thermometer-half']);
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder' => 'Peticiones por minuto y usuario (1-600)', 'DataInfo' => 'Limite de consultas al copiloto que cada usuario puede hacer por minuto; evita abusos y gasto excesivo.', 'Name' => 'AsistenteIA_RateMax', 'Value' => ($data['rowData']['AsistenteIA_RateMax'] ?? 30), 'Required' => 1, 'Icon' => 'bi bi-speedometer2']);
                                }

                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idSistema',      'Value' => $data['rowData']['idSistema'],      'Required' => 2]);
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'Sistema_Nombre', 'Value' => $data['rowData']['Sistema_Nombre'], 'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

                <div class="tab-pane fade" id="resumen-edit_5">

                    <form id="FormEditData_5" name="FormEditData_5" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">

                        <div class="row">

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Pantalla Principal</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Mostrar Widget Meteorologico';
                                        $Info  = 'Permite la opcion de mostrar el widget en la pantalla principal';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_Principal_Meteo',  'Value' => ($data['rowData']['Config_Principal_Meteo'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'Mostrar Widget Radio';
                                        $Info  = 'Permite la opcion de mostrar el widget en la pantalla principal';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_Principal_Radio',  'Value' => ($data['rowData']['Config_Principal_Radio'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'Mostrar Widget Feed';
                                        $Info  = 'Permite la opcion de mostrar el widget en la pantalla principal';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_Principal_Feed',  'Value' => ($data['rowData']['Config_Principal_Feed'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'URL Feed';
                                        $Info  = 'La URL con el feed de noticias, si no existe se ocupa la opcion por defecto';
                                        $data['Fnc_FormInputs']->formInput(['FormType' => 1, 'FormAling' => 2, 'FormCol' => 12, 'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_Principal_FeedURL',  'Value' => ($data['rowData']['Config_Principal_FeedURL'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-globe']);
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Sistema</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Modal - Subtítulos';
                                        $Info  = 'Permite mostrar los subtítulos en las ventanas Modales';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'sistemaModalSubtitle',  'Value' => ($data['rowData']['sistemaModalSubtitle'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'Modal - Botón Cerrar';
                                        $Info  = 'Permite mostrar el botón de cierre en la ventana modal';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'sistemaModalCloseBTN',  'Value' => ($data['rowData']['sistemaModalCloseBTN'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'Uso Whatsapp';
                                        $Info  = 'Permite configurar el uso de Whatsapp en la plataforma';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'sistemaUsoWhatsapp',  'Value' => ($data['rowData']['sistemaUsoWhatsapp'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'Configuracion Motor Email';
                                        $Info  = 'Permite configurar el tipo de motor email a utilizar';
                                        $data['Fnc_FormInputs']->formSelect([ 'FormAling' => 2,'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_motorEmail', 'Id' => 'Config_motorEmail', 'Value' => ($data['rowData']['Config_motorEmail'] ?? ''), 'Required' => 2,'arrData' => $data['arrConfigEmail']]);
                                        /********************************/
                                        $Title = 'Configuracion Motor Mapas';
                                        $Info  = 'Permite configurar el tipo de motor de mapas a utilizar';
                                        $data['Fnc_FormInputs']->formSelect([ 'FormAling' => 2,'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_motorMap', 'Id' => 'Config_motorMap', 'Value' => ($data['rowData']['Config_motorMap'] ?? ''), 'Required' => 2,'arrData' => $data['arrConfigMap']]);
                                        /********************************/
                                        $Title = 'Configuracion Uso IA';
                                        $Info  = 'Permite la configuracion de la IA en las transacciones que hace uso de esta';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_IA_Uso',  'Value' => ($data['rowData']['Config_IA_Uso'] ?? ''),  'Required' => 1,'Color' => 3]);
                                /********************************/
                                $Title = 'Asistente IA (copiloto)';
                                $Info  = 'Permite configurar el copiloto del Asistente IA (proveedor, clave y limites propios, independientes de la configuracion de IA general)';
                                $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'AsistenteIA_Uso',  'Value' => ($data['rowData']['AsistenteIA_Uso'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12">
                                <div class="card">
                                    <div class="card-header">Correos del Sistema por Caso de Uso</div>
                                    <div class="card-body">
                                        <div class="row">
                                            <?php
                                            // Motores: 0 = el motor global (Config_motorEmail); 1..3 los de MailTransportFactory
                                            $arrMotorCaso = [['ID' => 0, 'Nombre' => 'Usar el motor global']];
                                            foreach (MailTransportFactory::MOTORES as $idMotor => $nombreMotor) {
                                                $arrMotorCaso[] = ['ID' => $idMotor, 'Nombre' => $nombreMotor];
                                            }
                                            // Una columna por caso de uso configurable (catalogo de plantillas)
                                            foreach (InternalFunctionsPlantillasCorreo::casosConfigurables() as $claveCaso => $tituloCaso) {
                                                ?>
                                                <div class="col-xs-12 col-sm-12 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                                    <p><strong><?php echo htmlspecialchars($tituloCaso, ENT_QUOTES, 'UTF-8'); ?></strong></p>
                                                    <?php
                                                    /********************************/
                                                    $Title = 'Enviar correo';
                                                    $Info  = 'Si se desactiva, este caso de uso no envía correo';
                                                    $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Correo_'.$claveCaso.'_Activo', 'Value' => ($data['rowData']['Correo_'.$claveCaso.'_Activo'] ?? 2), 'Required' => 1,'Color' => 3]);
                                                    /********************************/
                                                    $Title = 'Motor de envío';
                                                    $Info  = 'Motor con el que se envía este caso; "Usar el motor global" toma el de Configuracion Motor Email';
                                                    $data['Fnc_FormInputs']->formSelect([ 'FormAling' => 2,'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Correo_'.$claveCaso.'_Motor', 'Id' => 'Correo_'.$claveCaso.'_Motor', 'Value' => ($data['rowData']['Correo_'.$claveCaso.'_Motor'] ?? 0), 'Required' => 1,'arrData' => $arrMotorCaso]);
                                                    /********************************/
                                                    $Title = 'Con copia (CC)';
                                                    $Info  = 'Correos en copia separados por coma (opcional)';
                                                    $data['Fnc_FormInputs']->formInput(['FormType' => 1,'FormAling' => 2,'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Correo_'.$claveCaso.'_CC', 'Id' => 'Correo_'.$claveCaso.'_CC', 'Value' => ($data['rowData']['Correo_'.$claveCaso.'_CC'] ?? ''), 'Required' => 1]);
                                                    ?>
                                                </div>
                                                <?php
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php if(isset($data['MainViewData']['Count_GestionProyectos'])&&$data['MainViewData']['Count_GestionProyectos']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Gestión de Proyectos</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Kanban Tareas';
                                            $Info  = 'Uso listados de tareas en las Tareas Pendientes';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'KanbanTareasUsoTareas',  'Value' => ($data['rowData']['KanbanTareasUsoTareas'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Kanban Tareas';
                                            $Info  = 'Admin Tableros Independiente de las Tareas';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'KanbanTareasAdminTabIndepend',  'Value' => ($data['rowData']['KanbanTareasAdminTabIndepend'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if(isset($data['MainViewData']['Count_GestionEntidades'])&&$data['MainViewData']['Count_GestionEntidades']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Gestion Entidades</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Uso Cargas';
                                            $Info  = 'Permite guardar cargas en las entidades';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoVerCargas',  'Value' => ($data['rowData']['entidadesListadoVerCargas'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Uso Contactos';
                                            $Info  = 'Permite guardar contactos en las entidades';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoVerContactos',  'Value' => ($data['rowData']['entidadesListadoVerContactos'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Uso Documentos';
                                            $Info  = 'Permite guardar documentos en las entidades';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoVerDocumentos',  'Value' => ($data['rowData']['entidadesListadoVerDocumentos'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Uso Password';
                                            $Info  = 'Permite la modificacion de la contraseña e el caso de ser usada';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoUsoPassword',  'Value' => ($data['rowData']['entidadesListadoUsoPassword'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if(isset($data['MainViewData']['Count_Productos'])&&$data['MainViewData']['Count_Productos']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Productos - Listado</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Uso Documentos';
                                            $Info  = 'Permite guardar documentos en los productos';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'productosListadoVerDocumentos',  'Value' => ($data['rowData']['productosListadoVerDocumentos'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if(isset($data['MainViewData']['Count_Servicios'])&&$data['MainViewData']['Count_Servicios']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Servicios - Listado</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Uso Documentos';
                                            $Info  = 'Permite guardar documentos en los servicios';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'serviciosListadoVerDocumentos',  'Value' => ($data['rowData']['serviciosListadoVerDocumentos'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if(isset($data['MainViewData']['Count_DocumentosMercantiles'])&&$data['MainViewData']['Count_DocumentosMercantiles']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Gestion Documentos</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Uso Bodega';
                                            $Info  = 'Permite la interaccion con la bodega, crea documentos de movimientos';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'gestionDocumentosUsoBodega',  'Value' => ($data['rowData']['gestionDocumentosUsoBodega'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if(isset($data['MainViewData']['Count_Externalizacion'])&&$data['MainViewData']['Count_Externalizacion']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Externalizacion Servicios</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Clientes - Uso Planes';
                                            $Info  = 'Permite la asignacion de planes a los clientes';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoUsoPlanes',  'Value' => ($data['rowData']['entidadesListadoUsoPlanes'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Clientes - Uso Usuarios';
                                            $Info  = 'Permite la creacion de usuarios para los clientes';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoUsoUsuarios',  'Value' => ($data['rowData']['entidadesListadoUsoUsuarios'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Clientes - Uso Maquinas';
                                            $Info  = 'Permite la asignacion de maquinas a los clientes';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'entidadesListadoUsoMaquinas',  'Value' => ($data['rowData']['entidadesListadoUsoMaquinas'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <?php if(isset($data['MainViewData']['Count_Maquinas'])&&$data['MainViewData']['Count_Maquinas']!=0){ ?>
                                <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                    <div class="card">
                                        <div class="card-header">Maquinas - Listado</div>
                                        <div class="card-body">
                                            <?php
                                            /********************************/
                                            $Title = 'Uso Documentos';
                                            $Info  = 'Permite guardar documentos en las maquinas';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'maquinasListadoVerDocumentos',  'Value' => ($data['rowData']['maquinasListadoVerDocumentos'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Uso Componentes';
                                            $Info  = 'Permite la opción de uso de componentes';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'maquinasListadoComponentes',  'Value' => ($data['rowData']['maquinasListadoComponentes'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Uso Telemetría';
                                            $Info  = 'Permite la opción de telemetría y uso de sensores';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'maquinasListadoTelemetria',  'Value' => ($data['rowData']['maquinasListadoTelemetria'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Uso Backups Telemetría';
                                            $Info  = 'Permite el respaldo automático de la tabla relacionada';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'maquinasListadoBackups',  'Value' => ($data['rowData']['maquinasListadoBackups'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            /********************************/
                                            $Title = 'Envío de Notificaciones';
                                            $Info  = 'Permite el envío de whatsap o correos en caso de alertas';
                                            $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'maquinasListadoNotificaciones',  'Value' => ($data['rowData']['maquinasListadoNotificaciones'] ?? ''),  'Required' => 1,'Color' => 3]);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Usuarios</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Uso Permisos Bodegas';
                                        $Info  = 'Permite el uso de permisos de acceso a las bodegas';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'usuariosPermisosBodegas',  'Value' => ($data['rowData']['usuariosPermisosBodegas'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        /********************************/
                                        $Title = 'Uso Permisos Maquinas';
                                        $Info  = 'Permite el uso de permisos de acceso a las maquinas';
                                        $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'usuariosPermisosMaquinas',  'Value' => ($data['rowData']['usuariosPermisosMaquinas'] ?? ''),  'Required' => 1,'Color' => 3]);
                                        ?>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="justify-content-center pt-4">

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12">
                                <?php
                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idSistema',      'Value' => $data['rowData']['idSistema'],      'Required' => 2]);
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'Sistema_Nombre', 'Value' => $data['rowData']['Sistema_Nombre'], 'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

                <div class="tab-pane fade" id="resumen-edit_6">
                    <?php
                    if(isset($data['rowData']['Sistema_IMGLogo'])&&$data['rowData']['Sistema_IMGLogo']!=''){ ?>
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-8 col-md-6 col-lg-6 col-xl-4 col-xxl-3">
                                <div class="d-flex justify-content-center">
                                    <img src="<?php echo $data['UserData']['MainPathUrl'].$data['rowData']['Sistema_IMGLogo']; ?>" alt="Profile" class="square-rounded-2 square-border-3 w-100">
                                </div>
                                <div class="d-flex justify-content-center pt-2">
                                    <button  onclick="delIMG('<?php echo $data['rowData']['Sistema_IMGLogo']; ?>')" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Borrar Imagen</button>
                                </div>
                            </div>
                        </div>
                    <?php }else{ ?>
                        <div class="d-flex justify-content-center pt-3">
                            <div class="col-xs-12 col-sm-12 col-md-8 col-lg-8 col-xl-6 col-xxl-5">
                                <?php
                                // Se construye el dato
                                $ExtraData  = '"idSistema": '.$data['rowData']['idSistema'];
                                $ExtraData .= ',"Sistema_Nombre": "'.$data['rowData']['Sistema_Nombre'].'"';
                                // Se imprime el dato
                                $data['Fnc_FormInputs']->formUploadIMG(['Name' => 'Sistema_IMGLogo','URL' => $BASE.'/Core/plataforma/configuracion/update','ExtraData' => $ExtraData]);?>
                            </div>
                        </div>
                    <?php } ?>
                </div>

                <div class="tab-pane fade" id="resumen-edit_7">

                    <form id="FormEditData_7" name="FormEditData_7" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">

                        <div class="row">

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Sesión</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Inactividad máxima (segundos)';
                                        $Info  = 'Segundos sin actividad tras los cuales se cierra la sesión. Hoy 86400 (24 h); rango 60-86400';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_SesionInactividadSeg', 'Value' => ($data['rowData']['Seguridad_SesionInactividadSeg'] ?? 86400), 'Required' => 1,'Min' => 60,'Max' => 86400,'Step' => 1,'Ndecimal' => 0]);
                                        /********************************/
                                        $Title = 'Duración máxima de la sesión (segundos)';
                                        $Info  = 'Vida de la sesión y de su cookie; solo rige para sesiones nuevas. Hoy 86400 (24 h); rango 300-604800; no puede ser menor que la inactividad';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_SesionDuracionSeg', 'Value' => ($data['rowData']['Seguridad_SesionDuracionSeg'] ?? 86400), 'Required' => 1,'Min' => 300,'Max' => 604800,'Step' => 1,'Ndecimal' => 0]);
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Bloqueo de acceso</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Intentos fallidos permitidos';
                                        $Info  = 'Se bloquea el acceso con más de N intentos fallidos. Hoy 5; rango 1-50';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_BloqueoIntentos', 'Value' => ($data['rowData']['Seguridad_BloqueoIntentos'] ?? 5), 'Required' => 1,'Min' => 1,'Max' => 50,'Step' => 1,'Ndecimal' => 0]);
                                        /********************************/
                                        $Title = 'Duración base del bloqueo (segundos)';
                                        $Info  = 'Se duplica por cada bloque de intentos adicional. Hoy 7200 (2 h); rango 10-86400';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_BloqueoBaseSeg', 'Value' => ($data['rowData']['Seguridad_BloqueoBaseSeg'] ?? 7200), 'Required' => 1,'Min' => 10,'Max' => 86400,'Step' => 1,'Ndecimal' => 0]);
                                        /********************************/
                                        $Title = 'Bloqueo máximo y ventana de conteo (segundos)';
                                        $Info  = 'Tope del bloqueo y ventana en la que se cuentan los fallos. Hoy 7200 (2 h); rango 10-604800; no puede ser menor que la duración base';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_BloqueoMaxSeg', 'Value' => ($data['rowData']['Seguridad_BloqueoMaxSeg'] ?? 7200), 'Required' => 1,'Min' => 10,'Max' => 604800,'Step' => 1,'Ndecimal' => 0]);
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Contraseña</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Largo mínimo de contraseña';
                                        $Info  = 'Hoy 3; se recomienda 10 o más. Aplica al restablecer contraseña. Rango 3-72';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_PasswordLargoMin', 'Value' => ($data['rowData']['Seguridad_PasswordLargoMin'] ?? 3), 'Required' => 1,'Min' => 3,'Max' => 72,'Step' => 1,'Ndecimal' => 0]);
                                        ?>
                                        <div id="Seguridad_PasswordLargoMin_Warn" class="alert alert-warning py-2 mt-2" role="alert" style="display:none;"><i class="bi bi-exclamation-triangle"></i> Un largo menor que 8 es inseguro; se recomienda 10 o más (se permite guardar).</div>
                                        <?php
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Retención</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Retención de auditoría (días)';
                                        $Info  = '0 = no purgar; si no, 30 a 3650 días. Hoy 0';
                                        $data['Fnc_FormInputs']->formInput(['FormType' => 4, 'FormAling' => 2, 'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_RetencionAuditoriaDias', 'Value' => (string) ($data['rowData']['Seguridad_RetencionAuditoriaDias'] ?? 0), 'Required' => 1]);
                                        /********************************/
                                        $Title = 'Retención de correos enviados (días)';
                                        $Info  = '0 = no purgar; si no, 1 a 3650 días. Hoy 0';
                                        $data['Fnc_FormInputs']->formInput(['FormType' => 4, 'FormAling' => 2, 'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_RetencionCorreosDias', 'Value' => (string) ($data['rowData']['Seguridad_RetencionCorreosDias'] ?? 0), 'Required' => 1]);
                                        /********************************/
                                        $Title = 'Retención de intentos de login (días)';
                                        $Info  = '0 = no purgar; si no, 1 a 3650 días. Hoy 0';
                                        $data['Fnc_FormInputs']->formInput(['FormType' => 4, 'FormAling' => 2, 'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Seguridad_RetencionRateLimitDias', 'Value' => (string) ($data['rowData']['Seguridad_RetencionRateLimitDias'] ?? 0), 'Required' => 1]);
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-4 col-xl-4 col-xxl-4">
                                <div class="card">
                                    <div class="card-header">Límites del asistente</div>
                                    <div class="card-body">
                                        <?php
                                        /********************************/
                                        $Title = 'Tope diario global de gasto de IA (USD)';
                                        $Info  = '0 = sin tope global; rango 0-100000. Suma todas las automatizaciones (UTC)';
                                        $data['Fnc_FormInputs']->formInput(['FormType' => 4, 'FormAling' => 2, 'FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'AsistenteCorreos_TopeIAGlobalUsd', 'Value' => (string) ($data['rowData']['AsistenteCorreos_TopeIAGlobalUsd'] ?? 0), 'Required' => 1]);
                                        /********************************/
                                        $Title = 'Tamaño máximo de adjuntos (MB)';
                                        $Info  = 'Tamaño máximo de la carpeta de adjuntos del asistente. Hoy 2048; rango 100-102400';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'AsistenteCorreos_AdjuntosMaxMB', 'Value' => ($data['rowData']['AsistenteCorreos_AdjuntosMaxMB'] ?? 2048), 'Required' => 1,'Min' => 100,'Max' => 102400,'Step' => 1,'Ndecimal' => 0]);
                                        /********************************/
                                        $Title = 'Fallos seguidos que disparan la alerta';
                                        $Info  = 'Corridas seguidas con error de un proceso antes de alertar. Hoy 3; rango 1-20';
                                        $data['Fnc_FormInputs']->formNumberSpinner(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'AsistenteCorreos_FallosJobAlerta', 'Value' => ($data['rowData']['AsistenteCorreos_FallosJobAlerta'] ?? 3), 'Required' => 1,'Min' => 1,'Max' => 20,'Step' => 1,'Ndecimal' => 0]);
                                        ?>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <div class="justify-content-center pt-4">

                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12">
                                <?php
                                //datos ocultos
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'idSistema',      'Value' => $data['rowData']['idSistema'],      'Required' => 2]);
                                $data['Fnc_FormInputs']->formInputHidden(['Name' => 'Sistema_Nombre', 'Value' => $data['rowData']['Sistema_Nombre'], 'Required' => 2]);
                                ?>
                                <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                    <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>

            </div>

        </div>
    </div>
</div>

<style>
    #tableSwitch td .mb-3 {margin-bottom: 0 !important;}
</style>

<script>
    /*********************************************************************/
    /*                      EJECUCION DE LA LOGICA                       */
    /*********************************************************************/
    /************************************/
    $("#FormEditData_1").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = $("#FormEditData_1").serialize();
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    $("#FormEditData_2").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = $("#FormEditData_2").serialize();
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    $("#FormEditData_3").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = $("#FormEditData_3").serialize();
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    $("#FormEditData_4").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = $("#FormEditData_4").serialize();
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    $("#FormEditData_5").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = $("#FormEditData_5").serialize();
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    $("#FormEditData_7").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = $("#FormEditData_7").serialize();
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    // Advertencia (no bloquea) cuando el largo minimo de contraseña es menor que 8
    (function(){
        const campo = $('#Seguridad_PasswordLargoMin');
        const aviso = $('#Seguridad_PasswordLargoMin_Warn');
        function revisar(){
            const v = parseInt(campo.val(), 10);
            aviso.toggle(!isNaN(v) && v < 8);
        }
        campo.on('input change keyup', revisar);
        campo.closest('.input-group, .mb-3').on('click', 'button', function(){ setTimeout(revisar, 0); });
        revisar();
    })();
    /************************************/
    $("#FormEditFile").submit(function(e) {
        //Se validan los datos de los formularios
        var validatorResult = validator.checkAll(this);
        //verifico el resultado
        if(validatorResult.valid===false){
            return !!validatorResult.valid;
        }else{
            // Si ya se está ejecutando, salimos
            if (ejecutandoForm.valor) return;
            //Cambio los valores
            ejecutandoForm.valor = true;
            //Ejecucion normal
            e.preventDefault();
            //Cargo el loader
            $('#PDloader').show();
            //Ejecuto
            let Metodo      = 'POST';
            let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/update'; ?>';
            let Informacion = appendFiles('#FormEditFile', 'File', 1);
            const Options     = {
                Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataFormsFiles(Metodo, Direccion, Informacion, Options);
        }
    });
    /************************************/
    function delIMG(File) {
        Swal.fire({
            title: "Borrar Imagen",
            text: "Esta a punto de borrar la imagen, ¿Desea continuar?",
            icon: "warning",
            confirmButtonColor: "#81A1C1",
            confirmButtonText: "<i class='bi bi-check-circle'></i> Si, borrar",
            showCancelButton: true,
            cancelButtonText: "<i class='bi bi-x-circle'></i> Cancelar",
            cancelButtonColor: "#EA5757",
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) {
                //Cargo el loader
                $('#PDloader').show();
                //Ejecuto
                let Metodo      = 'PUT';
                let Direccion   = '<?php echo $BASE.'/Core/plataforma/configuracion/delFiles'; ?>';
                let Informacion = {
                    "idSistema": <?php echo $data['rowData']['idSistema']; ?>,
                    "Sistema_IMGLogo": File
                };
                const Options     = {
                    Destino:'<?php echo $BASE.'/Core/plataforma/configuracion/resumen'; ?>',
                    closeObject:'#PDloader',
                };
                //Se envian los datos al formulario
                SendDataForms(Metodo, Direccion, Informacion, Options);
            }
        });
    }
    /************************************/
    //Oculto
    document.addEventListener("DOMContentLoaded", function () {

        const checkbox   = document.getElementById("Config_Principal_Feed");
        const divFeedURL = document.getElementById("div_Config_Principal_FeedURL");

        function toggleFeedURL() {
            if (checkbox.checked) {
                divFeedURL.style.display = '';
            } else {
                divFeedURL.style.display = 'none';
            }
        }

        // Ejecutar al cargar la página
        toggleFeedURL();

        // Ejecutar al cambiar el checkbox
        checkbox.addEventListener("change", toggleFeedURL);

    });

</script>
