document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-voltar]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
            const anterior = document.referrer ? new URL(document.referrer) : null;
            if (anterior && anterior.origin === location.origin && anterior.pathname !== location.pathname && history.length > 1) {
                event.preventDefault();
                history.back();
            }
        });
    });
    const fabricacao = document.getElementById('ano_fabricacao');
    const modelo = document.getElementById('ano_modelo');
    if (!fabricacao || !modelo) return;
    const validarAnos = () => {
        [fabricacao, modelo].forEach(campo => {
            campo.setCustomValidity(campo.value && !/^[0-9]{4}$/.test(campo.value)
                ? 'Informe um ano com exatamente 4 dígitos.' : '');
        });
        if (/^[0-9]{4}$/.test(fabricacao.value) && /^[0-9]{4}$/.test(modelo.value)
            && Number(modelo.value) < Number(fabricacao.value)) {
            modelo.setCustomValidity('O ano do modelo deve ser igual ou posterior ao ano de fabricação.');
        }
    };
    fabricacao.addEventListener('input', validarAnos);
    modelo.addEventListener('input', validarAnos);
    validarAnos();
});
