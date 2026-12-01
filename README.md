# Overleaf Manager

Overleaf Manager es un panel web para administrar una instalación existente de **Overleaf Community Edition 6.3.4 con MongoDB 8.0**. Permite consultar usuarios, filtrar proyectos por usuario, revisar colaboradores, invitaciones y actividad, visualizar estadísticas y exportar usuarios a CSV o Excel. Los administradores pueden solicitar la eliminación de proyectos y, con la integración SSH opcional, eliminar, deshabilitar o reactivar cuentas.

Se accede con el correo y la contraseña de un administrador existente de Overleaf. La integración actual contempla autenticación local simple, sin MFA ni autenticación externa. El Manager mantiene una sesión independiente y comprueba los permisos administrativos en cada solicitud.

La aplicación está desarrollada con Laravel y Livewire. El servicio web utiliza PHP/Apache y un segundo servicio de la misma imagen ejecuta las tareas programadas. Consulta el MongoDB existente de Overleaf y utiliza SQLite para sesiones, caché, auditoría y programación. La eliminación de proyectos y las operaciones de cuentas utilizan una conexión SSH para ejecutar los módulos nativos dentro de Overleaf; el Manager no escribe directamente en MongoDB. Los recursos frontend se compilan al construir la imagen y no requieren un servidor Node en producción.

## Invitar a crear una cuenta desde el Manager

En **Usuarios → Invitar nuevo usuario**, introduce el correo y pulsa **Enviar invitación**. No se pide una contraseña: Overleaf crea la cuenta con una contraseña aleatoria y envía un enlace para que el destinatario establezca la suya, con una vigencia de siete días. La aceptación del envío por el servidor de correo no garantiza su entrega; revisa también spam.

Requiere la integración SSH existente (`OVERLEAF_USER_ADMIN_ENABLED=true` y sus variables `OVERLEAF_SSH_*`), `OVERLEAF_READ_ONLY=false` y la autenticación local verificada. El correo saliente y la URL pública deben configurarse **en Overleaf**, no en el Manager. El enlace recibido apunta a Overleaf, sin `/manager`. Si la integración está deshabilitada, el botón conserva el enlace al registro nativo.

Los correos ya registrados se rechazan para evitar modificar cuentas existentes. Si la cuenta se creó pero falló el envío, se informa el resultado parcial: corrige el correo saliente y reenvía la activación desde **Abrir registro nativo de Overleaf**. No se muestran ni guardan enlaces de activación, tokens o contraseñas en el Manager. Las solicitudes y resultados se registran en la auditoría interna.

