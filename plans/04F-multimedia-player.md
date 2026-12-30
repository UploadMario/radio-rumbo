# Radio Rumbo — Fase 04F: multimedia y reproductor

## Unidad 04F.0–04F.1

Fecha de inicio: 2026-12-17
Estado: implementación inicial validada públicamente; pendiente de validación E2E autenticada.

## Correcciones 04G

- El gestor de banners importa explícitamente `BannerValidator`, exige imagen local o HTTPS para publicar y usa el texto editorial como `alt` público.
- Las acciones administrativas comunican fallos como errores y no como éxitos.
- `ProgramService` rechaza una carátula si `program_profiles` no está disponible, evitando confirmar una operación incompleta.
- `database/migrate-local.php` comprueba y prepara `program_profiles`, la relación con `programs` y su índice de forma idempotente; la aplicación requiere respaldo y autorización separada.

### Diagnóstico confirmado

- `TeamService` conserva la referencia fotográfica cuando una edición no incluye una nueva carga y elimina/reemplaza archivos únicamente después de persistir el registro. `ImagePolicy` pertenece a `App\Services`; no se confirmó una excepción de importación.
- `tests/e2e/team-media.spec.js` cubría creación y respuesta HTTP, pero no cubría edición sin nueva imagen, reemplazo ni eliminación explícita. La brecha era de regresión, no una causa demostrada en producción.
- La identidad multimedia persistente se modela en `program_profiles`, una tabla aditiva que permite compartir carátula entre varias emisiones y conserva el logotipo como fallback. La migración es idempotente y permanece protegida para ensayo E2E; no se ejecuta sobre una base habitual sin respaldo y autorización.
- El reproductor flotante mostraba controles secundarios en la barra y no tenía una vista expandida ni una reserva de desplazamiento suficiente para su estado ampliado.

### Implementación de esta unidad

- Se añadió un panel expandido accesible (`aria-expanded`, `aria-controls`, cierre visible, Escape y restauración de foco) para consultar programa, conductor, horario, próximo bloque y acciones de programación/En vivo.
- La apertura del panel no inicia audio. El botón interno reutiliza el control de reproducción existente y mantiene el volumen, la coordinación audio/video y `prefers-reduced-motion`.
- Se añadió reserva de scroll para que el reproductor fijo y el panel no oculten el contenido enfocado; el layout móvil reduce los controles secundarios sin comprimir la información principal.
- Se amplió la prueba del reproductor para apertura/cierre, foco, Escape y ausencia de reproducción automática.
- Se amplió `team-media.spec.js` para cubrir edición sin cambio de imagen, reemplazo, respuesta HTTP y eliminación explícita, manteniendo la limpieza identificable de fixtures.
- Se incorporó identidad multimedia persistente para programación: `ProgramProfile`, política `programs`, carga multipart tradicional desde el panel, vista previa segura y referencias en Home, Programación, En vivo y reproductor. Si el esquema aún no está migrado, el comportamiento anterior continúa con el logotipo institucional.

### Validación y pendientes

- Sintaxis PHP, PHPUnit, PHPStan, PHPCS, Composer y Vite ya fueron ejecutados en este ciclo.
- `player.spec.js` y la regresión pública se ejecutaron con Playwright en móvil, tablet y escritorio.
- `team-media.spec.js` queda pendiente de una ejecución explícita contra `radio_rumbo_e2e`; no se habilita contra la base habitual.
- Las capturas antes/después se conservan fuera del repositorio en la carpeta de revisión indicada abajo.

### Resultados de esta sesión (2026-12-17)

