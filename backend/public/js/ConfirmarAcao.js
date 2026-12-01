(() => {
    const modal = document.getElementById('bc-confirmacao');
    if (!modal) return;

    const titulo = document.getElementById('bc-confirmacao-titulo');
    const mensagem = document.getElementById('bc-confirmacao-mensagem');
    const confirmar = modal.querySelector('[data-confirmar]');
    let pendente = null;
    let autorizado = null;

    document.addEventListener('submit', evento => {
        const formulario = evento.target;
        if (!formulario.matches('form[data-confirmar-titulo]') || formulario === autorizado) return;

        evento.preventDefault();
        evento.stopImmediatePropagation();
        if (modal.open) return;

        pendente = { formulario, botao: evento.submitter };
        titulo.textContent = formulario.dataset.confirmarTitulo;
        mensagem.textContent = formulario.dataset.confirmarMensagem;
        confirmar.textContent = formulario.dataset.confirmarBotao;
        modal.classList.toggle('bc-confirmacao-perigo', formulario.hasAttribute('data-confirmar-perigo'));
        modal.showModal();
    }, true);

    modal.querySelector('[data-cancelar]').addEventListener('click', () => modal.close());
    modal.addEventListener('close', () => {
        const botao = pendente?.botao;
        pendente = null;
        botao?.focus();
    });

    confirmar.addEventListener('click', () => {
        if (!pendente) return;

        const { formulario, botao } = pendente;
        const campo = formulario.querySelector('input[type="hidden"][name="confirmar"]');
        if (campo) campo.value = '1';

        autorizado = formulario;
        try {
            modal.close();
            formulario.requestSubmit(botao || undefined);
        } finally {
            autorizado = null;
            if (campo) campo.value = '0';
        }
    });
})();
