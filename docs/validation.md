# Validación realizada

Fecha: 27/11/2026. Entorno local Windows, PHP 8.2.35. No se modificó la instalación existente de Overleaf.

| Comprobación | Resultado y alcance |
| --- | --- |
| PHPUnit 11.5.58 | **87 pruebas, 399 aserciones** correctas tras incorporar diagnóstico de la integración SSH. SQLite en memoria, lector MongoDB y procesos SSH simulados; BSON usa la extensión oficial real. |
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

## Ampliación inicial: eliminación por HTTP (sustituida por SSH)

Se añadió la confirmación y eliminación de proyectos ajenos mediante HTTP a Overleaf, manteniendo MongoDB de solo lectura. La opción respeta `OVERLEAF_READ_ONLY`; requiere contraseña actual, CSRF de Laravel y Overleaf, confirmación cifrada ligada al administrador y al proyecto, caducidad, reautenticación y bloqueo de operaciones simultáneas. La confirmación nativa esperada es HTTP 200 con cuerpo `OK`; redirecciones, HTML y errores no se notifican como éxito.

Se añadieron 15 pruebas con HTTP simulado que cubren éxito sobre un proyecto ajeno, modo de solo lectura, invitado, contraseña incorrecta, revocación administrativa, ID incorrecto, cambio de propietario, caducidad, manipulación de confirmación, denegación remota, MFA/redirección adicional, HTML engañoso, CSRF, rechazo de envío de credenciales por HTTP, exclusión de operaciones simultáneas y limitación de intentos. Las peticiones no simuladas se bloquean durante estas pruebas. Suite completa: **48 pruebas, 200 aserciones** correctas. Recursos compilados y plantillas Blade verificadas.

Pendiente: verificar el login, los tokens CSRF, `DELETE /Project/{id}` y los efectos del borrado en la instancia real de CE 6.3.4. Se revisaron las rutas y el flujo de eliminación de la rama pública principal, además de la autorización de la versión instalada disponible en el informe local; no se presume equivalencia exacta entre versiones. No se modificaron proyectos reales ni contenedores de Overleaf.

## Ampliación del 30/11/2026: acceso bajo `/manager`

Se reconoce `X-Forwarded-Prefix` solo desde los proxies configurados como fiables. Las redirecciones de acceso utilizan la ruta nombrada y Livewire se integra mediante Vite con `@livewireScriptConfig`, fijando su URL de actualización mediante el generador de URLs de Laravel. El ejemplo de entorno incorpora `SESSION_PATH`, y el README documenta Nginx, cookies y reconstrucción para el despliegue bajo un prefijo.

Cuatro pruebas adicionales simulan el comportamiento de un proxy que retira `/manager` antes de enviar la petición: formulario de acceso, recursos, ruta de cookie, login/logout, navegación, configuración y actualización HTTP de Livewire, revocación administrativa durante esas actualizaciones y rechazo de encabezados de un proxy no fiable. La suite completa pasa con **52 pruebas y 225 aserciones**. Los casos anteriores también mantienen la compatibilidad con despliegues en la raíz del dominio. La compilación Vite finaliza correctamente.

En Chrome headless, un servidor temporal local que simula la retirada del prefijo y utiliza un lector MongoDB de prueba cargó `/manager/usuarios`, CSS y JavaScript bajo `/manager/build/`, e inicializó un componente Livewire. Al escribir en el campo de búsqueda, el navegador recibió HTTP 200 desde `/manager/livewire/update`, sin excepciones JavaScript. El servidor temporal y los scripts están fuera de `public`, excluidos del contexto Docker y del repositorio. Esta comprobación no incluye el Nginx remoto ni la instancia real de Overleaf.

## Filtros por usuario y administración de cuentas

Los proyectos pueden filtrarse por ID, nombre, apellido o correo del usuario, distinguiendo propiedad y las cinco listas de colaboración observadas. Las consultas y contadores utilizan el mismo filtro y lo conservan en la paginación. Una búsqueda sin coincidencias no devuelve todos los proyectos y una búsqueda de más de 50 usuarios exige precisarla. Se validan los tipos y las relaciones antes de consultar MongoDB.

