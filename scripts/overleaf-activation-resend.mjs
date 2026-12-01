// Native activation resend for an existing account. No passwords or tokens are returned.
const result = value => console.log('OVERLEAF_MANAGER_RESULT:' + JSON.stringify(value));
let operationStarted = false;
try {
    if (payload.action !== 'resend' || !/^[a-f0-9]{24}$/.test(payload.actorId) || !/^[a-f0-9]{24}$/.test(payload.targetId)
        || typeof payload.email !== 'string' || ![7, 14, 30].includes(payload.days)) throw new Error('operation_not_allowed');
    const {User} = await import('./app/src/models/User.mjs');
    const actor = await User.findById(payload.actorId).lean().exec();
    const nonempty = value => value && (typeof value !== 'object' || Object.keys(value).length > 0);
    const restricted = user => !user || ['suspended', 'holdingAccount', 'must_reconfirm', 'adminRoles', 'twoFactorAuthentication', 'samlIdentifiers', 'thirdPartyIdentifiers'].some(field => nonempty(user[field])) || nonempty(user.enrollment?.sso) || nonempty(user.enrollment?.managedBy);
    if (restricted(actor) || actor.isAdmin !== true) throw new Error('permission_denied');
    const target = await User.findById(payload.targetId).lean().exec();
    if (!target || target.email !== payload.email) throw new Error('user_changed');
    if (restricted(target)) throw new Error('permission_denied');
    const {default: tokens} = await import('./app/src/Features/Security/OneTimeTokenHandler.mjs');
    const {default: mail} = await import('./app/src/Features/Email/EmailHandler.mjs');
    const {default: permissions} = await import('./app/src/Features/Authorization/PermissionsManager.mjs');
    const {default: settings} = await import('@overleaf/settings');
    if (typeof tokens.promises?.getNewToken !== 'function' || typeof mail.promises?.sendEmail !== 'function'
        || typeof permissions.promises?.assertUserPermissions !== 'function') throw new Error('native_incompatible');
    await permissions.promises.assertUserPermissions(target, ['change-password']);
    if (!settings.email?.parameters || !settings.email?.fromAddress || typeof settings.siteUrl !== 'string' || !/^https?:\/\//.test(settings.siteUrl)) throw new Error('mail_not_configured');
    operationStarted = true;
    const token = await tokens.promises.getNewToken('password', {user_id: String(target._id), email: target.email}, {expiresIn: payload.days * 86400});
    const setNewPasswordUrl = `${settings.siteUrl.replace(/\/$/, '')}/user/activate?token=${encodeURIComponent(token)}&user_id=${target._id}`;
    try { await mail.promises.sendEmail('registered', {to: target.email, setNewPasswordUrl}); }
    catch { throw new Error('activation_mail_failed'); }
    result({ok: true, action: payload.action, targetId: payload.targetId});
    process.exit(0);
} catch (error) {
    const allowed = ['operation_not_allowed', 'permission_denied', 'user_changed', 'native_incompatible', 'mail_not_configured', 'activation_mail_failed'];
    const code = allowed.includes(error.message) ? error.message : ['ERR_MODULE_NOT_FOUND', 'MODULE_NOT_FOUND'].includes(error.code) ? 'native_incompatible' : 'unconfirmed';
    result({ok: false, code, uncertain: operationStarted});
    process.exit(1);
}
