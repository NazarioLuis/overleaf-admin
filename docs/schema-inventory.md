# Inventario completo del esquema observado

Generado a partir de `overleaf-mongodb-schema.txt` (2026-11-27). Los campos son una muestra observada, no un validador exhaustivo. Una colección vacía no permite deducir sus campos; los índices pueden aportar rutas adicionales. Se preservan los tipos y todos los índices, incluidos collation, TTL, sparse y filtros parciales.

## contacts

Documentos en la muestra: 3.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `contacts` | object |
| `contacts.6b05a684138f23c90c9ecd29` | object |
| `contacts.6b05a684138f23c90c9ecd29.n` | number |
| `contacts.6b05a684138f23c90c9ecd29.ts` | date |
| `contacts.6b05a6a1138f23c90c9ecd32` | object |
| `contacts.6b05a6a1138f23c90c9ecd32.n` | number |
| `contacts.6b05a6a1138f23c90c9ecd32.ts` | date |
| `contacts.6b05c47f4da5d4a7721366eb` | object |
| `contacts.6b05c47f4da5d4a7721366eb.n` | number |
| `contacts.6b05c47f4da5d4a7721366eb.ts` | date |
| `user_id` | ObjectId |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      user_id: 1
    },
    name: 'user_id_1',
    background: true,
    unique: true
  }
]
```

## deletedProjects

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      'deleterData.deletedProjectOwnerId': 1
    },
    name: 'deleterdata_deletedProjectOwnerId_1',
    background: true
  },
  {
    v: 2,
    key: {
      'deleterData.deletedProjectId': 1
    },
    name: 'deleterData.deletedProjectId_1',
    background: true,
    unique: true
  },
  {
    v: 2,
    key: {
      'deleterData.deletedAt': 1
    },
    name: 'deleterData.deletedAt_1',
    background: true,
    partialFilterExpression: {
      project: {
        '$type': 'object'
      }
    }
  }
]
```

## deletedSubscriptions

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## deletedUsers

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      'deleterData.deletedUserId': 1
    },
    name: 'deleterData.deleteUserId_1',
    background: true,
    unique: true
  },
  {
    v: 2,
    key: {
      'deleterData.deletedAt': 1
    },
    name: 'deleterData_deletedAt_user_1',
    background: true,
    partialFilterExpression: {
      user: {
        '$type': 'object'
      }
    }
  },
  {
    v: 2,
    key: {
      'user.email': 1
    },
    name: 'user.email_1',
    background: true
  },
  {
    v: 2,
    key: {
      'user.emails.email': 1
    },
    name: 'user.emails.email_1',
    background: true,
    partialFilterExpression: {
      'user.emails.email': {
        '$exists': true
      }
    }
  }
]
```

## docHistory

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      doc_id: 1,
      v: 1
    },
    name: 'doc_id_1_v_1',
    background: true
  },
  {
    v: 2,
    key: {
      expiresAt: 1
    },
    name: 'expiresAt_1',
    background: true,
    expireAfterSeconds: 0
  },
  {
    v: 2,
    key: {
      project_id: 1,
      'meta.end_ts': 1
    },
    name: 'project_id_1_meta.end_ts_1',
    background: true
  },
  {
    v: 2,
    key: {
      last_checked: 1
    },
    name: 'last_checked_1',
    background: true
  },
  {
    v: 2,
    key: {
      doc_id: 1,
      project_id: 1
    },
    name: 'doc_id_1_project_id_1',
    background: true
  }
]
```

## docHistoryIndex

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      project_id: 1
    },
    name: 'project_id_1',
    background: true
  }
]
```

## docSnapshots

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      ts: 1
    },
    name: 'ts_1',
    background: true,
    expireAfterSeconds: 2592000
  },
  {
    v: 2,
    key: {
      project_id: 1,
      ts: 1
    },
    name: 'project_id_1_ts_1',
    background: true
  }
]
```

## docs

Documentos en la muestra: 123.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `deleted` | boolean |
| `deletedAt` | date |
| `lines` | array |
| `lines.[]` | string |
| `name` | string |
| `project_id` | ObjectId |
| `ranges` | object |
| `rev` | number |
| `version` | number |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      project_id: 1,
      deleted: 1,
      deletedAt: -1
    },
    name: 'project_id_deleted_deletedAt_1',
    background: true
  },
  {
    v: 2,
    key: {
      project_id: 1,
      inS3: 1,
      deleted: 1
    },
    name: 'project_id_1_inS3_1_deleted_1',
    background: true
  }
]
```

## dropboxEntities

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      'overleaf.userId': 1,
      'overleaf.projectId': 1
    },
    name: 'overleaf_userId_1_overleaf_projectId_1',
    background: true
  }
]
```

## files

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## folders

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## grouppolicies

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## institutions

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## messages

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      room_id: 1,
      timestamp: -1
    },
    name: 'room_id_1_timestamp_-1',
    background: true
  }
]
```

## migrations

Documentos en la muestra: 84.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `migratedAt` | date |
| `name` | string |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      name: 1
    },
    name: 'name_1',
    background: true,
    unique: true
  }
]
```

## notifications

Documentos en la muestra: 5.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `expires` | date |
| `key` | string |
| `messageOpts` | object |
| `messageOpts.projectId` | string |
| `messageOpts.projectName` | string |
| `messageOpts.token` | string |
| `messageOpts.userName` | string |
| `templateKey` | string |
| `user_id` | ObjectId |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      expires: 1
    },
    name: 'expires_1',
    background: true,
    expireAfterSeconds: 10
  },
  {
    v: 2,
    key: {
      user_id: 1
    },
    name: 'user_id_1',
    background: true
  },
  {
    v: 2,
    key: {
      key: 1
    },
    name: 'key_1',
    background: true
  }
]
```

## notificationsPreferences

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      user_id: 1,
      project_id: 1
    },
    name: 'user_id_1_project_id_1',
    background: true,
    unique: true
  }
]
```