- `npm run build`: correcto; se regeneraron `public/assets/dist/assets/main.css` y `main.js`.
- PHPUnit: **102 pruebas / 203 aserciones aprobadas** con PHP 8.4.27.
- PHPStan nivel 6: **0 errores**.
- PHPCS y `composer validate --strict`: aprobados.
- Playwright del reproductor: **18/18 aprobadas** en móvil, tablet y escritorio, incluida apertura/cierre, Escape, foco y ausencia de reproducción automática.
- Playwright público: **60/60 aprobadas** en los tres viewports.
- Capturas persistentes generadas fuera del repositorio en `C:\Users\doger\AppData\Local\RadioRumbo\radio-rumbo-04f-review-2026-12-17\` (`home-mobile-after.png`, `home-mobile-player-expanded-settled.png`, `programacion-tablet-after.png`, `en-vivo-desktop-after.png`).
- `team-media.spec.js` no se ejecutó: el lanzador no tenía una configuración demostrable de `APP_ENV=e2e`/`DB_DATABASE=radio_rumbo_e2e` en este contexto y la prueba realiza escrituras CRUD; se conserva el bloqueo para evitar tocar la base habitual.
- Comparación visual: las referencias 04E se conservan en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e8-review\`; las capturas posteriores de esta unidad están en la carpeta 04F indicada arriba. La vista expandida mantiene contraste, acciones de 44 px y el contenido principal fuera de la barra fija.

### Decisiones para el siguiente ciclo

- Ensayar la migración aditiva en MariaDB temporal antes de habilitar el flujo en una base habitual; la aplicación detecta la ausencia del esquema y mantiene compatibilidad hacia atrás.
- Mantener `MediaImageService` como única entrada de procesamiento y no almacenar rutas administrables sin validación de pertenencia.

## Actualización de cierre técnico (2026-12-17)

- Se corrigió un error de integración que impedía resolver `ProgramProfile` desde `ProgramService` y se rechazaron identificadores de perfil inexistentes antes de cualquier escritura. `ProgramValidator` también limita el texto alternativo a 180 caracteres.
- Se corrigió la legibilidad del nombre del programa en la barra compacta: las reglas heredadas de `legacy-public.css` imponían `white-space: nowrap`; el componente ahora permite envolver el nombre en móvil sin alterar el panel expandido.
- La edición de una programación conserva la carátula compartida cuando no hay nueva carga y permite actualizar su texto alternativo sin crear archivos adicionales; la sustitución y retirada siguen eliminando físicamente solo referencias propias no compartidas.
- El volumen permanece deliberadamente en el panel expandido en el modo compacto móvil/tablet; las pruebas ahora abren el panel antes de modificarlo y verifican foco, persistencia y geometría del flujo real.
- Vite se recompiló con los recursos fuente actuales.

### Validación ejecutada

- `composer validate --strict`: correcto.
- PHPUnit: **103 pruebas / 205 aserciones**, correcto.
- PHPStan nivel 6: **0 errores**, correcto.
- PHPCS: correcto.
- `npm run build`: correcto.
- `git diff --check`: correcto.
- Playwright del reproductor: **18/18** en móvil, tablet y escritorio, incluida la barra compacta, panel expandido, volumen, foco, Escape y ausencia de autoplay.
- Playwright público: **60/60** en los tres proyectos configurados.
- Las pruebas administrativas de escritura (`team-media.spec.js`) siguen pendientes de una ejecución con `APP_ENV=e2e` y `DB_DATABASE=radio_rumbo_e2e` demostrables; no se ejecutaron contra la base habitual.

### Evidencia visual persistente

- Índice: `C:\Users\doger\AppData\Local\RadioRumbo\radio-rumbo-04f-review-2026-12-17\index.html`
- Informe: `C:\Users\doger\AppData\Local\RadioRumbo\radio-rumbo-04f-review-2026-12-17\visual-report.md`
- ZIP: `C:\Users\doger\AppData\Local\RadioRumbo\radio-rumbo-04f-review-2026-12-17.zip`
- El paquete contiene 48 capturas públicas (viewport y página completa en 390, 768, 1280 y 1440) y 20 capturas de reproductor/header/footer. No contiene credenciales, cookies, `.env`, SQL ni datos privados. La aprobación estética y las capturas administrativas autenticadas siguen pendientes de revisión humana/entorno E2E aislado.

## Aceptación técnica 04F.0–04F.1 (2026-12-18)

- La inspección de estilos computados confirmó que la regla heredada `.player-station img { display: none; }` eliminaba la carátula móvil y hacía que el texto ocupara la columna de 40 px. Se corrigió haciendo explícita la carátula visible en el breakpoint compacto; el área textual ahora mide 206 px en 390 px, la etiqueta completa es visible y el nombre admite dos líneas.
- Migración temporal: sobre un esquema anterior se ejecutó dos veces la migración de `program_profiles`; la relación quedó creada una sola vez. Se asociaron dos emisiones a un perfil compartido, tres perfiles tuvieron carátulas distintas y una emisión quedó sin carátula para comprobar el fallback. Las tres imágenes respondieron HTTP 200 con MIME `image/png`.
- `team-media.spec.js` ejecutó **3/3** contra MariaDB 10.4.32 temporal y una cuenta Super Admin ficticia única; cubrió creación, edición sin reemplazo, reemplazo, respuesta HTTP y eliminación de la imagen.
- Se generó un paquete nuevo, sin reutilizar el anterior: `C:\Users\doger\AppData\Local\RadioRumbo\radio-rumbo-04f-acceptance-2026-12-17\` y su ZIP homónimo. Incluye 80 PNG, con viewports 320, 390, 768, 1280 y 1440; contiene capturas públicas, reproductor expandido y superficies administrativas autenticadas representativas.
- No se modificaron `radio_rumbo`, credenciales, `.env` ni servicios preexistentes. Los datadirs, procesos, sesiones y archivos temporales propios fueron eliminados.

### Estado de aceptación

- PHPUnit, PHPStan, PHPCS, Composer validate, Vite, Playwright público y Playwright del reproductor permanecen aprobados.
- La cobertura administrativa multimedia de Equipo está aprobada en entorno temporal. La cobertura autenticada de Noticias, Programación, Banners y Avisos aún requiere escenarios específicos antes de declarar cierre funcional absoluto.

## Unidad 04F.2 — sistema de diseño y reflow (2026-12-18)

### Correcciones implementadas

- Se eliminó el recorte global de `html`, `body` y `.site-main`. El ancho se corrige en el componente que lo provoca, de modo que un overflow futuro no quede oculto para el usuario ni para las pruebas.
- A 320 px el encabezado conserva las acciones «En vivo» y «Menú»: el texto del enlace se oculta visualmente solo en el ancho extremo, mantiene su nombre accesible y el botón termina dentro del viewport.
- El margen por defecto de `body` se normalizó para el shell administrativo; el login ya no crea 8 px de desplazamiento lateral ni un documento de 328 px.
- El estado vacío de Programación ocupa todas las columnas de la línea de tiempo en lugar de quedar comprimido en la primera celda.
- Se consolidó el vocabulario de acciones compartidas (`primary`, `secondary`, `tertiary`, `link`, `icon-only` y `danger`), conservando `admin-soft` y `btn-danger-soft` como alias compatibles. Las acciones administrativas primarias tienen ahora color y contraste explícitos.
- La comprobación E2E de reflow mide tanto `documentElement.scrollWidth` como `body.scrollWidth` y verifica que el botón de menú no quede fuera de pantalla.

### Fundamento técnico

La solución sigue Modern Web Guidance y Web Design Guidelines: no se usa `overflow` para ocultar defectos, los elementos flexibles pueden encogerse dentro de su contenedor, se preservan nombres accesibles al reducir contenido visual y se mantiene un objetivo táctil de al menos 44 px. La variante de estado vacío usa una columna explícita para conservar lectura lineal en móvil.

### Validación y evidencia

- `npm run build`: correcto; se regeneraron `public/assets/dist/assets/main.css` y `admin.css`.
- Playwright público: **63/63 aprobadas**, incluidos reflow a 320 px, contraste, foco, login administrativo, estado vacío de programación y navegación.
- Playwright del reproductor: **18/18 aprobadas** en móvil, tablet y escritorio después de retirar el recorte global; reproducción, navegación, panel expandido, volumen, foco y estados deterministas permanecen operativos.
- Medición directa Chromium a 320 px: público `documentElement/body = 320`, botón de menú `right = 304`; login `documentElement/body = 320`, tarjeta `x = 24`, `right = 296`.
- Capturas actuales (fuera de Git): `C:\Users\doger\AppData\Local\RadioRumbo\radio-rumbo-04f2-review-2026-12-18\`. El `manifest.json` contiene 35 recorridos (seis páginas públicas y login administrativo) en 320, 390, 768, 1280 y 1440 px, con captura de viewport y página completa; total: 70 PNG.
- Se inspeccionaron manualmente capturas de Home y login a 320 px. No se modificaron bases, credenciales, `.env`, servicios ni módulos PHP.

### Pendientes

- La validación autenticada completa de todos los módulos administrativos continúa dependiendo del entorno E2E aislado y no se declara ejecutada en esta unidad.
- La revisión humana debe confirmar proporciones y preferencias estéticas sobre el paquete visual; las pruebas automáticas no sustituyen esa aprobación.

## Unidad 04F.2 — segundo lote: componente multimedia administrativo (2026-12-18)

### Implementación

- Se extrajo `resources/views/admin/partials/media-field.php` como componente compartido para Noticias, Programación, Equipo y Banners. Centraliza etiqueta, ayuda, errores accesibles, previsualización, estado disponible y retirada explícita cuando el módulo la admite.
- Las cuatro vistas conservan el envío tradicional `multipart/form-data` con el campo `image`; no se añadieron endpoints de carga ni se alteraron los servicios de persistencia.
- Las previsualizaciones se restringen a rutas públicas permitidas (`/uploads/...`, `/assets/...`) o a URLs HTTPS; se descartan valores con rutas internas o traversal antes de renderizarse.
- `src/scripts/admin.js` descubre todos los campos multimedia presentes e inicializa FilePond uno por uno, manteniendo `storeAsFile: true`, validación de tipo/tamaño, previsualización y el input HTML como fallback si JavaScript no carga.
- Se consolidaron los estilos del componente en `admin-forms.css` y se retiró la definición duplicada de `.admin-media-current` en `admin-system.css` para evitar conflictos de cascada.

### Criterios aplicados

- Modern Web Guidance: se mantiene el control nativo como fallback, etiquetas y `aria-describedby` explícitos, nombres de campo estables, límites de tamaño visibles y ausencia de rutas internas en la interfaz.
- Web Design Guidelines y Design Taste: una sola gramática de carga, estados claros, objetivos táctiles existentes y composición sobria; no se añadieron tarjetas decorativas ni dependencias nuevas.
- Professional/Editorial/Friendly: mensajes breves en español, contexto específico por módulo y separación entre información, advertencia y error.

### Validación ejecutada

- PHP 8.4.27: sintaxis correcta en el parcial y en los cuatro formularios.
- `npm run build`: correcto; `admin.css` y `admin.js` fueron regenerados con el descubrimiento múltiple de FilePond.
- `composer validate --strict`: correcto.
- PHPUnit: **103 pruebas / 205 aserciones**, aprobado fuera del aislamiento con autorización puntual.
- PHPStan nivel 6: **0 errores**, aprobado fuera del aislamiento con autorización puntual.
- PHPCS: aprobado fuera del aislamiento con autorización puntual.
- `git diff --check`: sin errores; permanecen únicamente advertencias CRLF propias de Windows.
- Playwright público: se intentó ejecutar `tests/e2e/public.spec.js`; el servidor PHP inició, pero el proceso del navegador no entregó resultados y se detuvo tras el tiempo de espera operativo. No se declara Playwright aprobado en esta sesión.
- La regresión administrativa autenticada no se ejecutó: el componente no debe probarse contra `radio_rumbo` y no se inició una MariaDB temporal en este ciclo. Los antecedentes 150/150 y 54/54 corresponden a ejecuciones anteriores, no a esta sesión.

### Evidencia persistente

- Paquete consolidado: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f2-consolidated-2026-12-18\`.
- Índice: `index.html`; informe: `visual-report.md`; manifiesto: `manifest.json`.
- ZIP: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f2-consolidated-2026-12-18.zip`.
- El ZIP contiene 101 archivos entre capturas públicas, administrativas temporales, reproductor, componentes y seis comparaciones antes/después. Se verificó que no incluye credenciales, cookies, `.env`, SQL, respaldos ni logs.

