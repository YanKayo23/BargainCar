<?php
/** @var string|null $contexto */
$redefinindo = isset($contexto);
$titulo = $redefinindo ? 'Crie uma nova senha' : 'Recupere sua senha';
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title><?= esc($titulo) ?> | BargainCar</title>
    <link rel="stylesheet" href="<?= base_url('css/RecuperarSenha.css') ?>">
    <?php if ($redefinindo): ?>
        <script src="<?= base_url('js/RecuperarSenha.js') ?>" defer></script>
    <?php endif; ?>
</head>
<body>
<main class="recuperar-cartao">
    <a class="recuperar-marca" href="<?= site_url('/') ?>">Bargain<span>Car</span></a>
    <h1><?= esc($titulo) ?></h1>
    <p><?= $redefinindo ? 'Use pelo menos 8 caracteres e uma letra maiúscula (A–Z).'
                       : 'Informe o e-mail da sua conta para receber o link de redefinição.' ?></p>

    <?php if ($erro = session()->getFlashdata('erro')): ?>
        <div class="recuperar-erro" role="alert"><?= esc($erro) ?></div>
    <?php endif; ?>
    <?php if ($aviso = session()->getFlashdata('aviso')): ?>
        <div class="recuperar-aviso" role="status"><?= esc($aviso) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= site_url($redefinindo ? 'redefinir-senha' : 'esqueci-senha') ?>">
        <?= csrf_field() ?>
        <?php if ($redefinindo): ?>
            <input type="hidden" name="contexto" value="<?= (string) esc($contexto, 'attr') ?>">
            <?php foreach (['senha' => 'Nova senha', 'confirmar_senha' => 'Confirme a nova senha'] as $campo => $rotulo): ?>
                <label for="<?= $campo ?>"><?= esc($rotulo) ?></label>
                <div class="recuperar-senha">
                    <input id="<?= $campo ?>" name="<?= $campo ?>" type="password"
                           autocomplete="new-password" minlength="8" maxlength="72" required>
                    <button type="button" data-mostrar-senha="<?= $campo ?>" hidden
                            aria-controls="<?= $campo ?>" aria-label="Mostrar <?= esc(mb_strtolower($rotulo), 'attr') ?>">
                        <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8">
                            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
                            <circle cx="12" cy="12" r="2.5"/>
                        </svg>
                    </button>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" maxlength="150" autocomplete="email" required>
        <?php endif; ?>
        <button class="recuperar-enviar" type="submit"><?= $redefinindo ? 'Salvar nova senha' : 'Enviar link' ?></button>
    </form>

    <a class="recuperar-voltar" href="<?= site_url('login') ?>">Voltar ao login</a>
</main>
</body>
</html>
