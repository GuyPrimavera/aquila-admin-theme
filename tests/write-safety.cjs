const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const { existsSync, rmSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const { setTimeout: delay } = require('node:timers/promises');
const { session, writeResults } = require('./helpers.cjs');

async function main() {
    const { browser, context, base, out, fixture } = await session();
    const observer = await browser.newContext({
        ignoreHTTPSErrors: true,
        storageState: process.env.AQUILA_TEST_STORAGE
    });
    const marker = join(
        tmpdir(),
        'aquila-write-' + createHash('sha256').update(fixture.token).digest('hex')
    );
    const results = [];
    const adminPost = base + '/wp-admin/admin-post.php';
    const options = base + '/wp-admin/options.php';
    const appearance = 'aquilaAppearanceSettings';
    const common = { maxRedirects: 0 };
    const headers = (testCase) => ({ 'X-Aquila-Test': fixture.token, 'X-Aquila-Case': testCase });
    const state = async (client = context.request, testCase = 'write-state') => {
        const response = await client.get(base + '/wp-admin/index.php', {
            headers: headers(testCase)
        });
        assert.equal(response.status(), 200);
        return response.json();
    };
    const fields = (before, group, hash) => ({
        action: 'update',
        option_page: group,
        _wpnonce: before.nonces[group + '-options'],
        _wp_http_referer:
            new URL(base + '/wp-admin/options-general.php?page=aquilaSettings').pathname +
            '?page=aquilaSettings',
        aquila_expected: hash,
        aquila_network_expected: before.network,
        aquila_complete: '1'
    });
    const save = (before, name, testCase, client = context.request, timeout) =>
        client.post(options, {
            ...common,
            timeout,
            headers: testCase ? headers(testCase) : {},
            form: {
                ...fields(before, appearance, before.appearance_hash),
                [appearance + '[brand_name]']: name
            }
        });
    const action = (client, name, nonce, values = {}, testCase) =>
        client.post(adminPost, {
            ...common,
            headers: testCase ? headers(testCase) : {},
            form: { action: name, ...(nonce ? { _wpnonce: nonce } : {}), ...values }
        });
    const upload = (before, json) =>
        context.request.post(adminPost, {
            ...common,
            multipart: {
                action: 'aquila_settings_preview',
                _wpnonce: before.nonces.aquila_settings_preview,
                aquila_import: {
                    name: 'aquila-settings.json',
                    mimeType: 'application/json',
                    buffer: Buffer.from(json)
                }
            }
        });
    const previewToken = (response) => {
        assert.equal(response.status(), 302);
        const token = new URL(response.headers().location, base).searchParams.get('review');
        assert.ok(token);
        return token;
    };
    const download = (client, name, nonce, testCase, timeout) =>
        client.get(adminPost, {
            ...common,
            timeout,
            headers: testCase ? headers(testCase) : {},
            params: { action: name, ...(nonce ? { _wpnonce: nonce } : {}) }
        });
    const record = (name) => {
        results.push({ name, pass: true });
        console.log('PASS: ' + name);
    };
    async function requestDuringWrite(send) {
        // A PHP test-server worker can queue a second socket while writing.
        // Retry timed-out sockets while the shared barrier keeps the writer paused.
        for (let attempt = 0; attempt < 4; attempt++) {
            try {
                return await send();
            } catch (error) {
                if (!/timeout/i.test(error.message) || !existsSync(marker) || attempt === 3)
                    throw error;
            }
        }
    }
    async function contend(before, start, label, scope = 'site') {
        const winner = start();
        let response;
        try {
            const deadline = Date.now() + 7000;
            while (!existsSync(marker) && Date.now() < deadline) await delay(25);
            assert.ok(existsSync(marker), label + ' must reach the paused write');
            const loser = await requestDuringWrite(() =>
                save(before, 'Conflicting writer', undefined, observer.request, 1200)
            );
            assert.equal(loser.status(), 409);
            assert.match(await loser.text(), /change is in progress/);
            const exportAction =
                scope === 'network' ? 'aquila_network_export' : 'aquila_settings_export';
            const exported = await requestDuringWrite(() =>
                download(
                    observer.request,
                    exportAction,
                    before.nonces[exportAction],
                    undefined,
                    1200
                )
            );
            assert.equal(exported.status(), 409, 'Exports must wait for a complete configuration');
        } finally {
            rmSync(marker, { force: true });
            response = await winner;
        }
        assert.equal(response.status(), 302);
        const after = await state();
        if (scope === 'network') {
            assert.deepEqual(after.network_backup.settings, before.network_policy);
            assert.notEqual(after.network_backup.id, before.network_backup?.id);
            assert.deepEqual(after.appearance, before.appearance);
            assert.deepEqual(after.backup, before.backup);
        } else {
            assert.deepEqual(after.backup.settings[appearance], before.appearance);
            assert.notEqual(after.backup.id, before.backup?.id);
        }
        const replay = await save(before, 'Stale writer');
        assert.equal(replay.status(), 409);
        assert.match(await replay.text(), /Settings changed/);
        assert.equal((await state()).backup.id, after.backup.id);
        record(label);
        return after;
    }

    try {
        let before = await state();
        if (process.env.AQUILA_EXPECT_PERSISTENT_CACHE === '1')
            assert.equal(before.persistent_cache, true);
        assert.equal((await save(before, 'Concurrent baseline')).status(), 302);
        before = await state();
        const afterSave = await contend(
            before,
            () => save(before, 'Saved by first request', 'pause-write'),
            'Concurrent settings saves preserve the winner and one accurate backup'
        );
        assert.equal(afterSave.appearance.brand_name, 'Saved by first request');

        const importJson = JSON.stringify({
            format: 'aquila-settings',
            schema: 1,
            settings: { [appearance]: { brand_name: 'Imported by first request' } }
        });
        const token = previewToken(await upload(afterSave, importJson));
        const afterImport = await contend(
            afterSave,
            () =>
                action(
                    context.request,
                    'aquila_settings_import',
                    afterSave.nonces.aquila_settings_import,
                    { token },
                    'pause-write'
                ),
            'An import in progress prevents a parallel settings save'
        );
        assert.equal(afterImport.appearance.brand_name, 'Imported by first request');
        assert.equal(
            (
                await action(
                    context.request,
                    'aquila_settings_import',
                    afterSave.nonces.aquila_settings_import,
                    { token }
                )
            ).status(),
            409
        );

        const afterReset = await contend(
            afterImport,
            () =>
                action(
                    context.request,
                    'aquila_settings_reset',
                    afterImport.nonces.aquila_settings_reset,
                    { group: 'all', confirm_reset: '1', aquila_revision: afterImport.revision },
                    'pause-write'
                ),
            'Factory reset serializes with settings saves and keeps a complete backup'
        );
        assert.equal(afterReset.appearance, null);
        const restore = await action(
            context.request,
            'aquila_settings_restore',
            afterReset.nonces.aquila_settings_restore,
            { backup: afterReset.backup.id, aquila_revision: afterReset.revision }
        );
        assert.equal(restore.status(), 302);
        assert.deepEqual((await state()).appearance, afterImport.appearance);

        const css = '/*\n\n\n\n\n\n\n\n*/\n'.repeat(4900);
        before = await state();
        const saveCss = (value) =>
            context.request.post(options, {
                ...common,
                form: {
                    ...fields(before, 'aquilaCustomCss', before.css_hash),
                    'aquilaCustomCss[admin]': value,
                    'aquilaCustomCss[login]': value,
                    'aquilaCustomCss[toolbar]': value
                }
            });
        assert.equal((await saveCss(css)).status(), 302);
        before = await state();
        const exported = await download(
            context.request,
            'aquila_settings_export',
            before.nonces.aquila_settings_export
        );
        assert.equal(exported.status(), 200);
        const json = await exported.body();
        assert.ok(json.length > 256 * 1024);
        assert.equal(JSON.parse(json).settings.aquilaCustomCss.toolbar, css);
        assert.equal((await saveCss('')).status(), 302);
        const bigToken = previewToken(await upload(before, json));
        assert.equal(
            (
                await action(
                    context.request,
                    'aquila_settings_import',
                    before.nonces.aquila_settings_import,
                    { token: bigToken }
                )
            ).status(),
            302
        );
        const roundTrip = await download(
            context.request,
            'aquila_settings_export',
            before.nonces.aquila_settings_export
        );
        assert.deepEqual(
            (await roundTrip.json()).settings.aquilaCustomCss,
            JSON.parse(json).settings.aquilaCustomCss
        );
        record('Large valid CSS survives HTTP export, preview and re-import');

        const protectedActions = ['export', 'preview', 'import', 'restore', 'reset'];
        const valid = await state();
        const short = await state(context.request, 'short-nonce');
        await delay(2200);
        for (const suffix of protectedActions) {
            const name = 'aquila_settings_' + suffix;
            const call = (client, nonce, testCase) =>
                suffix === 'export'
                    ? download(client, name, nonce, testCase)
                    : action(client, name, nonce, {}, testCase);
            assert.equal((await call(context.request)).status(), 403, name + ' missing nonce');
            assert.equal(
                (await call(context.request, short.nonces[name], 'short-nonce')).status(),
                403,
                name + ' expired nonce'
            );
            for (const role of ['editor', 'subscriber']) {
                const user = fixture.users[role];
                const guest = await browser.newContext({ ignoreHTTPSErrors: true });
                try {
                    await guest.addCookies([
                        { name: user.cookie_name, value: user.cookie, url: base },
                        { name: user.logged_in_name, value: user.logged_in_cookie, url: base }
                    ]);
                    const signed = await state(guest.request);
                    assert.equal(
                        (await call(guest.request, signed.nonces[name])).status(),
                        403,
                        name + ' ' + role
                    );
                } finally {
                    await guest.close();
                }
            }
        }
        assert.equal(
            (
                await download(
                    context.request,
                    'aquila_settings_reset',
                    valid.nonces.aquila_settings_reset
                )
            ).status(),
            405
        );
        const denied = await state();
        assert.equal(denied.revision, valid.revision);
        assert.equal(denied.backup.id, valid.backup.id);
        record(
            'Export, preview, import, restore and reset reject missing and expired nonces and lower roles'
        );
        if (before.multisite) {
            const afterNetwork = await contend(
                denied,
                () =>
                    action(
                        context.request,
                        'aquila_network_save',
                        denied.nonces.aquila_network_save,
                        {
                            expected: denied.network,
                            network_complete: '1',
                            'policy[enabled]': '1',
                            'policy[rules][aquilaAppearanceSettings][brand_name][value]':
                                'Parallel network policy',
                            'policy[rules][aquilaAppearanceSettings][brand_name][lock]': '1'
                        },
                        'pause-write'
                    ),
                'Network policy and site saves share the same write guard',
                'network'
            );
            assert.equal(
                afterNetwork.network_policy.rules[appearance].brand_name.value,
                'Parallel network policy'
            );
            const guest = await browser.newContext({ ignoreHTTPSErrors: true });
            try {
                const user = fixture.users['site-admin'];
                await guest.addCookies([
                    { name: user.cookie_name, value: user.cookie, url: base },
                    { name: user.logged_in_name, value: user.logged_in_cookie, url: base }
                ]);
                const signed = await state(guest.request);
                const reset = await action(
                    guest.request,
                    'aquila_settings_reset',
                    signed.nonces.aquila_settings_reset,
                    { group: 'all', confirm_reset: '1', aquila_revision: signed.revision }
                );
                assert.equal(reset.status(), 400);
                assert.match(await reset.text(), /cannot restore or change custom CSS/);
                assert.equal((await state()).revision, afterNetwork.revision);
                for (const suffix of [...protectedActions, 'save']) {
                    const name = 'aquila_network_' + suffix;
                    const call = (client, nonce, testCase) =>
                        suffix === 'export'
                            ? download(client, name, nonce, testCase)
                            : action(client, name, nonce, {}, testCase);
                    assert.equal(
                        (await call(guest.request, signed.nonces[name])).status(),
                        403,
                        name
                    );
                    assert.equal(
                        (await call(context.request)).status(),
                        403,
                        name + ' missing nonce'
                    );
                    assert.equal(
                        (await call(context.request, short.nonces[name], 'short-nonce')).status(),
                        403,
                        name + ' expired nonce'
                    );
                }
            } finally {
                await guest.close();
            }
            assert.deepEqual((await state()).network_backup, afterNetwork.network_backup);
            record('Network operations reject site administrators and missing or expired nonces');
        }
    } finally {
        writeResults(out, 'write-safety', results);
        await browser.close();
    }
}

main().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
