<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

?>
<div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 col-xl-12 col-xxl-12" data-aos="fade-up" data-aos-delay="600" data-aos-offset="200" data-aos-duration="500">
    <div class="card">

        <?php
        // Datos
        $Title          = 'Resumen Plataforma';
        $SubTitle       = 'Resumen de la Plataforma '.($data['rowData']['Sistema_Nombre'] ?? '');
        $Text           = 'Información general y datos asociados a la Plataforma';
        $IMG            = $BASE.'/img/img-backgrounds/Campanas_5.jpg';
        $Title_color    = 25;
        $SubTitle_color = 17;
        $Text_color     = 40;
        // Imprimo
        echo $data['Fnc_WidgetsViews']->headerProfile($Title, $SubTitle, $Text, $IMG, $Title_color, $SubTitle_color, $Text_color);
        ?>

        <div class="card-body pt-3">

            <ul class="nav nav-tabs nav-tabs-bordered d-grid d-md-flex justify-content-md-between">
                <li class="nav-item flex-fill"><button class="nav-link w-100 active" data-bs-toggle="tab" data-bs-target="#resumen"><i class="bi bi-card-list"></i> Resumen</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_1"><i class="bi bi-pencil-square"></i> Editar Datos Basicos</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_2"><i class="bi bi-bookmark-check"></i> Editar Contacto</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_3"><i class="bi bi-person-square"></i> Editar Representante</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_4"><i class="bi bi-puzzle"></i> Editar APIS y Config</button></li>
                <li class="nav-item flex-fill"><button class="nav-link w-100" data-bs-toggle="tab" data-bs-target="#resumen-edit_5"><i class="bi bi-image"></i> Cambiar Imagen</button></li>
            </ul>
            <div class="tab-content pt-2">

                <div class="tab-pane fade show active" id="resumen">
                    <?php require_once('coreSistema-Resumen-Update.php'); ?>
                </div>

                <div class="tab-pane fade" id="resumen-edit_1">

                    <form id="FormEditData_1" name="FormEditData_1" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de ejecucion">
                        <div class="d-flex justify-content-center pt-4">
                            <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                                <?php
                                //se dibujan los inputs
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Datos Basicos', 'Clase' => 'box-title text-color-red-dark']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder'  => 'Nombre',    'Name'  => 'Sistema_Nombre',    'Value'  => ($data['rowData']['Sistema_Nombre'] ?? ''),    'Required'  => 2]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 2,  'Placeholder'  => 'Email',     'Name'  => 'Sistema_Email',     'Value'  => ($data['rowData']['Sistema_Email'] ?? ''),     'Required'  => 1,'Icon' => 'bx bx-mail-send']);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 11, 'Placeholder'  => 'Rut',       'Name'  => 'Sistema_Rut',       'Value'  => ($data['rowData']['Sistema_Rut'] ?? ''),       'Required'  => 1,'Icon' => 'bi bi-person-circle']);
                                $data['Fnc_FormInputs']->formSelectDepend([           'Placeholder1' => 'Ciudad',    'Name1' => 'Sistema_idCiudad',  'Value1' => ($data['rowData']['Sistema_idCiudad'] ?? ''),  'Required1' => 1,'arrData1' => $data['arrCiudad'],
                                                                                      'Placeholder2' => 'Comuna',    'Name2' => 'Sistema_idComuna',  'Value2' => ($data['rowData']['Sistema_idComuna'] ?? ''),  'Required2' => 1,'arrData2' => $data['arrComuna']]);
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1,  'Placeholder'  => 'Dirección', 'Name'  => 'Sistema_Direccion', 'Value'  => ($data['rowData']['Sistema_Direccion'] ?? ''), 'Required'  => 1,'Icon' => 'bi bi-geo-alt-fill']);

                                //Se condiciona el uso de Whatsapp
                                if($data['UserData']["sistemaUsoWhatsapp"] === 2){
                                    $data['Fnc_FormInputs']->formPostData(4, 4, 'bi bi-exclamation-circle', 0, 'El numero debe ingresarse iniciando con 56, sin el simbolo + y sin espacios ni separaciones');
                                    $data['Fnc_FormInputs']->formInput(['FormType' => 4,  'Placeholder'  => 'Fono Noti Whatsapp',  'Name' => 'Sistema_NotiWhatsapp',  'Value' => ($data['rowData']['Sistema_NotiWhatsapp'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-telephone-fill']);
                                }

                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4, 'Texto' => 'Social', 'Clase' => 'box-title text-color-red-dark']);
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
                                /*********************************************/
                                // Datos de configuracion
                                $data['Fnc_FormInputs']->formTittle(['Tipo' => 4,'Texto' => 'Configuracion', 'Clase' => 'box-title text-color-red-dark']);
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
                                $data['Fnc_FormInputs']->formInput(['FormType' => 1, 'FormCol' => 12,  'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_Principal_FeedURL',  'Value' => ($data['rowData']['Config_Principal_FeedURL'] ?? ''), 'Required' => 1, 'Icon' => 'bi bi-globe']);
                                /********************************/
                                $Title = 'Configuracion Uso IA';
                                $Info  = 'Permite la configuracion de la IA en las transacciones que hace uso de esta';
                                $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'Config_IA_Uso',  'Value' => ($data['rowData']['Config_IA_Uso'] ?? ''),  'Required' => 1,'Color' => 3]);
                                /********************************/
                                $Title = 'Asistente IA (copiloto)';
                                $Info  = 'Permite configurar el copiloto del Asistente IA (proveedor, clave y limites propios, independientes de la configuracion de IA general)';
                                $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'AsistenteIA_Uso',  'Value' => ($data['rowData']['AsistenteIA_Uso'] ?? ''),  'Required' => 1,'Color' => 3]);
                                /********************************/
                                $Title = 'Uso Permisos Bodegas';
                                $Info  = 'Permite el uso de permisos de acceso a las bodegas';
                                $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'usuariosPermisosBodegas',  'Value' => ($data['rowData']['usuariosPermisosBodegas'] ?? ''),  'Required' => 1,'Color' => 3]);
                                /********************************/
                                $Title = 'Uso Permisos Maquinas';
                                $Info  = 'Permite el uso de permisos de acceso a las maquinas';
                                $data['Fnc_FormInputs']->formSwitch(['FormCol' => 12,'Placeholder' => $Title, 'DataInfo' => $Info, 'Name' => 'usuariosPermisosMaquinas',  'Value' => ($data['rowData']['usuariosPermisosMaquinas'] ?? ''),  'Required' => 1,'Color' => 3]);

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
                    <div class="d-flex justify-content-center pt-4">
                        <div class="col-xs-12 col-sm-12 col-md-10 col-lg-9 col-xl-8 col-xxl-6">
                            <h4 class="title_h4 box-title text-color-red-dark">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                    Imagen de <?php echo $data['rowData']['Sistema_Nombre']; ?>
                                </div>
                            </h4>
                        </div>
                    </div>
                    <div class="clearfix"></div>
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
                                $data['Fnc_FormInputs']->formUploadIMG(['Name' => 'Sistema_IMGLogo','URL' => $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update','ExtraData' => $ExtraData]);?>
                            </div>
                        </div>
                    <?php } ?>
                </div>

            </div>

        </div>
    </div>
</div>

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
            let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update'; ?>';
            let Informacion = $("#FormEditData_1").serialize();
            const Options     = {
                UpdateDiv : [
                    {Div:'#resumen', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumenUpdate'; ?>'},
                ],
                showNoti:'Datos Editados Correctamente',
                triggerTab:'.nav-tabs button[data-bs-target="#resumen"]',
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
            let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update'; ?>';
            let Informacion = $("#FormEditData_2").serialize();
            const Options     = {
                UpdateDiv : [
                    {Div:'#resumen', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumenUpdate'; ?>'},
                ],
                showNoti:'Datos Editados Correctamente',
                triggerTab:'.nav-tabs button[data-bs-target="#resumen"]',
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
            let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update'; ?>';
            let Informacion = $("#FormEditData_3").serialize();
            const Options     = {
                UpdateDiv : [
                    {Div:'#resumen', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumenUpdate'; ?>'},
                ],
                showNoti:'Datos Editados Correctamente',
                triggerTab:'.nav-tabs button[data-bs-target="#resumen"]',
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
            let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/update'; ?>';
            let Informacion = $("#FormEditData_4").serialize();
            const Options     = {
                UpdateDiv : [
                    {Div:'#resumen', fromData:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/resumenUpdate'; ?>'},
                ],
                showNoti:'Datos Editados Correctamente',
                triggerTab:'.nav-tabs button[data-bs-target="#resumen"]',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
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
                let Direccion   = '<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/delFiles'; ?>';
                let Informacion = {
                    "idSistema": <?php echo $data['rowData']['idSistema']; ?>,
                    "Sistema_IMGLogo": File
                };
                const Options     = {
                    Destino:'<?php echo $BASE.'/'.$data['UserAccess']['RouteAccess'].'/listAll'; ?>',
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