### Estado

- La consolidación del sistema visual y del componente multimedia queda implementada y validada estáticamente.
- La aceptación autenticada final y la revisión humana de las nuevas capturas quedan pendientes de un entorno temporal accesible; no se modifica ninguna base institucional.

#### Ajuste de seguridad posterior

- Se rechazaron también segmentos `..` en previsualizaciones bajo `/assets/`; la regresión unitaria cubre ahora esa variante de traversal.
- La comprobación final mantuvo **105 pruebas / 212 aserciones**, PHPStan sin errores, PHPCS con código 0 y `git diff --check` sin errores.

## Cierre de aceptación 04F.2 (2026-12-18)

### Correcciones verificadas

- Se corrigieron las rutas de inclusión del parcial multimedia compartido en Banners, Noticias, Programación y Equipo; los cuatro formularios vuelven a renderizar el campo `image` sin advertencias PHP.
- Las previsualizaciones existentes admiten únicamente rutas públicas permitidas (`/uploads`, `/assets` sin traversal y el endpoint privado autorizado de portadas); no se exponen rutas internas.
- Se configuró `base: '/assets/dist/'` en Vite para que FilePond y sus plugins se resuelvan desde la ruta publicada. La comprobación de navegador confirmó `multipart/form-data`, `storeAsFile`, previsualización FilePond, fallback HTML y ausencia de errores de consola en los cuatro formularios.

### Validación ejecutada

- PHPUnit: **105 pruebas / 212 aserciones**, aprobado.
- PHPStan nivel 6: **0 errores**, aprobado.
- PHPCS (`composer lint`): código 0.
- `composer validate --strict`: aprobado.
- Vite: compilación correcta; se regeneraron los bundles necesarios de FilePond, Splide y la aplicación.
- `git diff --check`: sin errores; solo avisos CRLF propios de Windows.
- Playwright autenticado completo: **156/156 aprobadas** sobre la instancia MariaDB temporal aislada `radio_rumbo_e2e` (ejecución real previa a la generación de evidencias).

### Evidencia visual nueva

- Paquete público y componentes: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f2-acceptance-2026-12-18-v3\`.
- Índice: `index.html`; informe: `visual-report.md`; manifiesto: `manifest.json`; **68 PNG** nuevos en 320, 390, 768 y 1440 px.
- ZIP: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f2-acceptance-2026-12-18-v3.zip`.
- El intento de regenerar capturas autenticadas no pudo completarse porque la instancia temporal se detuvo y no volvió a arrancar; no se reinicializó, no se tocó ninguna base preexistente y no se reutilizaron PNG de paquetes anteriores como evidencia nueva.

### Estado y limitaciones

