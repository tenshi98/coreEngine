<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

?>
<div class="modal-header">
    <?php
    switch ($data['UserData']["sistemaModalSubtitle"]) {
        case 1:
            echo '
            <h5 class="modal-title">
                <i class="bi bi-envelope-paper"></i> Ver Plantilla
            </h5>';
            break;
        case 2:
            echo '
            <h5 class="modal-title modal-subtitle">
                <div class="icon"><i class="bi bi-envelope-paper"></i></div>
                Ver Plantilla<br>
                <small>Permite visualizar el contenido de una plantilla de correo</small>
            </h5>';
            break;
    } ?>
    <button type="button" class="btn-close" aria-label="Close" data-modal-close></button>
</div>
<div class="modal-body">
    <?php
    // Detalle de solo lectura (ADR-0018): sin formularios ni botones de escritura. El contenido llega sin escapar: se escapa aquí.
    $r    = $data['rowData'];
    $info = (isset($data['infoPlantilla']) && is_array($data['infoPlantilla'])) ? $data['infoPlantilla'] : [];
    // F3 ya escapa el hive al renderizar: double_encode=false evita mostrar '&amp;lt;' y sigue escapando todo lo no escapado
    $esc  = static function ($v) { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8', false); };
    $personalizada = !empty($r['personalizada']);
    $preStyle = 'white-space: pre-wrap; word-break: break-word; max-height: 30vh; overflow: auto;';
    ?>
    <h5 class="box-title"><?php echo $esc($info['titulo'] ?? $r['name']); ?> <small class="text-muted"><code><?php echo $esc($r['name']); ?></code></small></h5>
    <?php if (!empty($info['cuando'])) { echo '<p class="text-muted">'.$esc($info['cuando']).'</p>'; } ?>
    <div class="table-responsive">
        <table class="table table-sm table-hover">
            <tbody>
                <tr><th scope="row" style="width: 35%;">Variables</th><td><?php foreach ((array) ($info['variables'] ?? []) as $v => $d) { echo '<code>{{'.$esc($v).'}}</code> '.$esc($d).'<br>'; } ?></td></tr>
                <tr><th scope="row">Origen</th><td><?php echo $personalizada ? '<span class="badge bg-warning text-dark">Personalizada</span>' : '<span class="badge bg-secondary">Archivo base</span>'; ?></td></tr>
                <tr><th scope="row">Última modificación (UTC)</th><td><?php echo !empty($r['updated']) ? $esc($r['updated']) : '—'; ?></td></tr>
                <tr><th scope="row">Modificada por</th><td><?php echo (($r['Usuario'] ?? '') !== '') ? $esc($r['Usuario']) : '—'; ?></td></tr>
                <tr><th scope="row">Asunto</th><td><?php echo $esc($r['subject']); ?></td></tr>
            </tbody>
        </table>
    </div>
    <h6 class="box-title mt-3">Contenido HTML</h6>
    <pre class="border rounded p-2 bg-light" style="<?php echo $preStyle; ?>"><?php echo $esc($r['html_body']); ?></pre>
    <h6 class="box-title mt-3">Contenido en texto plano</h6>
    <pre class="border rounded p-2 bg-light" style="<?php echo $preStyle; ?>"><?php echo $esc($r['text_body']); ?></pre>
    <h6 class="box-title mt-3">Vista renderizada</h6>
    <p class="small text-muted">Se muestra aislada (sin scripts), con la plantilla tal como está guardada.</p>
    <iframe title="Vista renderizada de la plantilla" sandbox="" csp="default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'none'; base-uri 'none'" class="w-100 border rounded bg-white" style="height: 40vh;" srcdoc="<?php echo $esc($data['srcdocHtml']); ?>"></iframe>
</div>
<?php
if($data['UserData']["sistemaModalCloseBTN"] === 2){
    echo '
    <div class="modal-footer">
        <div class="d-grid gap-2 d-md-flex justify-content-md-end w-100">
            <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="bx bi-x-circle"></i> Cerrar</button>
        </div>
    </div>';
}else{
    echo '<style>.modal-body {max-height: 80vh;}</style>';
} ?>
