(() => {
    const titulo = document.getElementById('titulo');
    if (!titulo?.hasAttribute('data-limite-titulo')) return;

    const fabricante = document.getElementById('fabricante');
    const modelo = document.getElementById('modelo');
    const versao = document.getElementById('versao');
    const anoModelo = document.getElementById('ano_modelo');
    const marcas = [...document.getElementById('fabricantes-veiculo').options].map(opcao => opcao.value);
    const limite = Number(titulo.dataset.limiteTitulo);
    const normalizar = texto => texto.replace(/[\s\p{Z}\u0085]+/gu, ' ').trim();

    function atualizarTitulo() {
        const marcaDigitada = normalizar(fabricante.value);
        const marca = marcas.find(opcao => opcao.toLowerCase() === marcaDigitada.toLowerCase()) ?? marcaDigitada;
        const nome = [marca, normalizar(modelo.value), normalizar(versao.value)].filter(Boolean).join(' ');
        const ano = /^[0-9]{4}$/.test(anoModelo.value) ? anoModelo.value : '';
        const sufixo = nome && ano ? ' ' + ano : ano;
        titulo.value = Array.from(nome).slice(0, limite - sufixo.length).join('').trimEnd() + sufixo;
    }

    [fabricante, modelo, versao, anoModelo].forEach(campo => campo.addEventListener('input', atualizarTitulo));
    atualizarTitulo();
})();
