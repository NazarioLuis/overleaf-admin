# Análisis de Overleaf CE 6.3.4

Fuentes: `overleaf-mongodb-schema.txt` del 27/11/2026 y el informe local de código instalado `overleaf-authentication.txt`. El inventario completo conserva las **43 colecciones**, sus rutas anidadas, tipos y todos sus índices en [schema-inventory.md](schema-inventory.md). Los datos son una muestra de documentos, no una garantía de ausencia de campos opcionales.

## Relaciones utilizadas

```mermaid
erDiagram
    users ||--o{ projects : owner_ref
    users }o--o{ projects : collaberator_refs
    users }o--o{ projects : readOnly_refs
    users }o--o{ projects : reviewer_refs
    projects ||--o{ projectInvites : projectId
    users ||--o{ projectInvites : sendingUserId
    users ||--o{ userAuditLogEntries : userId
    projects ||--o{ projectAuditLogEntries : projectId
```

Las referencias son ObjectId de MongoDB, sin claves foráneas SQL. Se conserva la ortografía histórica `collaberator_refs`, `publicAccesLevel` y `referal_id`. `role` es un atributo del perfil; la condición administrativa se toma de `isAdmin`, no de `role`.

`projects.owner_ref` representa propiedad. `collaberator_refs`, `readOnly_refs` y `reviewer_refs` son pertenencias por invitación aceptada; `tokenAccessReadAndWrite_refs` y `tokenAccessReadOnly_refs` representan acceso mediante enlace. Las listas se unifican para contar personas únicas, sin sumar duplicados entre permisos. `pendingEditor_refs` y `pendingReviewer_refs` no se interpretan como miembros aceptados. `trashed` es una lista de usuarios que han enviado el proyecto a su papelera, no un booleano de eliminación global. Los permisos mostrados son pertenencias observadas, no una simulación de todas las decisiones de autorización de Overleaf (por ejemplo, cambios concurrentes o accesos anónimos mediante tokens).

`projectInvites` relaciona `projectId` con el destinatario `email` y el emisor `sendingUserId`; usa `privileges`, `createdAt`, `expires`, `reusable` y `tokenHmac`. Se cuentan solo invitaciones con `expires > ahora`: el TTL de `expires` puede eliminarlas con retraso. Nunca se muestran `tokenHmac` ni tokens de acceso.

`deletedUsers` está vacía en la muestra. Sus índices evidencian `deleterData.deletedUserId`, `deleterData.deletedAt`, `user.email` y `user.emails.email`. El modelo instalado confirma el envoltorio `user: UserSchema` y metadatos del eliminador. Se consulta por ObjectId original para rechazar cuentas eliminadas. La retención o purga puede dejar solo metadatos.

`deletedProjects` también está vacía. Los índices confirman `deleterData.deletedProjectId`, `deleterData.deletedProjectOwnerId`, `deleterData.deletedAt` y el envoltorio `project` mediante un filtro parcial. Solo se cuenta la colección: no se presupone un esquema completo de documentos eliminados.

## Autenticación, permisos y auditoría

La imagen es `sharelatex/sharelatex:6.3.4`, revisión CE `370f4763da4bc910da8309c9a71c85ecbe39f6a7`. El informe contiene un administrador con `hashedPassword` bcrypt `$2a$12$`. `AuthenticationManager.mjs` usa `bcrypt.compare`; las pruebas PHP verifican prefijos `$2a$`, `$2b$` y `$2y$` sin rehash. El Manager no modifica `loginEpoch`, `loginCount`, `lastLoggedIn`, `lastLoginIp` ni el hash: registra su sesión y auditoría en SQLite.

El modelo instalado confirma `last_name`, `suspended`, `enrollment.managedBy` y los subcampos `twoFactorAuthentication.createdAt/enrolledAt/secretEncrypted`, aun cuando no aparezcan en los documentos muestreados. El controlador rechaza suspensión y procesa reconfirmación y hooks de autenticación. Por eso comprobar bcrypt por sí solo no acredita autorización. El usuario confirmó acceso local simple sin controles adicionales; la integración se limita a ese perfil y esa versión, y rechaza registros con controles individuales adicionales.

