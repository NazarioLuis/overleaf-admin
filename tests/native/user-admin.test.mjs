import { readFile } from 'node:fs/promises';
import { SourceTextModule, SyntheticModule, createContext } from 'node:vm';
import { test } from 'node:test';
import assert from 'node:assert/strict';

const source = await readFile(new URL('../../scripts/overleaf-user-admin.mjs', import.meta.url), 'utf8');
const checkSource = await readFile(new URL('../../scripts/overleaf-admin-check.mjs', import.meta.url), 'utf8');
const inviteSource = await readFile(new URL('../../scripts/overleaf-user-invite.mjs', import.meta.url), 'utf8');
const resendSource = await readFile(new URL('../../scripts/overleaf-activation-resend.mjs', import.meta.url), 'utf8');
const actorId = '507f1f77bcf86cd799439011';
const targetId = '507f1f77bcf86cd799439022';

async function run(action, options = {}) {
    const events = [];
    const actor = { _id: actorId, isAdmin: true, ...options.actor };
    const target = { _id: targetId, email: 'target@example.test', ...options.target };
    const project = { _id: targetId, name: 'Proyecto', owner_ref: '507f1f77bcf86cd799439033', ...options.project };
    const User = {
        findById: id => ({ lean: () => ({ exec: async () => id === actorId ? actor : target }) }),
        countDocuments: () => ({ exec: async () => 2 }),
        schema: { path: () => ({ instance: options.incompatibleApi ? 'String' : 'Boolean' }) },
        updateOne: (filter, update) => ({ exec: async () => { events.push('update'); target.suspended = update.$set.suspended; return { matchedCount: 1 }; } }),
        exists: async () => { if (action === 'check') events.push('read'); return !events.includes('delete'); },
    };
    const sessions = { promises: { removeSessionsFromRedis: async () => { events.push('sessions'); if (options.failSessions) throw new Error('unavailable'); } } };
    const audit = { promises: { addEntry: async () => events.push('audit') } };
    const deleter = { promises: { deleteUser: async (id, args) => { assert.equal(id, targetId); assert.equal(args.deleterUser._id, actorId); events.push('delete'); } } };
    const Project = { findById: () => ({ lean: () => ({ exec: async () => project }) }), exists: async () => !events.includes('project-delete') };
    const projectDeleter = { promises: { deleteProject: async (id, args) => { assert.equal(id, targetId); assert.equal(args.deleterUser._id, actorId); assert.equal(args.deletedReason, 'user'); events.push('project-delete'); } } };
    const authorization = { promises: { canUserAdminProject: async () => !options.denyProject } };
    const logs = [];
    const registration = {promises: {registerNewUser: async details => {events.push('create'); assert.equal(details.password.length, 64); return target;}}};
    const getter = {promises: {getUserByAnyEmail: async () => options.existing ? target : null}};
    const tokens = {promises: {getNewToken: async (type, data, settings) => {events.push('token'); assert.equal(type, 'password'); assert.equal(settings.expiresIn, action === 'resend' ? (options.payload?.days || 7) * 86400 : 604800); return 'PRIVATE-TOKEN';}}};
    const permissions = {promises: {assertUserPermissions: async (user, actions) => {events.push('permission'); assert.equal(user._id, targetId); assert.equal(actions[0], 'change-password'); if (options.denyPermission) throw new Error('denied');}}};
    const mail = {promises: {sendEmail: async (type, args) => {events.push('mail'); assert.equal(type, 'registered'); assert.equal(args.to, target.email); assert.match(args.setNewPasswordUrl, /^https:\/\/latex.example.test\/user\/activate\?/); if (options.failMail) throw new Error('SMTP private detail');}}};
    const settings = {siteUrl: 'https://latex.example.test', email: options.noMail ? {} : {parameters: {host: 'smtp.example.test'}, fromAddress: 'noreply@example.test'}};
    const crypto = {randomBytes: () => ({toString: () => 'a'.repeat(64)}), randomUUID: () => 'uuid'};
    const context = createContext({encodeURIComponent, console: { log: value => logs.push(value) }, process: { exit: code => events.push('exit:'+code) } });
    const payload = { action, actorId, targetId, days: 7, email: target.email, ip: '127.0.0.1', ownerId: '507f1f77bcf86cd799439033', name: 'Proyecto', ...options.payload };
    const module = new SourceTextModule('const payload = '+JSON.stringify(payload)+';\n'+(action === 'resend' ? resendSource : action === 'invite' ? inviteSource : action === 'check' ? checkSource : source), {
        context,
        importModuleDynamically: async path => {
            const inviteModules = {'@overleaf/settings': settings, 'node:crypto': crypto};
            const inviteDefault = inviteModules[path] || (path.includes('PermissionsManager') ? permissions : path.includes('UserRegistrationHandler') ? registration : path.includes('UserGetter') ? getter : path.includes('OneTimeTokenHandler') ? tokens : path.includes('EmailHandler') ? mail : null);
            const values = inviteDefault ? {default: inviteDefault} : path.endsWith('/User.mjs') ? { User }
                : path.endsWith('/Project.mjs') ? { Project }
                : path.endsWith('/DeletedProjectReasons.mjs') ? { DeletedProjectReasons: { USER: 'user' } }
                : { default: path.includes('AuthorizationManager') ? authorization : path.includes('ProjectDeleter') ? projectDeleter : path.includes('UserSessionsManager') ? sessions : path.includes('UserAuditLogHandler') ? audit : deleter };
            const dependency = new SyntheticModule(Object.keys(values), function () { for (const [key, value] of Object.entries(values)) this.setExport(key, value); }, { context });
            await dependency.link(() => {});
            await dependency.evaluate();
            return dependency;
        },
    });
    await module.link(() => {});
    await module.evaluate();
    return { events, target, result: JSON.parse(logs.at(-1).replace('OVERLEAF_MANAGER_RESULT:', '')) };
}

