<?php
/** @var string $BASE */  // Variable global para datos de F3
/** @var array $data */   // Variable global para datos de F3
/** @var \F3 $f3 */       // Instancia global de Fat-Free Framework (opcional, si la usas)

// F3 ya escapa el hive al renderizar: double_encode=false evita mostrar '&amp;lt;' y sigue escapando todo lo no escapado
$esc   = static function ($v) { return htmlspecialchars(trim((string) ($v ?? '')), ENT_QUOTES, 'UTF-8', false); };
$Nivel = (int) ($data['UserAccess']['LevelAccess'] ?? 0);
$Lista = (isset($data['arrList']) && is_array($data['arrList'])) ? $data['arrList'] : [];
?>
<table class="table table-sm table-hover datatable">
    <thead>
        <tr>
            <th scope="col">Plantilla</th>
            <th scope="col">Cuándo se envía</th>
            <th scope="col" style="width: 110px;">Origen</th>
            <th scope="col" style="width: 160px;">Última modificación (UTC)</th>
            <th scope="col">Modificada por</th>
            <th scope="col" style="width: 10px;">Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // Recorro los datos
        foreach ($Lista as $crud) {
            // El nombre es del catálogo (lista blanca, no cifrado): viaja por data-* escapado, nunca como literal JS
            $personalizada = !empty($crud['personalizada']); ?>
            <tr>
                <td><?php echo $esc($crud['titulo'] ?? $crud['name']); ?><br><small class="text-muted"><code><?php echo $esc($crud['name']); ?></code></small></td>
                <td><?php echo $esc($crud['cuando'] ?? ''); ?></td>
                <td><?php echo $personalizada ? '<span class="badge bg-warning text-dark">Personalizada</span>' : '<span class="badge bg-secondary">Archivo base</span>'; ?></td>
                <td><?php echo !empty($crud['updated']) ? $esc($crud['updated']) : '—'; ?></td>
                <td><?php echo (($crud['Usuario'] ?? '') !== '') ? $esc($crud['Usuario']) : '—'; ?></td>
                <td>
                    <div class="btn-group" role="group">
                        <?php
                        $n = $esc($crud['name']);
                        $t = $esc($crud['titulo'] ?? $crud['name']);
                        //Valido
                        if ($Nivel >= 1) {echo '<button type="button" data-name="'.$n.'" onclick="listTableDataView(this.dataset.name)"      class="btn btn-primary   btn-sm tooltiplink" data-title="Ver Información"><i class="bi bi-eye"></i></button>';}
                        if ($Nivel >= 2) {echo '<button type="button" data-name="'.$n.'" onclick="listTableDataEdit(this.dataset.name)"      class="btn btn-secondary btn-sm tooltiplink" data-title="Editar Información"><i class="bi bi-pencil-square"></i></button>';}
                        if ($Nivel >= 2 && $personalizada) {echo '<button type="button" data-name="'.$n.'" data-titulo="'.$t.'" onclick="listTableDataRestaurar(this.dataset.name, this.dataset.titulo)" class="btn btn-warning btn-sm tooltiplink" data-title="Restaurar archivo base"><i class="bi bi-arrow-counterclockwise"></i></button>';}
                        ?>
                    </div>
                </td>
            </tr>
        <?php } ?>
    </tbody>
</table>
