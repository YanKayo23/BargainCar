document.addEventListener('DOMContentLoaded', () => {
    const filtro = document.getElementById('pl-filtro-historico');
    const itens = document.querySelectorAll('.pl-historico-item');
    const vazio = document.getElementById('pl-historico-vazio');

    function filtrar() {
        const situacao = filtro?.value || 'todos';
        let temItens = false;

        itens.forEach(item => {
            item.hidden = situacao !== 'todos' && situacao !== item.dataset.situacao;
            if (!item.hidden) temItens = true;
        });

        if (vazio) vazio.hidden = temItens;
    }

    filtro?.addEventListener('change', filtrar);
    filtrar();
});
