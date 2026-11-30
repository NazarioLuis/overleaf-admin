// Executed through stdin inside the existing sharelatex container, never in Manager.
// The caller prepends `const payload = ...` with a base64-encoded JSON payload.
const result = value => console.log('OVERLEAF_MANAGER_RESULT:' + JSON.stringify(value));
let operationStarted = false;

try {
    const projectAction = payload.action === 'project-delete';
    if (!['delete', 'suspend', 'resume', 'project-delete'].includes(payload.action)
        || !/^[a-f0-9]{24}$/.test(payload.actorId)
        || !/^[a-f0-9]{24}$/.test(payload.targetId)
        || (!projectAction && payload.actorId === payload.targetId)) throw new Error('Invalid operation');

    const { User } = await import('./app/src/models/User.mjs');
    const actor = await User.findById(payload.actorId).lean().exec();
    const nonempty = value => value && (typeof value !== 'object' || Object.keys(value).length > 0);
    if (!actor || actor.isAdmin !== true
        || ['suspended', 'holdingAccount', 'must_reconfirm', 'adminRoles', 'twoFactorAuthentication', 'samlIdentifiers', 'thirdPartyIdentifiers'].some(field => nonempty(actor[field]))
        || nonempty(actor.enrollment?.sso) || nonempty(actor.enrollment?.managedBy)) throw new Error('Not authorized');

    if (projectAction) {
        const { Project } = await import('./app/src/models/Project.mjs');
        const { default: deleter } = await import('./app/src/Features/Project/ProjectDeleter.mjs');
        const { DeletedProjectReasons } = await import('./app/src/Features/Project/DeletedProjectReasons.mjs');
        const { default: authorization } = await import('./app/src/Features/Authorization/AuthorizationManager.mjs');
        if (typeof deleter.promises?.deleteProject !== 'function' || typeof DeletedProjectReasons?.USER !== 'string'
            || typeof authorization.promises?.canUserAdminProject !== 'function'
            || !await authorization.promises.canUserAdminProject(actor._id, payload.targetId)) throw new Error('Not authorized');
        const project = await Project.findById(payload.targetId).lean().exec();
        if (!project || String(project.owner_ref) !== payload.ownerId || project.name !== payload.name) throw new Error('Project changed');
        operationStarted = true;
        await deleter.promises.deleteProject(project._id, { deleterUser: actor, ipAddress: payload.ip, deletedReason: DeletedProjectReasons.USER });
        if (await Project.exists({ _id: project._id })) throw new Error('Deletion unconfirmed');
    } else {
        const { default: sessions } = await import('./app/src/Features/User/UserSessionsManager.mjs');
        const { default: audit } = await import('./app/src/Features/User/UserAuditLogHandler.mjs');
        if (typeof sessions.promises?.removeSessionsFromRedis !== 'function'
            || typeof audit.promises?.addEntry !== 'function') throw new Error('Unsupported version');
        const target = await User.findById(payload.targetId).lean().exec();
        if (!target || target.email !== payload.email) throw new Error('User changed');
        if (target.isAdmin === true && payload.action !== 'resume') {
            const admins = await User.countDocuments({ isAdmin: true, suspended: { $ne: true }, holdingAccount: { $ne: true } }).exec();
            if (admins <= 1) throw new Error('Last administrator');
        }

        if (payload.action === 'delete') {
            const { default: deleter } = await import('./app/src/Features/User/UserDeleter.mjs');
            if (typeof deleter.promises?.deleteUser !== 'function') throw new Error('Unsupported version');
            operationStarted = true;
            await deleter.promises.deleteUser(target._id, { deleterUser: actor, ipAddress: payload.ip, force: true });
            if (await User.exists({ _id: target._id })) throw new Error('Deletion unconfirmed');
        } else {
            if (User.schema.path('suspended')?.instance !== 'Boolean') throw new Error('Unsupported suspension field');
            const suspended = payload.action === 'suspend';
            operationStarted = true;
            const updated = await User.updateOne({ _id: target._id, email: payload.email }, { $set: { suspended } }).exec();
            if (updated.matchedCount !== 1) throw new Error('User changed');
            await sessions.promises.removeSessionsFromRedis(target);
            await audit.promises.addEntry(target._id, suspended ? 'manager-suspend-account' : 'manager-resume-account', actor._id, payload.ip, {});
            const current = await User.findById(target._id, { suspended: 1 }).lean().exec();
            if (!current || current.suspended !== suspended) throw new Error('State unconfirmed');
        }
    }
    result({ ok: true, action: payload.action, targetId: payload.targetId });
    process.exit(0);
} catch (error) {
    const codes = {
        'Invalid operation': 'operation_not_allowed', 'Not authorized': 'permission_denied',
        'Unsupported version': 'native_incompatible', 'Unsupported suspension field': 'native_incompatible',
        'User changed': 'user_changed', 'Project changed': 'project_changed', 'Last administrator': 'last_administrator',
    };
    const code = codes[error.message] || (['ERR_MODULE_NOT_FOUND', 'MODULE_NOT_FOUND'].includes(error.code) ? 'native_incompatible' : 'unconfirmed');
    // Return only controlled codes, never exception messages or connection strings.
    result({ ok: false, code, uncertain: operationStarted });
    process.exit(1);
}