Se añadió una integración SSH **opcional y desactivada por defecto** para eliminar, suspender o reactivar cuentas desde sus fichas. Ejecuta un script por stdin en el contenedor existente `sharelatex`; no instala archivos en él ni monta el socket Docker en el Manager. El código público de `UserDeleter`, `UserSessionsManager`, `UserAuditLogHandler` y el script oficial de eliminación se revisó para comprobar las interfaces utilizadas. La suspensión es una extensión del Manager sobre el campo `suspended` y no se presenta como una API oficial de desactivación de CE.

La ejecución exige confirmación cifrada, correo del destinatario, contraseña del administrador, revalidación de permisos, CSRF y exclusión de operaciones simultáneas. El script nativo vuelve a comprobar la identidad administrativa, impide modificar la cuenta propia y comprueba las funciones/modelos disponibles. Los fallos o resultados parciales nunca se notifican como éxito. Se purgan las sesiones del destinatario en SQLite tras intentar la operación para que no revivan al reactivar la cuenta. OpenSSH utiliza verificación estricta del host y una clave de servicio; el arranque conserva permisos 700/600 dentro de `storage/app/private/ssh`.

Validación final: **68 pruebas PHP, 297 aserciones**, más **6 pruebas Node** del script con módulos nativos simulados. Incluye filtros, paginación, inyección de tipos, confirmaciones, contraseñas, revocación, modo de solo lectura, cuenta propia, cambio de destinatario/acción, caducidad, limpieza de sesiones locales, configuración SSH y resultados parciales. El script pasa `node --check`; recursos Vite y plantillas Blade compilan correctamente; `docker compose config --quiet` finaliza con código 0. Las pruebas Node se ejecutan con `node --experimental-vm-modules --test tests/native/user-admin.test.mjs` y no requieren una instancia real de Overleaf.

Pendiente: construir la imagen con OpenSSH y validar conexión, clave, permisos del usuario de servicio, versión instalada y efectos reales de eliminación/suspensión/reactivación en el servidor. No se ejecutó SSH contra la instalación, no se modificaron cuentas ni proyectos reales y no se verificó la desconexión de sockets de edición ya abiertos. Los resultados simulados no equivalen a una prueba funcional contra Overleaf.

## Corrección del formulario de administración de cuentas

Se corrigió una directiva Blade `@else` pegada al texto que se mostraba literalmente. Cada acción ahora muestra únicamente su advertencia. El correo de confirmación del destinatario admite diferencias de mayúsculas y espacios exteriores, manteniendo la validación del usuario, acción, administrador, estado y vencimiento de la confirmación cifrada. Se muestra por separado la identidad del administrador para distinguirla del correo del destinatario y orientar el autocompletado del navegador.

Los errores diferencian correo incorrecto, formulario inválido, cuenta/acción/administrador distintos, caducidad y cambio de datos o estado. La causa exacta del rechazo informado en el servidor no pudo determinarse a partir del antiguo mensaje genérico. Las regresiones verifican las tres advertencias, normalización del correo y mensajes específicos, y comprueban que una confirmación inválida nunca ejecuta SSH. Resultado: **72 pruebas PHP, 329 aserciones** y compilación de vistas correctas. No se realizaron operaciones sobre cuentas reales.

## Confirmaciones sin contraseña, invitación y papelera

Las operaciones de cuentas solicitan solo el correo del destinatario; la eliminación de proyectos conserva la confirmación por ID. Se retiró la segunda solicitud de contraseña tanto de las vistas como de la validación de las acciones. La autorización actual se vuelve a consultar mediante el proveedor de usuarios y dentro del script de Overleaf; permanecen CSRF, modo de solo lectura, confirmaciones cifradas con caducidad, límites y bloqueos de concurrencia.

La eliminación de proyectos ahora utiliza la misma configuración SSH que las cuentas y delega en `AuthorizationManager.canUserAdminProject` y `ProjectDeleter.deleteProject`, verificando propietario y nombre antes de actuar y ausencia del proyecto después. El mecanismo HTTP anterior con login por operación fue retirado. No se guardan contraseñas ni cookies de Overleaf para realizar estas acciones. El límite del proceso es 180 segundos y el bloqueo de proyecto se ajustó a 210 segundos.

El directorio de usuarios enlaza al formulario nativo `/admin/register` de `OVERLEAF_BASE_URL`, independiente del prefijo del Manager. Se contrastó esa ruta con la documentación oficial de gestión de usuarios de Overleaf. No se enviaron invitaciones durante el desarrollo.

