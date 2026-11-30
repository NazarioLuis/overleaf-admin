# Validación realizada

Fecha: 27/11/2026. Entorno local Windows, PHP 8.2.35. No se modificó la instalación existente de Overleaf.

| Comprobación | Resultado y alcance |
| --- | --- |
| PHPUnit 11.5.58 | **48 pruebas, 200 aserciones** correctas tras añadir eliminación administrativa. SQLite en memoria, lector MongoDB y HTTP de Overleaf simulados; BSON usa la extensión oficial real. |
| Autenticación | Login administrativo, credenciales incorrectas, usuario normal, usuario eliminado, versión desconocida, suspensión, reconfirmación, cuentas de espera, MFA, identidades externas, SSO administrado y roles parciales. |
| Sesiones y autorización | Rotación de sesión y ausencia de hashes en ella; revocación administrativa en petición siguiente y en petición HTTP real al endpoint Livewire. Sin tabla local de usuarios. |
| Seguridad HTTP | CSRF activado expresamente para su prueba; límite de intentos, rutas protegidas y ausencia de registro/recuperación pública. Un fallo simulado de conexión retorna 503 sin mostrar URI. |
| Consultas e interfaz | Dashboard, directorio Livewire vacío, ficha con propiedad/permisos/invitaciones/auditoría, filtros por fechas y consultas de usuarios eliminados bajo su envoltorio real. |
| Exportaciones | CSV con neutralización de fórmulas; XLSX generado y reabierto para comprobar tipos de celda de texto; validación de fechas e intentos de inyección de tipos antes de consultar MongoDB. |
| Frontend | `npm run build` correcto con Vite 6.4.6. Chart.js y Tailwind compilados; sin servidor Node requerido en producción. |
| Plantillas | `php artisan view:cache` correcto. |
| Estilo PHP | Laravel Pint correcto. |
| Dependencias | `composer validate --strict --no-check-publish` correcto; `composer audit` sin avisos; `npm audit --omit=dev` sin vulnerabilidades. |
| SQLite | Migraciones propias ejecutadas correctamente de forma local; sesiones con identificadores MongoDB de tipo string, auditoría/configuraciones y caché. Las pruebas posteriores fuerzan `:memory:`. |
| Docker Compose | `docker compose config --quiet` correcto; se usa una única aplicación y red externa. El cliente Docker muestra advertencia de acceso a su configuración de usuario; el análisis de Compose finaliza con código 0. |
| Navegador | Chrome headless: acceso de escritorio y móvil, dashboard de escritorio/móvil con datos sintéticos solo para revisión visual. Chart.js visible. Emulación móvil de 390×844: ancho de documento 390 px, sin desbordamiento horizontal en ambas páginas. |

La extensión MongoDB 2.5.8 para PHP 8.2 NTS/x64 se descargó de las publicaciones oficiales de MongoDB y se verificó su SHA256. Está en `.tools`, excluida del repositorio y del contexto Docker; se carga mediante `php -d extension=...` sin modificar el PHP global. Las capturas, el render de prueba y los perfiles de navegador también permanecen excluidos. La vista previa usó un router temporal fuera de `public`; el servidor local fue detenido y esa ruta no forma parte de Laravel ni del contenedor.

## Pendiente de comprobar en el servidor de despliegue

- Construcción y arranque de la imagen Docker: no había daemon Docker disponible en este entorno.
- Resolución de la red externa, hosts anunciados por el replica set, conexión y permisos reales sobre MongoDB 8.0 de Overleaf.
- Inicio de sesión con una cuenta administradora real. Se verificó código/formato bcrypt y comportamiento con fixtures; no se recibieron ni solicitaron credenciales reales.
- Agregaciones y tiempos de consulta sobre los documentos reales. Las pruebas de consultas capturan las estructuras utilizadas, pero no sustituyen su ejecución en MongoDB.
- HTTPS, cabeceras de proxy, cookies Secure, persistencia/reinicio y recuperación del volumen en el servidor.
- Creación/edición de usuarios y restablecimiento de contraseñas: **no implementados**, al no haberse acreditado un mecanismo de escritura que respete los efectos internos de Overleaf. No se exponen acciones incompletas ni escrituras directas.

El acceso local de esta instalación fue confirmado por el usuario como simple, sin autenticación externa, MFA, CAPTCHA ni comprobación HIBP activos. La versión e imagen se identificaron desde `overleaf-authentication.txt`. Esta revisión no equivale a inspección remota en vivo de sus ajustes. El ejemplo de entorno se limita a ese perfil confirmado; si cambia la versión o se habilitan controles adicionales, debe cerrarse el acceso hasta revisar la integración.

## Ampliación: eliminación administrativa de proyectos

Se añadió la confirmación y eliminación de proyectos ajenos mediante HTTP a Overleaf, manteniendo MongoDB de solo lectura. La opción respeta `OVERLEAF_READ_ONLY`; requiere contraseña actual, CSRF de Laravel y Overleaf, confirmación cifrada ligada al administrador y al proyecto, caducidad, reautenticación y bloqueo de operaciones simultáneas. La confirmación nativa esperada es HTTP 200 con cuerpo `OK`; redirecciones, HTML y errores no se notifican como éxito.

Se añadieron 15 pruebas con HTTP simulado que cubren éxito sobre un proyecto ajeno, modo de solo lectura, invitado, contraseña incorrecta, revocación administrativa, ID incorrecto, cambio de propietario, caducidad, manipulación de confirmación, denegación remota, MFA/redirección adicional, HTML engañoso, CSRF, rechazo de envío de credenciales por HTTP, exclusión de operaciones simultáneas y limitación de intentos. Las peticiones no simuladas se bloquean durante estas pruebas. Suite completa: **48 pruebas, 200 aserciones** correctas. Recursos compilados y plantillas Blade verificadas.

Pendiente: verificar el login, los tokens CSRF, `DELETE /Project/{id}` y los efectos del borrado en la instancia real de CE 6.3.4. Se revisaron las rutas y el flujo de eliminación de la rama pública principal, además de la autorización de la versión instalada disponible en el informe local; no se presume equivalencia exacta entre versiones. No se modificaron proyectos reales ni contenedores de Overleaf.
