// Executed through SSH stdin inside Overleaf. No activation tokens are returned.
const result = value => console.log('OVERLEAF_MANAGER_RESULT:' + JSON.stringify(value));
let operationStarted = false;
try {
    if (payload.action !== 'invite' || !/^[a-f0-9]{24}$/.test(payload.actorId)
        || !/^[a-f0-9]{24}$/.test(payload.targetId) || typeof payload.email !== 'string'
        || payload.email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) throw new Error('operation_not_allowed');
    const { User } = await import('./app/src/models/User.mjs');
    const actor = await User.findById(payload.actorId).lean().exec();
    const nonempty = value => value && (typeof value !== 'object' || Object.keys(value).length > 0);
    if (!actor || actor.isAdmin !== true
        || ['suspended', 'holdingAccount', 'must_reconfirm', 'adminRoles', 'twoFactorAuthentication', 'samlIdentifiers', 'thirdPartyIdentifiers'].some(field => nonempty(actor[field]))
        || nonempty(actor.enrollment?.sso) || nonempty(actor.enrollment?.managedBy)) throw new Error('permission_denied');
    const { default: registration } = await import('./app/src/Features/User/UserRegistrationHandler.mjs');
    const { default: getter } = await import('./app/src/Features/User/UserGetter.mjs');
    const { default: tokens } = await import('./app/src/Features/Security/OneTimeTokenHandler.mjs');
    const { default: mail } = await import('./app/src/Features/Email/EmailHandler.mjs');
    const { default: settings } = await import('@overleaf/settings');
    const { default: crypto } = await import('node:crypto');
    if (typeof registration.promises?.registerNewUser !== 'function'
        || typeof getter.promises?.getUserByAnyEmail !== 'function'
        || typeof tokens.promises?.getNewToken !== 'function'
        || typeof mail.promises?.sendEmail !== 'function') throw new Error('native_incompatible');
    if (!settings.email?.parameters || !settings.email?.fromAddress
        || typeof settings.siteUrl !== 'string' || !/^https?:\/\//.test(settings.siteUrl)) throw new Error('mail_not_configured');
    if (await getter.promises.getUserByAnyEmail(payload.email)) throw new Error('email_registered');
    operationStarted = true;
    const user = await registration.promises.registerNewUser({email: payload.email, password: crypto.randomBytes(32).toString('hex'), analyticsId: crypto.randomUUID()});
    const token = await tokens.promises.getNewToken('password', {user_id: user._id.toString(), email: user.email}, {expiresIn: 7 * 24 * 60 * 60});
    const setNewPasswordUrl = `${settings.siteUrl.replace(/\/$/, '')}/user/activate?token=${encodeURIComponent(token)}&user_id=${user._id}`;
    try {
        await mail.promises.sendEmail('registered', {to: user.email, setNewPasswordUrl});
    } catch {
        throw new Error('invitation_mail_failed');
    }
    result({ok: true, action: payload.action, targetId: payload.targetId});
    process.exit(0);
} catch (error) {
    const allowed = ['operation_not_allowed', 'permission_denied', 'native_incompatible', 'mail_not_configured', 'email_registered', 'invitation_mail_failed'];
    const code = error.message === 'EmailAlreadyRegistered' ? 'email_registered'
        : allowed.includes(error.message) ? error.message
        : ['ERR_MODULE_NOT_FOUND', 'MODULE_NOT_FOUND'].includes(error.code) ? 'native_incompatible' : 'unconfirmed';
    result({ok: false, code, uncertain: operationStarted});
    process.exit(1);
}
