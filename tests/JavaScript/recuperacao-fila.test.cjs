const test = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {runInNewContext} = require('node:vm');
const source = readFileSync(require('node:path').join(__dirname, '../../public/js/recuperacao-fila.js'), 'utf8');

function fixture(module) {
    const requests = [];
    const applied = [];
    const listeners = {};
    let opened = 0;
    const document = {
        hidden: false,
        getElementById(id) { return id === module ? {} : null; },
        addEventListener(name, listener) { listeners[name] = listener; }
    };
    const window = {
        location: {href: 'http://localhost/sub/novosga.' + module + '/'},
        addEventListener(name, listener) { listeners[name] = listener; }
    };
    const path = '/sub/novosga.' + module + '/ajax_update';
    const App = {
        url: path => '/sub' + path,
        ajax(options) { requests.push(options); return 'original'; },
        SSE: {
            onopen() { opened++; },
            onmessage() { App.ajax({url: path, success: data => applied.push(data)}); }
        }
    };
    runInNewContext(source, {document, window, App, URL});
    return {document, App, path, requests, applied, listeners, opened: () => opened};
}

for (const module of ['attendance', 'monitor']) {
    test(module + ': ignores older out-of-order responses', () => {
        const f = fixture(module);
        f.App.SSE.onmessage();
        f.App.SSE.onmessage();
        f.requests[1].success('new');
        f.requests[0].success('old');
        assert.deepEqual(f.applied, ['new']);
    });
    test(module + ': refreshes on connection and visible page restore', () => {
        const f = fixture(module);
        f.App.SSE.onopen();
        assert.equal(f.opened(), 1);
        assert.equal(f.requests.length, 1);
        f.document.hidden = true;
        f.listeners.visibilitychange();
        assert.equal(f.requests.length, 1);
        f.document.hidden = false;
        f.listeners.visibilitychange();
        f.listeners.pageshow({persisted: false});
        f.listeners.pageshow({persisted: true});
        assert.equal(f.requests.length, 3);
    });
    test(module + ': leaves writes and unrelated routes alone', () => {
        const f = fixture(module);
        const requests = [
            {url: f.path, type: 'POST', success() {}},
            {url: f.path + '_other', success() {}},
            {url: 'https://example.test' + f.path, success() {}}
        ];
        for (const request of requests) assert.equal(f.App.ajax(request), 'original');
        assert.deepEqual(f.requests, requests);
    });
}
test('does not install hooks outside attendance and monitor', () => {
    const f = fixture('triage');
    assert.deepEqual(f.listeners, {});
    f.App.SSE.onopen();
    assert.equal(f.opened(), 1);
    assert.equal(f.requests.length, 0);
});
