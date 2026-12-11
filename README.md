# Radio Rumbo

Plataforma web administrable para Radio Rumbo, construida como un monolito PHP MVC server-rendered y compatible con hosting compartido DonWeb.

## Estado actual

- Sitio público: portada, transmisión en vivo, programación, noticias, podcasts, equipo y publicidad/contacto.
- Reproductor global HTML5 configurable desde `settings`.
- Panel administrativo protegido por sesión, CSRF, rate limiting y roles `Super Admin` y `Admin`.
- CRUD operativo para noticias, programación, equipo, banners, avisos urgentes, mensajes y configuración.

Las noticias publicadas se muestran en la portada y en la sección Noticias cuando su fecha es efectiva; Facebook permanece como fuente complementaria. Las campañas institucionales pueden configurarse desde el panel, pero permanecen desactivadas por defecto.
- Banners con validación de imagen, nombres aleatorios y almacenamiento no ejecutable.
- Auditoría administrativa y logging sanitizado en `storage/logs/`.
- CSS y JavaScript modulares en `src/`, compilados a `public/assets/dist/` mediante Vite.

La información institucional debe confirmarse y administrarse desde la base de datos. Los fallbacks de `config/default-content.php` son neutrales y no sustituyen contenido verificado.

## Requisitos

- PHP 8.2 o superior (PHP 8.4 es el objetivo actual), con PDO y el driver de MariaDB/MySQL.
- Composer y, para compilar frontend, Node.js/npm.
- MariaDB/MySQL separado por entorno.

## Puesta en marcha local

1. Copia la configuración local fuera del control de versiones y define `APP_ENV=local`, `APP_URL` y una base de desarrollo dedicada.
2. Instala dependencias con `composer install`.
3. Aplica el esquema y las migraciones previstas para tu entorno.
4. Crea usuarios locales únicamente mediante `database/create-local-users.php` con `APP_ENV=local`; genera contraseñas propias y no reutilices credenciales de documentación.
5. Inicia el servidor desde la raíz:

```powershell
php -S 127.0.0.1:8000 -t public
```

Abre `http://127.0.0.1:8000/` y el panel en `/admin/`.

## Comandos de calidad

```powershell
composer validate --strict
composer test
composer analyse
composer lint
npm run build
```

Las pruebas administrativas de Playwright requieren una base `radio_rumbo_e2e` descartable y credenciales temporales aisladas; nunca deben apuntar a `radio_rumbo` ni a producción.

## Estructura y documentación vigente

- `app/` — núcleo, controladores, modelos, servicios, middleware y validadores.
- `public/` — document root, entradas HTTP, assets y uploads controlados.
- `resources/views/` — vistas PHP públicas y administrativas.
- `src/` — fuentes CSS y JavaScript.
- `database/` — esquema, migraciones y utilidades locales.
- `docs/architecture/architecture.md` — arquitectura y límites técnicos.
- `docs/requirements/requirements.md` — requisitos funcionales.
- `docs/deployment/donweb.md` — despliegue en hosting compartido.
- `docs/security/contact-message-privacy.md` — minimización y acceso a mensajes de contacto.

## Despliegue

Configura el document root del dominio en `public/`, crea `.env` directamente en el servidor y genera los usuarios con credenciales propias. Usa `scripts/build-deploy.ps1` para preparar assets, excluyendo secretos, Git, pruebas, logs y temporales. Consulta `docs/deployment/donweb.md` antes de publicar.
