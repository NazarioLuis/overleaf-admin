// Executed through stdin inside the existing sharelatex container, never in Manager.
// The caller prepends `const payload = ...` with a base64-encoded JSON payload.
const result = value => console.log('OVERLEAF_MANAGER_RESULT:' + JSON.stringify(value));

try {
    if (!['delete', 'suspend', 'resume'].includes(payload.action)
        || !/^[a-f0-9]{24}$/.test(payload.actorId)
        || !/^[a-f0-9]{24}$/.test(payload.targetId)
        || payload.actorId === payload.targetId) throw new Error('Invalid operation');

    const { User } = await import('./app/src/models/User.mjs');
    const { default: sessions } = await import('./app/src/Features/User/UserSessionsManager.mjs');
    const { default: audit } = await import('./app/src/Features/User/UserAuditLogHandler.mjs');
    if (typeof sessions.promises?.removeSessionsFromRedis !== 'function'
        || typeof audit.promises?.addEntry !== 'function') throw new Error('Unsupported version');
    const actor = await User.findById(payload.actorId).lean().exec();
    const target = await User.findById(payload.targetId).lean().exec();
    const nonempty = value => value && (typeof value !== 'object' || Object.keys(value).length > 0);
    if (!actor || actor.isAdmin !== true || !target || target.email !== payload.email
        || ['suspended', 'holdingAccount', 'must_reconfirm', 'adminRoles', 'twoFactorAuthentication', 'samlIdentifiers', 'thirdPartyIdentifiers'].some(field => nonempty(actor[field]))
        || nonempty(actor.enrollment?.sso) || nonempty(actor.enrollment?.managedBy)) throw new Error('Not authorized');
    if (target.isAdmin === true && payload.action !== 'resume') {
        const admins = await User.countDocuments({ isAdmin: true, suspended: { $ne: true }, holdingAccount: { $ne: true } }).exec();
        if (admins <= 1) throw new Error('Last administrator');
    }

    if (payload.action === 'delete') {
        const { default: deleter } = await import('./app/src/Features/User/UserDeleter.mjs');
        if (typeof deleter.promises?.deleteUser !== 'function') throw new Error('Unsupported version');
        await deleter.promises.deleteUser(target._id, {
            deleterUser: actor, ipAddress: payload.ip, force: true,
        });
        if (await User.exists({ _id: target._id })) throw new Error('Deletion unconfirmed');
    } else {
        if (User.schema.path('suspended')?.instance !== 'Boolean') throw new Error('Unsupported suspension field');
        const suspended = payload.action === 'suspend';
        // This is a Manager extension using the existing CE suspended flag.
        // Set the flag first, then revoke the sessions using Overleaf's manager.
        const updated = await User.updateOne({ _id: target._id, email: payload.email }, { $set: { suspended } }).exec();
        if (updated.matchedCount !== 1) throw new Error('User changed');
        await sessions.promises.removeSessionsFromRedis(target);
        await audit.promises.addEntry(target._id, suspended ? 'manager-suspend-account' : 'manager-resume-account', actor._id, payload.ip, {});
        const current = await User.findById(target._id, { suspended: 1 }).lean().exec();
        if (!current || current.suspended !== suspended) throw new Error('State unconfirmed');
    }
    result({ ok: true, action: payload.action, targetId: payload.targetId });
    process.exit(0);
} catch {
    // The PHP side reports an unconfirmed outcome: operations may be partial.
    result({ ok: false });
    process.exit(1);
}
