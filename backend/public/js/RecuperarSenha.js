document.querySelectorAll('[data-mostrar-senha]').forEach(botao => {
    const campo = document.getElementById(botao.dataset.mostrarSenha);
    const rotulo = campo.labels[0].textContent.trim().toLowerCase();

    botao.hidden = false;
    botao.addEventListener('click', () => {
        const mostrar = campo.type === 'password';
        campo.type = mostrar ? 'text' : 'password';
        botao.setAttribute('aria-label', (mostrar ? 'Ocultar ' : 'Mostrar ') + rotulo);
    });
});
