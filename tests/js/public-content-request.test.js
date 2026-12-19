const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const test = require('node:test');

const source = fs.readFileSync(
    path.join(__dirname, '../../public/js/public-content.js'),
    'utf8'
);
const match = source.match(/    async function request\(url, options = \{\}\) \{[\s\S]*?^    \}/m);

test('public content API request forwards POST method, headers and body', async () => {
    assert.ok(match, 'public API request helper should accept request options');

    const calls = [];
    const fetch = async (url, options) => {
        calls.push({ url, options });
        return {
            ok: true,
            json: async () => ({ data: { status: 'received' } }),
        };
    };
    const requestSource = match[0].trim().replace('async function request', 'async function');
    const request = vm.runInNewContext('(' + requestSource + ')', {
        API: '/api/v1/public',
        fetch,
    });

    const payload = JSON.stringify({
        locale: 'fa',
        type: 'error',
        message: 'A report from the public application page.',
    });
    const result = await request('/applications/sample-app/reports', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: payload,
    });

    assert.equal(calls.length, 1);
    assert.equal(calls[0].url, '/api/v1/public/applications/sample-app/reports');
    assert.equal(calls[0].options.method, 'POST');
    assert.equal(calls[0].options.credentials, 'same-origin');
    assert.equal(calls[0].options.headers.Accept, 'application/json');
    assert.equal(calls[0].options.headers['Content-Type'], 'application/json');
    assert.equal(calls[0].options.body, payload);
    assert.deepEqual(result, { data: { status: 'received' } });
});
