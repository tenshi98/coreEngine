# Librerías del módulo Asistente Correos

Árbol composer único usado por el motor `Agente\` (`admin/app/modules/asistenteCorreos/functions/agente/`). Se carga solo desde `InternalFunctionsAsistenteCorreosBootstrap::init()`. Decisión: ADR-0033. El acceso web está denegado (`.htaccess`).

## Paquetes de primer nivel (según `composer.lock`)

| Paquete | Versión instalada | Licencia | Uso |
|---|---|---|---|
| webklex/php-imap | 6.2.0 | MIT | Lectura IMAP y Microsoft OAuth |
| google/apiclient | v2.20.1 | Apache-2.0 | Gmail API y OAuth de Google |
| smalot/pdfparser | v2.14.0 | LGPL-3.0 | Texto de PDF (se usa sin modificar) |
| thiagoalessio/tesseract_ocr | 2.13.0 | MIT | OCR; requiere el binario `tesseract` en el servidor |
| illuminate/database | v12.74.0 | MIT | Solo `ExternalDb` (BD del cliente) |
| guzzlehttp/guzzle | 8.6.0 | MIT | Transitiva de apiclient; clientes HTTP del motor |

Se excluyen `monolog`, `symfony/mailer` y las dependencias de desarrollo.

## Extensiones PHP requeridas

`curl`, `intl`, `mbstring`, `openssl`, `pdo`, `iconv` y `sodium` (Vault AEAD). Opcionales: `pdo_pgsql`, `pdo_sqlsrv`.

## Regenerar el árbol

```bash
composer update --no-dev --optimize-autoloader --working-dir=vendors/libs/asistente-correos
```

Cambiar versiones cambia `composer.lock`; revisar las licencias de esta tabla.
