import assert from 'node:assert/strict';
import { test } from 'node:test';
import { publishImage } from '../assets/js/image-api.mjs';

test('publishing sends multipart XHR with a session-issued bearer token and CSRF token', async ({ mock }) => {
    const form = new FormData();
    form.set('title', 'Coast');
    const sent = {};

    mock.method(globalThis, 'fetch', async (url, options) => {
        assert.equal(url, '/api/v1/upload-token');
        assert.equal(options.method, 'POST');
        assert.equal(options.credentials, 'same-origin');
        assert.equal(options.headers['X-CSRF-TOKEN'], 'csrf-test');
        return new Response(JSON.stringify({ data: { token: 'test-token' } }));
    });
    const previous = globalThis.XMLHttpRequest;
    globalThis.XMLHttpRequest = class {
        open(method, url) {
            sent.method = method;
            sent.url = url;
        }

        setRequestHeader(name, value) {
            sent[name] = value;
        }

        send(body) {
            sent.body = body;
            this.status = 201;
            this.response = { data: { id: 17 } };
            this.onload();
        }
    };

    try {
        assert.deepEqual(await publishImage(form, 'csrf-test'), { id: 17 });
        assert.deepEqual(sent, {
            method: 'POST', url: '/api/v1/images', Accept: 'application/json',
            Authorization: 'Bearer test-token', 'X-CSRF-TOKEN': 'csrf-test', body: form,
        });
    } finally {
        globalThis.XMLHttpRequest = previous;
    }
});

test('token errors are surfaced and prevent an upload', async ({ mock }) => {
    mock.method(globalThis, 'fetch', async () => new Response(
        JSON.stringify({ message: 'Sign in to continue.' }), { status: 401 },
    ));

    await assert.rejects(publishImage(new FormData(), 'csrf-test'), {
        message: 'Sign in to continue.', status: 401,
    });
});

