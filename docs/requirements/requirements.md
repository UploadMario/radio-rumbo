# Requisitos

## Funcionales vigentes

- Mostrar la información pública confirmada de Radio Rumbo.
- Ofrecer transmisión en vivo configurable y reproductor global.
- Publicar noticias y programación semanal.
- Mostrar equipo, podcasts y publicidad/contacto.
- Permitir al personal autorizado administrar noticias, programación, equipo, banners, avisos urgentes, mensajes y settings.

Las noticias publicadas por el equipo pueden aparecer en Home y en `/noticias/` únicamente cuando su fecha de publicación ya es efectiva. Facebook se conserva como complemento institucional; no se habilitan RSS, scraping ni agregadores externos.

Las campañas institucionales son opcionales, editables desde la configuración y están desactivadas por defecto hasta contar con una imagen local aprobada.
- Proteger el panel con autenticación, sesiones seguras, CSRF, rate limiting y los roles `Super Admin` y `Admin`.
- Registrar auditoría de acciones administrativas relevantes.

## Datos y contenido

La información institucional debe provenir de la base de datos o de fallbacks neutrales explícitos. El contenido provisional debe distinguirse del verificado y ser editable desde el panel cuando corresponda. No se deben versionar credenciales ni datos personales reales.

## Calidad y compatibilidad

- Mantener PHP MVC, PDO/MariaDB, Composer y frontend propio con Vite.
- Usar `public/` como document root y conservar compatibilidad con hosting compartido DonWeb.
- Ofrecer navegación semántica, foco visible, contraste suficiente y uso responsive en desktop, tablet y móvil.
- Validar cambios con PHPUnit, PHPStan, PHPCS, build de Vite y Playwright cuando exista un entorno E2E aislado.

## Fuera del alcance actual

No forman parte del producto operativo la API móvil, roles adicionales, SPA, microservicios, colas residentes ni funcionalidades multimedia que no estén implementadas y validadas. Cualquier ampliación requiere requisitos y pruebas específicos.