## oauthAccessTokens

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      refreshToken: 1
    },
    name: 'refreshToken_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      refreshToken: {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      expiresAt: 1
    },
    name: 'expiresAt_1',
    background: true,
    partialFilterExpression: {
      expiresAt: {
        '$exists': true
      }
    },
    expireAfterSeconds: 0
  },
  {
    v: 2,
    key: {
      user_id: 1,
      type: 1
    },
    name: 'user_id_1_type_1',
    background: true
  },
  {
    v: 2,
    key: {
      accessTokenExpiresAt: 1
    },
    name: 'accessTokenExpiresAt_1',
    background: true,
    partialFilterExpression: {
      accessTokenExpiresAt: {
        '$exists': true
      }
    },
    expireAfterSeconds: 86400
  }
]
```

## oauthAuthorizationCodes

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      expiresAt: 1
    },
    name: 'expiresAt_1',
    background: true,
    partialFilterExpression: {
      expiresAt: {
        '$exists': true
      }
    },
    expireAfterSeconds: 0
  }
]
```

## onboardingDataCollection

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## projectAuditLogEntries

Documentos en la muestra: 10.

| Ruta | Tipo observado |
| --- | --- |
| `__v` | number |
| `_id` | ObjectId |
| `info` | object |
| `info.collaboratorEmail` | string |
| `info.inviteId` | ObjectId |
| `info.privileges` | string |
| `info.role` | string |
| `initiatorId` | ObjectId |
| `ipAddress` | string |
| `operation` | string |
| `projectId` | ObjectId |
| `timestamp` | date |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      timestamp: 1
    },
    name: 'timestamp_1',
    background: true,
    expireAfterSeconds: 78840000
  },
  {
    v: 2,
    key: {
      projectId: 1,
      timestamp: -1
    },
    name: 'projectId_1_timestamp_-1',
    background: true
  }
]
```

## projectHistoryBlobs

Documentos en la muestra: 5.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `blobs` | object |
| `blobs.000` | array |
| `blobs.000.[]` | object |
| `blobs.000.[].b` | number |
| `blobs.000.[].h` | Binary |
| `blobs.000.[].s` | number |
| `blobs.006` | array |
| `blobs.006.[]` | object |
| `blobs.006.[].b` | number |
| `blobs.006.[].h` | Binary |
| `blobs.006.[].s` | number |
| `blobs.044` | array |
| `blobs.044.[]` | object |
| `blobs.044.[].b` | number |
| `blobs.044.[].h` | Binary |
| `blobs.044.[].s` | null |
| `blobs.065` | array |
| `blobs.065.[]` | object |
| `blobs.065.[].b` | number |
| `blobs.065.[].h` | Binary |
| `blobs.065.[].s` | number |
| `blobs.07a` | array |
| `blobs.07a.[]` | object |
| `blobs.07a.[].b` | number |
| `blobs.07a.[].h` | Binary |
| `blobs.07a.[].s` | number |
| `blobs.094` | array |
| `blobs.094.[]` | object |
| `blobs.094.[].b` | number |
| `blobs.094.[].h` | Binary |
| `blobs.094.[].s` | null |
| `blobs.09e` | array |
| `blobs.09e.[]` | object |
| `blobs.09e.[].b` | number |
| `blobs.09e.[].h` | Binary |
| `blobs.09e.[].s` | number |
| `blobs.0be` | array |
| `blobs.0be.[]` | object |
| `blobs.0be.[].b` | number |
| `blobs.0be.[].h` | Binary |
| `blobs.0be.[].s` | number |
| `blobs.0eb` | array |
| `blobs.0eb.[]` | object |
| `blobs.0eb.[].b` | number |
| `blobs.0eb.[].h` | Binary |
| `blobs.0eb.[].s` | number |
| `blobs.114` | array |
| `blobs.114.[]` | object |
| `blobs.114.[].b` | number |
| `blobs.114.[].h` | Binary |
| `blobs.114.[].s` | number |
| `blobs.127` | array |
| `blobs.127.[]` | object |
| `blobs.127.[].b` | number |
| `blobs.127.[].h` | Binary |
| `blobs.127.[].s` | number |
| `blobs.15d` | array |
| `blobs.15d.[]` | object |
| `blobs.15d.[].b` | number |
| `blobs.15d.[].h` | Binary |
| `blobs.15d.[].s` | number |
| `blobs.1ac` | array |
| `blobs.1ac.[]` | object |
| `blobs.1ac.[].b` | number |
| `blobs.1ac.[].h` | Binary |
| `blobs.1ac.[].s` | number |
| `blobs.1c5` | array |
| `blobs.1c5.[]` | object |
| `blobs.1c5.[].b` | number |
| `blobs.1c5.[].h` | Binary |
| `blobs.1c5.[].s` | number |
| `blobs.1dd` | array |
| `blobs.1dd.[]` | object |
| `blobs.1dd.[].b` | number |
| `blobs.1dd.[].h` | Binary |
| `blobs.1dd.[].s` | number |
| `blobs.1de` | array |
| `blobs.1de.[]` | object |
| `blobs.1de.[].b` | number |
| `blobs.1de.[].h` | Binary |
| `blobs.1de.[].s` | number |
| `blobs.226` | array |
| `blobs.226.[]` | object |
| `blobs.226.[].b` | number |
| `blobs.226.[].h` | Binary |
| `blobs.226.[].s` | number |
| `blobs.22f` | array |
| `blobs.22f.[]` | object |
| `blobs.22f.[].b` | number |
| `blobs.22f.[].h` | Binary |
| `blobs.22f.[].s` | number |
| `blobs.241` | array |
| `blobs.241.[]` | object |
| `blobs.241.[].b` | number |
| `blobs.241.[].h` | Binary |
| `blobs.241.[].s` | number |
| `blobs.285` | array |
| `blobs.285.[]` | object |
| `blobs.285.[].b` | number |
| `blobs.285.[].h` | Binary |
| `blobs.285.[].s` | number |
| `blobs.28d` | array |
| `blobs.28d.[]` | object |
| `blobs.28d.[].b` | number |
| `blobs.28d.[].h` | Binary |
| `blobs.28d.[].s` | null |
| `blobs.292` | array |
| `blobs.292.[]` | object |
| `blobs.292.[].b` | number |
| `blobs.292.[].h` | Binary |
| `blobs.292.[].s` | number |
| `blobs.2c3` | array |
| `blobs.2c3.[]` | object |
| `blobs.2c3.[].b` | number |
| `blobs.2c3.[].h` | Binary |
| `blobs.2c3.[].s` | number |
| `blobs.2d3` | array |
| `blobs.2d3.[]` | object |
| `blobs.2d3.[].b` | number |
| `blobs.2d3.[].h` | Binary |
| `blobs.2d3.[].s` | null |
| `blobs.2ed` | array |
| `blobs.2ed.[]` | object |
| `blobs.2ed.[].b` | number |
| `blobs.2ed.[].h` | Binary |
| `blobs.2ed.[].s` | number |
| `blobs.308` | array |
| `blobs.308.[]` | object |
| `blobs.308.[].b` | number |
| `blobs.308.[].h` | Binary |
| `blobs.308.[].s` | number |
| `blobs.347` | array |
| `blobs.347.[]` | object |
| `blobs.347.[].b` | number |
| `blobs.347.[].h` | Binary |
| `blobs.347.[].s` | number |
| `blobs.364` | array |
| `blobs.364.[]` | object |
| `blobs.364.[].b` | number |
| `blobs.364.[].h` | Binary |
| `blobs.364.[].s` | number |
| `blobs.36c` | array |
| `blobs.36c.[]` | object |
| `blobs.36c.[].b` | number |
| `blobs.36c.[].h` | Binary |
| `blobs.36c.[].s` | number |
| `blobs.382` | array |
| `blobs.382.[]` | object |
| `blobs.382.[].b` | number |
| `blobs.382.[].h` | Binary |
| `blobs.382.[].s` | number |
| `blobs.3d9` | array |
| `blobs.3d9.[]` | object |
| `blobs.3d9.[].b` | number |
| `blobs.3d9.[].h` | Binary |
| `blobs.3d9.[].s` | number |
| `blobs.43e` | array |
| `blobs.43e.[]` | object |
| `blobs.43e.[].b` | number |
| `blobs.43e.[].h` | Binary |
| `blobs.43e.[].s` | null |
| `blobs.44b` | array |
| `blobs.44b.[]` | object |
| `blobs.44b.[].b` | number |
| `blobs.44b.[].h` | Binary |
| `blobs.44b.[].s` | number |
| `blobs.44d` | array |
| `blobs.44d.[]` | object |
| `blobs.44d.[].b` | number |
| `blobs.44d.[].h` | Binary |
| `blobs.44d.[].s` | null |
| `blobs.471` | array |
| `blobs.471.[]` | object |
| `blobs.471.[].b` | number |
| `blobs.471.[].h` | Binary |
| `blobs.471.[].s` | number |
| `blobs.47d` | array |
| `blobs.47d.[]` | object |
| `blobs.47d.[].b` | number |
| `blobs.47d.[].h` | Binary |
| `blobs.47d.[].s` | null |
| `blobs.48e` | array |
| `blobs.48e.[]` | object |
| `blobs.48e.[].b` | number |
| `blobs.48e.[].h` | Binary |
| `blobs.48e.[].s` | null |
| `blobs.4b1` | array |
| `blobs.4b1.[]` | object |
| `blobs.4b1.[].b` | number |
| `blobs.4b1.[].h` | Binary |
| `blobs.4b1.[].s` | null |
| `blobs.4b9` | array |
| `blobs.4b9.[]` | object |
| `blobs.4b9.[].b` | number |
| `blobs.4b9.[].h` | Binary |
| `blobs.4b9.[].s` | number |
| `blobs.4c9` | array |
| `blobs.4c9.[]` | object |
| `blobs.4c9.[].b` | number |
| `blobs.4c9.[].h` | Binary |
| `blobs.4c9.[].s` | number |
| `blobs.4d8` | array |
| `blobs.4d8.[]` | object |
| `blobs.4d8.[].b` | number |
| `blobs.4d8.[].h` | Binary |
| `blobs.4d8.[].s` | number |
| `blobs.4ed` | array |
| `blobs.4ed.[]` | object |
| `blobs.4ed.[].b` | number |
| `blobs.4ed.[].h` | Binary |
| `blobs.4ed.[].s` | null |
| `blobs.4f2` | array |
| `blobs.4f2.[]` | object |
| `blobs.4f2.[].b` | number |
| `blobs.4f2.[].h` | Binary |
| `blobs.4f2.[].s` | number |
| `blobs.508` | array |
| `blobs.508.[]` | object |
| `blobs.508.[].b` | number |
| `blobs.508.[].h` | Binary |
| `blobs.508.[].s` | number |
| `blobs.50c` | array |
| `blobs.50c.[]` | object |
| `blobs.50c.[].b` | number |
| `blobs.50c.[].h` | Binary |
| `blobs.50c.[].s` | null |
| `blobs.53a` | array |
| `blobs.53a.[]` | object |
| `blobs.53a.[].b` | number |
| `blobs.53a.[].h` | Binary |
| `blobs.53a.[].s` | number |
| `blobs.56f` | array |
| `blobs.56f.[]` | object |
| `blobs.56f.[].b` | number |
| `blobs.56f.[].h` | Binary |
| `blobs.56f.[].s` | number |
| `blobs.59e` | array |
| `blobs.59e.[]` | object |
| `blobs.59e.[].b` | number |
| `blobs.59e.[].h` | Binary |
| `blobs.59e.[].s` | number |
| `blobs.5d9` | array |
| `blobs.5d9.[]` | object |
| `blobs.5d9.[].b` | number |
| `blobs.5d9.[].h` | Binary |
| `blobs.5d9.[].s` | number |
| `blobs.5de` | array |
| `blobs.5de.[]` | object |
| `blobs.5de.[].b` | number |
| `blobs.5de.[].h` | Binary |
| `blobs.5de.[].s` | null |
| `blobs.5fa` | array |
| `blobs.5fa.[]` | object |
| `blobs.5fa.[].b` | number |
| `blobs.5fa.[].h` | Binary |
| `blobs.5fa.[].s` | number |
| `blobs.618` | array |
| `blobs.618.[]` | object |
| `blobs.618.[].b` | number |
| `blobs.618.[].h` | Binary |
| `blobs.618.[].s` | number |
| `blobs.619` | array |
| `blobs.619.[]` | object |
| `blobs.619.[].b` | number |
| `blobs.619.[].h` | Binary |
| `blobs.619.[].s` | null |
| `blobs.627` | array |
| `blobs.627.[]` | object |
| `blobs.627.[].b` | number |
| `blobs.627.[].h` | Binary |
| `blobs.627.[].s` | number |
| `blobs.62e` | array |
| `blobs.62e.[]` | object |
| `blobs.62e.[].b` | number |
| `blobs.62e.[].h` | Binary |
| `blobs.62e.[].s` | number |
| `blobs.63a` | array |
| `blobs.63a.[]` | object |
| `blobs.63a.[].b` | number |
| `blobs.63a.[].h` | Binary |
| `blobs.63a.[].s` | number |
| `blobs.63e` | array |
| `blobs.63e.[]` | object |
| `blobs.63e.[].b` | number |
| `blobs.63e.[].h` | Binary |
| `blobs.63e.[].s` | number |
| `blobs.671` | array |
| `blobs.671.[]` | object |
| `blobs.671.[].b` | number |
| `blobs.671.[].h` | Binary |
| `blobs.671.[].s` | number |
| `blobs.67f` | array |
| `blobs.67f.[]` | object |
| `blobs.67f.[].b` | number |
| `blobs.67f.[].h` | Binary |
| `blobs.67f.[].s` | number |
| `blobs.68e` | array |
| `blobs.68e.[]` | object |
| `blobs.68e.[].b` | number |
| `blobs.68e.[].h` | Binary |
| `blobs.68e.[].s` | number |
| `blobs.693` | array |
| `blobs.693.[]` | object |
| `blobs.693.[].b` | number |
| `blobs.693.[].h` | Binary |
| `blobs.693.[].s` | number |
| `blobs.69c` | array |
| `blobs.69c.[]` | object |
| `blobs.69c.[].b` | number |
| `blobs.69c.[].h` | Binary |
| `blobs.69c.[].s` | null |
| `blobs.6a1` | array |
| `blobs.6a1.[]` | object |
| `blobs.6a1.[].b` | number |
| `blobs.6a1.[].h` | Binary |
| `blobs.6a1.[].s` | number |
| `blobs.6b4` | array |
| `blobs.6b4.[]` | object |
| `blobs.6b4.[].b` | number |
| `blobs.6b4.[].h` | Binary |
| `blobs.6b4.[].s` | number |
| `blobs.6ef` | array |
| `blobs.6ef.[]` | object |
| `blobs.6ef.[].b` | number |
| `blobs.6ef.[].h` | Binary |
| `blobs.6ef.[].s` | number |
| `blobs.6fd` | array |
| `blobs.6fd.[]` | object |
| `blobs.6fd.[].b` | number |
| `blobs.6fd.[].h` | Binary |
| `blobs.6fd.[].s` | number |
| `blobs.72b` | array |
| `blobs.72b.[]` | object |
| `blobs.72b.[].b` | number |
| `blobs.72b.[].h` | Binary |
| `blobs.72b.[].s` | number |
| `blobs.771` | array |
| `blobs.771.[]` | object |
| `blobs.771.[].b` | number |
| `blobs.771.[].h` | Binary |
| `blobs.771.[].s` | null |
| `blobs.7a2` | array |
| `blobs.7a2.[]` | object |
| `blobs.7a2.[].b` | number |
| `blobs.7a2.[].h` | Binary |
| `blobs.7a2.[].s` | number |
| `blobs.7a5` | array |
| `blobs.7a5.[]` | object |
| `blobs.7a5.[].b` | number |
| `blobs.7a5.[].h` | Binary |
| `blobs.7a5.[].s` | null |
| `blobs.7c0` | array |
| `blobs.7c0.[]` | object |
| `blobs.7c0.[].b` | number |
| `blobs.7c0.[].h` | Binary |
| `blobs.7c0.[].s` | number |
| `blobs.830` | array |
| `blobs.830.[]` | object |
| `blobs.830.[].b` | number |
| `blobs.830.[].h` | Binary |
| `blobs.830.[].s` | null |
| `blobs.859` | array |
| `blobs.859.[]` | object |
| `blobs.859.[].b` | number |
| `blobs.859.[].h` | Binary |
| `blobs.859.[].s` | number |
| `blobs.869` | array |
| `blobs.869.[]` | object |
| `blobs.869.[].b` | number |
| `blobs.869.[].h` | Binary |
| `blobs.869.[].s` | number |
| `blobs.893` | array |
| `blobs.893.[]` | object |
| `blobs.893.[].b` | number |
| `blobs.893.[].h` | Binary |
| `blobs.893.[].s` | number |
| `blobs.8a1` | array |
| `blobs.8a1.[]` | object |
| `blobs.8a1.[].b` | number |
| `blobs.8a1.[].h` | Binary |
| `blobs.8a1.[].s` | null |
| `blobs.8b3` | array |
| `blobs.8b3.[]` | object |
| `blobs.8b3.[].b` | number |
| `blobs.8b3.[].h` | Binary |
| `blobs.8b3.[].s` | number |
| `blobs.8d3` | array |
| `blobs.8d3.[]` | object |
| `blobs.8d3.[].b` | number |
| `blobs.8d3.[].h` | Binary |
| `blobs.8d3.[].s` | number |
| `blobs.923` | array |
| `blobs.923.[]` | object |
| `blobs.923.[].b` | number |
| `blobs.923.[].h` | Binary |
| `blobs.923.[].s` | number |
| `blobs.92a` | array |
| `blobs.92a.[]` | object |
| `blobs.92a.[].b` | number |
| `blobs.92a.[].h` | Binary |
| `blobs.92a.[].s` | number |
| `blobs.954` | array |
| `blobs.954.[]` | object |
| `blobs.954.[].b` | number |
| `blobs.954.[].h` | Binary |
| `blobs.954.[].s` | null |
| `blobs.9c1` | array |
| `blobs.9c1.[]` | object |
| `blobs.9c1.[].b` | number |
| `blobs.9c1.[].h` | Binary |
| `blobs.9c1.[].s` | null |
| `blobs.a19` | array |
| `blobs.a19.[]` | object |
| `blobs.a19.[].b` | number |
| `blobs.a19.[].h` | Binary |
| `blobs.a19.[].s` | number |
| `blobs.a29` | array |
| `blobs.a29.[]` | object |
| `blobs.a29.[].b` | number |
| `blobs.a29.[].h` | Binary |
| `blobs.a29.[].s` | number |
| `blobs.a43` | array |
| `blobs.a43.[]` | object |
| `blobs.a43.[].b` | number |
| `blobs.a43.[].h` | Binary |
| `blobs.a43.[].s` | number |
| `blobs.a4d` | array |
| `blobs.a4d.[]` | object |
| `blobs.a4d.[].b` | number |
| `blobs.a4d.[].h` | Binary |
| `blobs.a4d.[].s` | null |
| `blobs.aa0` | array |
| `blobs.aa0.[]` | object |
| `blobs.aa0.[].b` | number |
| `blobs.aa0.[].h` | Binary |
| `blobs.aa0.[].s` | number |
| `blobs.ae8` | array |
| `blobs.ae8.[]` | object |
| `blobs.ae8.[].b` | number |
| `blobs.ae8.[].h` | Binary |
| `blobs.ae8.[].s` | number |
| `blobs.af0` | array |
| `blobs.af0.[]` | object |
| `blobs.af0.[].b` | number |
| `blobs.af0.[].h` | Binary |
| `blobs.af0.[].s` | null \| number |
| `blobs.b70` | array |
| `blobs.b70.[]` | object |
| `blobs.b70.[].b` | number |
| `blobs.b70.[].h` | Binary |
| `blobs.b70.[].s` | number |
| `blobs.b7b` | array |
| `blobs.b7b.[]` | object |
| `blobs.b7b.[].b` | number |
| `blobs.b7b.[].h` | Binary |
| `blobs.b7b.[].s` | number |
| `blobs.b86` | array |
| `blobs.b86.[]` | object |
| `blobs.b86.[].b` | number |
| `blobs.b86.[].h` | Binary |
| `blobs.b86.[].s` | number |
| `blobs.ba0` | array |
| `blobs.ba0.[]` | object |
| `blobs.ba0.[].b` | number |
| `blobs.ba0.[].h` | Binary |
| `blobs.ba0.[].s` | number |
| `blobs.bab` | array |
| `blobs.bab.[]` | object |
| `blobs.bab.[].b` | number |
| `blobs.bab.[].h` | Binary |
| `blobs.bab.[].s` | number |
| `blobs.bb1` | array |
| `blobs.bb1.[]` | object |
| `blobs.bb1.[].b` | number |
| `blobs.bb1.[].h` | Binary |
| `blobs.bb1.[].s` | number |
| `blobs.bda` | array |
| `blobs.bda.[]` | object |
| `blobs.bda.[].b` | number |
| `blobs.bda.[].h` | Binary |
| `blobs.bda.[].s` | number |
| `blobs.c31` | array |
| `blobs.c31.[]` | object |
| `blobs.c31.[].b` | number |
| `blobs.c31.[].h` | Binary |
| `blobs.c31.[].s` | number |
| `blobs.c46` | array |
| `blobs.c46.[]` | object |
| `blobs.c46.[].b` | number |
| `blobs.c46.[].h` | Binary |
| `blobs.c46.[].s` | null |
| `blobs.c7f` | array |
| `blobs.c7f.[]` | object |
| `blobs.c7f.[].b` | number |
| `blobs.c7f.[].h` | Binary |
| `blobs.c7f.[].s` | number |
| `blobs.ca0` | array |
| `blobs.ca0.[]` | object |
| `blobs.ca0.[].b` | number |
| `blobs.ca0.[].h` | Binary |
| `blobs.ca0.[].s` | number |
| `blobs.cc2` | array |
| `blobs.cc2.[]` | object |
| `blobs.cc2.[].b` | number |
| `blobs.cc2.[].h` | Binary |
| `blobs.cc2.[].s` | number |
| `blobs.d21` | array |
| `blobs.d21.[]` | object |
| `blobs.d21.[].b` | number |
| `blobs.d21.[].h` | Binary |
| `blobs.d21.[].s` | null |
| `blobs.d30` | array |
| `blobs.d30.[]` | object |
| `blobs.d30.[].b` | number |
| `blobs.d30.[].h` | Binary |
| `blobs.d30.[].s` | null |
| `blobs.d43` | array |
| `blobs.d43.[]` | object |
| `blobs.d43.[].b` | number |
| `blobs.d43.[].h` | Binary |
| `blobs.d43.[].s` | number |
| `blobs.d65` | array |
| `blobs.d65.[]` | object |
| `blobs.d65.[].b` | number |
| `blobs.d65.[].h` | Binary |
| `blobs.d65.[].s` | null |
| `blobs.d95` | array |
| `blobs.d95.[]` | object |
| `blobs.d95.[].b` | number |
| `blobs.d95.[].h` | Binary |
| `blobs.d95.[].s` | number |
| `blobs.d9c` | array |
| `blobs.d9c.[]` | object |
| `blobs.d9c.[].b` | number |
| `blobs.d9c.[].h` | Binary |
| `blobs.d9c.[].s` | number |
| `blobs.daf` | array |
| `blobs.daf.[]` | object |
| `blobs.daf.[].b` | number |
| `blobs.daf.[].h` | Binary |
| `blobs.daf.[].s` | number |
| `blobs.dba` | array |
| `blobs.dba.[]` | object |
| `blobs.dba.[].b` | number |
| `blobs.dba.[].h` | Binary |
| `blobs.dba.[].s` | number |
| `blobs.e29` | array |
| `blobs.e29.[]` | object |
| `blobs.e29.[].b` | number |
| `blobs.e29.[].h` | Binary |
| `blobs.e29.[].s` | number |
| `blobs.e81` | array |
| `blobs.e81.[]` | object |
| `blobs.e81.[].b` | number |
| `blobs.e81.[].h` | Binary |
| `blobs.e81.[].s` | number |
| `blobs.e92` | array |
| `blobs.e92.[]` | object |
| `blobs.e92.[].b` | number |
| `blobs.e92.[].h` | Binary |
| `blobs.e92.[].s` | number |
| `blobs.e95` | array |
| `blobs.e95.[]` | object |
| `blobs.e95.[].b` | number |
| `blobs.e95.[].h` | Binary |
| `blobs.e95.[].s` | number |
| `blobs.ea5` | array |
| `blobs.ea5.[]` | object |
| `blobs.ea5.[].b` | number |
| `blobs.ea5.[].h` | Binary |
| `blobs.ea5.[].s` | number |
| `blobs.eb5` | array |
| `blobs.eb5.[]` | object |
| `blobs.eb5.[].b` | number |
| `blobs.eb5.[].h` | Binary |
| `blobs.eb5.[].s` | null |
| `blobs.ef0` | array |
| `blobs.ef0.[]` | object |
| `blobs.ef0.[].b` | number |
| `blobs.ef0.[].h` | Binary |
| `blobs.ef0.[].s` | null |
| `blobs.f10` | array |
| `blobs.f10.[]` | object |
| `blobs.f10.[].b` | number |
| `blobs.f10.[].h` | Binary |
| `blobs.f10.[].s` | null |
| `blobs.f2e` | array |
| `blobs.f2e.[]` | object |
| `blobs.f2e.[].b` | number |
| `blobs.f2e.[].h` | Binary |
| `blobs.f2e.[].s` | null |
| `blobs.f31` | array |
| `blobs.f31.[]` | object |
| `blobs.f31.[].b` | number |
| `blobs.f31.[].h` | Binary |
| `blobs.f31.[].s` | number |
| `blobs.f52` | array |
| `blobs.f52.[]` | object |
| `blobs.f52.[].b` | number |
| `blobs.f52.[].h` | Binary |
| `blobs.f52.[].s` | number |
| `blobs.f84` | array |
| `blobs.f84.[]` | object |
| `blobs.f84.[].b` | number |
| `blobs.f84.[].h` | Binary |
| `blobs.f84.[].s` | null |
| `blobs.fb5` | array |
| `blobs.fb5.[]` | object |
| `blobs.fb5.[].b` | number |
| `blobs.fb5.[].h` | Binary |
| `blobs.fb5.[].s` | null \| number |
| `blobs.fcd` | array |
| `blobs.fcd.[]` | object |
| `blobs.fcd.[].b` | number |
| `blobs.fcd.[].h` | Binary |
| `blobs.fcd.[].s` | number |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## projectHistoryChunks

Documentos en la muestra: 32.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `endTimestamp` | date \| null |
| `endVersion` | number |
| `projectId` | ObjectId |
| `startVersion` | number |
| `state` | string |
| `updatedAt` | date |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      updatedAt: -1
    },
    name: 'pending_updated_at',
    background: true,
    partialFilterExpression: {
      state: 'pending'
    }
  },
  {
    v: 2,
    key: {
      updatedAt: 1
    },
    name: 'deleted_updated_at',
    background: true,
    partialFilterExpression: {
      state: 'deleted'
    }
  },
  {
    v: 2,
    key: {
      projectId: 1,
      startVersion: 1
    },
    name: 'projectId_1_startVersion_1_v2',
    background: true,
    unique: true,
    partialFilterExpression: {
      state: {
        '$in': [
          'active',
          'closed'
        ]
      }
    }
  }
]
```

