# DonWeb: matriz de compatibilidad operativa

Consulta de fuentes oficiales: 2026-12-02.

## Confirmado por la documentación de DonWeb

- Web Hosting compartido permite PHP y configuración de parámetros desde Ferozo; las opciones disponibles dependen del plan. [Configurar PHP](https://soporte.donweb.com/es/articles/15971044-web-hosting-y-wordpress-hosting-configurar-php-version-y-parametros)
- La base de datos se administra desde el panel y phpMyAdmin. En Web Hosting no se ofrece acceso remoto a MySQL; ese acceso corresponde a Cloud/Dedicado. [Gestionar bases de datos](https://soporte.donweb.com/es/articles/15971873-web-hosting-y-wordpress-hosting-gestionar-bases-de-datos)
- Los parámetros configurables incluyen `memory_limit`, `upload_max_filesize`, `post_max_size`, `max_execution_time` y `max_input_time`; no se deben asumir valores concretos sin revisar el plan.
- El sitio debe publicarse con `public/` como document root. Código interno, `.env`, SQL, pruebas, logs y dependencias deben permanecer fuera de la raíz pública.

## Requisitos del proyecto

Radio Rumbo requiere PHP 8.4, PDO MySQL, `mbstring`, `fileinfo`, `dom`, `xml`, `xmlwriter`, `SimpleXML` e `iconv`. Las cargas de banners requieren además GD o Imagick y soporte WebP según el procesamiento disponible.

## Pendiente de verificar en el plan contratado

- Versión exacta de PHP disponible y límites efectivos de memoria/subida.
- GD/Imagick, WebP, Composer/SSH, cron, FTP, logs y copias de seguridad.
- Permisos efectivos de `public/uploads/`, HTTPS y reglas `.htaccess`.

No se inventan capacidades del plan ni se ejecutan cambios desde este documento.