La proyección de proyectos incorpora el campo observado `trashed`. La columna Papelera distingue la situación del propietario; en la ficha de una persona muestra la situación de esa persona. Un campo ausente se muestra como no disponible y no se interpreta como papelera vacía. Las pruebas cubren papelera del propietario, de colaboradores, valores ausentes, recuento sin duplicados, renderizado de ambas vistas y enlace de invitación.

Resultado: **75 pruebas PHP y 354 aserciones**, más **8 pruebas Node** con módulos nativos simulados. También se comprobaron compilación de vistas, recursos Vite y sintaxis del script. Pendiente validar SSH y las operaciones reales en CE 6.3.4; ninguna cuenta ni proyecto real se modificó y no se verificó el envío real de correo de invitación.

## Diagnóstico de operaciones no confirmadas

Se comprobó que los controladores devolvían un único mensaje para errores de configuración, SSH y ejecución nativa. Se añadieron fallos tipados con mensajes controlados para claves, known_hosts, autenticación, conectividad, Docker, contenedor, permisos administrativos y compatibilidad de módulos. No se devuelve el stderr remoto ni mensajes de excepciones nativas, que podrían contener datos sensibles. Los fallos desconocidos y los que ocurren después de iniciar cambios mantienen la advertencia de posible resultado parcial.

El nuevo comando `manager:check-ssh` ejecuta un script separado de lectura que verifica acceso y APIs, y realiza una consulta `User.exists` sin actualizar cuentas, proyectos ni sesiones. Funciona incluso con las operaciones administrativas deshabilitadas. No comprueba los permisos de un administrador concreto ni la revocación real de sesiones en Redis.

Validación: **87 pruebas PHP y 399 aserciones**, más **10 pruebas Node** con módulos simulados. Se probaron ocho errores representativos de SSH/Docker, archivos ausentes sin ejecución remota, propagación del motivo al formulario, advertencia de cambios parciales y comprobación sin llamadas de escritura. La sintaxis del script de comprobación y el registro del comando Artisan se verificaron. No se accedió al servidor del usuario: la causa concreta del error informado sigue pendiente de la salida del diagnóstico en esa instalación.

## Autocompletado y ficha de proyectos (30/11/2026)

El filtro sugiere hasta diez usuarios por nombre, apellido o correo a partir de dos caracteres. El correo seleccionado se compara de forma exacta sin distinguir mayúsculas. El listado resuelve los propietarios en una consulta por página y muestra nombre y correo. La ficha incorpora descripción, compilador, idioma, fechas disponibles, estado de papelera, colaboradores y permisos, invitaciones vigentes y auditoría con paginación independiente. Las consultas proyectan únicamente los campos necesarios y no incluyen contraseñas, tokens ni documentos del proyecto.

Validación: 93 pruebas PHP y 435 aserciones; una prueba Node del autocompletado comprueba el prefijo, la cancelación y el descarte de respuestas tardías. Se verifican también autenticación, validación de entradas, nombres, permisos sin duplicados, descripción escapada, proyecciones, paginación y rutas bajo /manager. Vite y las plantillas Blade compilan correctamente. Estas comprobaciones utilizan lectores MongoDB simulados y un DOM simulado; no equivalen a una prueba en navegador ni contra la instancia real de Overleaf.

## Invitación de registro desde el Manager (30/11/2026)

El formulario de Usuarios permite invitar por correo mediante SSH y los módulos nativos de registro, tokens y correo de Overleaf. Se usa una contraseña aleatoria y un enlace de activación de siete días; ningún token ni contraseña vuelve al Manager. Se rechazan cuentas existentes, se comprueba la configuración de correo antes de crear y se diferencia un fallo SMTP posterior a la creación de un envío confirmado. No se utiliza la función nativa que absorbe errores de correo: se llama al envío nativo explícitamente para poder informar del fallo. El código público principal de UserRegistrationHandler, EmailHandler y EmailSender se revisó; no se obtuvo una etiqueta pública exacta de CE 6.3.4, por lo que se comprueban las funciones presentes al ejecutar y sigue pendiente validar la instalación real.

Resultado: 100 pruebas PHP, 473 aserciones y 14 pruebas Node (incluyendo regresiones existentes). Se comprueban autorización revocada, autenticación, modo de solo lectura, integración deshabilitada, validación de correo, normalización, ejecución SSH, auditoría, prefijo /manager, duplicados, configuración de correo y fallos parciales. Pint, compilación Blade y sintaxis Node correctos. Las pruebas utilizan procesos y módulos nativos simulados; no se enviaron invitaciones reales ni se comprobó la entrega SMTP o la activación real.

