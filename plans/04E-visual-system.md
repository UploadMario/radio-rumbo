# Radio Rumbo — Fase 04E: sistema visual

## Alcance

Refinar de forma incremental la experiencia pública en móvil, tablet y escritorio, conservando PHP MVC, Vite, la identidad verde, el reproductor de audio, TEVE y las protecciones existentes. Esta fase no modifica bases, credenciales, `.env` ni proveedores.

## Hitos

| Hito | Alcance | Estado |
| --- | --- | --- |
| 01 | Componentes compartidos: navegación, botones, tarjetas, tipografía y responsive | En curso |
| 02 | Home y En Vivo: composición, multimedia y estados | Pendiente |
| 03 | Noticias y Programación: lectura, filtros y estados | Pendiente |
| 04 | Equipo y Publicidad/Contacto: consistencia y conversión | Pendiente |
| 05 | QA visual y accesibilidad WCAG 2.2 AA | Pendiente |

## Decisiones

- Mantener el MVC server-rendered, CSS propio y componentes existentes; no añadir frameworks.
- Aplicar Design Taste, Modern Web Guidance y Web Design Guidelines solo donde exista evidencia de mejora.
- Priorizar estados perceptibles de teclado y puntero, contraste, foco visible, reducción de movimiento y composición estable.
- Revisar capturas completas antes/después en los tres viewports; Playwright complementa, no sustituye, la inspección visual.
- No crear commits durante esta fase sin autorización específica.

## Progreso

### Hito 01 — primera intervención

- Se consolidaron estados compartidos de botones: foco visible con el anillo institucional, activación táctil/teclado y estados deshabilitados sin sombra ni desplazamiento.
- Se añadió `:focus-within` a tarjetas reutilizadas para que el foco de enlaces y controles no desaparezca dentro de la superficie.
- Se respetó `prefers-reduced-motion` para estas transiciones.
- Se añadió una regresión Playwright que verifica por viewport el foco visible y el estado deshabilitado calculado de los controles compartidos.
- Vite regeneró `public/assets/dist/assets/main.css` desde la fuente.
- Capturas posteriores de Home revisadas en: `%TEMP%/radio-rumbo-04e-home-mobile-after.png`, `%TEMP%/radio-rumbo-04e-home-tablet-after.png` y `%TEMP%/radio-rumbo-04e-home-desktop-after.png`. La composición mantiene jerarquía, CTA y reproductor sin overflow; el foco no altera el layout.
- Validación de esta sesión: Playwright público 39/39 (móvil, tablet y escritorio), PHPUnit 82/138, PHPStan nivel 6 sin errores, PHPCS aprobado, Vite correcto y `git diff --check` aprobado.
- La consulta CLI de Modern Web Guidance no pudo ejecutarse por `EPERM` en la caché global de npm; se aplicaron sus instrucciones locales ya cargadas. La regresión administrativa sigue sin ejecución desde Codex por el contexto DPAPI; el antecedente 81/81 pertenece al propietario.
- Pendiente: revisar la composición completa de todas las páginas y continuar con Home/En Vivo.

### Hitos 02–03 — multimedia y lectura pública

- Noticias: el iframe responsive ahora usa una altura acotada (`clamp` y 460px en móvil), evitando reservar un bloque desproporcionado cuando el proveedor externo no responde; en escritorio conserva una superficie amplia.
- Se revisaron capturas comparables de Noticias antes (`radio-rumbo-noticias-375x812.png`, `...768x1024.png`, `...1366x900.png`) y después (`%TEMP%/radio-rumbo-04e-noticias-mobile-after.png`, `...tablet-after.png`, `...desktop-after.png`). El contenido externo puede variar, pero la composición local permanece estable y el fallback sigue accesible.
- Publicidad: se corrigió el CTA visible `Ver más`, sin alterar URLs ni datos.
- Programación: los filtros de día incorporan realce hover y anillo de foco coherente con el sistema compartido.
- La regresión Playwright de estos cambios alcanzó 42/42 en los tres viewports; PHPUnit 82/138, PHPStan nivel 6 sin errores, PHPCS, Vite y `git diff --check` continúan aprobados.
- Persisten como siguientes revisiones visuales: composición completa de Home/En Vivo, tarjetas de Equipo y Publicidad/Contacto en desktop, y QA final WCAG. No se modificaron proveedores, reproductor, bases ni credenciales.

### Hitos 02–04 — composición responsive transversal

- Verificación puntual: la altura responsive de Facebook no recorta la superficie funcional; el iframe conserva el contenido cargado y el enlace externo permanece visible. `Ver más` de banners conserva el destino externo real y nombre accesible.
- Publicidad/Home: las tarjetas publicitarias pasan a una composición vertical en móvil, con imagen a ancho completo y proporción 16:9; escritorio y tablet mantienen la composición horizontal existente.
- Evidencia nueva: `%TEMP%/radio-rumbo-04e-publicidad-mobile-after.png`, `...tablet-after.png` y `...desktop-after.png`; la tarjeta de contacto mantiene jerarquía, CTA y reproductor sin overflow.
- Regresión pública posterior a estos cambios: 42/42 Playwright aprobadas en móvil, tablet y escritorio; Vite y `git diff --check` aprobados.
- Equipo y En Vivo fueron inspeccionados mediante capturas previas: la composición es estable, el reproductor y TEVE se conservan, y los perfiles demo siguen siendo datos administrados explícitamente marcados. Requieren revisión humana de contenido, no una modificación visual artificial.

### QA transversal final — estado de esta sesión

- Home: sin overflow a 320px; jerarquía, CTA, navegación y reproductor conservados.
- En Vivo: sin overflow; TEVE/audio y fallback siguen presentes, sin cambios de proveedor.
- Noticias: iframe responsive verificado sin recorte funcional; fallback y descripción accesible conservados.
- Programación: filtros con foco visible y reflow correcto a 320px.
- Equipo: tarjetas y pie revisados; la densidad de perfiles `[DEMO]` corresponde a datos administrados y no se oculta desde la vista.
- Publicidad/Contacto: botones secundarios mantienen contraste; se corrigió el recorte de banners panorámicos cambiando `object-fit: cover` a `contain`, preservando información comercial. La tarjeta se apila en móvil.
- QA automatizado: reflow a 320px y contraste de controles calculado en las seis rutas; 45/45 Playwright aprobadas en los tres viewports, incluyendo los casos nuevos de QA.
- Validaciones técnicas: PHPUnit 82/138, PHPStan nivel 6 sin errores, PHPCS, Vite y `git diff --check` aprobados.
- Pendiente de aprobación humana: evaluación estética final de composición, contenido administrado y comportamiento de proveedores externos (Facebook/TEVE). Esta evidencia no constituye certificación WCAG completa.

### Paquete de revisión visual humana

Se generaron 18 capturas completas actuales, sin modificar el diseño, en la carpeta persistente fuera del repositorio:

