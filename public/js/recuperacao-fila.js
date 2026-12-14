(() => {
    'use strict';
    const module = document.getElementById('attendance') ? 'attendance'
        : document.getElementById('monitor') ? 'monitor' : null;
    if (!module) return;

    const endpoint = new URL(App.url('/novosga.' + module + '/ajax_update'), window.location.href);
    const ajax = App.ajax.bind(App);
    let latestRequest = 0;
    App.ajax = (options) => {
        if (!options || typeof options.url !== 'string' || typeof options.success !== 'function'
            || !/^get$/i.test(options.type || options.method || 'GET')) return ajax(options);
        const url = new URL(options.url, window.location.href);
        if (url.origin !== endpoint.origin || url.pathname !== endpoint.pathname) return ajax(options);
        const request = ++latestRequest;
        return ajax({...options, success(...args) {
            if (request === latestRequest) return options.success.apply(this, args);
        }});
    };

    const refresh = () => {
        if (!document.hidden) App.SSE.onmessage();
    };
    const onopen = App.SSE.onopen;
    App.SSE.onopen = function (...args) {
        const result = onopen.apply(this, args);
        refresh();
        return result;
    };
    document.addEventListener('visibilitychange', refresh);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) refresh();
    });
})();