## projectHistoryFailures

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      project_id: 1
    },
    name: 'project_id_1',
    background: true
  }
]
```

## projectHistoryLabels

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      project_id: 1
    },
    name: 'project_id_1',
    background: true
  },
  {
    v: 2,
    key: {
      user_id: 1
    },
    name: 'user_id_1',
    background: true
  }
]
```

## projectHistorySyncState

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      project_id: 1
    },
    name: 'project_id_1',
    background: true
  },
  {
    v: 2,
    key: {
      expiresAt: 1
    },
    name: 'expiresAt_1',
    background: true,
    expireAfterSeconds: 0
  }
]
```

## projectInvites

Documentos en la muestra: 2.

| Ruta | Tipo observado |
| --- | --- |
| `__v` | number |
| `_id` | ObjectId |
| `createdAt` | date |
| `email` | string |
| `expires` | date |
| `privileges` | string |
| `projectId` | ObjectId |
| `reusable` | boolean |
| `sendingUserId` | ObjectId |
| `tokenHmac` | string |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      expires: 1
    },
    name: 'expires_1',
    background: true,
    expireAfterSeconds: 10
  },
  {
    v: 2,
    key: {
      projectId: 1
    },
    name: 'projectId_1',
    background: true
  },
  {
    v: 2,
    key: {
      tokenHmac: 1
    },
    name: 'tokenHmac_1',
    background: true
  }
]
```