`C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e-review\`

Nombres: `{home,en-vivo,noticias,programacion,equipo,publicidad-contacto}-{mobile,tablet,desktop}.png`.

La comparación navegable está en `index.html` dentro de la misma carpeta y agrupa cada página por viewport para revisar alineación, jerarquía, contraste, proporciones, espacios y convivencia con el reproductor flotante. La carpeta no pertenece al control de versiones.

04E queda pendiente de aprobación visual humana; no se considera aprobada estéticamente por la regresión automatizada.

### Correcciones derivadas de revisión humana

- Programación: el enlace `Ver cabina` heredaba el tratamiento claro de `btn-soft` sobre una superficie clara y parecía un rectángulo vacío. Se añadió un tratamiento contextual oscuro/verde (`schedule-live-link`) sin eliminar la acción.
- Equipo: la inicial de nombres `[DEMO]` se calculaba desde el primer carácter del prefijo. Ahora se normaliza solo para el avatar (`V`, `P`, etc.), conservando intacto el nombre `[DEMO]` visible.
- Home/En Vivo: Home no pasaba `$videoUrl` al parcial compartido y mostraba fallback aunque la configuración TEVE estuviera disponible. Se alineó la entrada de Home con En Vivo; no se cambió la URL ni el proveedor.
- En Vivo: `live-media-grid` estiraba la tarjeta de audio a la altura del panel Facebook. `align-items: start` elimina el espacio vacío sin alterar reproducción ni contenido.
- Evidencia posterior: `...\radio-rumbo-04e-review\after-human-fixes\` contiene 12 capturas actuales de Home, En Vivo, Programación y Equipo en los tres viewports. La captura de En Vivo escritorio confirma la proporción equilibrada; Programación móvil muestra ambos CTA legibles; Equipo móvil muestra iniciales normalizadas.
- Validación posterior: PHP sintaxis de las vistas modificadas, Vite y Playwright público 45/45 aprobados. 04E sigue pendiente de aprobación visual humana.

### Nuevo alcance: Noticias automáticas — Hitos A/B/C iniciales

- Se añadió `NewsFeedProvider` y `RssNewsFeedProvider` con XML sin DTD/entidades externas, límite de respuesta, timeout, HTTPS, host permitido, validación de enlaces, fechas Lima, deduplicación y orden descendente.
- `NewsFeedService` mantiene caché compartida en `storage/cache/news-feed.json` (aislada automáticamente en `storage/e2e/`), escritura temporal/atómica y TTL configurable de 300 segundos. La fuente no se consulta si `NEWS_FEED_ENABLED` no es `true`; por tanto no se habilitó una fuente cuya autorización comercial aún no está verificada.
- Noticias ya presenta estados de actualización, pausa/reanudación, vacío/error, contador de próxima comprobación y titulares escapados con fuente, fecha y enlace original. Facebook queda como complemento externo.
- Se añadieron fixtures unitarios para XML válido, orden, escape y rechazo de host no autorizado.
- Validación nueva: PHPUnit 84/143, PHPStan nivel 6 sin errores, PHPCS aprobado, Vite correcto, Playwright público 48/48 y `git diff --check` aprobado.
- Pendiente inmediato: conectar el mismo feed automático al resumen de Home sin duplicar el bloque editorial, revisar autorización/condiciones de las fuentes peruanas y completar capturas comparables de Home/Noticias. No se debe activar Google News en producción sin esa verificación.

### 04E.1 — Reconciliación técnica

La decisión vigente sustituye el alcance RSS anterior: no se utilizarán RSS externos, RSS2JSON ni scraping como fuente pública. La implementación experimental fue retirada selectivamente; Facebook oficial permanece como fuente institucional pública. La matriz de permisos y el alcance funcional reconciliados están en `docs/product/permissions-matrix.md` y `docs/product/functional-scope.md`.

El bloque histórico de Noticias automáticas se conserva únicamente como registro de una exploración descartada; no representa el estado actual ni debe reactivarse.

### 04E — Rediseño funcional de Inicio y Noticias (evaluación 2026-12-02)

- La experiencia pública no consulta el CRUD manual de noticias: `NewsController` conserva la ruta y el contrato de vista, pero entrega una colección vacía; el contenido visible continúa siendo el parcial oficial de Facebook con fallback y enlace institucional.
- Se verificó la viabilidad de Google News RSS. La documentación oficial indica que Google News dejó de utilizar feeds RSS enviados por Publisher Center y remite a páginas editoriales automáticas; no existe una autorización pública suficiente para redistribuir sus resultados en la web de Radio Rumbo. Por ello no se activa ningún feed externo ni se inventan titulares.
- El rediseño automático queda bloqueado hasta contar con una fuente cuyo permiso de redistribución, identidad del medio y disponibilidad técnica estén confirmados. La arquitectura prevista (cliente restringido, caché y normalización) no se incorpora prematuramente.
- Home conserva banners, audio, TEVE y programación real; no se añade un segundo reproductor ni se modifican datos institucionales.

### 04E.2.V — Validación y cierre parcial (2026-12-02)

- La prueba administrativa obsoleta de Configuración fue sustituida por una comprobación de HTTP 403, ausencia de formulario y ausencia de datos restringidos para Admin.
- Se añadió `editorial-auth.spec.js` para validar el acceso Editorial cuando el propietario proporcione sus credenciales E2E mediante DPAPI; sin esas variables la prueba queda omitida de forma explícita.
- `setup-e2e-editorial.ps1` incorpora únicamente las entradas Editorial al almacén DPAPI existente, sin reemplazar credenciales previas.
- La migración Editorial es aditiva, conserva IDs/relaciones y recrea el CHECK de roles; no se ejecutó sobre ninguna base.
- Validación local: PHPUnit 83/143, PHPStan 0, PHPCS aprobado, Vite correcto, sintaxis PHP correcta y `git diff --check` aprobado. Playwright autenticado permanece pendiente de ejecución desde PowerShell del propietario.

### Correcciones de revisión técnica independiente (2026-12-02)

- `SessionService` revalida el usuario activo y su rol vigente mediante `User::findActiveById()` en cada solicitud (con caché únicamente dentro de la instancia de la solicitud); cuentas archivadas, inexistentes o con roles desconocidos pierden acceso inmediatamente.
- Publicidad/Contacto dejó de aceptar POST internos y responde `405 Allow: GET, HEAD`; se conservaron únicamente canales institucionales configurados.
- Dashboard consulta métricas solo después de comprobar permisos y omite enlaces restringidos del HTML.
- `prepare-e2e.php` conserva credenciales literalmente, exige privilegios SQL verificables, valida las tres cuentas y limita el modo actualización a MySQL local E2E.
- Validación nueva: PHPUnit 84/147, PHPStan 0, PHPCS aprobado, sintaxis PHP/PowerShell correcta y `git diff --check` aprobado. Playwright autenticado y migración real siguen pendientes por depender de DPAPI/base E2E.

### Correcciones finales verificadas en GitHub (2026-12-02)

- Dashboard filtra tarjetas, indicadores, métricas y enlaces según la matriz efectiva; no muestra ceros ficticios para módulos restringidos.
- Publicidad/Contacto ofrece teléfono únicamente si existe configuración válida (`tel:`) y rechaza todos los métodos distintos de GET/HEAD con `405` y `Allow`.
- `run-e2e.ps1 -PrepareUpdate` carga DPAPI, verifica Super Admin/Admin antes de actualizar, ejecuta la actualización explícita, comprueba Editorial después y restaura todas las variables de entorno al finalizar.
- Validación local posterior: PHPUnit 84/147, PHPStan 0, PHPCS aprobado, Vite correcto, sintaxis PHP/PowerShell correcta y `git diff --check` aprobado. La migración real y Playwright autenticado continúan pendientes de ejecución autorizada.

## Validación

Se registrarán aquí únicamente ejecuciones realizadas durante esta fase. La regresión administrativa 81/81 pertenece a una ejecución del propietario y no se atribuirá a Codex.
### Corrección de preparación E2E Editorial (2026-12-02)

- `database/prepare-e2e.php` ya no utiliza una excepción de inserción para decidir DDL. En modo `--update` verifica primero que los roles y cuentas Super Admin/Admin existan exactamente una vez, estén activos y coincidan con sus credenciales externas mediante `password_verify()`.
- La restricción `chk_roles_name` se inspecciona mediante `information_schema`: se distinguen los estados sin CHECK, CHECK histórico de dos roles y CHECK vigente de tres roles; una definición inesperada aborta antes de modificar. Solo el estado histórico conocido ejecuta la DDL aditiva y luego se inserta Editorial si falta.
- `SHOW GRANTS` deja de aceptarse por mera presencia: todos los privilegios deben apuntar a `radio_rumbo_e2e.*` (admitiendo únicamente `USAGE` global). No se ejecutó el preparador ni ninguna DDL en esta sesión.
- Validación de esta corrección: sintaxis PHP correcta, PHPUnit 84/147, PHPStan nivel 6 sin errores, PHPCS aprobado y `git diff --check` aprobado. La ejecución real de `--update` y Playwright autenticado continúa reservada al entorno E2E autorizado del propietario.
### Migración SQL Editorial alineada (2026-12-02)

- `database/migrations/2026_12_02_phase_04e2_editorial_role.sql` ahora reconoce estados `none`, `legacy` y `current` mediante la cláusula completa normalizada, rechaza definiciones inesperadas antes de DDL y comprueba los roles base antes de modificar el CHECK.
- La DDL solo se genera para el estado histórico de dos roles; el estado vigente no se toca. Se verifica que los tres roles existan exactamente una vez después de la migración. El archivo sigue siendo manual, exige respaldo y no se ejecutó sobre ninguna base.
- La implementación PHP y la migración SQL comparten los mismos estados y no usan coincidencias parciales de `CHECK_CLAUSE`; el preparador E2E sigue siendo el flujo operativo que valida también las contraseñas mediante `password_verify()`.
### 04E.2.V — validación ejecutable adicional (2026-12-03)

- El preparador E2E dejó de cargar `.env` y ya no utiliza `EnvironmentHelper::string()` para credenciales: exige variables del proceso, conserva literalmente las contraseñas, valida host/puerto y construye su propia conexión PDO aislada.
- La normalización del `CHECK_CLAUSE` conserva el espacio significativo de `Super Admin`, elimina únicamente sintaxis conocida y reconoce solo las expresiones legacy/current. El estado `none` añade el CHECK de tres roles; estados inesperados, roles desconocidos y cuentas duplicadas abortan antes de escribir.
- La migración SQL exige `DATABASE() = radio_rumbo_e2e`, rechaza roles desconocidos, conserva identificadores y utiliza la misma representación canónica que el preparador.
- Los configuradores DPAPI validan `SecureString` no vacía, preservan entradas existentes y permiten actualizar Editorial solo con `-ForceUpdate`. La prueba con CLIXML ficticio aprobó preservación y rechazó un archivo con contraseñas de texto plano.
- Motor real: el servicio Windows `mysql` aparece iniciado, pero `127.0.0.1:3306` no está escuchando; Docker no es accesible desde este contexto. No se ejecutó SQL, migración ni Playwright autenticado. PHPUnit 84/147, PHPStan 0, PHPCS, Composer validate, Vite, sintaxis PHP/PowerShell y `git diff --check` permanecen aprobados.
- `scripts/run-e2e.ps1` valida ahora el puerto, roles únicos, roles desconocidos, estado activo y `password_verify()` de cada cuenta antes de arrancar Playwright; con `-PrepareUpdate` comprueba Super Admin/Admin antes y los tres roles después.
### Cobertura de autorización preparada (2026-12-03)

- Se añadieron `authorization-matrix.spec.js`, `editorial-news.spec.js`, `session-revocation.spec.js` y utilidades aisladas para noticias y sesiones temporales. Cubren matriz GET, POST denegados con CSRF, dashboard sin enlaces restringidos, ciclo editorial completo, no exposición pública y revocación de rol/estado durante una sesión.
- `editorial-auth.spec.js` ya falla explícitamente cuando `E2E_AUTH_REQUIRED=1` y faltan sus credenciales; el modo público independiente conserva sus omisiones controladas.
- Playwright descubre ahora **123 pruebas en 9 archivos** (41 por viewport). La enumeración se ejecutó con `--list`; no se ejecutó la suite HTTP porque no hay servidor SQL aislado disponible.
- Diagnóstico SQL: `C:\xampp\mysql\bin\mysqld.exe` es MariaDB 10.4.32, el servicio `mysql` figura iniciado, `my.ini` declara 3306, pero no existe escucha TCP ni conexión utilizable. Docker tampoco es accesible desde Codex. No se reiniciaron servicios ni se tocó ninguna base.
- Validaciones: PHPUnit 84/147, PHPStan 0, PHPCS aprobado, Composer validate, Vite, sintaxis PHP/PowerShell y `git diff --check`. La ejecución real de autorización, ciclo editorial, revocación y migraciones queda bloqueada por el motor SQL/credenciales E2E del propietario.
- Las utilidades de limpieza de banners y noticias validan también host/puerto local antes de abrir PDO, además de `APP_ENV`, base efectiva y pertenencia del fixture.

### Preparación de aceptación operativa (2026-12-03)

- La matriz administrativa ahora crea fixtures identificables en `radio_rumbo_e2e` para los POST denegados, obtiene un CSRF válido y compara el registro antes/después; ya no usa IDs inexistentes ni tokens ficticios.
- El dashboard administrativo se comprueba mediante sus superficies reales: métricas, acciones rápidas, indicadores de publicación, enlaces de módulos y visibilidad de la navegación por rol.
- El ciclo editorial consulta directamente `news` en cada transición draft → published → archived mediante un helper de solo lectura. La limpieza puede localizar un fixture aún sin ID, exige título/slug E2E y elimina sus `audit_logs` asociados dentro de la misma transacción.
- La revocación de sesión crea y elimina un usuario temporal independiente por prueba; no comparte estado entre cambio de rol y desactivación.
- Contacto conserva `405 Allow: GET, HEAD` y, cuando el entorno aislado está disponible, compara el conteo de `contact_messages` antes/después para demostrar que no persiste solicitudes.
- `EnvironmentHelper::secret()` y `Database` preservan literalmente contraseñas con espacios; PHPUnit cubre ese contrato sin exponer secretos.
- Validación ejecutada: PHPUnit **85 pruebas / 148 aserciones**, PHPStan nivel 6 sin errores, PHPCS aprobado, sintaxis PHP/JS correcta, `git diff --check` aprobado y Playwright `--list` descubre **123 pruebas en 9 archivos**. No se ejecutó HTTP E2E: MariaDB 10.4.32 está instalada, pero no hay listener TCP en 127.0.0.1:3306.
- La ejecución bloqueada anterior quedó resuelta en una instancia temporal; los resultados y el alcance de las escrituras descartables se detallan en la sección siguiente.

### Ejecución funcional en instancia descartable (2026-12-03)

- Se inicializó una instancia MariaDB **10.4.32** con `mysql_install_db.exe` en un datadir temporal nuevo, puerto `33306` y bind `127.0.0.1`; no se tocó el servicio ni el datadir de XAMPP. Se detuvo y eliminó exclusivamente al finalizar.
- La migración SQL real aprobó esquema vigente, esquema legacy de dos roles, estado sin CHECK y reejecución idempotente. Rechazó un rol desconocido y un CHECK inesperado antes de DDL; `CHECK_CLAUSE` observado en MariaDB fue `` `name` in ('Super Admin','Admin','Editorial') ``.
- `prepare-e2e.php --update` rechazó una contraseña ficticia incorrecta sin crear Editorial y, con las credenciales ficticias correctas, creó exactamente la cuenta Editorial conservando los IDs de Super Admin/Admin y sus relaciones.
- Se completaron las aserciones focalizadas de dashboard por rol y de fixtures RBAC no vacíos, con estado intacto después del POST denegado.
- La regresión autenticada real sobre la instancia temporal ejecutó **123/123 Playwright aprobadas** en mobile, tablet y desktop. La validación focalizada de banners ejecutó **18/18 aprobadas**.
- La regresión de banners reveló y corrigió un defecto real: al sustituir una imagen quedaba huérfano el archivo anterior. `BannerController` elimina solo rutas generadas por el servicio y dentro del almacenamiento configurado; la prueba verifica que la referencia anterior responde 404 y la nueva sigue sirviéndose.
- Se eliminaron tres PNG E2E creados por la ejecución anterior, previamente verificados por ruta y fecha; quedaron 18 archivos históricos preexistentes sin tocar. No quedaron datadirs temporales, procesos MariaDB ni listeners en los puertos de prueba.

### 04E.3 — gestión multimedia reutilizable (2026-12-04)

- Se consolidó `MediaImageService` como servicio común para banners, Equipo y Noticias. Valida la carga HTTP real, tamaño efectivo (5 MB), MIME detectado por `fileinfo`, dimensiones, píxeles máximos y decodificación GD; genera nombres aleatorios y mantiene áreas separadas (`banners`, `team`, `news`) también en E2E.
- Se eligió GD nativo por estar disponible en el PHP local y evitar una dependencia adicional para DonWeb. WebP se acepta únicamente cuando las funciones GD correspondientes existen; si falta una extensión, la operación falla con un mensaje controlado. La capacidad real del hosting todavía debe verificarse antes del despliegue.
- `ImagePolicy` mantiene límites por módulo: banners panorámicos hasta 4000×4000 y 8 Mpx; Equipo hasta 1024×1024 y 1 Mpx; Noticias hasta 2400×4000 y 5 Mpx. El límite de subida permanece en 5 MB.
- Equipo y Noticias conservan sus referencias existentes al editar sin archivo nuevo. Los reemplazos limpian solo archivos generados por el servicio y respetan referencias compartidas; si falla la persistencia, se elimina únicamente el archivo nuevo.
- Noticias incorpora `image_path` e `image_alt` opcionales en `schema.sql` y en `database/migrations/2026_12_04_phase_04e3_news_media.sql`. La migración es idempotente y exige que la base efectiva sea `radio_rumbo_e2e`; no se ejecutó sobre `radio_rumbo` ni producción.
- FilePond se carga solo cuando existe un campo multimedia; banners, Equipo y Noticias conservan el envío `multipart/form-data` y la alternativa nativa si JavaScript no está disponible. Las vistas muestran la imagen actual cuando existe y permiten retirar la portada editorial explícitamente.
- Validación de esta unidad: PHPUnit **89 pruebas / 161 aserciones**, PHPStan nivel 6 sin errores, PHPCS aprobado, Vite compilado y `git diff --check` aprobado. La migración real se ejecutó dos veces en MariaDB 10.4.32 temporal y devolvió `image_path`/`image_alt` sin duplicar columnas. Playwright completo ejecutó **126/126** y banners **21/21** en mobile, tablet y desktop; el directorio E2E conservó sus 18 archivos previos.
- Pendiente: ejecutar la migración sobre una instancia institucional respaldada y verificar GD/WebP del plan DonWeb antes de habilitar nuevas imágenes en producción. No se instaló Intervention Image porque no aporta una ventaja comprobada frente a GD disponible y añadiría requisitos de extensión/dependencias.

### 04E.3 — cierre técnico focalizado (2026-12-04)

- Las imágenes editoriales de Noticias dejaron de almacenarse bajo el document root. `EnvironmentHelper` usa `storage[/e2e]/media/news` y persiste referencias opacas `private://news/<nombre-generado>`; Banners y Equipo conservan sus rutas públicas aisladas.
- `public/admin/news/media/` exige sesión y `news.manage`, recupera la referencia desde `news`, valida nombre generado, `realpath`, MIME de imagen permitido y sirve con `private` cache y `nosniff`. Visitantes y Admin no pueden leer portadas editoriales; Editorial y Super Admin sí.
- `NewsService` ya no acepta `image_path` arbitrario desde POST. `image_alt` se valida en servidor con el límite de 180 caracteres y los formularios conservan la portada actual si una validación falla. `TeamMemberValidator` restringe referencias manuales a recursos locales de imagen compatibles, preservando rutas históricas legítimas.
- `MediaImageService` es compatible con PHP 8.1 (propiedades `readonly` individuales), separa límites de entrada de objetivos de salida (Equipo 512 px, Noticias 1280 px, Banners 1920 px), valida el archivo codificado después de escribir, conserva transparencia y transforma orientaciones EXIF reflejadas cuando GD lo permite. `importLocal()` reutiliza el mismo pipeline exclusivamente para fixtures confiables; el flujo HTTP sigue exigiendo `is_uploaded_file()`.
- Las utilidades de limpieza E2E aceptan el nuevo esquema privado, eliminan solo nombres generados dentro de `storage/e2e/media/news` y no borran archivos aún referenciados por otra noticia.
- Validación local de esta corrección: PHPUnit **94 pruebas / 183 aserciones**, PHPStan nivel 6 **0 errores**, PHPCS aprobado, `composer validate --strict`, Vite y `git diff --check` aprobados. La suite Playwright de esta unidad aún requiere el entorno E2E autenticado del propietario; no se atribuye un resultado no ejecutado a Codex.

