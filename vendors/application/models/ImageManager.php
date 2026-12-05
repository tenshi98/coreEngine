<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class ImageManager{

    public function __construct(){
        // Nada
    }

	/******************************************************************************/
	/**
	 * Procesa, manipula y optimiza imágenes en el servidor.
	 * * Este método permite realizar una suite completa de transformaciones sobre un archivo de imagen:
	 * cambio de dimensiones manteniendo la relación de aspecto, aplicación de filtros artísticos,
	 * rotación, volteo (flip) y conversión entre formatos (JPG, PNG, GIF), optimizando además
	 * el peso del archivo resultante.
	 *
	 * @param array $Options Configuración de procesamiento (nombres, rutas, dimensiones, filtros, etc.).
	 * @return bool Retorna true tras completar el procesamiento y guardado de la imagen.
	 */
	public function optimize($Options){

		/********************** Definiciones   **********************/
		// Extracción de parámetros con valores por defecto para asegurar la ejecución.
		// Sanitización (hardening): FileOriginal/FileNew se reducen a su nombre base para
		// impedir path traversal ("../") aunque el llamador no depure; rutaArchivo se
		// normaliza sin separador final.
		$FileOriginal   = basename((string)($Options['FileOriginal'] ?? ''));
		$FileNew        = basename((string)($Options['FileNew'] ?? ''));
		$rutaArchivo    = rtrim((string)($Options['rutaArchivo'] ?? ''), '/');
		$Formato        = $Options['Formato'] ?? 'jpeg';
		$quality        = $Options['quality'] ?? 75;
		$max_width      = $Options['max_width'] ?? 640;
		$max_height     = $Options['max_height'] ?? 640;
		$IMGFilter      = $Options['IMGFilter'] ?? '';
		$IMGRotate      = $Options['IMGRotate'] ?? 0;
		$IMGFlip        = $Options['IMGFlip'] ?? '';

		/********************** Lectura de Imagen **********************/
		// Obtiene metadatos físicos del archivo (ancho, alto y tipo MIME)
		$FileInfo    = getimagesize($rutaArchivo.'/'.$FileOriginal);

		// getimagesize() devuelve false si el archivo no existe o no es una imagen válida
		if ($FileInfo === false) { return false; }

		$file_width  = $FileInfo[0];
		$file_height = $FileInfo[1];
		$file_type   = $FileInfo["mime"];

		// Crea un recurso de imagen en memoria dependiendo del formato de origen.
		// Si el formato no está soportado se aborta: antes $TempIMG quedaba indefinido
		// y provocaba un TypeError en PHP 8 al usarlo en imagefilter/imagecopyresampled.
		switch ($file_type) {
			case 'image/jpg':
			case 'image/jpeg': $TempIMG = imagecreatefromjpeg($rutaArchivo.'/'.$FileOriginal); break;
			case 'image/gif':  $TempIMG = imagecreatefromgif($rutaArchivo.'/'.$FileOriginal); break;
			case 'image/png':  $TempIMG = imagecreatefrompng($rutaArchivo.'/'.$FileOriginal); break;
			case 'image/webp': $TempIMG = imagecreatefromwebp($rutaArchivo.'/'.$FileOriginal); break;
			case 'image/bmp':
			case 'image/x-ms-bmp': $TempIMG = imagecreatefrombmp($rutaArchivo.'/'.$FileOriginal); break;
			default: return false;
		}

		// Si GD no pudo crear el recurso (función no disponible / archivo corrupto), se aborta.
		if (!$TempIMG) { return false; }

		/********************** Cálculo de Proporciones **********************/
		// Lógica de redimensionamiento proporcional para evitar deformaciones
		if ($file_width > $file_height) {
			// Paisaje: el ancho manda
			$newwidth  = min($file_width, $max_width);
			$divisor   = $file_width / $newwidth;
			$newheight = floor($file_height / $divisor);
		} else {
			// Retrato o Cuadrada: el alto manda
			$newheight = min($file_height, $max_height);
			$divisor   = $file_height / $newheight;
			$newwidth  = floor($file_width / $divisor);
		}

		/********************** Aplicación de Filtros **********************/
		if($IMGFilter != ''){
			switch ($IMGFilter) {
				case 'negativo':   imagefilter($TempIMG, IMG_FILTER_NEGATE); break;
				case 'grises':     imagefilter($TempIMG, IMG_FILTER_GRAYSCALE); break;
				case 'rojo':       imagefilter($TempIMG, IMG_FILTER_COLORIZE, 100, 0, 0); break;
				case 'verde':      imagefilter($TempIMG, IMG_FILTER_COLORIZE, 0, 100, 0); break;
				case 'azul':       imagefilter($TempIMG, IMG_FILTER_COLORIZE, 0, 0, 100); break;
				case 'amarillo':   imagefilter($TempIMG, IMG_FILTER_COLORIZE, 100, 100, -100); break;
				case 'brillo':     imagefilter($TempIMG, IMG_FILTER_BRIGHTNESS, 50); break;
				case 'contraste':  imagefilter($TempIMG, IMG_FILTER_CONTRAST, 20); break;
				case 'sepia':
					imagefilter($TempIMG, IMG_FILTER_GRAYSCALE);
					imagefilter($TempIMG, IMG_FILTER_COLORIZE, 100, 70, 50);
					break;
				case 'contornos':  imagefilter($TempIMG, IMG_FILTER_EDGEDETECT); break;
				case 'emboss':     imagefilter($TempIMG, IMG_FILTER_EMBOSS); break;
				case 'selectivo':  imagefilter($TempIMG, IMG_FILTER_SELECTIVE_BLUR); break;
				case 'removal':    imagefilter($TempIMG, IMG_FILTER_MEAN_REMOVAL); break;
				case 'suavizado':  imagefilter($TempIMG, IMG_FILTER_SMOOTH, -7); break;
				case 'pixelado':   imagefilter($TempIMG, IMG_FILTER_PIXELATE, 10, true); break;
				case 'gauss':
					// Aplica desenfoque iterativo para lograr un efecto más profundo
					for ($i=0; $i < 40 ; $i++) {
						imagefilter($TempIMG, IMG_FILTER_GAUSSIAN_BLUR);
					}
					imagefilter($TempIMG, IMG_FILTER_SMOOTH, -7);
					break;
			}
		}

		/********************** Transformaciones Físicas **********************/
		// Rotación de la imagen (grados)
		if($IMGRotate != 0){
			$TempIMG = imagerotate($TempIMG, $IMGRotate, 0);
		}

		// Volteo (Mirroring)
		if($IMGFlip != ''){
			switch ($IMGFlip) {
				case 'vertical':   imageflip($TempIMG, IMG_FLIP_VERTICAL); break;
				case 'horizontal': imageflip($TempIMG, IMG_FLIP_HORIZONTAL); break;
			}
		}

		/********************** Renderizado y Guardado **********************/
		// Crea un lienzo nuevo con las dimensiones finales y procesa según formato destino
		switch ($Formato) {
			case 'jpg':
			case 'jpeg':
				$lienzo = imagecreatetruecolor($newwidth, $newheight);
				imagecopyresampled($lienzo, $TempIMG, 0, 0, 0, 0, $newwidth, $newheight, $file_width, $file_height);
				imagejpeg($lienzo, $rutaArchivo."/".$FileNew.".jpg", $quality);
				break;

			case 'gif':
				$lienzo = imagecreatetruecolor($newwidth, $newheight);
				imagecopyresampled($lienzo, $TempIMG, 0, 0, 0, 0, $newwidth, $newheight, $file_width, $file_height);
				imagegif($lienzo, $rutaArchivo."/".$FileNew.".gif");
				break;

			case 'png':
				$lienzo = imagecreatetruecolor($newwidth, $newheight);
				// Configuración especial para preservar la transparencia (canal alfa) en PNG
				imagecolortransparent($lienzo, imagecolorallocatealpha($lienzo, 0, 0, 0, 127));
				imagealphablending($lienzo, false);
				imagesavealpha($lienzo, true);
				imagecopyresampled($lienzo, $TempIMG, 0, 0, 0, 0, $newwidth, $newheight, $file_width, $file_height);
				imagepng($lienzo, $rutaArchivo."/".$FileNew.".png");
				break;
		}

		/********************** Limpieza de Memoria **********************/
		// Libera los recursos de imagen para evitar fugas de memoria en el servidor
		imagedestroy($TempIMG);
		if(isset($lienzo)) { imagedestroy($lienzo); }

		return true;
	}

	/******************************************************************************/
	/**
	 * Genera un avatar identicon (patrón simétrico determinista) a partir de un texto semilla.
	 * * Usa \Image::identicon de F3 (solo GD, sin fuentes). La misma semilla produce siempre la
	 * misma imagen, por lo que sirve como avatar por defecto de un usuario (email, id, etc.).
	 *
	 * @param array $Options Configuración:
	 *   - Seed         (string, obligatorio) Texto semilla.
	 *   - Size         (int, 16-512, def. 128) Lado de la imagen en píxeles.
	 *   - Blocks       (int, 2-8, def. 4) Bloques por lado.
	 *   - rutaArchivo  (string, opcional) Carpeta destino; junto con FileNew guarda el PNG.
	 *   - FileNew      (string, opcional) Nombre del archivo sin extensión.
	 *
	 * @return array ['success'=>true,'data'=>binario PNG,'mime'=>'image/png'] sin guardado;
	 *               ['success'=>true,'path'=>ruta guardada,'mime'=>'image/png'] con guardado;
	 *               ['success'=>false,'error'=>mensaje] si falla.
	 *
	 * @example
	 * ```php
	 * $ImageManager = new ImageManager();
	 * $r = $ImageManager->identicon(['Seed' => 'usuario@correo.cl', 'Size' => 96]);
	 * if ($r['success']) { header('Content-Type: '.$r['mime']); echo $r['data']; }
	 * ```
	 */
	public function identicon($Options): array {

		/********************** Validaciones   **********************/
		$Seed = trim((string)($Options['Seed'] ?? ''));
		if ($Seed === '') {
			return ['success' => false, 'error' => 'No ha ingresado Seed'];
		}
		if (!function_exists('imagecreatetruecolor') || !class_exists('Image')) {
			return ['success' => false, 'error' => 'GD o F3 Image no disponibles'];
		}
		$Size   = max(16, min(512, (int)($Options['Size']   ?? 128)));
		$Blocks = max(2,  min(8,   (int)($Options['Blocks'] ?? 4)));

		/********************** Generacion   **********************/
		$img = new \Image();
		$img->identicon($Seed, $Size, $Blocks);
		$png = $img->dump();
		if (!is_string($png) || $png === '') {
			return ['success' => false, 'error' => 'No se pudo generar el identicon'];
		}

		/********************** Guardado opcional   **********************/
		$FileNew     = basename((string)($Options['FileNew'] ?? ''));
		$rutaArchivo = rtrim((string)($Options['rutaArchivo'] ?? ''), '/');
		if ($FileNew !== '' && $rutaArchivo !== '') {
			if (!is_dir($rutaArchivo) || !is_writable($rutaArchivo)) {
				return ['success' => false, 'error' => 'La carpeta destino no existe o no es escribible'];
			}
			$path = $rutaArchivo . '/' . $FileNew . '.png';
			if (@file_put_contents($path, $png) === false) {
				return ['success' => false, 'error' => 'No se pudo guardar el archivo'];
			}
			return ['success' => true, 'path' => $path, 'mime' => 'image/png'];
		}

		/********************** Retorno datos  **********************/
		return ['success' => true, 'data' => $png, 'mime' => 'image/png'];

	}

}