- No se modificaron `radio_rumbo`, `.env`, credenciales, dependencias declaradas ni archivos institucionales.
- El paquete nuevo contiene únicamente capturas públicas/componentes; la evidencia administrativa autenticada queda pendiente de una instancia temporal MariaDB arrancable. La regresión funcional 156/156 sí está registrada con evidencia de ejecución.
- El proceso y datadir temporales propios fueron detenidos y eliminados tras comprobar que no quedaban puertos escuchando; el resto del repositorio y sus cambios locales se conserva sin staging ni commits.

## Unidad 04F.3 — navegación e identidad visual (2026-12-18)

### Implementación

- El CTA del encabezado ahora se presenta como **Señal** y conserva un nombre accesible explícito; la ruta principal **En vivo** mantiene su función de navegación, evitando dos controles visualmente idénticos con la misma promesa.
- El menú colapsado posiciona su panel respecto del header real, limita su altura al viewport y permite desplazamiento interno sin overflow horizontal. Al abrirse mediante Enter o Espacio enfoca el primer enlace; Escape cierra y devuelve el foco al botón.
- Los avisos públicos distinguen información, advertencia, evento y aviso urgente mediante icono, etiqueta textual, superficie y semántica (`status` para estados informativos y `alert` únicamente para urgencias). La vigencia y administración de avisos no cambiaron.

### Criterios aplicados

Modern Web Guidance recomienda conservar una sola estructura semántica de navegación, `aria-current`, foco visible, áreas táctiles amplias y un panel limitado al viewport. Design Taste y Web Design Guidelines orientaron la diferenciación por jerarquía y no solo por color, además de respetar `prefers-reduced-motion`.

### Validación

- Playwright público: **68/68 aprobadas, 1 omitida por alcance de viewport**, después de corregir un overflow real causado por el texto largo del CTA a 375 px.
- Vite: compilación correcta.
- Capturas nuevas: **86 PNG** en 320, 390, 768, 1280 y 1440 px.
- Índice: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f3-review-2026-12-18\index.html`.
- ZIP: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f3-review-2026-12-18.zip`.
- Se verificó visualmente header, menú abierto/cerrado, reproductor y avisos presentes. Los estados de aviso urgente y sin avisos requieren fixtures E2E aislados; no se alteró ninguna base.

### Pendientes

- Ejecutar validación autenticada y capturas administrativas multimedia cuando exista una MariaDB temporal arrancable.
- Capturar explícitamente un aviso `urgent` y un estado sin avisos en el entorno descartable, sin modificar `radio_rumbo`.

#### Ajuste posterior de contraste del menú

- La inspección de la captura a 390 px mostró contenido del hero perceptible bajo el panel móvil por el fondo translúcido heredado. Se hizo el fondo del menú opaco y se conservó la sombra de separación; no se ocultó overflow global.
- Vite se recompiló y la regresión acotada de navegación móvil quedó en **2/2 aprobadas** (apertura por teclado, foco y Escape).

## Unidad 04F.4 — Home audiovisual y priorización de programación (2026-12-19)

### Implementación

- El hero de Home diferencia ahora el estado operativo del programa (`En emisión ahora` / `Próxima emisión`) y conserva la carátula, nombre, horario y conductor sin repetir la línea secundaria «Luego».
- `ProgramScheduleService` expone una colección `featured_schedule` coherente para Home: primero el programa en emisión, después la próxima emisión y luego los espacios futuros del día, con un fallback acotado cuando no hay emisiones activas. La lógica usa los registros existentes y no inventa horarios ni contenido.
- La sección de programación de Home muestra hasta cuatro elementos priorizados por contexto, en lugar de repetir sin criterio toda la parrilla diaria.
- La tarjeta del hero adopta una composición de dos columnas en escritorio y una adaptación compacta en móvil; el estado actual se presenta como indicador textual y visual accesible.
- Se añadió una prueba unitaria que comprueba que la programación destacada comienza por la emisión actual y la siguiente.

### Criterios aplicados

Modern Web Guidance y Web Design Guidelines orientaron la jerarquía semántica, la legibilidad responsive y la reducción de información duplicada. Editorial y Storytelling se aplicaron para ordenar la secuencia «ahora → después → continuidad» sin convertir la Home en una tabla de programación. Design Taste priorizó una composición audiovisual equilibrada, con la carátula como ancla y sin tarjetas decorativas adicionales.

### Validación ejecutada

- PHPUnit: **106 pruebas / 213 aserciones**, aprobado con PHP 8.4.27.
- PHPStan nivel 6: **0 errores**, aprobado fuera del aislamiento restringido; se corrigió además el límite de fallback detectado por el análisis estático.
- PHPCS (`composer lint`): código 0.
- `composer validate --strict`: aprobado.
- Vite: compilación correcta; `public/assets/dist/assets/main.css` quedó sincronizado con los estilos fuente.
- Playwright público: **68 aprobadas y 1 omitida** por el alcance existente de viewport; la ejecución completa terminó sin fallos.
- `git diff --check`: código 0; únicamente avisos de normalización CRLF propios de Windows.

### Evidencia visual y limitaciones

- Se intentó generar un paquete nuevo de Home para 320, 390, 768, 1280 y 1440 px mediante el servidor local y Playwright. El servidor respondió `200` para `/`, pero el navegador de esta ejecución quedó bloqueado antes de producir las capturas; no se reutilizaron PNG de 04F.3 ni se declararon capturas nuevas.
- La revisión visual nueva queda pendiente de una ejecución local de Playwright que permita completar los PNG de viewport, página completa y componentes. La validación funcional y de compilación sí está completada.
- No se modificaron bases de datos, credenciales, `.env`, proveedores de audio/video ni contenidos administrados. No se hicieron commits ni push.

### Consolidación visual del rediseño audiovisual (2026-12-19)

- El hero se reorganizó como una composición audiovisual de dos columnas: el relato institucional y el estado de programación quedan a la izquierda; la señal de video, su descripción y el lower-third quedan agrupados en una columna multimedia explícita.
- Se eliminó la franja intermedia que repetía el próximo programa y una etiqueta genérica de noticias. La próxima emisión continúa disponible en la programación destacada y la información editorial conserva su sección propia.
- Las noticias de Home adoptan una estructura editorial real: imagen 16:9 cuando existe, metadatos de categoría/fecha agrupados, titular, resumen y acción; las publicaciones sin imagen usan una variante textual sin reservar un hueco visual.
- Los banners `home_hero` dejan de presentarse como miniaturas 160×110: respetan 16:9 con una superficie editorial amplia, mientras `home_middle` conserva una composición más contenida. Los enlaces y el carrusel existente no cambian.
- Se retiraron las reglas CSS huérfanas de `.broadcast-now` tras retirar ese bloque redundante.
- El iframe TEVE de Home deja de cargarse de forma diferida: al formar parte del hero audiovisual, utiliza `loading="eager"` para evitar que el bloque principal aparezca vacío mientras el visitante ya está en la primera pantalla.
- `tests/e2e/public.spec.js` incorpora una regresión para la presencia de la columna audiovisual, el `loading` del iframe, la ausencia de la línea redundante y el límite de cuatro elementos destacados.