### 04E.4 — seeder integral y contenido representativo (2026-12-04)

- `database/seed-demo.php` conserva vista previa, transacción e idempotencia, pero `--apply` queda cerrado a `APP_ENV=e2e`, `DB_DATABASE=radio_rumbo_e2e` y `DEMO_SEED_ALLOW_WRITE=1`; nunca acepta `radio_rumbo` ni producción.
- La vista previa calcula 57 franjas que cubren los siete días (24 horas por día, 0 huecos y 0 solapamientos), 12 noticias, 8 integrantes, 8 banners y 3 avisos. Si el esquema real no coincide, devuelve código distinto de cero y no anuncia compatibilidad.
- Los campos multimedia de Noticias, Equipo y Banners se validan contra `information_schema`. La base local `radio_rumbo` observada en esta sesión todavía carece de `news.image_path` e `image_alt`; el dry-run se detuvo sin escribir. La migración aditiva existente sigue siendo una acción separada que requiere revisión y respaldo.
- La importación opcional de `DEMO_SEED_MEDIA_DIR` usa `MediaImageService::importLocal()` y solo selecciona archivos externos bajo 5 MB, 4000 px y 8 Mpx; no copia originales al repositorio. Las cinco cuentas demo se aceptan únicamente mediante un JSON externo con hashes ya generados (1 Super Admin, 2 Admin y 2 Editorial); las cuentas existentes nunca se sobrescriben.
- Verificación real en MariaDB temporal descartable: aplicación inicial **88 registros**, segunda ejecución **0 insertados / 88 omitidos**, y conteos 57/12/8/8/3. Con fixtures externos se validó además 1 portada privada, 4 avatares y 2 banners procesados por el servicio; los seis archivos generados fueron retirados explícitamente y los 18 archivos E2E históricos permanecieron intactos. No se tocó `radio_rumbo`, producción ni credenciales.
- Pendientes antes de aceptar 04E.4: ejecutar la ruta autenticada de portadas privadas en Playwright, validar el JSON externo de usuarios en el entorno del propietario y confirmar licencias de los recursos de referencia antes de publicar cualquier imagen fuera de E2E.

