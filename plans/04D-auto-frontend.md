# Radio Rumbo — Plan 04D.AUTO.FRONTEND

## Alcance

Mejorar progresivamente la experiencia pública y administrativa sin cambiar el MVC PHP, la persistencia, el reproductor de audio, TEVE ni los controles de seguridad.

## Hitos

| Hito | Alcance | Criterio de aceptación | Estado |
| --- | --- | --- | --- |
| 01 | Home, Publicidad/Contacto, Programación y Noticias | Jerarquía clara, copy veraz, responsive en móvil/tablet/escritorio y sin regresiones públicas | Validado en público |
| 02 | En Vivo y componentes multimedia | Video, audio, estados y embeds accesibles; sin autoplay ni cambios de proveedor | Pendiente |
| 03 | Equipo y estados vacíos | Presentación consistente sin inventar personas o datos | Pendiente |
| 04 | Sistema compartido y administración | Mejoras justificadas de navegación, tarjetas, formularios y tablas | Pendiente |
| 05 | Cierre de calidad | Vite, PHPUnit, PHPStan, PHPCS, Playwright y diff check aprobados | Pendiente |

## Decisiones

- Mantener PHP MVC server-rendered, Vite, CSS/JavaScript propios, FilePond y Splide.
- Conservar la identidad verde, el reproductor flotante, la transmisión TEVE y el contenido institucional existente.
- Preferir HTML semántico, CSS Baseline Widely Available, foco visible, `prefers-reduced-motion` y mejoras medibles.
- No inventar contenido, no modificar bases o credenciales y no añadir dependencias sin necesidad demostrada.
- Preservar cambios locales y trabajar sin commits, push ni despliegues.
- La modularización visual se limita a responsabilidades claras y reutilización comprobable; no se crean componentes por tamaño o por estética.
- Cada cambio visual debe contrastarse con capturas revisadas y pruebas de interacción, no solo con ausencia de overflow.

## Progreso comprobado

- Home: CTA de video aclarado y redundancia de frecuencias intermedia eliminada.
- Publicidad/Contacto: jerarquía y proporciones refinadas; canales existentes preservados. Se añadió encabezado contextual para los canales y se corrigió el contraste de botones secundarios sobre tarjetas claras.
- Banners: dimensiones explícitas, carga diferida, decodificación asíncrona y prioridad baja para imágenes no críticas.
- Programación: contexto visible y accesible del día seleccionado.
- Evidencia visual: captura completa móvil antes/después confirmó y verificó la corrección de contraste en Facebook y mapas.
- Validación pública: 27/27 pruebas Playwright aprobadas en móvil, tablet y escritorio; capturas completas de Publicidad/Contacto generadas en móvil.
- Noticias y En Vivo: capturas completas revisadas en móvil, tablet y escritorio. Los iframes externos pueden quedar vacíos por el proveedor; la interfaz conserva fallback y no se alteró ningún proveedor.
- Accesibilidad multimedia: iframes de Facebook y TEVE vinculados semánticamente con sus descripciones mediante `aria-describedby`; textos de fallback corregidos.
- Regresión de contraste: prueba Playwright específica para botones secundarios de Publicidad/Contacto añadida y aprobada en los tres viewports.
- Validación ampliada de esta sesión: 30/30 pruebas públicas Playwright aprobadas.
- Equipo: capturas completas revisadas en móvil, tablet y escritorio. La composición es estable; los perfiles `[DEMO]` provienen de datos administrados y permanecen visibles con su marca explícita, sin inventar ni filtrar desde la vista.
- Componentes compartidos: verificado que el reproductor flotante mantiene el espacio inferior previsto; su superposición durante el desplazamiento es intencional y no se modificó.
- Header compartido: el enlace de navegación ahora identifica explícitamente “Publicidad y contacto”, alineando la etiqueta con su destino real.
- Regresión específica de componentes: 9/9 casos aprobados para contraste WCAG, referencias `aria-describedby` y etiqueta de navegación en móvil, tablet y escritorio.
- Regresión pública completa actual: **36/36** pruebas Playwright aprobadas en móvil, tablet y escritorio, incluyendo navegación, overflow, embeds, contraste y sesión anónima.
- Regresiones de accesibilidad: la prueba de contraste ahora calcula ratio WCAG y otra prueba verifica que cada `aria-describedby` de los embeds resuelva texto existente. La ejecución mostró todos los casos como `ok`, aunque el proceso de reporte de Playwright no terminó limpiamente y se interrumpió para evitar procesos huérfanos.
- Validación PHP: PHPUnit 82/138, PHPStan nivel 6 sin errores, PHPCS aprobado.
- Vite y `git diff --check`: aprobados.
- Cierre Git: se verificó que `.htaccess` solo añade `live.teve.pro` a `frame-src` además de una línea en blanco no funcional; el build Vite reproduce los 13 artefactos esperados. Se corrigió `run-e2e.ps1` para limpiar variables sensibles al finalizar.

## Próximo ciclo

Completar la regresión E2E administrativa desde el PowerShell autorizado del propietario. En Codex, el intento sigue bloqueado por contexto DPAPI con `CryptographicException: Clave no válida para utilizar en el estado especificado`; no se realizaron reintentos ni cambios de seguridad. Los hitos públicos de Home, En Vivo, Programación, Noticias, Equipo, Publicidad/Contacto y componentes compartidos quedan validados con evidencia visual y automatizada.