## Importación de invitaciones desde Excel (30/11/2026)

Se añade carga XLSX/XLS con cabecera Correo/Email en la primera hoja, límites de 5 MB, 1.000 filas y 50 columnas, filtro de lectura y límite de tamaño descomprimido. Se usan valores sin evaluar fórmulas. Los correos se normalizan y se clasifican como nuevos, existentes, duplicados o inválidos; las búsquedas incluyen los correos secundarios mediante consultas de hasta 200 direcciones. La vista permite filtrar nuevos y seleccionar los destinatarios sin enviar nada durante el análisis.

Cada invitación es una solicitud autenticada con CSRF, revalidación del administrador, límite de frecuencia y bloqueos compartidos por lote y por correo. Se comprueba de nuevo la cuenta antes del envío y se reutiliza el script nativo de invitación. Los resultados se guardan en caché por administrador durante dos horas desde el análisis o último envío; se marca el intento antes de ejecutar SSH para evitar reenvíos tras una respuesta perdida. La interfaz procesa secuencialmente, permite detenerse después del envío actual y para ante errores. Los intentos no se reenvían automáticamente. No requiere trabajadores de cola ni conserva la planilla.

Validación: 108 pruebas PHP y 527 aserciones; 17 pruebas Node. Se prueban archivos XLSX/XLS generados, formatos y límites inválidos, fórmulas, normalización, duplicados, alias existentes, lectura sin enviar, usuario creado después del análisis, envío único pese a solicitudes repetidas, fallos parciales, bloqueos, propietario del lote, lote ausente, modo de solo lectura, acceso anónimo y prefijo /manager. Las pruebas del cliente usan un DOM simulado y comprueban selección, envío secuencial, CSRF, rutas, detención ante fallo y pérdida de respuesta. MongoDB, SSH y correo están simulados; queda pendiente probar una planilla real y la entrega de correos en la instalación.

## Google Sheets y normalización de cabeceras (01/12/2026)

La importación admite un enlace HTTPS de Google Sheets accesible sin autenticación, descargando un Excel temporal y reutilizando la lectura de la primera hoja, clasificación y selección existentes. La URL de exportación se construye solo con el ID del documento. Se restringen los destinos de red y las redirecciones a los dominios de documentos y descarga de Sheets; se mantienen los límites de tiempo, tamaño de descarga (incluso sin Content-Length), archivo descomprimido, filas y columnas. Los archivos temporales se eliminan también ante errores. No se guarda el enlace ni se incorporan credenciales Google. Las planillas privadas se pueden descargar manualmente como Excel e importar; no se implementó OAuth.

Las cabeceras se comparan eliminando diferencias de mayúsculas, tildes, espacios, guiones, guiones bajos y otros signos. Se reconocen Correo, Email, E-mail, Correo electrónico y Dirección de correo electrónico; se rechaza la presencia de varias columnas equivalentes. La normalización de cabecera no modifica los valores de correo más allá del tratamiento anterior.

Validación: 113 pruebas PHP, 576 aserciones. Nuevos casos cubren variantes de cabecera, BOM, separadores, ambigüedad, descarga de Google y vista previa sin invitaciones, redirección de descarga permitida, URLs externas rechazadas, destino de red no permitido, falta de permisos, HTML en vez de Excel y límite de descarga con y sin Content-Length. Pint, Vite y compilación Blade correctos. HTTP, MongoDB y SSH están simulados: no se descargó una planilla real de Google ni se enviaron correos reales durante estas pruebas.

## Enlace persistente e invitaciones programadas (01/12/2026)

El último enlace analizado correctamente se guarda por administrador en SQLite. Un modelo con atributos cifrados conserva enlace y últimos resultados; la programación, fechas y errores se mantienen fuera de la caché temporal de las importaciones manuales. Una migración exclusivamente SQLite añade fuentes e intentos. El formulario permite activar la revisión y la invitación automática, con frecuencia diaria de 24 horas predeterminada, además de hora y 15 minutos. Cambiar el enlace en otro análisis desactiva la programación hasta configurarla de nuevo. Se conserva APP_KEY para poder descifrar los datos tras reconstrucciones.