### 04E.4 — correcciones de aceptación de contenido (2026-12-06)

- Corregida la resolución de roles del seeder: `FETCH_KEY_PAIR` ahora construye el mapa `nombre → id`, que coincide con el contrato usado al aprovisionar usuarios externos.
- La reconciliación de registros demo conserva slugs y órdenes estables, actualiza únicamente filas marcadas como `[DEMO]` y evita duplicados al sustituir títulos genéricos por noticias, perfiles y promociones diferenciadas.
- La parrilla conserva 24 horas por día y diferencia sábado y domingo con nombres editoriales propios. El cálculo de cobertura suma huecos internos y el tramo final, además de contar solapamientos.
- La vista previa editorial quedó implementada solo para `APP_ENV=e2e`, `DB_DATABASE=radio_rumbo_e2e` y `DEMO_EDITORIAL_PREVIEW=1`. Consulta únicamente noticias demo publicadas y vigentes; no expone imágenes privadas ni habilita contenido editorial en producción.
- Se añadieron pruebas unitarias de la condición fail-closed de la vista previa. Validación actual: PHPUnit **96 pruebas / 185 aserciones**, PHPStan nivel 6 sin errores, PHPCS aprobado, Composer validate, Vite, sintaxis PHP y `git diff --check` aprobados.
- La aceptación funcional completa con MariaDB temporal no pudo cerrarse en este contexto: el lanzador de la instancia efímera queda retenido durante el arranque de `mysql_install_db.exe`/PowerShell y requiere ejecución desde el PowerShell local del propietario. No se accedió a `radio_rumbo`, no se escribieron credenciales y los directorios temporales fueron eliminados.
- `package.json` y `package-lock.json` presentan una modificación externa no relacionada (`gsap`) detectada después de la compilación; se conservan pendientes y no se mezclan con este lote.

### 04E.4 — aceptación aislada desbloqueada (2026-12-06)

- El bloqueo de MariaDB no era de permisos ni del motor: el cliente de XAMPP interpretaba `-h127.0.0.1` como host `127`. El procedimiento temporal ahora usa `--host=127.0.0.1 --port=<puerto> --user=root` y `--connect-timeout=1` para evitar esperas indefinidas.
- En una instancia MariaDB 10.4.32 descartable se cargaron `schema.sql` y `seed.sql`, se ejecutó el seeder dos veces y se verificó `SELECT DATABASE() = radio_rumbo_e2e`.
- Resultado de cuentas: **5 usuarios**, `Super Admin=1`, `Admin=2`, `Editorial=2`, todos activos y **5/5 `password_verify()` coincidentes**. No se imprimieron contraseñas ni hashes.
- Resultado de contenido: **12 noticias, 8 integrantes, 8 banners, 3 avisos y 0 mensajes**. Primera ejecución: **93 insertados**; segunda ejecución: **0 insertados / 93 omitidos**.
- La validación sobre registros persistidos encontró **56 programas activos**, **10080 minutos**, **0 huecos** y **0 solapamientos**, con sábado y domingo presentes. Se corrigió además el límite `23:59:59` para que el último bloque sea actual a las 23:59.
- PHPUnit actual: **97 pruebas / 187 aserciones**, PHPStan 0 y PHPCS aprobado. La regresión Playwright autenticada y las capturas no se ejecutaron en este contexto; requieren el lanzador E2E con servidor PHP y credenciales aisladas.

