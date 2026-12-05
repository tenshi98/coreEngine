# root_plataforma

Módulo del núcleo de la plataforma (solo super admin).

## Correo del sistema

Decisión: `docs/architecture/decisions/0041-envio-unificado-de-correo-con-plantillas-del-sistema.md`.

- **Plantillas** (`Core/plataforma/plantillasCorreo/*`, menú Plataforma > Administración > Plantillas de Correo): controlador `plantillasCorreo`, helper `functions/InternalFunctionsPlantillasCorreo.php` (catálogo, validación, render), archivos base en `functions/plantillas_correo_base/`, tabla `core_plantillas_correo` (override sin versionado; "Restaurar" borra el override).
- **Configuración por caso** (Activo, Motor, CC): `Core/plataforma/configuracion/resumen` > Editar Configuracion > "Correos del Sistema por Caso de Uso"; claves `Correo_<caso>_*` en `SystemConfigService::KEYS`, validadas por `sistemaOpciones::checkCorreo`.
- **Envío**: `MailTemplateService` + `MailTransportFactory` (`admin/app/helpers/`). Correo de prueba: `/Core/testeos/send_Mail`.
- **Pruebas**: `testing/plantillasCorreoTesting.php`, `mailTransportTesting.php`, `mailTemplateServiceTesting.php`.
- **Credenciales**: variables `MAIL_*` del `.env` (`admin/app/config/.env.example`). Gmail exige contraseña de aplicación (2FA); SendingBlue, api-key y remitente verificado.