Los criterios de Modern Web Guidance aplicados fueron `css-layout`, `responsive-design` y `card`: grid con tracks intrínsecos, `minmax()`, `aspect-ratio` para reservar espacio de imágenes, `overflow: clip` solo en marcos visuales y adaptación por contenido. Design Taste orientó una sola idea por bloque, bordes equilibrados y microinteracción discreta; Editorial y Storytelling guiaron la secuencia «señal → emisión → noticias».

#### Validación de la consolidación

- PHP de la vista: sintaxis correcta.
- PHPUnit: **106 pruebas / 213 aserciones**, aprobado.
- PHPStan nivel 6: **0 errores**, aprobado.
- PHPCS: aprobado.
- `composer validate --strict`: aprobado.
- Vite: compilación correcta; `main.css` regenerado (**72.43 kB**, gzip **14.37 kB**).
- `git diff --check`: sin errores; permanecen únicamente avisos CRLF del checkout Windows.

#### Bloqueo de evidencia visual

Se intentó reutilizar el mismo flujo `playwright.config.js` y el servidor integrado PHP para generar Home en 320, 390, 768, 1280 y 1440 px. En esta ejecución `Test-NetConnection 127.0.0.1:3306` devolvió `False`: MariaDB local no estaba escuchando. El servidor aceptó `/`, pero la petición quedó esperando la conexión de la aplicación hasta agotar el tiempo; por eso no se produjeron capturas nuevas. No se reutilizaron PNG anteriores ni se alteró la base. Para completar las evidencias, el propietario debe iniciar MariaDB local y repetir el comando de Playwright con `E2E_PORT` libre.

## Aceptación visual 04F.4 — intento controlado (2026-12-19)

### Comprobaciones de solo lectura

- PHP 8.4.27 y `pdo_mysql` están disponibles.
- `database/schema.sql` es legible y contiene las tablas esperadas (`settings`, `news`, `program_profiles`, `programs`, `team_members`, `banners`, `urgent_notices`, `contact_messages` y `audit_logs`).
- No se ejecutaron consultas de escritura, migraciones ni seeders.
- La conectividad real a MariaDB falló: `Test-NetConnection 127.0.0.1 -Port 3306` devolvió `False`.

### Regresión pública

Se ejecutó el lanzador Playwright con PHP 8.4.27 en el puerto 8100. El servidor aceptó la solicitud, pero el arranque de Home produjo exactamente:

`PDOException: SQLSTATE[HY000] [2002] ... el host conectado no ha podido responder` en `app/Core/Database.php:39`, seguido por `Maximum execution time of 30 seconds exceeded`.

Por tanto, la regresión pública de Home y la captura visual no se consideran ejecutadas en esta sesión.

### Estado de capturas

No se generó ZIP nuevo ni se reutilizaron capturas anteriores como evidencia posterior a estos cambios. Quedan pendientes las capturas de página completa y componentes en 320, 390, 768, 1280 y 1440 px, junto con la inspección humana solicitada.

## Aceptación visual 04F.4 — evidencia nueva (2026-12-19)

### Conectividad y esquema efectivo

- La comprobación desde el contexto normal de PowerShell confirmó acceso TCP y PDO a MariaDB en `127.0.0.1:3306` con PHP 8.4.27.
- La conexión de solo lectura confirmó `SELECT DATABASE() = radio_rumbo`.
- El esquema efectivo contiene `news.image_path`, `news.image_alt` y las columnas de banners requeridas, pero no contiene `program_profiles` ni `programs.program_profile_id`, aunque ambas estructuras figuran en `database/schema.sql`. No se aplicaron migraciones ni se modificó la base.

### Correcciones verificadas

- La regresión pública ya no presupone que el iframe TEVE siempre esté disponible: acepta el iframe o su fallback local, manteniendo la validación de `loading="eager"` cuando el proveedor responde.
- La comprobación de contraste de las acciones de Noticias estabiliza las transiciones antes de medir el color realmente renderizado. El estilo de las acciones utiliza contraste oscuro sobre superficie clara y conserva la interacción existente.

### Validación ejecutada

- Playwright público: **71 pruebas aprobadas y 1 omitida** (72 escenarios totales), en mobile, tablet y desktop; código de salida 0.
- Vite: compilación correcta; `main.css` regenerado (**72.43 kB**, gzip **14.37 kB**).
- No se ejecutaron migraciones, seeders, escrituras SQL ni pruebas administrativas autenticadas.

### Evidencia visual nueva

