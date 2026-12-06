
const campoCidade = document.getElementById('cidade_busca');
const campoCidadeId = document.getElementById('cidade_id');
const resultados = document.getElementById('resultados_cidades');
const campoCpf = document.getElementById('cpf');
const campoSenha = document.getElementById('senha');
const botaoOlho = document.getElementById('alternar-senha');
const formulario = document.getElementById('formulario-cadastro');

let controlador = null;

// ========================================
// 1. PESQUISA DE CIDADES
// ========================================

let temporizador = null;

function limparResultados() {
    clearTimeout(temporizador);
    if (controlador) controlador.abort();
    resultados.replaceChildren();
    campoCidade.setAttribute('aria-expanded', 'false');
}

function mensagemCidade(texto) {
    const mensagem = document.createElement('div');
    mensagem.className = 'cidade-mensagem';
    mensagem.setAttribute('role', 'status');
    mensagem.textContent = texto;
    resultados.replaceChildren(mensagem);
    campoCidade.setAttribute('aria-expanded', 'true');
}

async function pesquisarCidades(termo) {
    controlador = new AbortController();
    const sinal = controlador.signal;
    mensagemCidade('Buscando cidades...');
    try {
        const url = new URL(campoCidade.dataset.cidadesUrl, window.location.href);
        url.searchParams.set('busca', termo);
        const resposta = await fetch(url, {
            signal: sinal,
            cache: 'no-store',
            headers: { Accept: 'application/json' }
        });
        if (!resposta.ok) throw new Error('Falha na consulta');
        const cidades = await resposta.json();
        if (sinal.aborted || campoCidade.value.trim() !== termo) return;
        if (!Array.isArray(cidades)) throw new Error('Resposta inválida');
        if (!cidades.length) {
            mensagemCidade('Nenhuma cidade encontrada.');
            return;
        }
        resultados.replaceChildren();
        cidades.forEach(cidade => {
            const opcao = document.createElement('button');
            opcao.type = 'button';
            opcao.className = 'cidade-opcao';
            opcao.setAttribute('role', 'option');
            opcao.textContent = cidade.nome + ' - ' + cidade.uf;
            opcao.addEventListener('click', () => {
                campoCidade.value = opcao.textContent;
                campoCidadeId.value = cidade.codigo_ibge;
                campoCidade.setCustomValidity('');
                limparResultados();
                campoCidade.focus();
            });
            resultados.appendChild(opcao);
        });
        campoCidade.setAttribute('aria-expanded', 'true');
    } catch (erro) {
        if (!sinal.aborted && campoCidade.value.trim() === termo) {
            mensagemCidade('Não foi possível buscar cidades. Tente novamente.');
        }
    }
}

campoCidade.addEventListener('input', () => {
    limparResultados();
    campoCidadeId.value = '';
    campoCidade.setCustomValidity('');
    const termo = campoCidade.value.trim();
    if (termo.length >= 2) {
        temporizador = setTimeout(() => pesquisarCidades(termo), 250);
    }
});

campoCidade.addEventListener('focus', () => {
    const termo = campoCidade.value.trim();
    if (!campoCidadeId.value && termo.length >= 2) {
        limparResultados();
        temporizador = setTimeout(() => pesquisarCidades(termo), 250);
    }
});

document.addEventListener('click', evento => {
    if (!evento.target.closest('.campo-cidade')) limparResultados();
});

campoCidade.closest('.campo-cidade').addEventListener('keydown', evento => {
    const opcoes = Array.from(resultados.querySelectorAll('.cidade-opcao'));
    if (evento.key === 'Escape') {
        evento.preventDefault();
        limparResultados();
        campoCidade.focus();
    } else if (opcoes.length && ['ArrowDown', 'ArrowUp'].includes(evento.key)) {
        evento.preventDefault();
        const atual = opcoes.indexOf(document.activeElement);
        const proximo = evento.key === 'ArrowDown'
            ? (atual + 1) % opcoes.length
            : (atual <= 0 ? opcoes.length - 1 : atual - 1);
        opcoes[proximo].focus();
    }
});

// ========================================
// 2. MÁSCARA VISUAL DO CPF
// ========================================

campoCpf.addEventListener('input', () => {
    let numeros = campoCpf.value
        .replace(/\D/g, '')
        .slice(0, 11);

    numeros = numeros.replace(/^(\d{3})(\d)/, '$1.$2');

    numeros = numeros.replace(
        /^(\d{3})\.(\d{3})(\d)/,
        '$1.$2.$3'
    );

    numeros = numeros.replace(
        /\.(\d{3})(\d)/,
        '.$1-$2'
    );

    campoCpf.value = numeros;
});

// ========================================
// 3. MOSTRAR OU OCULTAR SENHA
// ========================================

