/**
 * Novo SGA - Monitor
 * @author Rogerio Lino <rogeriolino@gmail.com>
 */
(function () {
    'use strict'

    new Vue({
        el: '#monitor',
        data: {
            search: '',
            searchResult: [],
            servicos: [],
            atendimento: null,
            novoServico: '',
            campoAlteracao: '',
            destinoAlteracao: '',
            alterandoSenha: false,
            detalhesProntos: false,
            prioridades: monitorPrioridades,
            unidade: (unidade || {}),
            viewModal: null,
            transfereModal: null,
            buscaModal: null,
        },
        methods: {
            update: function () {
                var self = this;
                App.ajax({
                    url: App.url('/novosga.monitor/ajax_update'),
                    data: {
                        ids: ids.join(',')
                    },
                    success: function (response) {
                        self.servicos = response.data;
                    }
                });
            },

            /**
             * Busca informacoes do atendimento pelo id.
             */
            view(atendimento) {
                var self = this;
                App.ajax({
                    url: App.url('/novosga.monitor/info_senha/') + atendimento.id,
                    success: function (response) {
                        self.atendimento = response.data;
                        self.viewModal.show();
                    }
                });
            },

            consulta() {
                this.buscaModal.show();
                this.consultar();
            },

            consultar: function () {
                var self = this;

                App.ajax({
                    url: App.url('/novosga.monitor/buscar'),
                    data: {
                        numero: self.search
                    },
                    success: function (response) {
                        self.searchResult = response.data;
                    }
                });
            },

            transfere(atendimento) {
                this.abrirAlteracao(atendimento, 'servico');
            },

            escolherPrioridade(atendimento) {
                this.abrirAlteracao(atendimento, 'prioridade');
            },

            abrirAlteracao(atendimento, campo) {
                if (this.alterandoSenha || !this.detalhesProntos) return;
                this.atendimento = atendimento;
                this.campoAlteracao = campo;
                this.destinoAlteracao = '';
                const atual = this.$refs.viewModal;
                atual.addEventListener('hidden.bs.modal', () => this.transfereModal.show(), {once: true});
                this.viewModal.hide();
            },

            async salvarAlteracao() {
                const campo = this.campoAlteracao;
                const destino = Number(this.destinoAlteracao);
                if (this.alterandoSenha || !this.atendimento || !Number.isSafeInteger(destino) || destino <= 0) return;
                this.alterandoSenha = true;
                try {
                    const rota = campo === 'servico' ? 'transferir' : 'prioridade';
                    const response = await fetch(App.url('/novosga.monitor/' + rota + '/') + this.atendimento.id, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': monitorAcoesToken},
                        body: JSON.stringify({[campo]: destino}),
                    });
                    const result = await response.json();
                    if (!response.ok || !result.data?.id) {
                        App.showErrorDialog(result, response);
                        return;
                    }
                    this.transfereModal.hide();
                    this.update();
                } catch (error) {
                    App.showErrorDialog(error);
                } finally {
                    this.alterandoSenha = false;
                }
            },


            reativar: function(atendimento) {
                var self = this;
                swal({
                    title: alertTitle,
                    text: alertReativar,
                    type: "warning",
                    buttons: [
                        labelNao,
                        labelSim
                    ],
                    //dangerMode: true,
                })
                .then(function (ok) {
                    if (!ok) {
                        return;
                    }

                    App.ajax({
                        url: App.url('/novosga.monitor/reativar/') + atendimento.id,
                        type: 'post',
                        success: function () {
                            App.Modal.closeAll();
                            if (!App.SSE.connected) {
                                self.update();
                            }
                        }
                    });
                });
            },

            cancelar: function(atendimento) {
                var self = this;
                swal({
                    title: alertTitle,
                    text: alertCancelar,
                    type: "warning",
                    buttons: [
                        labelNao,
                        labelSim
                    ],
                    //dangerMode: true,
                })
                .then(function (ok) {
                    if (!ok) {
                        return;
                    }

                    App.ajax({
                        url: App.url('/novosga.monitor/cancelar/') + atendimento.id,
                        type: 'post',
                        success: function () {
                            App.Modal.closeAll();
                            if (!App.SSE.connected) {
                                self.update();
                            }
                        }
                    });
                });
            },

            totalPorSituacao: function (fila, prioridade) {
                var filtered = fila.filter(function (atendimento) {
                    if (prioridade) {
                        return atendimento.prioridade.peso > 0;
                    }
                    return atendimento.prioridade.peso === 0;
                });
                return filtered.length;
            },

            getItemFilaStyle(atendimento) {
                let styles = ['color: black']
                if (atendimento.prioridade.cor) {
                    styles.push(`color: ${atendimento.prioridade.cor}`)
                }
                return styles.join(';')
            }
        },
        mounted() {
            this.viewModal = new bootstrap.Modal(this.$refs.viewModal);
            this.$refs.viewModal.addEventListener('shown.bs.modal', () => { this.detalhesProntos = true; });
            this.$refs.viewModal.addEventListener('hide.bs.modal', () => { this.detalhesProntos = false; });
            this.transfereModal = new bootstrap.Modal(this.$refs.transfereModal);
            this.buscaModal = new bootstrap.Modal(this.$refs.buscaModal);

            App.SSE.connect([
                `/unidades/${this.unidade.id}/fila`
            ]);

            App.SSE.onmessage = (e, data) => {
                this.update();
            };

            // ajax polling fallback
            App.SSE.ondisconnect = () => {
                this.update();
            };

            this.update();
        }
    });
})();