- Carpeta persistente fuera del repositorio: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f4-acceptance-2026-12-19\`.
- Incluye **40 PNG nuevas**: viewport, página completa y componentes de Home para 320, 390, 768, 1280 y 1440 px, además de `index.html` y `visual-report.md`.
- ZIP: `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04f4-acceptance-2026-12-19.zip` (**12,767,620 bytes; 42 entradas**).
- Se inspeccionaron directamente las capturas de página completa de 390 y 1440 px. La Home muestra hero audiovisual, programación, noticias, banners, CTA y reproductor flotante; el contenido TEVE puede variar según disponibilidad del proveedor.

### Estado y límites

La evidencia funcional y visual nueva queda disponible para revisión humana. 04F.4 no se declara aprobación estética automática: el esquema local debe reconciliarse en una intervención autorizada y la regresión administrativa sigue pendiente de su entorno aislado. 04F.5 no se inició.

## Recursos WLP para validación privada (2026-12-19)

- `C:\Users\doger\Pictures\WLP.zip` se utilizó exclusivamente como fuente de fixtures visuales privados para desarrollo/E2E. Se seleccionaron ocho paisajes y se generaron copias WebP optimizadas fuera del repositorio, en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\wlp-04f4-assets\webp\`.
- La evidencia se obtuvo con una MariaDB temporal e independiente (`radio_rumbo_e2e`, puerto local 3337), ocho perfiles y ocho programas con carátulas. No se ejecutaron migraciones, seeders ni escrituras sobre `radio_rumbo`; la ausencia local de `program_profiles` permanece pendiente de una actualización autorizada.
- Se generaron 20 capturas nuevas de Home (página completa, hero, programación y reproductor) en 320, 390, 768, 1280 y 1440 px. El índice y el informe están fuera del repositorio en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\wlp-04f4-e2e-review\`; el paquete ZIP es `radio-rumbo-wlp-e2e-review.zip` en el mismo directorio de visualizaciones.
- Las condiciones publicadas por Xtrafondos indican uso personal/no comercial y reservan los derechos a sus titulares. Por ello, estos recursos no son contenido institucional, no deben publicarse en DonWeb ni incorporarse a Git, y deben eliminarse antes de cualquier despliegue. La eliminación debe limitarse a las rutas temporales creadas para esta validación, verificando su pertenencia.

## Refinamiento visual 04F.4.A (2026-12-20)

- Se corrigieron defectos concretos observados en la evidencia WLP: la etiqueta de programación ahora usa `--color-brand-dark`, la CTA tiene contraste oscuro sobre superficie clara y las cuatro emisiones destacadas muestran carátulas con dimensiones explícitas, texto alternativo y fallback institucional.
- El hero conserva una sola presentación principal del programa actual; el lower-third de «Ahora en cabina» se mantiene en En Vivo, pero no se repite dentro del video de Home. El reproductor global conserva solo la información esencial y ahora usa una carátula cuadrada de 56 px (48 px en móvil).
- La cuadrícula audiovisual mantiene dos columnas intrínsecas a 768 px y colapsa a una sola a 760 px. Se redujeron sombras de tarjetas y del bloque audiovisual a tokens contenidos.
- Las imágenes destacadas usan `width`/`height` y carga eager porque son solo cuatro recursos visibles dentro del bloque principal de Home; se evita así que las capturas o lectores encuentren tarjetas vacías antes de que el usuario se desplace.
- Se generó evidencia nueva en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\wlp-04f4a-e2e-review\`, con 20 PNG actuales, índice, informe y tres comparaciones antes/después. ZIP: `radio-rumbo-wlp-04f4a-e2e-review.zip` en el mismo directorio.
- Validación E2E privada: MariaDB temporal `radio_rumbo_e2e` confirmó 8 perfiles y 8 programas enlazados; Playwright produjo **15/15** capturas en mobile/tablet/desktop y una pasada posterior de **5/5** en desktop tras el ajuste de carga eager. No se tocó `radio_rumbo` ni se ejecutó migración local.
- Se aplicaron Modern Web Guidance (intrinsic grid, `aspect-ratio`, dimensiones nativas de imágenes, carga prioritaria para contenido visible, texto alternativo y `prefers-reduced-motion`) junto con Design Taste, Editorial, Premium y Web Design Guidelines. La evidencia sigue siendo técnica; la aprobación estética humana permanece pendiente.

## Refinamiento integral 04F.4.B (2026-12-23)

### Implementación

- Los banners públicos conservan su proporción completa mediante `object-fit: contain`, con una superficie neutra que evita recortar información comercial.
- Las acciones principales del reproductor flotante, controles de volumen y cierre del panel expandido utilizan una altura mínima de 44 px; en móvil se conserva la información esencial sin forzar controles fuera del viewport.
- Las carátulas secundarias de la programación se cargan de forma diferida y con prioridad baja; el contenido visible mantiene dimensiones estables.
- En En Vivo, las tarjetas de audio y Facebook dejan de forzar una altura idéntica cuando el contenido externo no ocupa todo el panel.
- El fallback del reproductor de video se expone como estado accesible (`role="status"`) y mantiene la explicación de disponibilidad.
- Se incorporó una regresión E2E que comprueba el `MIME` de las imágenes editoriales públicas y que los banners no se recorten.

### Evidencia privada nueva

- Se utilizó MariaDB temporal `radio_rumbo_e2e` en `127.0.0.1:3338`, con fixtures `[DEMO]` y recursos WLP fuera de Git. No se modificó `radio_rumbo`.
- Paquete consolidado: `C:\Users\doger\AppData\Local\RadioRumbo\04fb-review-20261223.zip`.
- Carpeta navegable: `C:\Users\doger\AppData\Local\RadioRumbo\04fb-review-20261223\index.html`.
- El paquete contiene 65 PNG nuevos (seis páginas, cinco viewports, página completa y viewport; Home incluye cinco estados del reproductor expandido), `manifest.json`, índice y `visual-report.md`. Se verificó que no contiene `.env`, SQL, respaldos, logs ni secretos.
- Se inspeccionaron capturas de Home, En Vivo, Programación, Equipo, Publicidad/Contacto y Noticias con imágenes reales. Las imágenes editoriales respondieron sin 404 después de colocar los fixtures en `storage/e2e/media/news`, que es el almacenamiento privado real del servicio.

### Validaciones y límites

- Captura Playwright privada: completada para las seis páginas en 320, 390, 768, 1280 y 1440 px; las capturas se generaron con animaciones deshabilitadas y se inspeccionaron directamente.
- El lanzador DPAPI no pudo iniciar desde este contexto por falta de `E2E_EDITORIAL_EMAIL`; no se ejecutó la suite administrativa autenticada ni se presentaron resultados históricos como nuevos.
- `npm run build`: aprobado tras los cambios de estilos. `git diff --check`: aprobado (con avisos CRLF propios del checkout Windows). La sintaxis PHP de las vistas modificadas y `composer validate --strict`/`composer lint` quedan documentados por la ejecución disponible; no se declaró una nueva pasada de PHPUnit/PHPStan en esta sesión.
- El MariaDB temporal, servidor PHP, fixtures y scripts de captura propios fueron detenidos/eliminados al finalizar; solo permanece el paquete de evidencias externo.
- 04F.4.B queda pendiente de aprobación visual humana. No se inició 04F.5, no se hicieron commits, push ni despliegues.

## Simplificación transversal 04F.4.B.1 (2026-12-23)

### Cambios implementados

- Se retiró del reproductor flotante el botón «Más detalles» y el panel expandido que duplicaba programa, volumen y accesos audiovisuales. El reproductor compacto conserva la carátula, estado de señal, programa, reproducción, volumen, reintento y acceso a video, según el espacio disponible.
- El cierre del video acoplado usa ahora únicamente el icono Phosphor `X`, centrado en un control de 44 px y con `aria-label` explícito.
- El diálogo de campaña institucional adopta el mismo patrón de cierre: icono Phosphor `X`, área táctil de 44 px, centrado óptico y nombre accesible, sin texto redundante dentro del botón.
- En En vivo se retiró la segunda acción «Escuchar en vivo» del bloque de audio: el hero conserva la acción principal y el reproductor global permanece como control persistente. El bloque inferior mantiene solo el estado de la señal, evitando dos controles simultáneos para la misma tarea.
- El footer dejó de repetir el eslogan incluido en el logotipo, eliminó los indicadores decorativos de señal y la segunda entrada de Publicidad y contacto. Las frecuencias aparecen una sola vez en una nota institucional.
- Las redes oficiales se presentan en una cuadrícula responsive de dos columnas que colapsa con el layout móvil; conserva los iconos oficiales de Phosphor y enlaces externos accesibles.
- Se añadieron a este documento y a `AGENTS.md` las reglas permanentes para distinguir información, enlaces, botones, estados y controles, evitar duplicaciones y reutilizar variantes compartidas.

### Validación de esta unidad

- PHP: sintaxis correcta en `floating-player.php` y `footer.php`.
- JavaScript: `node --check` correcto en `player.js`, `tests/e2e/player.spec.js` y `tests/e2e/public.spec.js`.
- La regresión E2E incluye ahora una comprobación de que En vivo expone una sola acción principal de escucha fuera del reproductor persistente.
- `npm run build`: aprobado; los recursos de `public/assets/dist/` quedaron regenerados con los cambios fuente.
- `composer validate --strict`: aprobado.
- `composer lint`: aprobado.
- `git diff --check`: sin errores; Git solo mostró avisos de normalización CRLF propios del checkout Windows.
- `composer test` y `composer analyse` quedaron bloqueados en este contexto porque `vendor/autoload.php` y `phpstan.neon` no son legibles desde el proceso aislado. No se presentan como ejecutados ni aprobados.

La revisión visual autenticada y la regresión E2E administrativa siguen pendientes de un entorno local con sus credenciales/servicios disponibles. No se modificaron bases, credenciales, `.env`, audio, TEVE ni se crearon commits.

## Reconstrucción integral de la presentación pública (2026-12-23)

### Alcance aplicado

- Se sustituyó la importación global de `legacy-public.css` por `src/styles/public-foundation.css`, una base pública única con tokens, contenedor, navegación, hero, tarjetas, programación, multimedia, banners, contacto, footer y responsive. Tras comprobar que no quedaban referencias funcionales, el archivo heredado fue retirado para evitar una segunda fuente visual.
- Se eliminaron etiquetas decorativas repetidas de Home y Publicidad/Contacto sin retirar información institucional ni acciones funcionales.
- En En Vivo se corrigió un defecto real observado en la captura móvil: el hero podía conservar una composición comprimida y el iframe no tenía una envolvente responsive explícita. El video ahora ocupa el ancho disponible, mantiene 16:9, no fuerza alturas mínimas y el layout móvil se apila de forma explícita. También se retiró el kicker redundante «La radio que se ve» del título de En Vivo.
- `tests/e2e/public.spec.js` incorpora una regresión específica para comprobar que En Vivo usa una sola columna a 390 px y que el iframe ocupa el ancho de su envolvente.
- Se mantuvieron PHP MVC, TEVE, audio, reproductor global, FilePond, Splide, seguridad y contenido administrado. No se inició la reconstrucción administrativa ni 04F.6.

### Evidencia visual

- Paquete externo generado con MariaDB temporal `radio_rumbo_e2e`, PHP 8.4 y capturas de seis páginas en 320, 390, 768, 1024, 1280 y 1440 px: `C:\Users\doger\AppData\Local\RadioRumbo\04f5-rebuild-review-20261223.zip`.
- Carpeta navegable: `C:\Users\doger\AppData\Local\RadioRumbo\04f5-rebuild-review-20261223\index.html` (208 PNG, página completa, viewport y componentes). Incluye comparaciones Home/En Vivo con el paquete anterior y no contiene secretos, SQL, cookies ni logs.
- La inspección directa confirmó la nueva composición de Home, Programación, Equipo y Publicidad/Contacto. En Vivo mostró el defecto móvil indicado y motivó la corrección CSS final. La regeneración completa posterior quedó bloqueada por una aserción de recuperación de InnoDB al reiniciar repetidamente la instancia temporal; no se tocó ninguna base habitual. La captura de corrección final queda pendiente de una única ejecución limpia del entorno temporal.

### Fundamento técnico

Las decisiones aplican criterios de composición y jerarquía de Design Taste, semántica y responsive de Web Design Guidelines y Modern Web Guidance: una sola base de estilos, `aspect-ratio` para medios, superficies diferenciadas sin etiquetas redundantes, controles táctiles y `prefers-reduced-motion`. No se añadieron dependencias ni se cambió el proveedor externo de video.

### Validaciones de esta intervención

- `npm run build`: aprobado; Vite regeneró los recursos compilados, incluido `main.css` (54.68 kB).
- PHP 8.4: sintaxis correcta en `resources/views/public/live.php`, `home.php` y `advertising-contact.php`.
- `node --check tests/e2e/public.spec.js`: aprobado.
- `composer validate --strict`: aprobado.
- `composer lint`: aprobado.
- `git diff --check`: sin errores; solo avisos de normalización CRLF propios de Windows.
- `composer test`: bloqueado en este contexto porque no se puede abrir `vendor/autoload.php` (código 2).
- `composer analyse`: bloqueado porque `phpstan.neon` no es legible desde este contexto (código 1).

Las correcciones quedan implementadas y los cambios locales se conservan sin commit, push ni despliegue. La aprobación estética humana sigue pendiente de revisar el paquete y de confirmar la captura posterior de En Vivo.

## Reconstrucción integral: evidencia final y correcciones observadas (2026-12-25)

- Se eliminó `src/styles/legacy-public.css` después de comprobar que no tenía referencias funcionales. La presentación pública queda centralizada en `src/styles/public-foundation.css` y en los componentes de página; no se agregó una capa de overrides sobre el CSS retirado.
- La inspección de las primeras capturas detectó dos regresiones concretas: el reproductor flotante había perdido `position: fixed`, `left: 50%`, `z-index` y `display: grid` al retirar el CSS heredado, y el hero de En Vivo podía conservar dos columnas en anchos estrechos. Se corrigieron en `src/styles/components/player.css` y `src/styles/pages/live.css`, respectivamente.
- El reproductor ahora conserva color de texto explícito para títulos y metadatos sobre su superficie oscura. Se preservan audio, video, controles, foco y el comportamiento sin autoplay.
- En el ajuste final de En Vivo se estableció `min-width: 0`/ancho completo para los hijos del hero y se desactivó el balanceo tipográfico del título en móvil; así el encabezado y el resumen no se comprimen ni parten palabra a palabra en 320–390 px. La comprobación de layout a 390 px devolvió 358 px para el panel, copia y resumen, sin overflow horizontal.
- Se retiraron kickers decorativos repetidos en Home, En Vivo, Noticias, Programación, Equipo y banners. Se mantuvieron titulares, estados, CTA y contenido institucional. Las tarjetas de noticias usan una rejilla editorial compartida; badges y CTA tienen variantes semánticas; se redujeron sombras excesivas.

### Evidencia generada y revisada

- Paquete actual: `C:\Users\doger\AppData\Local\RadioRumbo\04f5-final-review-20261225.zip`.
- Índice: `C:\Users\doger\AppData\Local\RadioRumbo\04f5-final-review-20261225\index.html`.
- Contiene 204 PNG (página completa, viewport y componentes) para Home, En Vivo, Noticias, Programación, Equipo y Publicidad/Contacto en 320, 390, 768, 1024, 1280 y 1440 px, más `manifest.json` e informe breve.
- Se inspeccionaron directamente, entre otras, `home-390-full.png`, `home-1440-full.png`, `en-vivo-390-full.png`, `programacion-768-full.png`, `equipo-1440-full.png` y `publicidad-contacto-390-full.png`. Las capturas finales muestran contenido demo identificable, carátulas y banners WLP privados, una sola columna real en En Vivo móvil, programación sin huecos y footer responsive. El video/iframe de terceros permanece sujeto a su disponibilidad externa.
- Los fixtures se cargaron únicamente en una MariaDB temporal `radio_rumbo_e2e` con `DEMO_SEED_MEDIA_DIR` apuntando al paquete WLP privado; se detuvieron el servidor PHP y MariaDB, se eliminaron el datadir temporal y las rutas `public/uploads/e2e/*` propias del proceso. No se tocó `radio_rumbo`, `.env`, credenciales ni producción.
- El ZIP no contiene `.env`, SQL, cookies, credenciales, logs ni respaldos.

### Validación final

- `npm run build`: aprobado después de las correcciones; `public/assets/dist/assets/main.css` quedó sincronizado.
- PHP 8.4: sintaxis correcta en las seis vistas públicas y `resources/views/partials/public-banner.php`.
- `node --check tests/e2e/public.spec.js`: aprobado.
- `composer validate --strict`, `composer lint` y `git diff --check`: aprobados.
- `composer test` sigue bloqueado en el contexto de Codex por `Cannot open bootstrap script "C:\\Projects\\radio-rumbo\\vendor\\autoload.php"` (código 2); `composer analyse` sigue bloqueado porque `phpstan.neon` no es legible (código 1). No se presentan como pruebas ejecutadas.
- La captura E2E temporal de esta sesión completó 204 PNG. No se ejecutó la regresión administrativa autenticada. 04F.6 no se inició y la aprobación visual humana continúa pendiente.

## Revisión estructural posterior a la auditoría 04F.5 (2026-12-25)

La auditoría posterior confirmó que la consolidación anterior todavía había dejado responsabilidades funcionales fuera de sus componentes:

- `hero-program-card` declaraba columnas sin `display: grid`; ahora la composición se activa en `pages/home.css` y la base compartida conserva únicamente `.program-summary`.
- `player.css` había perdido el tratamiento visual de `player-play`, `player-center`, `player-actions` y `audio-waves`; se recuperaron en el componente del reproductor con estados pausado, sin señal y `prefers-reduced-motion`.
- El botón de reproducción ya no aparece como control nativo blanco; tiene área táctil, color semántico, foco y jerarquía visual propios.
- Se eliminó el markup y CSS obsoleto de `player-next`, que no se actualizaba dinámicamente y podía presentar una próxima emisión desfasada. También se retiró el intervalo de lectura repetitiva de atributos estáticos en `player.js`.
- Se estableció `[hidden]:not([hidden="until-found"]) { display: none !important; }` en la base para que los controles ocultos no reaparezcan por reglas de componentes, conservando el comportamiento especial de `hidden="until-found"`.
- Se retiró la segunda definición de `.site-main` desde `player.css`; el espacio de seguridad del reproductor pertenece ahora a la base pública, evitando que el componente redefina el layout global. En móvil las ondas se ocultan y el botón queda en 48 px para mantener un reproductor compacto sin perder la acción principal.

### Verificación nueva

- `npm run build`: aprobado después de estas correcciones.
- PHP lint de `floating-player.php`: aprobado.
- `node --check src/scripts/player.js`: aprobado.
- Comprobación Playwright renderizada a 390 px: `player-play` = `52px`, `display: grid`; control `hidden` = `display: none`; ondas = `display: flex`.
- Captura específica nueva: `C:\Users\doger\AppData\Local\RadioRumbo\04f5-structural-fix-player-20261225.png`.
- `git diff --check`: aprobado con las advertencias CRLF habituales del checkout Windows.

Esta revisión no reutiliza las capturas anteriores como evidencia del cambio estructural. El paquete visual anterior queda como referencia de la intervención previa; la captura nueva documenta exclusivamente el reproductor corregido.

## Correcciones pendientes ejecutadas en esta sesión (2026-12-25)

- Programación: las carátulas sin `cover_alt` ahora reciben una alternativa textual derivada del nombre del programa (`Carátula de …`), evitando imágenes informativas con `alt` vacío.
- En Vivo: la carátula del programa actual aplica el mismo fallback accesible y reutiliza el nombre normalizado del programa.
- Footer: los enlaces sociales permiten corte de palabras (`overflow-wrap:anywhere`) para evitar truncamiento horizontal en etiquetas largas en móviles estrechos.

Estas correcciones son independientes de los ajustes previos del reproductor. Se validan con lint PHP, compilación Vite y comprobación de diferencias; la suite PHP queda bloqueada por archivos de configuración ausentes en este entorno.
