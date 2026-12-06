<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crie sua conta - BargainCar</title>
    <link rel="stylesheet" href="<?= base_url('css/cadastro.css') ?>?v=20261206-logo2">
</head>

<body>

    <?= view('layouts/Navbar') ?>

    <main class="cadastro-container">

        <aside class="painel-azul">
            <div class="marca">
                <img src="<?= esc(base_url('img/Logo%20BargainCar%20em%20Azul%20escuro%20e%20Branco%202.png'), 'attr') ?>" alt="BargainCar" width="230">
            </div>

            <h1>Compre e venda<br>carros perto de<br>você</h1>

            <ul class="beneficios">
                <li>Anúncios da sua região</li>
                <li>Negocie direto com o vendedor</li>
                <li>Seus dados ficam protegidos</li>
            </ul>

            <div class="painel-login">
                <p>Já tem conta?</p>
                <a href="<?= site_url('login') ?>" class="botao-entrar">
                    Entrar agora
                </a>
            </div>
        </aside>

        <section class="painel-formulario">
            <h2>Crie sua conta</h2>

            <?php if (session()->getFlashdata('sucesso')): ?>
                <div class="sucesso" role="status">
                    <?= esc(session()->getFlashdata('sucesso')) ?>
                </div>
            <?php endif; ?>

            <?php $erros = session()->getFlashdata('erros') ?? []; ?>

            <?php if (! empty($erros)): ?>
                <div class="erros" role="alert">
                    <?php foreach ($erros as $erro): ?>
                        <p><?= esc($erro) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form id="formulario-cadastro" action="<?= site_url('cadastro') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="campo campo-foto">
                    <label for="foto_perfil">Foto de perfil <span class="opcional">(opcional)</span></label>
                    <div class="foto-seletor">
                        <div class="foto-preview" aria-hidden="true">
                            <img id="foto-preview-imagem" alt="" hidden>
                            <span id="foto-preview-iniciais">👤</span>
                        </div>
                        <div class="foto-acoes">
                            <input id="foto_perfil" name="foto_perfil" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-describedby="foto-ajuda foto-erro">
                            <small id="foto-ajuda">JPG, PNG ou WebP. Máximo de 2 MB.</small>
                            <small id="foto-erro" class="foto-erro" role="alert" hidden></small>
                        </div>
                    </div>
                </div>

                <div class="campo">
                    <label for="nome">Nome completo</label>
                    <input
                        id="nome"
                        name="nome"
                        type="text"
                        maxlength="100"
                        autocomplete="name"
                        value="<?= esc(old('nome')) ?>"
                        required>
                </div>

                <div class="linha-campos">
                    <div class="campo">
                        <label for="email">E-mail</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            maxlength="150"
                            autocomplete="email"
                            value="<?= esc(old('email')) ?>"
                            required>
                    </div>

                    <div class="campo">
                        <label for="contato_padrao">Contato (WhatsApp)</label>
                        <input
                            id="contato_padrao"
                            name="contato_padrao"
                            type="tel"
                            maxlength="30"
                            inputmode="tel"
                            placeholder="(00) 00000-0000"
                            value="<?= esc(old('contato_padrao')) ?>">
                    </div>
                </div>

                <div class="linha-campos">
                    <div class="campo">
                        <label for="cpf">CPF</label>
                        <input
                            id="cpf"
                            name="cpf"
                            type="text"
                            maxlength="14"
                            inputmode="numeric"
                            placeholder="000.000.000-00"
                            autocomplete="off"
                            value="<?= esc(old('cpf')) ?>"
                            required>
                    </div>

                    <div class="campo campo-cidade">
                        <label for="cidade_busca">Sua cidade</label>

                        <div class="cidade-container">
                            <input
                                id="cidade_busca"
                                data-cidades-url="<?= esc(site_url('cidades'), 'attr') ?>"
                                name="cidade_busca"
                                type="text"
                                value="<?= esc(old('cidade_busca')) ?>"
                                placeholder="Escolha na lista"
                                autocomplete="off"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="resultados_cidades"
                                required>

                            <input
                                id="cidade_id"
                                name="cidade_id"
                                type="hidden"
                                value="<?= esc(old('cidade_id')) ?>">

                            <div
                                id="resultados_cidades"
                                role="listbox"></div>
                        </div>
                    </div>
                </div>

                <div class="campo">
                    <label for="senha">Senha</label>

                    <div class="senha-container">
                        <input
                            id="senha"
                            name="senha"
                            type="password"
                            minlength="8"
                            autocomplete="new-password"
                            required>

                        <button
                            type="button"
                            id="alternar-senha"
                            class="botao-olho"
                            aria-label="Mostrar senha"
                            aria-pressed="false">
                            <svg
                                id="icone-olho"
                                width="22"
                                height="22"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                        </button>
                    </div>

                    <div class="requisitos-senha">
                        <p id="requisito-tamanho">
                            <span aria-hidden="true">○</span>
                            Pelo menos 8 caracteres
                        </p>

                        <p id="requisito-maiuscula">
                            <span aria-hidden="true">○</span>
                            Pelo menos uma letra maiúscula
                        </p>
                    </div>
                </div>

                <button type="submit" class="botao-cadastrar">
                    Cadastrar
                </button>
            </form>
        </section>
    </main>

    <script src="<?= base_url('js/cadastro.js') ?>?v=20261206-2"></script>
</body>

</html>