## projects

Documentos en la muestra: 5.

| Ruta | Tipo observado |
| --- | --- |
| `__v` | number |
| `_id` | ObjectId |
| `active` | boolean |
| `collaberator_refs` | array |
| `collaberator_refs.[]` | ObjectId |
| `collabratecUsers` | array |
| `compiler` | string |
| `deletedByExternalDataSource` | boolean |
| `deletedDocs` | array |
| `description` | string |
| `editAccessRequests` | array |
| `lastOpened` | date |
| `lastUpdated` | date |
| `lastUpdatedBy` | ObjectId |
| `name` | string |
| `overleaf` | object |
| `overleaf.history` | object |
| `overleaf.history.display` | boolean |
| `overleaf.history.id` | string |
| `owner_ref` | ObjectId |
| `pendingEditor_refs` | array |
| `pendingReviewer_refs` | array |
| `publicAccesLevel` | string |
| `readOnly` | boolean |
| `readOnly_refs` | array |
| `reviewer_refs` | array |
| `rootDoc_id` | ObjectId |
| `rootFolder` | array |
| `rootFolder.[]` | object |
| `rootFolder.[]._id` | ObjectId |
| `rootFolder.[].docs` | array |
| `rootFolder.[].docs.[]` | object |
| `rootFolder.[].docs.[]._id` | ObjectId |
| `rootFolder.[].docs.[].name` | string |
| `rootFolder.[].fileRefs` | array |
| `rootFolder.[].fileRefs.[]` | object |
| `rootFolder.[].fileRefs.[]._id` | ObjectId |
| `rootFolder.[].fileRefs.[].created` | date |
| `rootFolder.[].fileRefs.[].hash` | string |
| `rootFolder.[].fileRefs.[].name` | string |
| `rootFolder.[].fileRefs.[].rev` | number |
| `rootFolder.[].folders` | array |
| `rootFolder.[].folders.[]` | object |
| `rootFolder.[].folders.[]._id` | ObjectId |
| `rootFolder.[].folders.[].docs` | array |
| `rootFolder.[].folders.[].docs.[]` | object |
| `rootFolder.[].folders.[].docs.[]._id` | ObjectId |
| `rootFolder.[].folders.[].docs.[].name` | string |
| `rootFolder.[].folders.[].fileRefs` | array |
| `rootFolder.[].folders.[].fileRefs.[]` | object |
| `rootFolder.[].folders.[].fileRefs.[]._id` | ObjectId |
| `rootFolder.[].folders.[].fileRefs.[].created` | date |
| `rootFolder.[].folders.[].fileRefs.[].hash` | string |
| `rootFolder.[].folders.[].fileRefs.[].name` | string |
| `rootFolder.[].folders.[].fileRefs.[].rev` | number |
| `rootFolder.[].folders.[].folders` | array |
| `rootFolder.[].folders.[].name` | string |
| `rootFolder.[].name` | string |
| `spellCheckLanguage` | string |
| `tokenAccessReadAndWrite_refs` | array |
| `tokenAccessReadOnly_refs` | array |
| `tokens` | object |
| `trashed` | array |
| `trashed.[]` | ObjectId |
| `version` | number |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      'tokens.readOnly': 1
    },
    name: 'tokens.readOnly_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'tokens.readOnly': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      owner_ref: 1
    },
    name: 'owner_ref_1',
    background: true
  },
  {
    v: 2,
    key: {
      'overleaf.history.id': 1
    },
    name: 'overleaf.history.id_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'overleaf.history.id': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      'overleaf.id': 1
    },
    name: 'overleaf.id_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'overleaf.id': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      'tokens.readAndWrite': 1
    },
    name: 'tokens.readAndWrite_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'tokens.readAndWrite': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      'tokens.readAndWritePrefix': 1
    },
    name: 'tokens.readAndWritePrefix_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'tokens.readAndWritePrefix': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      collaberator_refs: 1
    },
    name: 'collaberator_refs_1',
    background: true
  },
  {
    v: 2,
    key: {
      tokenAccessReadOnly_refs: 1
    },
    name: 'tokenAccessReadOnly_refs_1',
    background: true
  },
  {
    v: 2,
    key: {
      tokenAccessReadAndWrite_refs: 1
    },
    name: 'tokenAccessReadAndWrite_refs_1',
    background: true
  },
  {
    v: 2,
    key: {
      readOnly_refs: 1
    },
    name: 'readOnly_refs_1',
    background: true
  },
  {
    v: 2,
    key: {
      'collabratecUsers.user_id': 1
    },
    name: 'collabratecUsers.user_id_1',
    background: true,
    sparse: true
  },
  {
    v: 2,
    key: {
      imageName: 1
    },
    name: 'imageName_1',
    background: true
  },
  {
    v: 2,
    key: {
      reviewer_refs: 1
    },
    name: 'reviewer_refs_1',
    background: true
  },
  {
    v: 2,
    key: {
      lastOpened: 1
    },
    name: 'active_true_lastOpened_1',
    background: true,
    partialFilterExpression: {
      active: true
    }
  }
]
```

## publishers

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## rooms

Documentos en la muestra: 2.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `project_id` | ObjectId |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      project_id: 1,
      thread_id: 1
    },
    name: 'project_id_1_thread_id_1',
    background: true
  }
]
```

