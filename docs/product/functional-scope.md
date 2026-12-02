# Alcance funcional vigente

## Arquitectura y operación

- Monolito PHP MVC server-rendered con PDO/MySQL/MariaDB y Vite para compilar assets.
- `public/` es el único document root; DonWeb recibe los bundles ya compilados.
- Desarrollo, E2E y producción usan bases, sesiones, logs y uploads separados.

## Sitio público

- Inicio institucional con frecuencias confirmadas, reproductor flotante de audio y acceso a video TEVE.
- Programación semanal, equipo administrado, banners con posiciones y vigencia, publicidad/contacto y Facebook oficial.
- El CRUD de noticias se conserva para administración y demostración. La exposición pública editorial queda deshabilitada en producción hasta autorización explícita.
- No se usarán RSS externos, RSS2JSON ni scraping como fuente pública del lanzamiento. Facebook oficial es la fuente activa de novedades institucionales.

## Administración

El panel conserva CRUD de usuarios, configuración, programación, equipo, banners, avisos urgentes y noticias, sujeto a la matriz de permisos vigente. Mensajes históricos permanecen en base, pero no forman parte del flujo operativo nuevo.

## Calidad

Toda modificación debe conservar CSRF, sesiones, rate limiting, consultas preparadas, escape contextual, accesibilidad, responsive y compatibilidad con DonWeb. Las capturas visuales requieren aprobación humana además de las pruebas automatizadas.
