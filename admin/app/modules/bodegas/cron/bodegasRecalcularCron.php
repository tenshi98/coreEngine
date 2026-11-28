<?php
/*******************************************************************************************************************/
/*                                              Se define la clase                                                 */
/*******************************************************************************************************************/
/**
 * Class bodegasRecalcularCron
 *
 * Cron del modulo `bodegas`: recalcula el informe predictivo `informeReposicion` en segundo plano.
 * Lo descubre InternalFunctionsCronEscaner (clave `bodegas.bodegasRecalcularCron`) y lo ejecuta el runner CLI
 * (`admin/cron.php`). Sin salida ni efectos al cargar el archivo; no usa Response, exit, getUserData ni $_POST.
 *
 * @see projects/gestion-cron/specs/functional.md §5 y §6
 */
class bodegasRecalcularCron {

    /*******************************************************************/
    // Metadatos del cron (el alta nace inactiva)
    /*******************************************************************/
    public static function ListDataCron(): array {
        return [
            'Nombre'      => 'Recalcular reposición predictiva',
            'Descripcion' => 'Recalcula la predicción de reposición de stock por producto',
            'Expresion'   => '0 3 * * 0',
            'Timeout'     => 300,
        ];
    }

    /*******************************************************************/
    // Ejecucion: delega en el informe (misma logica que el boton Recalcular)
    /*******************************************************************/
    public function Run(int $idUsuario = 0): array {
        return (new informeReposicion())->RecalcularCron($idUsuario);
    }
}
