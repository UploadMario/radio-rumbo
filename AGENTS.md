# Radio Rumbo — instrucciones para agentes

## Alcance

Mantén Radio Rumbo como un monolito PHP MVC server-rendered, seguro, mantenible y compatible con hosting compartido DonWeb. Prioriza estabilidad, accesibilidad y autonomía del personal autorizado. No inventes datos institucionales ni implementes funciones fuera del producto acordado.

## Arquitectura

- `public/` es el único document root; la lógica vive en `app/`, `config/`, `database/`, `resources/` y `src/`.
- Conserva PDO, MariaDB/MySQL, Composer, CSS/JavaScript propios y Vite. No introduzcas frameworks, SPA, microservicios o dependencias innecesarias.
- Mantén separados controladores, modelos, servicios, validadores, middleware y vistas.
- Usa `ProgramScheduleService` para la programación y los servicios de logging/auditoría sin registrar secretos.

## Seguridad y datos

- Toda operación administrativa valida sesión, rol, entrada y CSRF cuando cambia estado; logout es `POST + CSRF`.
- Conserva sesiones seguras, hash de contraseñas, rate limiting, escape contextual y consultas PDO preparadas.
- Los uploads deben validar extensión, MIME real, tamaño, dimensiones y nombre; almacénalos fuera de rutas ejecutables.
- Separa `radio_rumbo` (desarrollo), `radio_rumbo_e2e` (pruebas) y producción. Nunca ejecutes pruebas destructivas contra una base existente.
- No modifiques `.env`, credenciales, permisos globales, bases reales, autenticación o roles sin autorización explícita.

## Experiencia y compatibilidad

- Conserva la identidad visual, el reproductor global y la compatibilidad desktop/tablet/móvil.
- Usa HTML semántico, foco visible, contraste, etiquetas accesibles y `prefers-reduced-motion`.
- Organiza cada vista por secciones semánticas y conserva nombres de clases/componentes predecibles; extrae estilos compartidos solo cuando exista reutilización real.
- Comprueba visualmente alineación, jerarquía, estados interactivos y proporciones en móvil, tablet y escritorio; no uses Playwright como sustituto de la revisión visual.
- Mantén `public/` como raíz de despliegue y no expongas código interno, SQL, pruebas, logs o secretos.
- El portal público utiliza `src/styles/public-foundation.css` como base única de composición; no reintroduzcas un CSS heredado ni apiles otro sistema visual sin migrar primero sus referencias y validar la cascada.

## Arquitectura de información y criterio visual permanente

- Antes de añadir o modificar un componente, comprueba que tenga una responsabilidad clara, que no duplique información útil y que su presencia mejore una tarea real. No confundas refinamiento visual con sumar colores, tarjetas, botones, textos, efectos o animaciones.
- La navegación audiovisual tiene una única entrada principal: `En vivo` conduce a la experiencia de video y audio; no mantengas un botón independiente de `Señal` en el encabezado salvo que adquiera una función distinta y comprobable.
- Conserva el reproductor global solo cuando aporte control persistente durante la navegación. Coordina sus acciones con Home y En vivo para evitar estados simultáneos o repetición de la misma tarjeta del programa actual.
- Destaca las próximas emisiones sin repetir el programa actual en varios bloques completos. Mantén repeticiones únicamente cuando resuelvan navegación, accesibilidad o control persistente.
- Audita cada componente por necesidad, jerarquía, claridad de acciones, redundancia, composición, tipografía, contraste, iconografía, imágenes, estados vacíos, responsive, movimiento, rendimiento y mantenibilidad antes de rediseñarlo.
- Contrasta patrones de medios y radios digitales establecidos —por ejemplo Radio 15-50, RPP, Radio Nacional, IRTP Play y Onda Cero— como referencia de organización y usabilidad, sin copiar sus interfaces, identidad ni recursos. Prioriza una experiencia clara para una audiencia multigeneracional.

### Reglas permanentes de simplificación y consistencia

- Conserva únicamente controles audiovisuales con utilidad real en el dispositivo actual. No dupliques reproducción, volumen, información del programa ni accesos a `En vivo` entre el reproductor, Home y En vivo; elimina paneles redundantes como el de «Más detalles» cuando no aporten una tarea distinta.
- Todo diálogo o panel que necesite cierre debe usar un botón de icono `X` centrado, con área táctil suficiente y nombre accesible; no combines innecesariamente el icono con el texto «Cerrar».
- Diferencia visual y semánticamente información estática, enlaces, botones, indicadores de estado y controles interactivos. Elimina etiquetas decorativas cuando el encabezado ya comunica la misma información.
- Revisa contraste entre fondos, etiquetas, botones e indicadores en todos sus estados. Mantén alineación óptica de iconos y texto, además de la alineación geométrica definida por CSS.
- Usa componentes compartidos con variantes coherentes para botones, tarjetas, alertas, estados y multimedia; no soluciones cada defecto con overrides aislados ni añadas elementos para aparentar complejidad.
- El footer debe conservar el logotipo real sin repetir su eslogan, mostrar cada frecuencia una sola vez, evitar indicadores que parezcan botones y organizar las redes sociales en una cuadrícula responsive con iconos oficiales de Phosphor y enlaces no duplicados.
- Aplica estos criterios al portal público y al panel administrativo, manteniendo estados vacíos, responsive, `prefers-reduced-motion`, accesibilidad y funcionalidad existentes.

## Calidad y ejecución

- Inspecciona `git status --short` antes de editar y preserva todos los cambios locales.
- Ejecuta las validaciones pertinentes: `composer validate --strict`, `composer test`, `composer analyse`, `composer lint`, `npm run build` y Playwright cuando exista un entorno E2E aislado.
- Distingue resultados aprobados, fallidos, omitidos y bloqueados; no declares una prueba ejecutada sin evidencia.
- Usa PHP 8.4 como objetivo sin elevar automáticamente requisitos de Composer.

## Git y entrega

- Trabaja exclusivamente en la rama `main` durante la consolidación del entorno de desarrollo. No crees ramas adicionales ni pull requests en esta etapa.
- Conserva la identidad Git legítima del propietario; agrupa implementación, correcciones, pruebas y documentación relacionadas en unidades significativas.
- Realiza commits selectivos con mensajes Conventional Commits en español únicamente cuando la unidad esté validada; evita commits por cambios menores.
- No reescribas el historial y no utilices force-push.
- Realiza pushes incrementales únicamente cuando estén autorizados y validados.
- No hagas despliegues sin autorización explícita.
- Evita cambios ajenos al alcance y comandos destructivos.
- Al finalizar informa archivos modificados, validaciones reales, bloqueos y pendientes.

## Flujo incremental 04E.2

- Trabaja en unidades pequeñas, coherentes y verificables.
- Valida, documenta y revisa cada unidad antes de consolidarla.
- Usa staging selectivo y commits Conventional Commits descriptivos; no publiques cambios sensibles mientras falten pruebas esenciales.
- Tras cada commit autorizado, inspecciona los commits salientes respecto a `origin/main` antes de publicar.
- Continúa con el siguiente objetivo independiente sin repetir auditorías ya cerradas.

## Alcance 04E.1

- Facebook oficial es la fuente institucional pública vigente; no habilites RSS, RSS2JSON ni scraping sin autorización verificable.
- El CRUD de noticias se conserva, pero su exposición pública queda deshabilitada hasta autorización específica.
- La matriz de roles acordada está en `docs/product/permissions-matrix.md`; cualquier rol Editorial debe validarse en servidor y con pruebas antes de habilitarse.
- No ejecutes migraciones, seeders nuevos ni cambios de credenciales durante la reconciliación documental.