La integración comprueba las funciones nativas disponibles antes de crear la cuenta. Se contrastó el flujo con [UserRegistrationHandler del repositorio oficial](https://github.com/overleaf/overleaf/blob/main/services/web/app/src/Features/User/UserRegistrationHandler.mjs); la comprobación en la instalación concreta sigue siendo necesaria.

En **Proyectos**, escribe al menos dos caracteres del nombre, apellido o correo del usuario para obtener sugerencias y pulsa **Filtrar** después de seleccionarlo. Puedes consultar proyectos propios, compartidos o ambos. El listado muestra el nombre y correo del propietario; **Ver detalles** abre la ficha con descripción, compilador, fechas disponibles, papelera, colaboradores y permisos, invitaciones vigentes y auditoría. El historial puede estar incompleto por la retención de Overleaf. Los datos que no estén registrados se indican como no disponibles.

## Importar invitaciones desde Excel

También puedes pegar un enlace de **Google Sheets** en el formulario de importación. Se descarga una copia Excel temporal y se analiza su primera hoja, independientemente de la pestaña señalada por `gid` en el enlace. Requiere que el documento permita lectura y descarga sin iniciar sesión; no hay conexión OAuth con cuentas de Google. Si la planilla es privada, descárgala como **Microsoft Excel (.xlsx)** e impórtala como archivo. Consulta los [permisos de acceso de Google Drive](https://support.google.com/drive/answer/7166529?hl=es).

La cabecera se reconoce ignorando mayúsculas, tildes, espacios y signos de separación, incluidos guiones y guiones bajos. Son equivalentes **Correo**, **Email**, **E-mail**, **Correo electrónico** y **Dirección de correo electrónico** y sus variantes de formato. Debe existir una sola columna de correo; esta normalización se aplica a la cabecera. Los correos conservan la validación y normalización existentes (espacios exteriores y minúsculas).

Abre **Usuarios → Invitar nuevo usuario → Importar usuarios desde Excel**. Sube un `.xlsx` o `.xls` cuya primera hoja tenga una cabecera **Correo** o **Email**. Las otras columnas se ignoran. Se admiten hasta 5 MB, 1.000 filas de datos y 50 columnas, más la fila de cabecera; los correos vacíos se omiten y las fórmulas no se evalúan.

La vista previa distingue correos nuevos, ya registrados (incluidos secundarios, cuentas de espera y deshabilitadas), duplicados e inválidos. **Mostrar solo nuevos** está activado inicialmente. Revisa las casillas y pulsa **Enviar invitaciones seleccionadas**. Solo se envían las seleccionadas, una a una, con resultado por fila. Antes de cada envío se comprueba otra vez la existencia de la cuenta y se aplica el mismo flujo de invitación individual.

Mantén la página abierta mientras se envían. Puedes detener el lote después de la invitación en curso. Un fallo detiene el proceso; las filas ya intentadas no se reenvían automáticamente. Si se pierde la conexión, usa **Actualizar resultados guardados** y verifica la cuenta antes de reintentar. Los resultados y correos se conservan temporalmente en la caché privada del Manager durante dos horas sin actividad, asociados al administrador; la planilla original no se almacena. No requiere un proceso de colas adicional y funciona bajo `/manager`.

## Guardar el enlace y programar invitaciones

Después de analizar correctamente un enlace de Google Sheets, queda guardado para el administrador que lo cargó y se completa automáticamente al volver. Se conserva en SQLite, cifrado con `APP_KEY`, junto con los últimos resultados automáticos. Cambiar el enlace al analizar otra planilla desactiva la programación de esa cuenta hasta configurarla nuevamente.

En **Importar desde Excel o Google Sheets → Verificación automática**:

1. Confirma el enlace guardado.
2. Selecciona **Una vez al día (cada 24 horas)**, o una de las otras frecuencias disponibles.
3. Marca **Activar verificación automática** e **Invitar automáticamente a los correos nuevos**.
4. Pulsa **Guardar enlace y programación**.

La primera revisión se ejecuta en el siguiente ciclo del programador y las siguientes según la frecuencia elegida. Si se desmarca la invitación automática, solo se detectan los correos nuevos. La página muestra estado, fecha de la última revisión correcta, próxima revisión y enlace a los resultados; las fechas se presentan en `APP_TIMEZONE`. No necesitas dejar el navegador abierto.

El servicio `overleaf-manager-scheduler` de Compose ejecuta el programador cada minuto y comparte el volumen SQLite con el servicio web. Se verifican las planillas que correspondan y se envían hasta cinco invitaciones pendientes por ejecución; las restantes se continúan en las siguientes. Se revalidan los permisos del administrador y la existencia del correo antes de cada envío. Si se revocan permisos, se deshabilita la integración o hay un envío fallido/sin confirmar, la programación se detiene. Corrige la causa y revisa los resultados antes de activarla otra vez. Los intentos registrados no se reenvían automáticamente, incluso después de reiniciar los contenedores.

Actualiza ambos servicios con `docker compose up -d --build --force-recreate`; las migraciones SQLite nuevas se ejecutan al arrancar el servicio web. Para comprobar el programador:

```sh
docker compose ps
docker compose logs --tail=50 overleaf-manager-scheduler
```

El comando `php artisan manager:sync-invitations` ejecuta una pasada de verificación y envío de las programaciones habilitadas. Conserva `CACHE_STORE=database` para compartir los bloqueos entre procesos. No se necesita configurar cron en el host.

## Revisar y reenviar enlaces de activación

En **Usuarios**, la columna **Estado** y su filtro distinguen **Activo** (verde), **Pendiente de activación** (ámbar), **Suspendido** (rojo), **Cuenta de espera** (azul) y **Eliminado** (gris). Los estados se conservan en CSV y Excel y se muestran también en la ficha. Eliminado y Suspendido tienen prioridad sobre los demás; Activo requiere `loginCount` numérico mayor que cero o una fecha en `lastLoggedIn`. Sin esa evidencia se muestra Pendiente de activación, salvo que sea una cuenta de espera o suspendida. La ausencia de registros no prueba por sí sola que nunca se haya completado la activación. Enviar un token nuevo no cambia una cuenta activa a pendiente.

En **Usuarios → Pendientes de activación y reenvío** se muestran únicamente los pendientes; las cuentas activas, suspendidas y de espera quedan excluidas antes de consultar tokens, contar y paginar. Se puede buscar por nombre/correo y filtrar enlaces vigentes, caducados, bloqueados por consultas, usados/invalidados o sin información. Se muestran generación, vencimiento y consultas del enlace para facilitar el reenvío. El botón **Ver usuarios activos** lleva al listado de Usuarios con su filtro aplicado.

Overleaf utiliza el mismo tipo de token para activación y recuperación de contraseña. Su campo `usedAt` también puede reflejar una invalidación; no acredita por sí solo que el usuario completó la activación. La ausencia de datos puede deberse a la retención del servidor y no se interpreta como caducidad. El límite de consultas mostrado corresponde al flujo público revisado (4). Esta consulta es de solo lectura y no incrementa el contador del enlace ni expone el token.

**Reenviar enlace** pide únicamente confirmar el correo del destinatario y permite una vigencia de **7, 14 o 30 días**. Reutiliza SSH para generar y enviar un token nativo a la cuenta existente, sin recrearla ni cambiar su contraseña al enviarlo. No invalida los enlaces anteriores. Los controles nativos de permisos se comprueban nuevamente en Overleaf; las cuentas suspendidas, de espera o con autenticación externa/restringida no se admiten para el reenvío. Se registra el resultado en auditoría, se informa de fallos SMTP y se exige esperar cinco minutos antes de otro reenvío a la misma cuenta. Ampliar el plazo no modifica el límite de consultas de Overleaf.

## Requisitos

- Docker Engine y Docker Compose v2 en el servidor de despliegue.
- Overleaf funcionando y su contenedor MongoDB accesible desde una red Docker compartida.
- Nombre de esa red, dirección de MongoDB, base de datos y replica set.
- Un dominio con HTTPS y un proxy inverso para acceder al Manager en producción.

El Compose del Manager es independiente. No crea otro MongoDB ni Redis, no monta el socket Docker y no necesita publicar el puerto de MongoDB ni modificar el Compose de Overleaf.

## Levantar con Docker

Ejecutar los comandos desde la raíz del proyecto en el servidor Linux donde funciona Overleaf.

### 1. Crear el archivo de configuración

Solo para la primera instalación:

```sh
cp .env.example .env
```

Editar `.env` con los valores del servidor:

```env
APP_NAME="Overleaf Manager"
APP_ENV=production
APP_DEBUG=false
APP_KEY=
APP_URL=https://manager.example.com
APP_LOCALE=es
APP_TIMEZONE=America/Asuncion

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/storage/database.sqlite
SESSION_DRIVER=database
SESSION_CONNECTION=sqlite
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
DB_CACHE_CONNECTION=sqlite
QUEUE_CONNECTION=sync

OVERLEAF_BASE_URL=https://overleaf.example.com
OVERLEAF_MONGODB_URI="mongodb://mongo:27017/sharelatex?replicaSet=overleaf"
OVERLEAF_MONGODB_DATABASE=sharelatex
OVERLEAF_DOCKER_NETWORK=overleaf_default
OVERLEAF_VERSION=6.3.4
OVERLEAF_LOCAL_AUTH_VERIFIED=true
OVERLEAF_READ_ONLY=true

MANAGER_BIND=127.0.0.1
MANAGER_PORT=8085
TRUSTED_PROXIES=
```

Sustituir los dominios de ejemplo. `OVERLEAF_DOCKER_NETWORK` debe coincidir con una red existente compartida con MongoDB. `mongo` debe ser un nombre resoluble en esa red; los hosts anunciados por el replica set también deben ser accesibles.

Comprobar la red, utilizando su nombre real:

```sh
docker network inspect overleaf_default
```

Si MongoDB exige autenticación, configurar la URI con sus credenciales:

```env
OVERLEAF_MONGODB_URI="mongodb://USUARIO:CLAVE@mongo:27017/sharelatex?authSource=admin&replicaSet=overleaf"
```

La cuenta de MongoDB solo necesita permisos de lectura sobre `sharelatex`. Los caracteres reservados del usuario o la contraseña deben codificarse mediante percent encoding. No incluir credenciales reales en el repositorio.

`OVERLEAF_LOCAL_AUTH_VERIFIED=true` corresponde a la instalación descrita de CE 6.3.4 con acceso local simple. Si cambia la versión o se habilitan controles adicionales de acceso, dejarlo en `false` hasta revisar la compatibilidad.

### 2. Construir la imagen y generar APP_KEY

```sh
docker compose build
docker compose run --rm --no-deps --entrypoint php overleaf-manager artisan key:generate --show
```

Copiar la clave mostrada, incluido el prefijo `base64:`, al valor `APP_KEY` de `.env`. Conservar esa misma clave en reinicios y actualizaciones. La aplicación no arranca sin una clave válida y no la regenera automáticamente.

### 3. Configurar el acceso HTTPS

Con la configuración predeterminada, el Manager escucha en `127.0.0.1:8085` del servidor. Ejemplo de Nginx en ese mismo servidor:

```nginx
server {
    listen 443 ssl;
    server_name manager.example.com;

    ssl_certificate /ruta/fullchain.pem;
    ssl_certificate_key /ruta/privkey.pem;

    location / {
        proxy_pass http://127.0.0.1:8085;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_read_timeout 240s;
    }
}
```

Ajustar el dominio y las rutas de los certificados. Configurar `TRUSTED_PROXIES` con la IP o CIDR desde la que Laravel recibe las conexiones del proxy; desde el host puede ser el gateway de la red Docker. Mantener `APP_URL` con HTTPS y `SESSION_SECURE_COOKIE=true`.

Si el proxy está en otro contenedor de la red compartida, usar como destino `http://overleaf-manager:80`. Si está en otro servidor, configurar `MANAGER_BIND` con una IP accesible y permitir el puerto únicamente desde el proxy mediante el firewall.

Para una prueba local mediante HTTP, cambiar `APP_URL=http://127.0.0.1:8085` y `SESSION_SECURE_COOKIE=false`. Las operaciones administrativas requieren la configuración SSH descrita más adelante.

### Acceso bajo `/manager` en el mismo dominio de Overleaf

Para usar `https://latex.facitec.edu.py/manager/`, mantener el `location /` de Overleaf y añadir estos bloques al mismo servidor HTTPS de Nginx. Este ejemplo supone que el puerto del Manager está disponible en `192.168.0.200:8085`:

```nginx
location = /manager {
    return 301 /manager/;
}

location ^~ /manager/ {
    proxy_pass http://192.168.0.200:8085/;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Forwarded-Port $server_port;
    proxy_set_header X-Forwarded-Prefix /manager;
    proxy_connect_timeout 60s;
    proxy_read_timeout 240s;
    proxy_send_timeout 120s;
}
```

La barra final de `proxy_pass` retira `/manager/` de la petición enviada a Apache. Laravel recibe ese prefijo mediante `X-Forwarded-Prefix` exclusivamente desde los proxies de confianza y lo utiliza al generar enlaces, formularios, recursos y redirecciones. Livewire se incluye en los recursos compilados con Vite y sus actualizaciones también apuntan a `/manager/livewire/update`; no se necesitan ubicaciones públicas adicionales para `/livewire` ni `/build`.

Configurar el `.env` del Manager:

```env
APP_URL=https://latex.facitec.edu.py/manager
OVERLEAF_BASE_URL=https://latex.facitec.edu.py
SESSION_PATH=/manager
SESSION_SECURE_COOKIE=true
MANAGER_PORT=8085
TRUSTED_PROXIES=IP_O_CIDR_DEL_PROXY
```

Sustituir `IP_O_CIDR_DEL_PROXY` por la dirección desde la que Laravel recibe realmente las conexiones de Nginx; según la red Docker puede ser su gateway. Si Nginx está en otra máquina, enlazar `MANAGER_BIND` con la IP privada real del host Docker (en este ejemplo `192.168.0.200`) y permitir ese puerto desde el proxy. Si ambos están en el mismo host, se puede conservar `MANAGER_BIND=127.0.0.1` y usar `proxy_pass http://127.0.0.1:8085/;`.

Después de obtener los cambios del código y configurar `.env`:

```sh
docker compose up -d --build --force-recreate
```

En el servidor Nginx:

```sh
sudo nginx -t && sudo systemctl reload nginx
```

La aplicación también funciona en la raíz de un dominio si no se envía un prefijo. Para ese despliegue, usar `SESSION_PATH=/`.

### 4. Iniciar y verificar

```sh
docker compose config --quiet
docker compose up -d
docker compose ps
docker compose logs --tail=100 overleaf-manager
curl --fail http://127.0.0.1:8085/up
docker compose exec --user www-data overleaf-manager php artisan manager:check
```

Al iniciar, el contenedor crea SQLite si no existe, prepara los permisos y ejecuta únicamente las migraciones propias del Manager. El endpoint `/up` verifica la disponibilidad de Laravel y SQLite; `manager:check` comprueba además el acceso a MongoDB y la configuración de autenticación.

Abrir la dirección configurada en `APP_URL` e ingresar con una cuenta administradora de Overleaf.

## Habilitar la eliminación de proyectos

En **Proyectos**, el filtro **Usuario** admite nombre, apellido, correo o ID. La relación permite consultar proyectos de los que es propietario, colaborador o ambos. Los filtros se conservan al cambiar de página. La ficha de cada usuario incluye un enlace directo a sus proyectos propios. Si una búsqueda coincide con más de 50 usuarios, se solicita precisar el texto para evitar resultados incompletos.

De forma predeterminada, la aplicación está en modo de solo lectura. Para permitir que los administradores soliciten la eliminación de proyectos propios o ajenos:

```env
OVERLEAF_READ_ONLY=false
```

Aplicar el cambio:

```sh
docker compose up -d --force-recreate
```

La opción aparece en **Proyectos → Eliminar**. Exige confirmar el ID, sin volver a pedir la contraseña. Debe estar configurada la conexión SSH de la siguiente sección; `OVERLEAF_USER_ADMIN_ENABLED` solo controla las operaciones sobre cuentas, no la eliminación de proyectos. El script verifica al administrador y llama a `AuthorizationManager.canUserAdminProject` y `ProjectDeleter.deleteProject` de Overleaf. No se guarda la contraseña ni una sesión web de Overleaf. La configuración de Overleaf determina la retención y recuperación de los datos eliminados. La integración está pendiente de validación contra la instancia real de CE 6.3.4.

La columna **Papelera** distingue la papelera del propietario y muestra cuántos usuarios tienen allí el proyecto. En la ficha de una persona, la etiqueta se refiere a la papelera de esa persona. El dato procede de `projects.trashed`, una lista de usuarios: no es una eliminación global. Si el dato no está disponible, se indica expresamente.

En **Usuarios → Invitar nuevo usuario**, el enlace abre `/admin/register` de la instalación configurada en `OVERLEAF_BASE_URL`. Se utiliza el formulario nativo de Overleaf, con su sesión independiente; el envío de correo depende de su configuración de correo.

## Eliminar, deshabilitar o reactivar usuarios

Estas acciones se encuentran en la **ficha del usuario** y requieren configurar la integración SSH opcional. Overleaf CE no ofrece la API de administración de usuarios de Server Pro. El Manager conserva su conexión MongoDB de lectura: ejecuta por SSH un script en memoria dentro del contenedor existente `sharelatex`, usando los módulos de Overleaf. No instala archivos en ese contenedor ni monta el socket Docker en el Manager.

La eliminación utiliza `UserDeleter.deleteUser`, igual que el [script oficial de eliminación](https://github.com/overleaf/overleaf/blob/main/services/web/modules/server-ce-scripts/scripts/delete-user.mjs). **También elimina todos los proyectos propios de la cuenta**, conserva la gestión nativa de datos eliminados y revoca sus sesiones. Los proyectos de otros propietarios no se borran. Se intenta enviar la notificación de eliminación con la misma opción `force` del script oficial.

La deshabilitación es una extensión del Manager: establece el campo existente `users.suspended` mediante el modelo de Overleaf y revoca las sesiones web registradas mediante `UserSessionsManager`. La reactivación restablece ese campo a `false`. Ambas conservan los proyectos. También se eliminan las sesiones propias del Manager correspondientes al destinatario después de intentar la operación. No es una garantía de desconexión inmediata de sockets de edición ya abiertos, de revocación de integraciones externas o de bloqueo de enlaces anónimos. Si una operación queda parcialmente aplicada, se muestra como no confirmada y debe revisarse antes de reintentar.

Configurar en `.env`:

```env
OVERLEAF_READ_ONLY=false
OVERLEAF_USER_ADMIN_ENABLED=true
OVERLEAF_SSH_HOST=IP_DEL_SERVIDOR_OVERLEAF
OVERLEAF_SSH_PORT=22
OVERLEAF_SSH_USER=usuario_servicio
OVERLEAF_SSH_CONTAINER=sharelatex
OVERLEAF_SSH_KEY=/var/www/html/storage/app/private/ssh/id_ed25519
OVERLEAF_SSH_KNOWN_HOSTS=/var/www/html/storage/app/private/ssh/known_hosts
```

El usuario SSH debe poder ejecutar `docker exec` sobre el contenedor indicado sin interacción. Usar una clave dedicada sin contraseña interactiva y un archivo `known_hosts` con la huella del servidor previamente verificada. El cliente exige comprobación estricta del host y no acepta hosts desconocidos automáticamente. La clave permite ejecutar administración dentro de Overleaf: debe estar reservada al Manager. Puede restringirse en `authorized_keys` con un comando forzado como este, ajustando el nombre del contenedor:

```text
restrict,command="docker exec -i --workdir /overleaf/services/web sharelatex node --input-type=module" ssh-ed25519 CLAVE_PUBLICA_DEL_MANAGER
```

Después de reconstruir el Manager, copiar la clave privada y `known_hosts` al volumen persistente desde archivos seguros del servidor:

```sh
docker compose up -d --build --force-recreate
docker compose exec --user www-data overleaf-manager mkdir -p /var/www/html/storage/app/private/ssh
docker compose cp /ruta/segura/id_ed25519 overleaf-manager:/var/www/html/storage/app/private/ssh/id_ed25519
docker compose cp /ruta/segura/known_hosts overleaf-manager:/var/www/html/storage/app/private/ssh/known_hosts
docker compose exec overleaf-manager chown -R www-data:www-data /var/www/html/storage/app/private/ssh
docker compose exec overleaf-manager chmod 700 /var/www/html/storage/app/private/ssh
docker compose exec overleaf-manager chmod 600 /var/www/html/storage/app/private/ssh/id_ed25519 /var/www/html/storage/app/private/ssh/known_hosts
```

Verificar que el servidor y el contenedor de SSH corresponden a la misma instalación MongoDB consultada por el Manager. Las rutas de módulos utilizadas son las de `/overleaf/services/web`; otra estructura requiere adaptar la integración antes de habilitarla. La conexión SSH puede necesitar acceso desde la red Docker al host: no se abren puertos automáticamente.

Cada operación de cuentas exige escribir solo el correo completo del destinatario; la contraseña se solicita únicamente al iniciar sesión en el Manager. La confirmación caduca a los 10 minutos y está vinculada a la cuenta, acción y administrador. Se revalidan los permisos actuales tanto en Laravel como dentro de Overleaf, se impide modificar la cuenta propia desde esta herramienta y se registran solicitud y resultado en la auditoría. Nunca se envía ni guarda la contraseña del administrador para estas operaciones. Se comprueba la existencia de las funciones nativas antes de usarlas; la compatibilidad y los efectos reales deben validarse en la instalación de CE 6.3.4. La administración de cuentas viene **desactivada por defecto**. Los procesos SSH tienen un límite de 180 segundos; los ejemplos del proxy usan 240 segundos para dar margen a la respuesta.

### Diagnosticar un resultado no confirmado

Las operaciones muestran mensajes específicos para configuración SSH incompleta, clave privada ausente o ilegible, permisos de clave, huella del servidor, autenticación SSH, red, permisos de Docker, contenedor detenido y módulos incompatibles. Los detalles originales del proceso remoto no se muestran porque podrían contener información sensible. Si la operación pudo haber empezado, el mensaje conserva la advertencia de resultado parcial.

Para comprobar la conexión sin eliminar ni modificar cuentas, proyectos o sesiones, ejecutar dentro de la imagen actualizada:

```sh
docker compose exec --user www-data overleaf-manager php artisan manager:check-ssh
```

El comando comprueba configuración, archivos de clave/known_hosts, conexión SSH, acceso a Docker, módulos necesarios de Overleaf y una consulta de lectura a su MongoDB. También funciona en modo de solo lectura y con la administración de cuentas deshabilitada. Devuelve un código como `[ssh_key_missing]`, `[ssh_authentication]` o `[docker_permission]` con una explicación. No comprueba una operación real, los permisos de un administrador concreto ni la revocación efectiva de sesiones de Redis. No soluciona ni acepta automáticamente una huella SSH desconocida.

Si hubo timeout o un resultado no confirmado después de iniciar una operación, consultar el estado real de la cuenta y sus proyectos antes de volver a intentarlo. Una respuesta perdida no demuestra que no se hayan realizado cambios.

## Persistencia, actualizaciones y parada

El volumen `manager_storage` conserva SQLite, sesiones, registros y archivos internos entre reconstrucciones. La política `restart: unless-stopped` reinicia el contenedor ante la salida del proceso o al reiniciar el servidor.

Para actualizar después de obtener los cambios del proyecto:

```sh
docker compose up -d --build
docker compose exec --user www-data overleaf-manager php artisan manager:check
```

Conservar `.env`, `APP_KEY` y el volumen, y realizar una copia consistente del almacenamiento antes de actualizar. Para aplicar cambios de `.env` sin reconstruir la imagen, usar `docker compose up -d --force-recreate`.

Para detenerlo:

```sh
docker compose down
```

No añadir `-v` si se desean conservar los datos del Manager.

La construcción y el arranque de la imagen, la conexión a MongoDB y el acceso con un administrador real todavía deben comprobarse en el servidor de despliegue.
