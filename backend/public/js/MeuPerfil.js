document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.perfil-mensagem').forEach(mensagem => {
        mensagem.querySelector('.perfil-mensagem-fechar')
            ?.addEventListener('click', () => mensagem.remove());
    });

    const historico = document.querySelector('.perfil-lojas-historico');
    historico?.addEventListener('toggle', () => {
        historico.querySelector('summary')?.setAttribute('aria-expanded', String(historico.open));
    });
});
