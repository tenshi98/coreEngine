<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
class FunctionsExternalData {

	/*******************************************************************************************************************/
	/*                                                                                                                 */
	/*                                              Metodos Publicos                                                   */
	/*                                                                                                                 */
	/*******************************************************************************************************************/
	/******************************************************************************/
	/**
	 * Obtiene los indicadores económicos desde el RSS del SII (zeus.sii.cl).
	 *
	 * Sin parámetro retorna todos los indicadores (UF, UTM, Dólar, etc.). Con
	 * $Indicador retorna únicamente el primero cuyo título contenga el texto
	 * (case-insensitive). La URL del RSS está definida internamente.
	 *
	 * @param string $Indicador Texto a buscar en el título del indicador (opcional).
	 *
	 * @return array ['success'=>true,'data'=>[items]|item] o ['success'=>false,'error'|'data'=>string].
	 *
	 * @example
	 * ```php
	 * $ExternalData = new FunctionsExternalData();
	 * $ExternalData->getDataSIIindicadores();        // Todos: ['success'=>true,'data'=>[['title'=>..,'link'=>..,'description'=>..], ...]]
	 * $ExternalData->getDataSIIindicadores('UF');    // Uno:   ['success'=>true,'data'=>['title'=>..,'link'=>..,'description'=>..]]
	 * ```
	 *
	 */
	public function getDataSIIindicadores(string $Indicador = ''): array {

		/********************** Variables    **********************/
		// URL del RSS de indicadores del SII (interna, no configurable por el llamador)
		$URL = 'https://zeus.sii.cl/admin/rss/sii_ind_rss.xml';

		/********************** Validaciones   **********************/
		// Defensa SSRF en profundidad: falla temprano antes de delegar a obtenerDatosXML()
		$DataValidations = new FunctionsDataValidations();
		$validacionUrl   = $DataValidations->validarUrlExterna($URL);
		if ($validacionUrl['success'] === false) {
			return ['success' => false, 'error' => $validacionUrl['error']];
		}

		/********************** Si todo esta ok **********************/
		try {
			// Descarga y parseo del XML con el método propio de FunctionsServerWeb
			$ServerWeb = new FunctionsServerWeb();
			$resultado = $ServerWeb->obtenerDatosXML($URL);
			if (!isset($resultado['success']) || $resultado['success'] !== true) {
				return ['success' => false, 'error' => $resultado['error'] ?? 'No se pudo obtener el RSS del SII'];
			}

			// Iteración sobre la estructura multinivel del XML (Channel > Items)
			$arrData = array();
			foreach ($resultado['data'] as $data_lvl1) {
				if (!is_array($data_lvl1)) { continue; }
				foreach ($data_lvl1 as $data_lvl2) {
					// Validación de existencia de contenido en el nodo antes de asignar
					if (is_array($data_lvl2) && isset($data_lvl2['title']) && $data_lvl2['title'] != '') {
						$arrData[] = [
							'title'       => $data_lvl2['title'],
							'link'        => $data_lvl2['link'] ?? '',
							'description' => $data_lvl2['description'] ?? '',
						];
					}
				}
			}

			/********************** Retorno datos  **********************/
			// Sin filtro: devuelve la colección completa
			if (trim($Indicador) === '') {
				return ['success' => true, 'data' => $arrData];
			}

			// Con filtro: busca el indicador cuyo título contenga la cadena (case-insensitive)
			foreach ($arrData as $Item) {
				if (stripos((string)$Item['title'], $Indicador) !== false) {
					return ['success' => true, 'data' => $Item];
				}
			}
			return ['success' => false, 'data' => 'Indicador no encontrado'];

		} catch (Exception $e) {
			// Captura de errores durante el parseo o la conexión
			return ['success' => false, 'error' => $e->getMessage()];
		}

	}

}
