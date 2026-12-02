# Matriz de permisos acordada

| Módulo | Super Admin | Admin | Editorial |
| --- | --- | --- | --- |
| Dashboard adaptado | Sí | Sí | Sí |
| Usuarios | Sí | No | No |
| Configuración | Sí | No | No |
| Programación | Sí | Sí | No |
| Equipo | Sí | Sí | No |
| Banners | Sí | Sí | No |
| Avisos urgentes | Sí | Sí | No |
| Noticias | Sí | No | Sí |
| Mensajes | No | No | No |

La autorización se aplica en servidor mediante middleware/controladores. Ocultar enlaces no sustituye la comprobación de sesión, rol, CSRF y permiso en cada operación HTTP. Un usuario sin permiso no debe ver el módulo, sus métricas, acciones ni datos, ni acceder mediante URL directa.

La incorporación efectiva del rol Editorial requiere revisar roles, middleware, sesiones, controladores de noticias, navegación y pruebas antes de migrar datos. Este documento no autoriza migraciones ni cambios de credenciales.