## samlLogs

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## spellingPreferences

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      token: 1
    },
    name: 'token',
    background: true
  }
]
```

## splittests

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## ssoConfigs

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## subscriptions

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## surveys

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## systemmessages

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## tags

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      user_id: 1,
      name: 1
    },
    name: 'user_id_1_name_1',
    background: true,
    unique: true
  }
]
```

## teaminvites

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## tokens

Documentos en la muestra: 8.

| Ruta | Tipo observado |
| --- | --- |
| `_id` | ObjectId |
| `createdAt` | date |
| `data` | object |
| `data.email` | string |
| `data.user_id` | string |
| `expiresAt` | date |
| `peekCount` | number |
| `token` | string |
| `use` | string |
| `usedAt` | date |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      token: 1,
      use: 1
    },
    name: 'token_1_use_1',
    background: true,
    unique: true
  },
  {
    v: 2,
    key: {
      createdAt: 1
    },
    name: 'createdAt_1',
    background: true,
    expireAfterSeconds: 7776000
  },
  {
    v: 2,
    key: {
      'data.user_id': 1
    },
    name: 'data.user_id_1',
    background: true
  }
]
```

## userAuditLogEntries

Documentos en la muestra: 50.

| Ruta | Tipo observado |
| --- | --- |
| `__v` | number |
| `_id` | ObjectId |
| `info` | object |
| `info.captcha` | string |
| `info.method` | string |
| `info.token` | string |
| `initiatorId` | ObjectId \| null |
| `ipAddress` | string |
| `operation` | string |
| `timestamp` | date |
| `userId` | ObjectId |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      timestamp: 1
    },
    name: 'timestamp_1',
    background: true,
    expireAfterSeconds: 78840000
  },
  {
    v: 2,
    key: {
      userId: 1,
      timestamp: -1
    },
    name: 'userId_1_timestamp_-1',
    background: true
  }
]
```

