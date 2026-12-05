<?php $n = htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>
<div class="fileUpload btn btn-primary">
    <span><i class="fa fa-search" aria-hidden="true"></i> Seleccionar Imagen</span>
    <input name="<?php echo $n; ?>" id="<?php echo $n; ?>" type="file" class="upload" />
</div>
<button type="button" class="btn btn-success" id="<?php echo $n; ?>CameraBtn" style="display:none;">
    <i class="fa fa-camera" aria-hidden="true"></i> Usar c&aacute;mara
</button>

<div class="modal" id="<?php echo $n; ?>CameraModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tomar foto</h5>
                <button type="button" class="btn-close" aria-label="Close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <video id="<?php echo $n; ?>Video" autoplay playsinline muted style="max-width:100%; max-height:60vh; background:#000;"></video>
                <canvas id="<?php echo $n; ?>Canvas" style="display:none;"></canvas>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="<?php echo $n; ?>Capture">Capturar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="<?php echo $n; ?>Modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Seleccionar Zona</h5>
                <button type="button" class="btn-close" aria-label="Close" data-modal-close></button>
            </div>
            <div class="modal-body" style="min-height: 410px;">
                <div id="<?php echo $n; ?>Preview"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="cortar_image_<?php echo $n; ?>">Cortar y Subir</button>
            </div>
        </div>
    </div>
</div>

<script>
    /************************************/
    $(document).ready(function(){
        var $imgCrop = $("#<?php echo $n; ?>Preview").croppie({
            enableExif: true,
            viewport: { width:200, height:200, type:"square" },
            boundary: { width:300, height:300 }
        });
        var $modalCrop = $("#<?php echo $n; ?>Modal");
        var $modalCam  = $("#<?php echo $n; ?>CameraModal");
        var video      = document.getElementById("<?php echo $n; ?>Video");
        var stream     = null;

        //carga una imagen (dataURL) en el recortador y abre el modal
        function bindImage(dataUrl){
            $modalCrop.modal("show");
            $imgCrop.croppie("bind", { url: dataUrl });
        }

        //se detiene la camara
        function stopCamera(){
            if(stream){
                stream.getTracks().forEach(function(t){ t.stop(); });
                stream = null;
            }
            video.srcObject = null;
        }

        //subida normal de archivo
        $("#<?php echo $n; ?>").on("change", function(){
            if(!this.files || !this.files[0]){ return; }
            var reader = new FileReader();
            reader.onload = function (event) { bindImage(event.target.result); };
            reader.readAsDataURL(this.files[0]);
        });

        //camara web (solo si el navegador la soporta)
        if(navigator.mediaDevices && navigator.mediaDevices.getUserMedia){
            $("#<?php echo $n; ?>CameraBtn").show().on("click", function(){
                navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false })
                .then(function(s){
                    stream = s;
                    video.srcObject = s;
                    $modalCam.modal("show");
                })
                .catch(function(){
                    Swal.fire("Cámara no disponible", "No se pudo acceder a la cámara. Verifique los permisos del navegador.", "warning");
                });
            });

            $("#<?php echo $n; ?>Capture").on("click", function(){
                if(!video.videoWidth){ return; }
                var canvas = document.getElementById("<?php echo $n; ?>Canvas");
                canvas.width  = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext("2d").drawImage(video, 0, 0, canvas.width, canvas.height);
                var dataUrl = canvas.toDataURL("image/png");
                stopCamera();
                $modalCam.modal("hide");
                bindImage(dataUrl);
            });

            $modalCam.on("hidden.bs.modal", stopCamera);
        }

        //se corta la imagen y se envia
        $("#cortar_image_<?php echo $n; ?>").click(function(){
            $imgCrop.croppie("result", { type: "canvas", size: "viewport" }).then(function(response){
                $.ajax({
                    url:"<?php echo $URL; ?>",
                    type: "POST",
                    data:{
                        "<?php echo $n; ?>": response,
                        <?php echo $ExtraData; ?>,
                    },
                    success:function(data){
                        $modalCrop.modal("hide");
                        location.reload();
                    }
                });
            });
        });
    });
</script>
