// Read-only preflight, executed inside the existing Overleaf container via SSH.
const result = value => console.log('OVERLEAF_MANAGER_RESULT:' + JSON.stringify(value));
try {
    const { User } = await import('./app/src/models/User.mjs');
    const { default: sessions } = await import('./app/src/Features/User/UserSessionsManager.mjs');
    const { default: audit } = await import('./app/src/Features/User/UserAuditLogHandler.mjs');
    const { default: userDeleter } = await import('./app/src/Features/User/UserDeleter.mjs');
    const { default: projectDeleter } = await import('./app/src/Features/Project/ProjectDeleter.mjs');
    const { default: authorization } = await import('./app/src/Features/Authorization/AuthorizationManager.mjs');
    const { DeletedProjectReasons } = await import('./app/src/Features/Project/DeletedProjectReasons.mjs');
    if (User.schema.path('suspended')?.instance !== 'Boolean'
        || typeof sessions.promises?.removeSessionsFromRedis !== 'function'
        || typeof audit.promises?.addEntry !== 'function'
        || typeof userDeleter.promises?.deleteUser !== 'function'
        || typeof projectDeleter.promises?.deleteProject !== 'function'
        || typeof authorization.promises?.canUserAdminProject !== 'function'
        || typeof DeletedProjectReasons?.USER !== 'string') throw new Error('incompatible');
    await User.exists({ _id: '000000000000000000000000' });
    result({ ok: true, action: payload.action, targetId: payload.targetId });
    process.exit(0);
} catch (error) {
    const incompatible = error.message === 'incompatible' || ['ERR_MODULE_NOT_FOUND', 'MODULE_NOT_FOUND'].includes(error.code);
    result({ ok: false, code: incompatible ? 'native_incompatible' : 'unconfirmed', uncertain: false });
    process.exit(1);
}