Se añade el comando manager:sync-invitations y su tarea cada minuto con exclusión de solapamientos. Solo descarga Google cuando una revisión está vencida; continúa las invitaciones pendientes en ciclos siguientes, con hasta cinco intentos por ejecución. Cada envío vuelve a consultar permisos y existencia de la cuenta. Los bloqueos comparten la clave por correo con las invitaciones manuales. El intento se escribe antes de SSH y una restricción única por administrador/correo evita repetirlo tras reinicios o respuestas perdidas. Los fallos de envío, estados sin confirmar y pérdida de permisos detienen la programación y se auditan. Un fallo de lectura conserva los resultados previos y espera la próxima revisión, sin enviar desde esos resultados mientras persista el error. No se mantiene un cursor SQLite abierto durante las llamadas de red.

Compose incorpora overleaf-manager-scheduler, con la misma imagen y volumen, usuario www-data y dependencia del estado saludable del servicio web. El proceso principal prepara permisos y migraciones antes de que arranque el programador; el segundo servicio ejecuta schedule:work sin publicar puertos. No requiere cron del host. Ambos servicios se actualizan mediante docker compose up -d --build --force-recreate.

Validación: suite de 121 pruebas PHP y 627 aserciones; ocho pruebas específicas con 49 aserciones verifican persistencia y cifrado, aislamiento por administrador, configuración diaria, detección y envío solo a nuevos, frecuencia de 24 horas con zona horaria, no repetir al día siguiente, modo de consulta, límite de cinco, continuación del resto, fallos parciales, intentos sin confirmar, revocación de permisos, cambio de enlace, resultados conservados ante fallos, bloqueos, modo de solo lectura y comando registrado. Se comprobó el formulario de programación bajo /manager. Pint, Blade y validación de Compose correctos. HTTP, MongoDB y SSH están simulados; no se levantó el segundo contenedor ni se enviaron correos reales, por lo que resta comprobar la programación en el servidor.

## Consulta de enlaces y reenvío de activación (01/12/2026)

Se añade Usuarios > Activación de cuentas y reenvío de enlaces. Una agregación de solo lectura cruza cada usuario con el último token de tipo password del mismo ID y correo principal, proyectando únicamente fechas y contador de consultas. No devuelve el token ni llama a las funciones que incrementan peekCount. Se filtra por enlace sin uso registrado (vigente, caducado o bloqueado), usado/invalidado y sin información, con búsqueda y paginación coherente con el contador. Los accesos a la cuenta se presentan separadamente mediante loginCount y lastLoggedIn.

El estado usedAt no prueba una activación completada: también se utiliza para invalidar tokens. Activación y recuperación de contraseña comparten el tipo password; la interfaz advierte que no puede distinguirlas siempre. Los datos ausentes o purgados no se clasifican como caducados. El umbral de consultas se basa en el código público revisado, MAX_PEEKS=4, y resta comprobarlo en la versión instalada.

El reenvío requiere confirmación del correo y permite 7, 14 o 30 días. Ejecuta por SSH un script independiente que revalida actor, destinatario y permisos nativos de cambio de contraseña; crea un token y envía el correo registrado. No recrea cuentas, no cambia la contraseña al enviar y no invalida los enlaces anteriores. Se conservan las restricciones de modo de solo lectura, autenticación local, CSRF, límites, bloqueo compartido por correo, espera de cinco minutos y auditoría. Se informa de errores parciales sin exponer enlaces ni credenciales.

Validación: 128 pruebas PHP, 680 aserciones y 21 pruebas Node. Casos nuevos cubren proyección segura de metadatos, filtros y paginación tras consultar el último token, estados en la interfaz y datos ausentes, confirmación del correo, vigencia de 30 días, límites inválidos, revocación de permisos, bloqueo compartido, cooldown, suspensión, modo de solo lectura, acceso anónimo y fallos SMTP. Se probaron las rutas de listado y confirmación bajo /manager. Las pruebas nativas verifican las tres vigencias, controles antes de crear el token, ausencia de creación de usuario/cambio de contraseña y reporte parcial del correo. Pint, Vite, Blade y sintaxis Node correctos. MongoDB y módulos SSH están simulados: no se ejecutó la agregación contra MongoDB real ni se enviaron enlaces reales.

## Corrección del listado de activaciones sin búsqueda (01/12/2026)

La etapa inicial de la agregación construía $match con un array PHP vacío cuando no había búsqueda. El controlador MongoDB lo serializa como un array BSON ([]), mientras $match exige un documento ({}), por lo que la consulta podía ser rechazada y el manejador genérico mostraba el mensaje de conexión no disponible. Se convierte explícitamente ese filtro a objeto, tanto vacío como con búsqueda. No cambian filtros, datos, tokens ni reenvíos.

