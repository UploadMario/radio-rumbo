# Arquitectura

## Visión general

Radio Rumbo es un monolito PHP MVC server-rendered sin framework pesado. `public/` es el document root; la lógica, configuración, SQL, pruebas y vistas internas permanecen fuera de la raíz pública.

## Capas

- `app/Core`: bootstrap, router, vista y acceso común.
- `app/Controllers`: coordinan peticiones públicas y administrativas.
- `app/Models`: acceso a MariaDB/MySQL mediante PDO y consultas preparadas.
- `app/Services`: reglas reutilizables para autenticación, sesiones, programación, settings, banners, logging y auditoría.
- `app/Middleware`: autenticación, roles y controles transversales.
- `app/Validators`: validación de entradas.
- `resources/views`: layouts, parciales y vistas PHP.
- `src`: fuentes CSS/JavaScript; `public/assets/dist` contiene los bundles generados.

## Entradas y rutas

Las páginas públicas y administrativas usan entry points físicos bajo `public/` y `public/admin/`, una estrategia compatible con DonWeb. `App\\Core\\Router` se conserva para rutas simples, pero no se fuerza un front controller único.

## Seguridad

Las operaciones administrativas requieren sesión y rol (`Super Admin` o `Admin`), validan CSRF en cambios de estado y usan logout mediante `POST`. Las consultas usan PDO preparado; las salidas se escapan según contexto. Las sesiones tienen timeout y rate limiting configurables.

Los uploads de banners validan MIME real, extensión, tamaño y dimensiones, generan nombres aleatorios y se almacenan en `public/uploads/banners` con bloqueo de ejecución.

## Datos y configuración

La aplicación obtiene settings, programación, noticias, equipo, banners, avisos y mensajes desde la base configurada. Los fallbacks de `config/default-content.php` son neutrales. Desarrollo, E2E y producción deben usar bases y credenciales separadas.

Las noticias con estado `published` y fecha de publicación no futura se muestran en Home y en `/noticias/`; cada slug dispone de una vista pública y las portadas se sirven mediante un controlador que valida nuevamente la visibilidad y la referencia privada. Facebook continúa como canal complementario, sin RSS ni scraping.

La campaña institucional opcional se configura desde Settings y permanece desactivada por defecto. Cuando tiene una imagen local, identificador y ventana horaria válida, se presenta mediante un `<dialog>` nativo con cierre accesible y frecuencia limitada por sesión.

## Frontend y despliegue

El frontend usa CSS y JavaScript modulares propios, tokens y Vite opcional para desarrollo. Motion es la única biblioteca de animación efectiva; Splide gestiona carruseles y FilePond la carga visual de archivos. GSAP no forma parte de las dependencias vigentes. DonWeb recibe los assets ya compilados; PHP no requiere Node en producción. La guía operativa está en `docs/deployment/donweb.md`.