test('activation resend generates a new token for 7, 14 or 30 days without changing the account', async () => {
    for (const days of [7, 14, 30]) {
        const value = await run('resend', {payload: {days}});
        assert.deepEqual(value.events, ['permission', 'token', 'mail', 'exit:0']);
        assert.equal(value.result.ok, true);
        assert.equal(JSON.stringify(value.result).includes('PRIVATE-TOKEN'), false);
    }
});

test('activation resend rejects revoked actors, restricted accounts and changed email', async () => {
    for (const options of [{actor:{isAdmin:false}}, {target:{suspended:true}}, {target:{twoFactorAuthentication:{enabled:true}}}, {payload:{email:'changed@example.test'}}, {payload:{days:999}}]) {
        const value = await run('resend', options);
        assert.deepEqual(value.events, ['exit:1']);
        assert.equal(value.result.uncertain, false);
    }
});

test('activation resend checks native permissions and mail settings before creating token', async () => {
    for (const options of [{denyPermission:true}, {noMail:true}]) {
        const value = await run('resend', options);
        assert.equal(value.events.includes('token'), false);
        assert.equal(value.result.ok, false);
        assert.equal(value.result.uncertain, false);
    }
});

test('activation mail failure reports a partial result without exposing SMTP details', async () => {
    const value = await run('resend', {failMail:true});
    assert.equal(value.result.code, 'activation_mail_failed');
    assert.equal(value.result.uncertain, true);
    assert.equal(JSON.stringify(value.result).includes('SMTP private detail'), false);
    assert.equal(value.events.includes('create'), false);
});

test('invitation creates account and sends native activation without exposing token', async () => {
    const value = await run('invite');
    assert.deepEqual(value.events, ['create', 'token', 'mail', 'exit:0']);
    assert.equal(value.result.ok, true);
    assert.equal(JSON.stringify(value.result).includes('PRIVATE-TOKEN'), false);
});

test('invitation rejects existing email, missing mail and revoked admin before creating', async () => {
    for (const [options, code] of [[{existing:true}, 'email_registered'], [{noMail:true}, 'mail_not_configured'], [{actor:{isAdmin:false}}, 'permission_denied']]) {
        const value = await run('invite', options);
        assert.deepEqual(value.events, ['exit:1']);
        assert.equal(value.result.code, code);
        assert.equal(value.result.uncertain, false);
    }
});

test('SMTP failure reports account creation as partial without claiming success', async () => {
    const value = await run('invite', {failMail:true});
    assert.equal(value.result.ok, false);
    assert.equal(value.result.code, 'invitation_mail_failed');
    assert.equal(value.result.uncertain, true);
    assert.equal(JSON.stringify(value.result).includes('SMTP private detail'), false);
});

test('suspension sets the existing flag, revokes sessions and writes audit', async () => {
    const value = await run('suspend');
    assert.equal(value.target.suspended, true);
    assert.deepEqual(value.events, ['update', 'sessions', 'audit', 'exit:0']);
    assert.equal(value.result.ok, true);
});
test('resume restores access without removing projects', async () => {
    const value = await run('resume', { target: { suspended: true } });
    assert.equal(value.target.suspended, false);
    assert.equal(value.events.includes('delete'), false);
    assert.equal(value.result.ok, true);
});
test('deletion delegates to the native user deleter', async () => {
    const value = await run('delete');
    assert.deepEqual(value.events, ['delete', 'exit:0']);
    assert.equal(value.result.ok, true);
});
test('revoked or suspended administrator cannot modify accounts', async () => {
    for (const actor of [{ isAdmin: false }, { suspended: true }, { adminRoles: ['limited'] }]) {
        const value = await run('delete', { actor });
        assert.deepEqual(value.events, ['exit:1']);
        assert.equal(value.result.ok, false);
    }
});
test('self modification is denied before accessing the database', async () => {
    const value = await run('delete', { payload: { targetId: actorId } });
    assert.deepEqual(value.events, ['exit:1']);
});
test('session cleanup failure reports partial outcome without success', async () => {
    const value = await run('suspend', { failSessions: true });
    assert.equal(value.target.suspended, true);
    assert.deepEqual(value.events, ['update', 'sessions', 'exit:1']);
    assert.equal(value.result.ok, false);
    assert.equal(value.result.uncertain, true);
});
test('preflight reads MongoDB without changing accounts, projects or sessions', async () => {
    const value = await run('check');
    assert.deepEqual(value.events, ['read', 'exit:0']);
    assert.equal(value.result.ok, true);
});
test('incompatible schema produces a safe diagnostic before any write', async () => {
    const value = await run('check', { incompatibleApi: true });
    assert.deepEqual(value.events, ['exit:1']);
    assert.equal(value.result.code, 'native_incompatible');
    assert.equal(value.result.uncertain, false);
});
test('project deletion uses native authorization and deleter without a password', async () => {
    const value = await run('project-delete');
    assert.deepEqual(value.events, ['project-delete', 'exit:0']);
    assert.equal(value.result.ok, true);
});
test('project denial and changed owner prevent deletion', async () => {
    for (const options of [{ denyProject: true }, { project: { owner_ref: actorId } }, { project: { name: 'Renombrado' } }]) {
        const value = await run('project-delete', options);
        assert.deepEqual(value.events, ['exit:1']);
        assert.equal(value.result.ok, false);
    }
});
