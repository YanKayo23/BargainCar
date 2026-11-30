document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-lista-veiculo]').forEach(configurarListaVeiculo);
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

function configurarListaVeiculo(campo) {
    const editavel = campo instanceof HTMLInputElement;
    const origem = editavel ? campo.list : campo;
    const opcoes = [...origem.options]
        .filter(opcao => opcao.value && !opcao.disabled)
        .map(opcao => ({ valor: opcao.value, texto: opcao.label || opcao.value }));
    const caixa = document.createElement('div');
    caixa.className = 'lista-veiculo';
    campo.before(caixa);
    caixa.append(campo);

    const lista = document.createElement('div');
    lista.id = `${campo.id}-opcoes`;
    lista.className = 'lista-veiculo-opcoes';
    lista.setAttribute('role', 'listbox');
    lista.hidden = true;

    const controle = editavel ? campo : document.createElement('button');
    const rotulo = campo.labels[0];
    rotulo.id = `${campo.id}-rotulo`;
    lista.setAttribute('aria-labelledby', rotulo.id);
    controle.setAttribute('role', 'combobox');
    controle.setAttribute('aria-controls', lista.id);
    controle.setAttribute('aria-expanded', 'false');
    controle.setAttribute('aria-labelledby', rotulo.id);
    controle.setAttribute('aria-required', String(campo.required));

    let erro;
    if (editavel) {
        campo.removeAttribute('list');
        controle.setAttribute('aria-autocomplete', 'list');
    } else {
        controle.type = 'button';
        controle.id = `${campo.id}-controle`;
        controle.className = 'lista-veiculo-botao';
        controle.textContent = campo.selectedOptions[0].textContent.trim();
        rotulo.htmlFor = controle.id;
        campo.hidden = true;
        caixa.append(controle);

        erro = document.createElement('div');
        erro.id = `${campo.id}-erro`;
        erro.className = 'erro';
        erro.hidden = true;
        caixa.after(erro);

        campo.addEventListener('invalid', evento => {
            evento.preventDefault();
            erro.textContent = campo.validationMessage;
            erro.hidden = false;
            controle.setAttribute('aria-invalid', 'true');
            controle.setAttribute('aria-describedby', erro.id);
            if (campo.form.querySelector('input:invalid, select:invalid, textarea:invalid') === campo) {
                controle.focus();
            }
        });

        campo.addEventListener('change', () => {
            controle.textContent = campo.selectedOptions[0].textContent.trim();
            erro.hidden = true;
            controle.removeAttribute('aria-invalid');
            controle.removeAttribute('aria-describedby');
        });

        campo.form.addEventListener('reset', () => {
            setTimeout(() => campo.dispatchEvent(new Event('change')), 0);
        });
    }
    caixa.append(lista);

    let ativa = -1;

    function destacar(indice) {
        lista.children[ativa]?.classList.remove('ativa');
        ativa = indice;
        const item = lista.children[ativa];
        if (item) {
            item.classList.add('ativa');
            controle.setAttribute('aria-activedescendant', item.id);
            item.scrollIntoView({ block: 'nearest' });
        } else {
            controle.removeAttribute('aria-activedescendant');
        }
    }

    function fechar() {
        lista.hidden = true;
        controle.setAttribute('aria-expanded', 'false');
        destacar(-1);
    }

    function selecionar(valor) {
        campo.value = valor;
        campo.dispatchEvent(new Event('input', { bubbles: true }));
        campo.dispatchEvent(new Event('change', { bubbles: true }));
        fechar();
    }

    function abrir(termo = '') {
        const normalizar = texto => texto.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('pt-BR');
        const busca = normalizar(termo.trim());
        lista.replaceChildren();
        destacar(-1);
        opcoes.filter(opcao => normalizar(opcao.texto).includes(busca)).forEach(opcao => {
            const item = document.createElement('div');
            item.id = `${lista.id}-${lista.children.length}`;
            item.className = 'lista-veiculo-opcao';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', String(opcao.valor === campo.value));
            item.textContent = opcao.texto;
            item.addEventListener('click', () => selecionar(opcao.valor));
            lista.append(item);
        });
        lista.hidden = !lista.children.length;
        controle.setAttribute('aria-expanded', String(!lista.hidden));
    }

    // A seleção mantém o foco no controle, inclusive ao clicar nas opções.
    lista.addEventListener('mousedown', evento => evento.preventDefault());
    controle.addEventListener('blur', fechar);
    document.addEventListener('click', evento => {
        if (!caixa.contains(evento.target)) fechar();
    });
    controle.addEventListener('click', () => {
        if (lista.hidden) abrir();
        else if (!editavel) fechar();
    });
    if (editavel) campo.addEventListener('input', () => abrir(campo.value));

    controle.addEventListener('keydown', evento => {
        if (evento.key === 'Escape' && !lista.hidden) {
            evento.preventDefault();
            fechar();
        }
        if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            if (lista.hidden) abrir();
            if (lista.hidden) return;
            const ultimo = lista.children.length - 1;
            const selecionado = [...lista.children].findIndex(item => item.getAttribute('aria-selected') === 'true');
            if (ativa === -1) {
                destacar(selecionado >= 0 ? selecionado : (evento.key === 'ArrowDown' ? 0 : ultimo));
            } else {
                const passo = evento.key === 'ArrowDown' ? 1 : -1;
                destacar(Math.max(0, Math.min(ultimo, ativa + passo)));
            }
        }
        if (!lista.hidden && (evento.key === 'Enter' || (!editavel && evento.key === ' '))) {
            if (ativa >= 0 || !editavel) evento.preventDefault();
            if (ativa >= 0) lista.children[ativa].click();
            else if (!editavel) fechar();
        }
    });
}