botaoOlho.addEventListener('click', () => {
    const mostrar = campoSenha.type === 'password';

    campoSenha.type = mostrar ? 'text' : 'password';

    botaoOlho.setAttribute(
        'aria-label',
        mostrar ? 'Ocultar senha' : 'Mostrar senha'
    );

    botaoOlho.setAttribute(
        'aria-pressed',
        String(mostrar)
    );

    const icone = document.getElementById('icone-olho');

    icone.style.opacity = mostrar ? '0.5' : '1';
});

// ========================================
// 4. VALIDAÇÃO DO FORMULÁRIO
// ========================================

formulario.addEventListener('submit', evento => {
    if (!campoCidadeId.value) {
        evento.preventDefault();

        campoCidade.setCustomValidity(
            'Selecione uma cidade da lista.'
        );

        campoCidade.reportValidity();
        return;
    }

    // O banco armazena CPF sem pontos ou traço.
    campoCpf.value = campoCpf.value.replace(/\D/g, '');
});

// ========================================
// 5. MÁSCARA DO WHATSAPP
// ========================================

const campoWhatsapp = document.getElementById('contato_padrao');

function formatarWhatsapp(valor) {
    const numeros = valor.replace(/\D/g, '').slice(0, 11);

    if (numeros.length === 0) return '';

    if (numeros.length <= 2) {
        return `(${numeros}`;
    }

    if (numeros.length <= 6) {
        return `(${numeros.slice(0, 2)}) ${numeros.slice(2)}`;
    }

    if (numeros.length <= 10) {
        return `(${numeros.slice(0, 2)}) ${numeros.slice(2, 6)}-${numeros.slice(6)}`;
    }

    return `(${numeros.slice(0, 2)}) ${numeros.slice(2, 7)}-${numeros.slice(7)}`;
}

campoWhatsapp.addEventListener('input', () => {
    campoWhatsapp.value = formatarWhatsapp(
        campoWhatsapp.value
    );
});

campoWhatsapp.value = formatarWhatsapp(
    campoWhatsapp.value
);

// ========================================
// 6. REQUISITOS DA SENHA
// ========================================

const requisitoTamanho = document.getElementById('requisito-tamanho');
const requisitoMaiuscula = document.getElementById('requisito-maiuscula');

function atualizarRequisito(elemento, valido) {
    elemento.classList.toggle('valido', valido);

    const indicador = elemento.querySelector('span');

    indicador.textContent = valido ? '✓' : '○';
}

function verificarSenha() {
    const senha = campoSenha.value;

    const tamanhoValido = senha.length >= 8;
    const maiusculaValida = /[A-Z]/.test(senha);

    atualizarRequisito(requisitoTamanho, tamanhoValido);
    atualizarRequisito(requisitoMaiuscula, maiusculaValida);
}

campoSenha.addEventListener('input', verificarSenha);

verificarSenha();

// ========================================
// 7. FOTO DE PERFIL
// ========================================

// Seleciona os elementos da página.
const campoFoto = document.getElementById('foto_perfil');
const fotoPreview = document.getElementById('foto-preview-imagem');
const fotoIcone = document.getElementById('foto-preview-iniciais');
const fotoErro = document.getElementById('foto-erro');

// Guarda a URL temporária da imagem.
let urlFotoAnterior = null;

// Executa quando o usuário escolhe uma foto.
campoFoto.addEventListener('change', () => {

    // Libera a URL da imagem anterior.
    if (urlFotoAnterior) {
        URL.revokeObjectURL(urlFotoAnterior);
        urlFotoAnterior = null;
    }

    // Reinicia a prévia.
    fotoPreview.hidden = true;
    fotoPreview.removeAttribute('src');

    fotoIcone.hidden = false;

    fotoErro.hidden = true;
    fotoErro.textContent = '';

    // Obtém o arquivo selecionado.
    const arquivo = campoFoto.files[0];

    // A foto é opcional.
    if (!arquivo) {
        return;
    }

    // Formatos permitidos.
    const tipos = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    // Validação inicial do arquivo.
    if (
        !tipos.includes(arquivo.type) ||
        arquivo.size > 2 * 1024 * 1024
    ) {

        fotoErro.textContent = !tipos.includes(arquivo.type)
            ? 'Escolha uma imagem JPG, PNG ou WebP.'
            : 'A foto deve ter no máximo 2 MB.';

        fotoErro.hidden = false;

        // Remove a seleção inválida.
        campoFoto.value = '';

        return;
    }

    // Cria uma URL temporária para a prévia.
    urlFotoAnterior = URL.createObjectURL(arquivo);

    // Mostra a imagem selecionada.
    fotoPreview.src = urlFotoAnterior;
    fotoPreview.hidden = false;

    // Oculta o ícone padrão.
    fotoIcone.hidden = true;
});