`adminRoles` existe: para evitar elevar administradores limitados a acceso global, cualquier lista no vacía se rechaza. Solo se admiten administradores globales con `isAdmin === true` y sin restricciones identificadas. Cambios de configuración del despliegue requieren una nueva revisión. No hay campos inventados como `blocked`, `disabled`, `deleted_at`, `password` o `created_at` en las consultas a usuarios.

`userAuditLogEntries`: `userId`, `initiatorId`, `operation`, `timestamp`, `ipAddress` e `info`. Su índice compuesto es `userId + timestamp`; hay TTL de 78.840.000 segundos. La interfaz excluye `info`, ya que la muestra contiene `info.token` y no debe exponerlo. `projectAuditLogEntries` tiene equivalentes con `projectId` e información sobre colaboradores/invitaciones; también tiene TTL. La auditoría SQLite del Manager es independiente y registra ID de actor, acción, objeto, IP y fecha UTC.

## Familias de colecciones

| Colecciones | Estructura o uso identificado | Uso en Manager |
| --- | --- | --- |
| users, projects, projectInvites | Identidades, propiedad, permisos, invitaciones | Consultas y agregaciones |
| deletedUsers, deletedProjects | Copias o metadatos de eliminación | Usuarios eliminados, control de acceso y contadores |
| userAuditLogEntries, projectAuditLogEntries | Eventos con referencias e índices temporales/TTL | Ficha de usuario; no se exporta info sensible |
| contacts | Mapa `contacts.<ObjectId>` con frecuencia y fecha; `user_id` único | Ninguno |
| docHistory, docHistoryIndex, docSnapshots, docs | Historial, índices y versiones de documentos; docs incluye borrado y referencias de proyecto | Ninguno |
| files, folders | Vacías en la muestra; no deducir estructura | Ninguno |
| dropboxEntities | Integración Dropbox | Ninguno |
| grouppolicies, institutions | Vacías en la muestra | Ninguno |
| messages, rooms | Mensajería/chat y referencias de sala | Ninguno |
| migrations | Estado de migraciones de Overleaf | Nunca ejecutar ni modificar |
| notifications, notificationsPreferences | Notificaciones y preferencias por usuario | Ninguno |
| oauthAccessTokens, oauthAuthorizationCodes | Tokens y autorizaciones OAuth con índices/expiración | Nunca mostrar tokens |
| onboardingDataCollection | Vacía en la muestra | Ninguno |
| projectHistoryBlobs, projectHistoryChunks, projectHistoryFailures, projectHistoryLabels, projectHistorySyncState | Datos de historial, almacenamiento, fallos, etiquetas y sincronización por proyecto; blobs tienen estructura extensa anidada | Ninguno |
| publishers, samlLogs, splittests, ssoConfigs, subscriptions, deletedSubscriptions, surveys, systemmessages, teaminvites | Vacías en la muestra; se preservan sus índices, sin inventar campos | Ninguno |
| spellingPreferences | Preferencias ortográficas por usuario | Ninguno |
| tags | Etiquetas de usuario y referencias de proyectos | Ninguno |
| tokens | Tokens de acciones con expiración y estado de uso | Nunca leer desde la aplicación |
| userfeatureusages | Uso de funciones con referencias/fechas | Ninguno |

## Índices y límites del análisis

`users.email` tiene índice único con collation inglesa de fuerza 2; el login usa esa collation y normalización. También hay índices de `emails.email`, referencias de identidades externas y `signUpDate`. `projects.owner_ref` y los índices de listas de miembros ayudan a consultas de propiedad y colaboración. Los índices únicos parciales de `tokens.readOnly`, `tokens.readAndWrite` y `overleaf.history.id` no autorizan a mostrar sus valores. Los TTL se aplican en segundo plano: no sustituyen la comparación explícita de expiración.

No se crean índices nuevos en la instalación existente. Los rankings y búsquedas parciales pueden requerir scans: las consultas tienen `maxTimeMS` y paginación, pero instalaciones grandes pueden necesitar adaptar los informes después de medir su carga. No existe una fecha de creación de proyectos en la muestra; el timestamp de ObjectId no se presenta como fecha de creación. El modelo de usuario aporta fechas reales de registro, acceso y actividad, aunque pueden faltar en documentos individuales.