Validación: 129 pruebas PHP y 686 aserciones. La regresión utiliza MongoDB BSON Document del controlador real para demostrar que el filtro anterior se codificaba como array y que la consulta corregida lleva un documento vacío. Se mantienen las pruebas de búsquedas, estados, paginación y reenvíos. Pint y git diff --check correctos. No se ejecutó contra el MongoDB remoto: la corrección verifica la serialización real y la página con lector simulado.

## Activación de la cuenta independiente del último enlace (01/12/2026)

La pantalla de activaciones incorpora Estado de activación y su filtro, separado del estado del enlace. Se muestra Activado si loginCount es numérico y mayor que cero o lastLoggedIn es una fecha BSON. En ausencia de esa evidencia se muestra Sin activación confirmada; esto no certifica que la cuenta nunca se haya activado. La suspensión se indica por separado. Reenviar un token no modifica estos datos de acceso y, por tanto, no devuelve a pendiente a una cuenta con acceso registrado.

La agregación calcula la evidencia a partir de los campos del usuario antes de filtrar y paginar; puede combinarse con el filtro del último enlace. Se conserva la conversión a documento BSON del filtro vacío. No se cambia MongoDB ni el proceso de envío de enlaces.

Validación: 132 pruebas PHP y 712 aserciones. Casos nuevos prueban evidencia de acceso con todos los estados del enlace, datos ausentes o inválidos, usuario previamente activado con un token nuevo pendiente, filtro combinado y conservación de parámetros en paginación, además de BSON válido. Blade y Pint correctos. Una ejecución simultánea de pruebas y compilación de vistas produjo bloqueos de archivos temporales en Windows; la suite completa se volvió a ejecutar de forma secuencial y pasó. Los lectores MongoDB siguen simulados: resta validar la consulta en el servidor real.

## Estado de activación único (01/12/2026)

La tabla elimina la columna Último enlace y unifica la presentación en Estado de activación. La evidencia de acceso tiene prioridad en la agregación, antes de aplicar filtros y paginación: una cuenta activada queda clasificada como activated aunque exista un token posterior vigente, caducado o sin usar. Para ella se ocultan las fechas y consultas del token. Los filtros de enlaces sin usar y caducados ya no incluyen las cuentas activadas. Se mantiene la consulta del resto de estados para cuentas sin evidencia de activación y la suspensión como información independiente.

Validación: 132 pruebas PHP y 714 aserciones. La regresión verifica la prioridad de activated en el cálculo MongoDB, la clasificación de un usuario con acceso previo y token nuevo, la ausencia de la columna contradictoria y del nuevo vencimiento en su fila, además de los filtros combinados. Pint, compilación Blade y git diff --check correctos. MongoDB continúa simulado y resta la comprobación en la instalación real.

## Pendientes como estado de usuario y colores (01/12/2026)

Usuarios incorpora Pendiente de activación como estado y filtro, junto a Activo, Suspendido, Cuenta de espera y Eliminado. Un componente compartido presenta verde, ámbar, rojo, azul y gris respectivamente en el listado y la ficha. Los textos de estado se comparten con CSV y Excel. La prioridad es eliminado, suspendido, espera y luego activo/pendiente según la evidencia de acceso. Activos excluye pendientes; el contador del resumen utiliza el mismo filtro. No se crean campos ni se escriben cambios de estado en MongoDB.

La pantalla de activaciones se simplifica a Pendientes de activación y reenvío. La exclusión de activos, suspendidos y cuentas de espera se aplica en el primer filtro MongoDB, antes de consultar tokens, contar o paginar. Las referencias antiguas a activados redirigen a Usuarios con su filtro de activos. Los pendientes conservan búsqueda, filtro del enlace, fechas y reenvío. Falta de acceso registrado sigue siendo un criterio de pendiente, sin afirmar que nunca se haya completado una activación.

Validación: 135 pruebas PHP, 749 aserciones. Se prueban estados y colores, prioridades, filtros opuestos de activo/pendiente, proyección de loginCount, representación y exportación del mismo estado, exclusión temprana y defensiva de cuentas activadas de los pendientes, redirección de URLs antiguas y serialización BSON de los filtros. Pint, Blade y git diff --check correctos. Las consultas MongoDB y los envíos siguen simulados; resta la comprobación visual y funcional en el servidor.
