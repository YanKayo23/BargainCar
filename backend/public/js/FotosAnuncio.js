(() => {
    // Mantém a seleção real do input sincronizada com as miniaturas removíveis.
    window.FotosAnuncio = class {
        constructor(input, preview, atualizar) {
            this.input = input;
            this.preview = preview;
            this.atualizar = atualizar;
            this.fotos = Array.from(input.files);
            this.urls = new Set();
            input.addEventListener('change', () => {
                const chaves = new Set(this.fotos.map(foto => this.chave(foto)));
                for (const foto of input.files) {
                    if (!chaves.has(this.chave(foto))) {
                        this.fotos.push(foto);
                        chaves.add(this.chave(foto));
                    }
                }
                this.sincronizar();
            });
            window.addEventListener('pagehide', () => this.liberarUrls());
            window.addEventListener('pageshow', evento => { if (evento.persisted) this.renderizar(); });
            this.renderizar();
        }

        chave(foto) { return JSON.stringify([foto.name, foto.size, foto.type, foto.lastModified]); }

        liberarUrls() {
            this.urls.forEach(url => URL.revokeObjectURL(url));
            this.urls.clear();
        }

        sincronizar() {
            const transferencia = new DataTransfer();
            this.fotos.forEach(foto => transferencia.items.add(foto));
            this.input.files = transferencia.files;
            this.renderizar();
            this.atualizar();
        }

        renderizar() {
            this.liberarUrls();
            this.preview.replaceChildren();
            this.fotos.forEach((foto, indice) => {
                const cartao = document.createElement('figure');
                cartao.className = 'foto-selecionada';
                if (['image/jpeg', 'image/png', 'image/webp'].includes(foto.type) && foto.size > 0 && foto.size <= 10 * 1024 * 1024) {
                    const imagem = document.createElement('img');
                    imagem.className = 'preview-foto';
                    imagem.alt = `Prévia da foto ${indice + 1}: ${foto.name}`;
                    const url = URL.createObjectURL(foto);
                    this.urls.add(url);
                    imagem.onload = imagem.onerror = () => {
                        URL.revokeObjectURL(url);
                        this.urls.delete(url);
                    };
                    imagem.src = url;
                    cartao.appendChild(imagem);
                }
                const nome = document.createElement('figcaption');
                nome.textContent = foto.name;
                nome.title = foto.name;
                const remover = document.createElement('button');
                remover.type = 'button';
                remover.className = 'foto-remover';
                remover.textContent = 'Remover';
                remover.setAttribute('aria-label', `Remover foto ${indice + 1}: ${foto.name}`);
                remover.addEventListener('click', () => {
                    this.fotos.splice(indice, 1);
                    this.sincronizar();
                    const botoes = this.preview.querySelectorAll('.foto-remover');
                    (botoes[Math.min(indice, botoes.length - 1)] || this.input).focus();
                });
                cartao.appendChild(nome);
                cartao.appendChild(remover);
                this.preview.appendChild(cartao);
            });
        }
    };
})();
