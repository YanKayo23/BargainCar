<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Renovação de anúncio | BargainCar</title>
    <link rel="stylesheet" href="<?= base_url('css/Home.css') ?>">
</head>
<body>
<?= view('layouts/Navbar') ?>
<main class="home-container">
    <section class="home-regiao">
        <h1><?= $resposta === 'sim' ? 'Renovar anúncio?' : 'Deixar o anúncio expirar?' ?></h1>
        <p>O anúncio <strong><?= esc($anuncio['titulo']) ?></strong> vence em
            <?= esc(\App\Services\RenovacaoService::prazoLocal($anuncio['data_expiracao'])) ?> (horário de Brasília).</p>
        <p><?= $resposta === 'sim'
            ? 'O anúncio ficará no ar por mais 30 dias a partir do vencimento atual.'
            : 'O anúncio continuará no ar até o vencimento original.' ?></p>
        <form method="post" action="<?= site_url('anuncios/' . (int) $id . '/renovar') ?>" class="home-negociacao-acoes">
            <?= csrf_field() ?>
            <input type="hidden" name="prazo" value="<?= (int) $prazo ?>">
            <button type="submit" name="resposta" value="<?= $resposta === 'sim' ? 'sim' : 'nao' ?>">Confirmar</button>
            <a href="<?= site_url('/') ?>">Cancelar</a>
        </form>
    </section>
</main>
</body>
</html>
