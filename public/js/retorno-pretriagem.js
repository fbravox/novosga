(() => {
    'use strict';
    const link = document.getElementById('retorno-pretriagem');
    const dialog = document.getElementById('dialog-senha');
    if (!link || !dialog || typeof App.ajax !== 'function') return;

    let emitida = false;
    const ajax = App.ajax.bind(App);
    App.ajax = (arg) => {
        if (!arg || typeof arg.url !== 'string' || !/^(post)$/i.test(arg.type || arg.method || '')) return ajax(arg);
        const path = new URL(arg.url, window.location.href).pathname;
        if (!/\/novosga\.triage\/(?:distribui_senha|distribui_agendamento\/\d+)\/?$/.test(path)) return ajax(arg);

        return ajax({...arg, success(json, response) {
            if (typeof arg.success === 'function') arg.success(json, response);
            if (json?.data?.id) {
                emitida = true;
                link.hidden = false;
            }
        }});
    };

    dialog.addEventListener('hidden.bs.modal', () => {
        if (emitida) window.location.assign(link.href);
    });
})();