### 04E.4 — regresión integral y revisión de publicación (2026-12-06)

- La regresión pública actual ejecutó **45/45** pruebas aprobadas. La regresión Playwright autenticada completa ejecutó **132/132** pruebas aprobadas en móvil, tablet y escritorio, utilizando exclusivamente la instancia E2E descartable y las cinco cuentas demo verificadas; el primer intento parcial se detuvo por un correo Editorial ficticio incorrecto y no se contabiliza como fallo del producto.
- Las validaciones PHP posteriores quedaron en **97 pruebas / 187 aserciones**, PHPStan nivel 6 sin errores, PHPCS aprobado, `composer validate --strict`, Vite y `git diff --check` correctos.
- Los cinco commits de contenido y aceptación están publicados en `review/04e4-contenido` (HEAD `0f47bcd`); `origin/main` continúa deliberadamente en `3e9187147098590ad95319a30f218c5b96edb0e7` hasta la revisión independiente.
- No se generaron capturas persistentes en este contexto: los intentos terminaron antes de iniciar el navegador porque la instancia MariaDB temporal no quedó escuchando (`ERROR 2002 (HY000): Can't connect to MySQL server on '127.0.0.1' (10061)`). No se conservaron archivos de captura vacíos ni se atribuye esta evidencia a una ejecución visual aprobada.
- `package.json` y `package-lock.json` conservan sin staging la incorporación externa de `gsap`; no forman parte de los commits de esta fase. No se incluyeron secretos, credenciales, bases, logs, reportes Playwright ni temporales.

### 04E.5 — arquitectura frontend y sistema de diseño (2026-12-09)

#### Decisiones aplicadas

- Las hojas heredadas de público y administración se importan dentro de la capa CSS `legacy`; las reglas actuales quedan sin capa y pueden corregir conflictos sin aumentar selectores ni duplicar componentes.
- `tokens.css` incorpora superficies, textos, líneas y alturas de control semánticas para que el panel administrativo y las vistas públicas compartan la misma escala.
- Se fija `color-scheme: light`: la interfaz no ofrece un tema oscuro alternativo y los controles nativos no deben cambiar de contraste según el sistema operativo.
- Motion permanece como única librería de animación en uso. Se corrigieron dos animaciones de entrada que tenían una opacidad sin cambio (`[1, 1]`); GSAP continúa sin adoptarse y sus cambios externos en `package.json`/`package-lock.json` quedan preservados fuera de esta unidad hasta una decisión específica.
- Programación usa columnas intrínsecas, límites de lectura y botones que se expanden solo en móvil; la información y los enlaces existentes no cambian.

#### Evidencia y validación

- Se inspeccionaron los consumidores PHP/CSS/JS antes de editar; no se modificaron rutas, datos, autenticación ni proveedores.
- Pendiente de ejecutar en esta sesión: build Vite, regresión pública y capturas comparables de Programación y panel administrativo. 04E.5 no se considerará cerrada hasta revisar esas evidencias.

## 04E.6 — rediseño integral del portal público (ciclo 01)

### Skills y criterios aplicados

- Modern Web Guidance: `aspect-ratio` para reservar medios, `text-wrap: balance/pretty`, columnas intrínsecas, `min-width: 0`, objetivos táctiles y `scroll-padding` para barras fijas.
- Design Taste: bordes alineados, una jerarquía principal por pantalla, microinteracciones discretas y contenido real sin superficies decorativas vacías.
- Premium/Editorial/Professional: tokens semánticos, ritmo de espaciado consistente, lectura por bloques y estados de interacción explícitos.
- Storytelling/Friendly/Contemporary: secuencia identidad → señal → programación → comunidad, tono cercano y responsive basado en el contenedor.
- Immersive/Expressive: energía visual limitada a la señal y al acento institucional; no se incorporaron efectos, gradientes ni escenas ajenas a la identidad local.

### Implementado

- La cabecera pública incorpora un acceso directo y semántico a En vivo, visible también en móvil, sin duplicar el menú principal.
- El footer utiliza navegación estructurada (`nav`/`ul`) y conserva los canales institucionales y redes configuradas.
- El resumen de emisión de Home pasó de cuatro columnas para dos datos a una composición de dos columnas, eliminando huecos estructurales.
- El CTA final de Home recuperó contraste suficiente mediante una variante oscura contextual; se añadió regresión que calcula el ratio real del botón.
- Splide inicializa todas las zonas `data-banner-carousel` de la página, conserva autoplay desactivado, teclado y reducción de movimiento, y anuncia correctamente el carrusel.
- Equipo usa columnas intrínsecas centradas para que cantidades impares no dejen una última fila desequilibrada.
- El shell público reserva `scroll-padding`/`scroll-margin` para que el reproductor fijo no oculte el foco.

### Evidencia visual

Capturas persistentes posteriores a los cambios (18 archivos):