## userfeatureusages

Documentos en la muestra: 0.

Sin campos observables en la muestra. No se presupone estructura.

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  }
]
```

## users

Documentos en la muestra: 8.

| Ruta | Tipo observado |
| --- | --- |
| `__v` | number |
| `_id` | ObjectId |
| `ace` | object |
| `ace.autoComplete` | boolean |
| `ace.autoPairDelimiters` | boolean |
| `ace.breadcrumbs` | boolean |
| `ace.darkModePdf` | boolean |
| `ace.darkTheme` | string |
| `ace.editorTabs` | boolean |
| `ace.floatingMenu` | boolean |
| `ace.fontSize` | number |
| `ace.lightTheme` | string |
| `ace.mathPreview` | boolean |
| `ace.mendeley` | object |
| `ace.mendeley.disablePersonalLibrary` | boolean |
| `ace.mendeley.enabled` | boolean |
| `ace.mendeley.groups` | array |
| `ace.mode` | string |
| `ace.nonBlinkingCursor` | boolean |
| `ace.papers` | object |
| `ace.papers.disablePersonalLibrary` | boolean |
| `ace.papers.enabled` | boolean |
| `ace.papers.groups` | array |
| `ace.pdfViewer` | string |
| `ace.previewTabs` | boolean |
| `ace.referencesSearchMode` | string |
| `ace.spellCheckLanguage` | string |
| `ace.syntaxValidation` | boolean |
| `ace.theme` | string |
| `ace.zotero` | object |
| `ace.zotero.disablePersonalLibrary` | boolean |
| `ace.zotero.enabled` | boolean |
| `ace.zotero.groups` | array |
| `adminRoles` | array |
| `aiFeatures` | object |
| `aiFeatures.enabled` | boolean |
| `alphaProgram` | boolean |
| `analyticsId` | string |
| `awareOfV2` | boolean |
| `betaProgram` | boolean |
| `dsMobileApp` | object |
| `email` | string |
| `emails` | array |
| `emails.[]` | object |
| `emails.[]._id` | ObjectId |
| `emails.[].createdAt` | date |
| `emails.[].email` | string |
| `emails.[].reversedHostname` | string |
| `enrollment` | object |
| `enrollment.sso` | array |
| `features` | object |
| `features.aiUsageQuota` | string |
| `features.collaborators` | number |
| `features.compileGroup` | string |
| `features.compileTimeout` | number |
| `features.dropbox` | boolean |
| `features.gitBridge` | boolean |
| `features.github` | boolean |
| `features.offlineMode` | boolean |
| `features.references` | boolean |
| `features.trackChanges` | boolean |
| `features.versioning` | boolean |
| `featuresOverrides` | array |
| `first_name` | string |
| `hashedPassword` | string |
| `holdingAccount` | boolean |
| `institution` | string |
| `isAdmin` | boolean |
| `labsExperiments` | array |
| `labsProgram` | boolean |
| `lastActive` | date |
| `lastLoggedIn` | date |
| `lastLoginIp` | string |
| `loginCount` | number |
| `loginEpoch` | number |
| `must_reconfirm` | boolean |
| `overleaf` | object |
| `refProviders` | object |
| `referal_id` | string |
| `refered_user_count` | number |
| `refered_users` | array |
| `role` | string |
| `samlIdentifiers` | array |
| `signUpDate` | date |
| `stripeCustomerIds` | object |
| `thirdPartyIdentifiers` | array |
| `twoFactorAuthentication` | object |
| `writefull` | object |
| `writefull.autoCreatedAccount` | boolean |
| `writefull.initialized` | boolean |
| `writefull.isPremium` | boolean |
| `writefull.premiumSource` | null |

Índices originales (notación de mongosh):

```javascript
[
  {
    v: 2,
    key: {
      _id: 1
    },
    name: '_id_'
  },
  {
    v: 2,
    key: {
      email: 1
    },
    name: 'email_case_insensitive',
    background: true,
    unique: true,
    collation: {
      locale: 'en',
      caseLevel: false,
      caseFirst: 'off',
      strength: 2,
      numericOrdering: false,
      alternate: 'non-ignorable',
      maxVariable: 'punct',
      normalization: false,
      backwards: false,
      version: '57.1'
    }
  },
  {
    v: 2,
    key: {
      'emails.email': 1
    },
    name: 'emails_email_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'emails.email': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      'overleaf.id': 1
    },
    name: 'overleaf.id_1',
    background: true,
    unique: true,
    partialFilterExpression: {
      'overleaf.id': {
        '$exists': true
      }
    }
  },
  {
    v: 2,
    key: {
      'thirdPartyIdentifiers.externalUserId': 1,
      'thirdPartyIdentifiers.providerId': 1
    },
    name: 'thirdPartyIdentifiers.externalUserId_1_thirdPartyIdentifiers.providerId_1',
    background: true,
    unique: true,
    sparse: true
  },
  {
    v: 2,
    key: {
      referal_id: 1
    },
    name: 'referal_id',
    background: true
  },
  {
    v: 2,
    key: {
      'emails.email': 1
    },
    name: 'emails_email_case_insensitive',
    background: true,
    unique: true,
    partialFilterExpression: {
      'emails.email': {
        '$exists': true
      }
    },
    collation: {
      locale: 'en',
      caseLevel: false,
      caseFirst: 'off',
      strength: 2,
      numericOrdering: false,
      alternate: 'non-ignorable',
      maxVariable: 'punct',
      normalization: false,
      backwards: false,
      version: '57.1'
    }
  },
  {
    v: 2,
    key: {
      signUpDate: 1
    },
    name: 'signUpDate',
    background: true
  },
  {
    v: 2,
    key: {
      'dropbox.access_token.uid': 1
    },
    name: 'dropbox.access_token.uid_unique',
    background: true,
    unique: true,
    sparse: true
  },
  {
    v: 2,
    key: {
      email: 1
    },
    name: 'email_1',
    background: true,
    unique: true
  },
  {
    v: 2,
    key: {
      lastActive: 1
    },
    name: 'lastActive_1',
    background: true
  },
  {
    v: 2,
    key: {
      'emails.reversedHostname': 1,
      email: 1
    },
    name: 'emails.reversedHostname_1_email_1',
    background: true
  },
  {
    v: 2,
    key: {
      isAdmin: 1
    },
    name: 'isAdmin_1',
    background: true,
    partialFilterExpression: {
      isAdmin: true
    }
  }
]

overleaf [direct: primary] sharelatex> 
overleaf [direct: primary] sharelatex>
```

