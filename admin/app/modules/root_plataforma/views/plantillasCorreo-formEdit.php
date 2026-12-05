<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

// F3 ya escapa el hive al renderizar: double_encode=false evita mostrar '&amp;lt;' y sigue escapando todo lo no escapado
$esc  = static function ($v) { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8', false); };
$r    = $data['rowData'];
$info = (isset($data['infoPlantilla']) && is_array($data['infoPlantilla'])) ? $data['infoPlantilla'] : [];
// F3 escapa el hive al renderizar y los helpers de Fnc_FormInputs vuelven a escapar el valor: se deshace el primer escape para no corromper el contenido al guardar
$dec  = static function ($v) { return htmlspecialchars_decode((string) ($v ?? ''), ENT_QUOTES); };
?>
<form id="FormEditData" name="FormEditData" autocomplete="off" method="POST" action="" role="form" novalidate enctype="multipart/form-data" aria-label="Formulario de edición de plantilla">
    <div class="modal-header">
        <?php
        switch ($data['UserData']["sistemaModalSubtitle"]) {
            case 1:
                echo '
                <h5 class="modal-title">
                    <i class="bi bi-pencil-square"></i> Editar Plantilla
                </h5>';
                break;
            case 2:
                echo '
                <h5 class="modal-title modal-subtitle">
                    <div class="icon"><i class="bi bi-pencil-square"></i></div>
                    Editar Plantilla<br>
                    <small>Permite personalizar una plantilla de correo del sistema</small>
                </h5>';
                break;
        } ?>
        <button type="button" class="btn-close" aria-label="Close" data-modal-close></button>
    </div>
    <div class="modal-body">
        <h5 class="box-title"><?php echo $esc($info['titulo'] ?? $r['name']); ?> <small class="text-muted"><code><?php echo $esc($r['name']); ?></code></small></h5>
        <?php if (!empty($info['cuando'])) { echo '<p class="text-muted">'.$esc($info['cuando']).'</p>'; } ?>
        <p class="small text-muted">No se admiten scripts, atributos on* ni etiquetas fuera de la lista permitida. Las variables se escriben entre llaves dobles, por ejemplo <code>{{variable}}</code>.</p>
        <?php if (!empty($info['variables'])) { ?>
        <p class="small mb-2"><strong>Variables disponibles:</strong>
            <?php foreach ((array) $info['variables'] as $v => $d) { echo '<span class="badge bg-light text-dark border me-1" title="'.$esc($d).'">{{'.$esc($v).'}}</span>'; } ?>
        </p>
        <?php } ?>
        <?php
        //se dibujan los inputs
        $data['Fnc_FormInputs']->formInput(['Placeholder' => 'Asunto (máximo '.(int) ($data['maxAsunto'] ?? 0).' caracteres)', 'Name' => 'subject', 'Id' => 'Edit_subject', 'Value' => $dec($r['subject']), 'Required' => 2]);
        $data['Fnc_FormInputs']->formTextarea(['Placeholder' => 'Contenido HTML (máximo '.(int) ($data['maxBytes'] ?? 0).' bytes)', 'Name' => 'html_body', 'Id' => 'Edit_html_body', 'Value' => $dec($r['html_body']), 'Required' => 2]);
        $data['Fnc_FormInputs']->formTextarea(['Placeholder' => 'Contenido en texto plano (máximo '.(int) ($data['maxBytes'] ?? 0).' bytes)', 'Name' => 'text_body', 'Id' => 'Edit_text_body', 'Value' => $dec($r['text_body']), 'Required' => 2]);

        //datos ocultos
        $data['Fnc_FormInputs']->formInputHidden(['Name' => 'name', 'Id' => 'Edit_name', 'Value' => $dec($r['name']), 'Required' => 2]);
        ?>
        <div class="mt-3">
            <button type="button" class="btn btn-info" id="BtnPrevisualizar"><i class="bi bi-eye"></i> Previsualizar</button>
            <span class="small text-muted ms-2">Usa datos de ejemplo y no guarda nada.</span>
        </div>
        <div id="PrevisualizarError" class="alert alert-danger py-2 mt-2 d-none" role="alert"></div>
        <div id="PrevisualizarBloque" class="d-none mt-2">
            <p class="mb-1"><strong>Asunto:</strong> <span id="PrevisualizarAsunto"></span></p>
            <iframe id="PrevisualizarHtml" title="Vista previa de la plantilla" sandbox="" csp="default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'none'; base-uri 'none'" class="w-100 border rounded bg-white" style="height: 40vh;"></iframe>
            <h6 class="mt-2">Texto plano</h6>
            <pre id="PrevisualizarTexto" class="border rounded p-2 bg-light" style="white-space: pre-wrap; word-break: break-word; max-height: 25vh; overflow: auto;"></pre>
        </div>
    </div>
    <div class="modal-footer">
        <div class="d-grid gap-2 d-md-flex justify-content-md-end w-100">
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bx bi-x-circle"></i> Cerrar</button>
            <button type="submit" class="btn btn-success"><i class="bx bx-save"></i> Guardar Cambios</button>
        </div>
    </div>
</form>

<script>
    /*********************************************************************/
    /*                      EJECUCION DE LA LOGICA                       */
    /*********************************************************************/
    /************************************/
    // El asunto admite marcadores y signos que el filtro de teclas del tipo texto (soloLetras) bloquearía: la validación real es del servidor
    $('#Edit_subject').removeAttr('onkeydown');
    /************************************/
    // Son textos largos: se agrandan los cuadros de edición
    $('#Edit_html_body').css({'height': '30vh', 'font-family': 'monospace'});
    $('#Edit_text_body').css({'height': '15vh', 'font-family': 'monospace'});
    /************************************/
    // Previsualizar: nada se interpreta como HTML salvo el iframe sandbox (sin allow-scripts); el resto va con textContent
    $('#BtnPrevisualizar').on('click', function () {
        $('#PDloader').show();
        $('#PrevisualizarError').addClass('d-none').text('');
        $.ajax({ method: 'POST', url: '<?php echo $BASE.'/'.$data['RutaBase'].'/previsualizar'; ?>', data: $("#FormEditData").serialize() })
            .done(function (resp) {
                $('#PDloader').hide();
                const m = (resp && resp.message && typeof resp.message === 'object') ? resp.message : ((resp && resp.data && typeof resp.data === 'object') ? resp.data : {});
                if (typeof m.error === 'string' && m.error !== '') {
                    $('#PrevisualizarBloque').addClass('d-none');
                    $('#PrevisualizarError').text(m.error).removeClass('d-none');
                    return;
                }
                document.getElementById('PrevisualizarAsunto').textContent = String(m.subject || '');
                document.getElementById('PrevisualizarTexto').textContent  = String(m.text || '');
                document.getElementById('PrevisualizarHtml').srcdoc        = String(m.html || '');
                $('#PrevisualizarBloque').removeClass('d-none');
            })
            .fail(function (jqXHR) {
                $('#PDloader').hide();
                let msg = 'No se pudo generar la vista previa.';
                try { const j = JSON.parse(jqXHR.responseText); if (j && typeof j.message === 'string' && j.message !== '') { msg = j.message; } } catch (e) {}
                $('#PrevisualizarBloque').addClass('d-none');
                $('#PrevisualizarError').text(msg).removeClass('d-none');
            });
    });
    /************************************/
    $("#FormEditData").submit(function(e) {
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
            let Direccion   = '<?php echo $BASE.'/'.$data['RutaBase'].'/update'; ?>';
            let Informacion = $("#FormEditData").serialize();
            const Options     = {
                UpdateDiv : [
                    {Div:'#listTableData', fromData:'<?php echo $BASE.'/'.$data['RutaBase'].'/updateList'; ?>', refreshTbl:'true'}
                ],
                showNoti:'Plantilla Editada Correctamente',
                closeModal:'#viewModal-xl',
                closeObject:'#PDloader',
                changeValForm: ejecutandoForm,
            };
            //Se envian los datos al formulario
            SendDataForms(Metodo, Direccion, Informacion, Options);
        }
    });

</script>