`C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e6-review\after\`

Incluye Home, En Vivo, Noticias, Programación, Equipo y Publicidad/Contacto en móvil (375), tablet (768) y escritorio (1366). La comparación se realizó contra el paquete 04E.5 en la carpeta `radio-rumbo-04e-review`.

### Validación de este ciclo

- Vite: compilación correcta.
- Playwright público: **48/48** en los tres viewports; incluye carruseles múltiples, navegación, foco, reflow a 320 px y contraste del CTA final.
- PHPUnit con PHP 8.4.27: **97 pruebas / 187 aserciones**.
- PHPStan nivel 6: 0 errores.
- PHPCS: aprobado.
- `git diff --check`: aprobado (solo advertencias CRLF de archivos preexistentes en Windows).
- Regresión administrativa completa: pendiente de DPAPI en este contexto; la aceptación temporal 132/132 de 04E.5 permanece como antecedente, no como nueva ejecución.

### Pendientes de 04E.6

- Revisar con el propietario la dirección estética de las 18 capturas antes de consolidar.
- Confirmar en el entorno de despliegue la disponibilidad de GD/WebP y el rendimiento de los proveedores Facebook/TEVE.
- Evaluar GSAP en un ciclo separado; Motion continúa siendo la única biblioteca de animación efectiva.

## 04E.7 — rediseño del panel administrativo (ciclo 01)

### Alcance implementado

- Se añadió un encabezado administrativo compartido (`admin-page-header.php`) para unificar jerarquía, descripción contextual y acciones sin duplicar markup entre módulos.
- La navegación lateral ahora agrupa Panel de control, Contenidos, Comunicación y Sistema; conserva el filtrado por permisos y marca la página activa con `aria-current="page"`.
- Se incorporó un enlace de salto al contenido, cierre del menú móvil con Escape y restauración del foco al botón de apertura.
- Los listados de Noticias, Programación, Equipo, Banners y Avisos urgentes comparten un patrón de búsqueda local, contador anunciado, región desplazable con nombre accesible y transformación legible a tarjetas en contenedores estrechos.
- Se tradujeron estados y ubicaciones técnicas a etiquetas comprensibles, se corrigieron acentos de la programación y se diferenciaron acciones secundarias, peligrosas y primarias.
- Los formularios conservan sus endpoints, CSRF, `multipart/form-data`, FilePond y validaciones existentes; ahora comparten acciones Guardar/Cancelar, descripciones y estados de error más claros. El login incorpora etiquetas explícitas, `autocomplete`, campos requeridos y errores asociados.

### Criterios técnicos aplicados

- Modern Web Guidance: tablas semánticas con `caption`/`scope`, región desplazable con teclado, `@container`, `min-inline-size`, `scrollbar-gutter`, objetivos táctiles de 44 px y orden DOM preservado.
- Professional/Premium: tokens semánticos, densidad sobria, estados perceptibles y jerarquía consistente en superficies, acciones y formularios.
- Contemporary/Bento/Friendly: agrupación por responsabilidades, tarjetas responsive y lenguaje operativo claro sin añadir controles ficticios.
- Web Design Guidelines: foco visible, nombres accesibles, `aria-live` para resultados de búsqueda, etiquetas explícitas y no dependencia exclusiva del color.

### Validación de este ciclo

- Sintaxis PHP: **26 vistas y parciales sin errores**.
- Vite: compilación correcta; `admin.css` 21.54 kB y `admin.js` 3.83 kB.
- Regresión pública: **48/48 aprobadas**; el login administrativo no autenticado y el dashboard protegido siguen funcionando.
- Regresión administrativa autenticada: pendiente de ejecución en este contexto por no disponer de las credenciales DPAPI; no se atribuyen resultados históricos.
- GSAP permanece sin staging en `package.json` y `package-lock.json`.

### Pendientes

- Ejecutar la regresión autenticada con Super Admin, Admin y Editorial, incluyendo filtros y capturas administrativas en los tres viewports.
- Revisar visualmente el panel poblado y ajustar solo defectos comprobables de densidad o contenido.

### 04E.7 — aceptación funcional y correcciones del ciclo 02 (2026-12-09)

#### Correcciones verificadas

- El parcial `admin-page-header.php` dejó de reutilizar `$action` como variable de iteración. Esa colisión sobrescribía la URL del formulario y truncaba las vistas de creación/edición después del encabezado; se corrigió usando `$headerAction`.
- Las consultas públicas de `Banner` y `UrgentNotice` ya no reutilizan el placeholder PDO `:now` con prepares nativos. Usan parámetros distintos para inicio y fin, eliminando el `SQLSTATE[HY093]` observado al cargar la página pública.
- La parrilla administrativa incorpora filtros combinables por día y estado, además de la búsqueda existente; se conservan el orden y las acciones del servidor.
- Las pruebas E2E se hicieron robustas frente al logout global: acotan botones de envío y tokens CSRF al formulario/contenido que corresponde, y crean un programa fixture antes de verificar el filtrado.
- Las etiquetas de estado traducidas de Noticias se validan como `Publicada`/`Archivada`, manteniendo los valores internos `published`/`archived` en la persistencia.

#### Validación aislada

- MariaDB 10.4.32 temporal, usuario y base `radio_rumbo_e2e` nuevos, `prepare-e2e.php`, servidor PHP 8.4 en `127.0.0.1:8095`, un worker; todos los recursos se eliminaron al finalizar.
- Playwright administrativo y público: **141/141 pruebas aprobadas**, móvil, tablet y escritorio. Incluye login/logout/RBAC, formularios, filtros de programación, ciclo editorial, banners con reemplazo de imagen, multimedia de equipo, reproductor y páginas públicas.
- Las pruebas no tocaron `radio_rumbo`, `.env`, credenciales ni archivos institucionales.
- Vite: compilación correcta tras los filtros y estilos nuevos.

#### Pendiente para cierre 04E.7

- ~~Ejecutar en este contexto `composer test`, `composer analyse`, `composer lint` y `composer validate --strict`~~ Validado el 2026-12-09 con PHP 8.4.27: 97 pruebas/187 aserciones, PHPStan nivel 6 sin errores, PHPCS y `composer validate --strict` aprobados; `git diff --check` sin errores.
- ~~Generar e inspeccionar capturas autenticadas persistentes de cada rol/módulo~~ Completado con cuentas efímeras sobre MariaDB 10.4.32 descartable: 72 capturas (Super Admin, Admin y Editorial; módulos autorizados; móvil 375, tablet 768 y escritorio 1366) en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e7-review\authenticated\`. Se inspeccionaron Dashboard, Programación móvil, Noticias editorial y formularios/listados representativos; no se modificó la base habitual ni se conservaron credenciales.

### 04E.7 — aceptación técnica del ciclo 03 (2026-12-09)

- La regresión Playwright administrativa y pública ejecutada sobre una MariaDB temporal 10.4.32, con un worker y tres roles efímeros, terminó en **141/141 aprobadas**. Incluye login/logout, RBAC, filtros de programación, formularios, banners, noticias, equipo, avisos, configuración y recorridos públicos en los tres viewports.
- Las capturas autenticadas persistentes son evidencia de revisión visual, no una aprobación estética automática. La carpeta está fuera del repositorio y no contiene secretos ni datos institucionales.
- Vite se compiló correctamente; PHPUnit, PHPStan, PHPCS, `composer validate --strict` y `git diff --check` permanecen aprobados. `package.json` y `package-lock.json` conservan sin staging los cambios preexistentes de GSAP.
- 04E.7 queda técnicamente validada; la aprobación visual final y cualquier publicación Git quedan sujetas a revisión humana y a la política de consolidación autorizada.

## 04E.8 — integración de noticias públicas y campaña institucional (ciclo actual)

### Implementado

- Las noticias administradas con estado `published` y `published_at` efectivo aparecen en Home y `/noticias/`, con tarjetas, fecha, resumen y enlace a una vista individual por slug.
- La consulta pública excluye borradores, archivadas y publicaciones futuras; la portada se sirve desde una referencia privada validada por `ImagePolicy::news()` y vuelve a comprobar estado y fecha antes de enviar bytes.
- Se añadió la ruta `/noticias/media/?id=...` y una vista de detalle accesible, sin exponer rutas físicas de almacenamiento.
- La configuración incorpora una campaña institucional opcional. Permanece desactivada por defecto, valida imagen local y ventana temporal, y usa `<dialog>` nativo, cierre por formulario, `sessionStorage`, `prefers-reduced-motion` y sin audio/autoplay.
- Los campos de fecha de campaña se normalizan al formato requerido por `datetime-local` sin cambiar el valor persistido.
- Se regeneraron `public/assets/dist/assets/main.js` y `main.css` mediante Vite para incluir el módulo de campaña.

### Pruebas añadidas o ajustadas

- PHPUnit verifica que las publicaciones futuras no se devuelven y que un slug deja de estar visible al archivar.
- El flujo editorial E2E ahora comprueba publicación pública, navegación al detalle, carga HTTP de la portada y desaparición tras archivar. Su ejecución requiere el entorno E2E aislado y credenciales externas.

### Validación de este ciclo

- PHP 8.4.27: sintaxis de archivos modificados correcta.
- PHPUnit: **99 pruebas / 194 aserciones aprobadas**.
- PHPStan nivel 6: **0 errores**.
- PHPCS: aprobado después de ajustar formato en `NewsController`.
- `composer validate --strict`: aprobado.
- Vite: compilación correcta; artefactos `main.js`/`main.css` actualizados.
- `git diff --check`: sin errores; permanecen advertencias CRLF propias de Windows.
- Playwright autenticado no se ejecutó en este contexto; la prueba nueva queda preparada para el lanzador E2E existente.

### Decisiones y pendientes

- Motion continúa siendo la biblioteca de animación efectiva; GSAP permanece como cambio local sin staging y sin imports.
- La campaña no se activa ni incorpora imagen institucional hasta contar con un recurso aprobado.
- Falta ejecutar la regresión pública/administrativa con el entorno E2E y revisar capturas de las nuevas superficies antes de solicitar aprobación visual humana.

### 04E.8 — revisión visual y aceptación técnica (ciclo posterior)

- Se inspeccionaron mediante Playwright las seis páginas públicas en móvil (375), tablet (768) y escritorio (1366). Las capturas persistentes están en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e8-review\`, con índice `index.html` y comparación contra el paquete 04E.6.
- La inspección visual detectó que las acciones `Leer noticia` heredaban el tratamiento de botones secundarios oscuros y perdían legibilidad sobre las tarjetas claras. Se corrigió el componente compartido `src/styles/components/cards.css` con superficie clara, borde semántico y estado hover; no se añadieron parches por página.
- La regresión de contraste quedó cubierta en `tests/e2e/public.spec.js` y se ejecutó en los tres viewports.
- GSAP no tenía imports ni uso en `src/`, `app/`, vistas o pruebas. Se retiró exclusivamente con `npm uninstall gsap`; Motion, Splide, FilePond, Vite y Playwright permanecen instalados.

#### Validación ejecutada

- Playwright público: **54/54 aprobadas**, incluidos los nuevos contrastes de Noticias.
- PHPUnit con PHP 8.4.27: **99 pruebas / 194 aserciones**.
- PHPStan nivel 6: **0 errores**.
- PHPCS, `composer validate --strict` y Vite: aprobados.
- La regresión administrativa autenticada y las capturas de módulos poblados requieren todavía el procedimiento MariaDB E2E descartable; no se atribuye aquí ningún resultado histórico.

#### Especificación de campaña institucional

- Imagen: ruta local validada bajo `/assets/` o `/uploads/`; formatos PNG, JPG/JPEG o WebP.
- Recomendación: 1200×675 px (16:9), hasta 5 MB según las políticas de imagen existentes; se sirve sin recorte y con texto alternativo obligatorio.
- Sustitución: Super Admin cambia ruta, texto alternativo y ventana desde Configuración; la campaña permanece desactivada hasta aprobar la imagen navideña.
- Activación: establecer identificador, imagen, texto alternativo, fechas válidas y `campaign_popup_enabled=1`; el popup usa la zona horaria America/Lima y se muestra una vez por sesión.

### 04E.8 — cierre funcional y revisión visual (2026-12-10)

- Se ejecutó una MariaDB 10.4.32 temporal con datadir, puerto y credenciales ficticias independientes; la suite crítica administrativa (autenticación, RBAC, banners, noticias, sesiones y multimedia) terminó en **72/72** y la regresión completa en **144/144**, con un worker y los tres viewports. El servidor y el datadir fueron detenidos y eliminados; `radio_rumbo` permaneció intacta.
- Se generaron **45 capturas autenticadas** (dashboards y módulos permitidos de Super Admin, Admin y Editorial, más popup temporal) en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e8-review\authenticated\`. El índice persistente `index.html` reúne las superficies públicas y administrativas.
- La revisión visual descubrió que los enlaces de acciones del encabezado administrativo se mostraban como enlaces nativos: `admin.css` no importaba el componente compartido de botones y éste no definía su bloque base fuera del CSS público. Se corrigió `src/styles/admin.css` y `src/styles/components/buttons.css`; la comprobación Playwright del bundle confirmó altura mínima de 44 px y padding compartido. Se evitó aplicar `display` global a `button` para no reactivar el toggle de navegación desktop.
- La captura del popup utiliza exclusivamente `/uploads/e2e/banners/e2e-popup-<id>.png`, un recurso temporal eliminado al finalizar. La configuración permanente de campaña sigue sin activarse y se conserva la ruta administrativa documentada arriba.

#### Validación final de este ciclo

- Playwright público: **54/54 aprobadas** tras la corrección del componente compartido.
- PHPUnit con PHP 8.4.27: **99 pruebas / 194 aserciones**.
- PHPStan nivel 6: **0 errores**; PHPCS y `composer validate --strict`: aprobados.
- Vite: compilación correcta (`admin.css` 23.55 kB; `main.css` 54.60 kB).
- `git diff --check`: sin errores; sólo advertencias CRLF de Windows.
- La revisión estética final de las capturas queda pendiente de aprobación humana; no se hizo push ni se modificó la base habitual.

### 04E — refinamiento visual y experiencia interactiva: footer (2026-12-12)

#### Corrección implementada

- La revisión de las capturas confirmó que las señales, los enlaces de navegación y las redes sociales compartían un tratamiento de «chip», sin comunicar si eran información o acciones.
- `resources/views/partials/footer.php` conserva las frecuencias como indicadores no interactivos, convierte los canales configurados válidos a enlaces `tel:`, `mailto:` o WhatsApp, y añade marcas visuales accesibles para cada red HTTPS configurada. No se inventan contactos ni se modifican valores de estación.
- `src/styles/components/footer.css` concentra la jerarquía del footer, el espaciado responsive, los estados hover/focus-visible, los objetivos táctiles y la diferenciación cromática de redes. Se elimina la duplicación de estilos del footer en `public-shell.css` sin tocar reglas de navegación.
- `tests/e2e/public.spec.js` añade una regresión que verifica la semántica de señales, los protocolos de contacto, la identificación de redes y la protección de enlaces externos.
- Vite regeneró `public/assets/dist/assets/main.css`; no se modificó `main.js` ni se incorporaron dependencias.

#### Criterios aplicados

- Modern Web Guidance (guías `accessibility`, `html`, `css-layout` y `form-factor-adaptation`): landmarks y roles con nombre, enlaces nativos, orden DOM, foco visible, objetivos de 44 px en puntero táctil, reflow desde 320 px y `scroll-padding` existente para el reproductor fijo.
- Design Taste, Expressive, Immersive, Storytelling, Editorial, Friendly, Contemporary, Professional y Premium: una jerarquía clara, contraste alto, señales sin affordance de acción, energía cromática limitada a las redes y microinteracciones discretas con reducción de movimiento.

#### Validación de esta sesión

- PHP 8.4.27: sintaxis de `footer.php` correcta.
- Vite: compilación correcta (`main.css` 57.90 kB).
- PHPCS (`composer lint`): aprobado.
- `composer validate --strict`: aprobado.
- `git diff --check`: sin errores; solo advertencias CRLF propias de Windows.
- PHPUnit con PHP 8.4.27: **99 pruebas / 194 aserciones aprobadas**; PHPStan nivel 6: **0 errores**. La ejecución fuera del aislamiento fue puntual y no modificó archivos ni datos.
- Playwright público: **57/57 aprobadas** en móvil, tablet y escritorio. El caso de carrusel dejó de depender de `networkidle` y espera el DOM más la inicialización funcional de Splide; los embeds externos no bloquean la regresión.
- Tras ajustar el límite de dígitos de WhatsApp, la prueba específica del footer volvió a aprobar **3/3** viewports.
- Capturas completas posteriores disponibles fuera del repositorio en `C:\Users\doger\.codex\visualizations\2026\11\07\01a1b70b-d252-7443-adfd-053affab3705\radio-rumbo-04e8-review\footer-after\` (18 archivos, seis páginas × tres viewports).

#### Pendientes

- Revisar las capturas `footer-after` frente al paquete 04E.6/04E.8 y solicitar aprobación visual humana; la validación automatizada no sustituye ese criterio.
- Mantener 04E pendiente de aprobación visual humana; esta unidad no modifica proveedores, audio, TEVE, bases, credenciales ni la campaña institucional.

### 04E — dirección artística e iconografía institucional (2026-12-12)

#### Implementación

- Se incorporó `@phosphor-icons/core` 2.1.1 como dependencia local y se distribuyó únicamente el subconjunto de SVG utilizado en `public/assets/icons/phosphor/`. No se carga una biblioteca desde CDN ni se aceptan nombres de iconos desde datos administrables.
- `app/Helpers/IconHelper.php` centraliza un catálogo cerrado, valida tamaños, escapa etiquetas accesibles y devuelve SVG local con `currentColor`; los iconos decorativos quedan ocultos para lectores de pantalla.
- Header, footer, reproductor flotante y navegación administrativa usan la misma gramática visual: señal, menú, redes, contacto, reproducción/pausa, secciones y acciones de sesión. La funcionalidad de audio, navegación, permisos y enlaces no cambia.
- Los controles del reproductor conservan un fallback visible sin JavaScript y alternan play/pausa mediante clases, sin insertar símbolos tipográficos ambiguos. La barra administrativa mantiene etiquetas de texto y añade iconos como apoyo visual.

#### Criterios aplicados

- Taste/Expressive/Immersive/Storytelling/Editorial/Friendly/Professional/Premium/Contemporary: iconografía consistente, reconocimiento rápido de acciones y ritmo visual sobrio, sin emojis ni adornos competitivos.
- Modern Web Guidance y Web Design Guidelines: SVG local con `aria-hidden` cuando es decorativo, nombres accesibles en controles, `currentColor` para contraste contextual, foco visible y ausencia de dependencia JavaScript para comunicar acciones esenciales.

#### Pendiente de validación

- Vite: compilación correcta; se actualizaron `main.css`, `main.js` y `admin.css` servidos desde `public/assets/dist/assets/`.
- PHPUnit con PHP 8.4.27: **102 pruebas / 203 aserciones aprobadas**, incluidas tres pruebas unitarias del catálogo cerrado.
- PHPStan nivel 6: **0 errores**; PHPCS y `composer validate --strict`: aprobados.
- Playwright público: **60/60 aprobadas** en móvil, tablet y escritorio. La regresión cubre los SVG locales del header/footer/reproductor y mantiene el login público sin autenticación.
- `git diff --check`: aprobado (solo advertencias de normalización CRLF propias de Windows).
- La regresión administrativa autenticada no se ejecutó en este ciclo; el marcado y estilos del sidebar se validaron por sintaxis y compilación. Las capturas nuevas deberán conservarse fuera del repositorio; la aprobación estética humana de 04E continúa pendiente.

### 04E — refinamiento avanzado de composición (2026-12-12)

- Home deja de forzar una columna única para noticias: con más de un registro usa una composición editorial protagonista/secundarias y mantiene un estado de una sola tarjeta sin filas vacías. El hero incorpora acentos coral y azul verdoso sobre la identidad verde, además de un movimiento ambiental CSS reducido automáticamente con `prefers-reduced-motion`.
- En Vivo jerarquiza audio y Facebook con columnas asimétricas, superficies semánticas y bordes de estado; no cambia el iframe TEVE, la URL ni el comportamiento del audio.
- Noticias adopta una primera tarjeta editorial destacada y secundarias más compactas, con reflow a una columna en móvil. Publicidad/Contacto diferencia visualmente canales mediante iconos Phosphor y superficies cálidas sin alterar los enlaces.
- Equipo recibe una superficie editorial clara con acentos cromáticos alternados y tratamiento adaptable para cantidades impares. El dashboard administrativo incorpora iconos en métricas, acciones rápidas y módulos sin sustituir etiquetas textuales ni permisos.
- La dirección visual resultante usa `#91C82D`, `#72A223`, `#09110C` y `#F7F8F3` como base, con `--color-accent-coral`, `--color-accent-sky`, `--color-accent-gold` y `--color-surface-warm` como tokens semánticos limitados.
- Motion continúa cubriendo la entrada escalonada del hero, microinteracciones del reproductor y transiciones del dock. La animación ambiental añadida es CSS y respeta reducción de movimiento; no se reinstala GSAP porque este ciclo no necesita timelines SVG ni coordinación que justifique duplicar el runtime.

#### Validación pendiente de este ciclo

- PHP 8.4.27: sintaxis correcta en las vistas modificadas.
- Vite: compilación correcta; `main.css` quedó en 62.05 kB y `admin.css` en 24.44 kB.
- PHPUnit: **102 pruebas / 203 aserciones aprobadas**; PHPStan nivel 6: **0 errores**; PHPCS y `composer validate --strict`: aprobados.
- Playwright público: **60/60 aprobadas** en móvil, tablet y escritorio, incluyendo reflow a 320 px, iconografía y nuevas superficies de Home/Contacto.
- Se inspeccionaron capturas completas actualizadas de Home, Noticias y Publicidad/Contacto en `C:\Projects\radio-rumbo\test-results\` (artefactos ignorados por Git). La regresión administrativa autenticada y las capturas de módulos poblados siguen requiriendo el MariaDB temporal validado; no se inició ninguna base ni se modificaron datos reales.
- Se hizo un único intento del lanzador autenticado con `scripts/run-e2e.ps1 -Port 8083`; quedó bloqueado antes de iniciar servidor por la ausencia de `E2E_EDITORIAL_EMAIL` en el almacén DPAPI. No se realizaron solicitudes de login ni escrituras de pruebas.
- `git diff --check`: aprobado, con las advertencias CRLF habituales de Windows.

### 04E — refinamiento de Programación y dashboard (2026-12-12)

#### Implementación

- Programación conserva los enlaces GET y los horarios originales, pero ahora presenta una línea temporal con iconos locales de calendario, reloj, micrófono y señal; el estado «En vivo ahora» combina texto, icono y acento de color sin depender solo del color.
- El selector de días se mantiene como navegación semántica, con scroll horizontal, `scroll-snap-type: inline proximity` y objetivos táctiles estables cuando los siete días no caben. No se reordenan enlaces ni se introduce un patrón de tabs que altere la navegación del documento.
- Las entradas de la parrilla tienen una transición de énfasis discreta y el modo `prefers-reduced-motion: reduce` elimina animación y transición. El estado vacío continúa siendo visible cuando no hay programas.
- El dashboard administrativo usa una rejilla `auto-fit` para que las métricas se adapten al número real de permisos de cada rol; las tarjetas mantienen altura y alineación coherentes sin inventar estadísticas. Las acciones rápidas conservan sus etiquetas, iconos y permisos efectivos.
- La regresión pública se hizo robusta frente a estados vacíos legítimos: contraste de Noticias valida la tarjeta cuando existe y, si no, verifica el estado editorial y el fallback de Facebook; Programación valida iconos cuando hay parrilla y el estado vacío cuando no la hay.

#### Criterios aplicados

- Modern Web Guidance (`responsive-design`, `css-layout`, `tabs`, `navbar`, `scroll-entry-exit-effects`): se utilizan `flex` con `gap`, `overflow-x: auto`, `scroll-snap`, tamaños intrínsecos, iconos decorativos con texto visible, animaciones CSS progresivas y `prefers-reduced-motion`. No se usa `overflow: hidden` para ocultar desbordamientos ni se adopta un tablist artificial para navegación por días.
- Design Taste, Expressive, Immersive, Editorial, Storytelling, Premium, Contemporary, Friendly y Professional: ritmo cronológico, jerarquía de programa/horario/conductor, acentos cromáticos funcionales y microinteracciones contenidas que no compiten con el reproductor.

#### Validación ejecutada

- Sintaxis PHP de `resources/views/public/schedule.php`: correcta.
- Vite: compilación correcta (`main.css` 63.38 kB; `admin.css` 24.68 kB).
- PHPUnit con PHP 8.4.27: **102 pruebas / 203 aserciones aprobadas**.
- PHPStan nivel 6: **0 errores**; PHPCS y `composer validate --strict`: aprobados.
- Playwright público: **60/60 aprobadas** en móvil, tablet y escritorio.
- Regresión autenticada temporal: **150/150 aprobadas** con MariaDB 10.4.32 temporal, `radio_rumbo_e2e`, tres roles, un worker y tres viewports. Se validaron autenticación, RBAC, banners, noticias, multimedia, sesiones, reproductor y contenido representativo. Base, usuario, servidor y datadir temporales fueron eliminados; `radio_rumbo` no se tocó.
- Evidencia visual persistente: `C:\Users\doger\AppData\Local\RadioRumbo\04e8-refinamiento-2026-12-12\index.html` con 72 capturas (30 públicas en 320/375/768/1366/1920 y 42 administrativas de Super Admin, Admin y Editorial en 375/768/1366). La campaña popup institucional no se activó.
- `git diff --check`: sin errores; solo advertencias de normalización CRLF propias de Windows.

### Transición a 04F — primera unidad multimedia (2026-12-17)

- La primera inspección de 04F no confirmó una excepción reproducible en la actualización de Equipo; el flujo de servicio conserva la imagen anterior ante errores y `ImagePolicy` se resuelve en el namespace correcto. Se corrigió la brecha de cobertura ampliando el escenario E2E de Equipo para edición sin carga, reemplazo, respuesta HTTP y eliminación explícita.
- El reproductor global incorpora un panel expandido que reutiliza el programa actual y el siguiente de `ProgramScheduleService`, usa carátulas persistentes de `program_profiles` con logotipo institucional como fallback, no inicia audio al abrirse y gestiona `Escape`, foco y `aria-expanded`.
- Se amplió `scroll-padding-bottom` para que la barra/panel fijo no oculten el contenido enfocado; el layout móvil conserva play/pausa, nombre y expansión, trasladando acciones secundarias al panel.
- La identidad multimedia de programación queda preparada mediante `program_profiles` y `programs.program_profile_id`; la migración aditiva está protegida para `radio_rumbo_e2e` y debe ensayarse antes de habilitarla en una base habitual. Sin esa migración, la aplicación conserva el flujo anterior y el fallback institucional.
- La validación E2E autenticada de `team-media.spec.js` y las capturas administrativas de esta unidad quedan pendientes de ejecutar en la instancia `radio_rumbo_e2e`; las capturas públicas y del reproductor ya están disponibles fuera del repositorio. No se modificó `radio_rumbo` ni se inició una base temporal en este ciclo.
