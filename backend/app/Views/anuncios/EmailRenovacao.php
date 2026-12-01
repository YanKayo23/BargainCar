<?php
/** @var string $titulo */
/** @var string $prazo */
/** @var string $urlRenovar */
/** @var string $urlExpirar */
?>
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><title>Renove seu anúncio</title></head>
<body style="margin:0;padding:24px;background:#f3f5f9;color:#202a3b;font-family:Arial,sans-serif">
    <div style="max-width:540px;margin:auto;padding:24px;background:#fff;border:1px solid #e0e5ee;border-radius:12px">
        <p style="color:#1769d2;font-weight:bold">BargainCar</p>
        <h1 style="margin-top:0;font-size:24px">Quer renovar seu anúncio?</h1>
        <p>O anúncio <strong><?= esc($titulo) ?></strong> vence em <?= esc($prazo) ?> (horário de Brasília).</p>
        <p>Renove por mais 30 dias ou deixe o anúncio sair do ar no vencimento original.</p>
        <p>
            <a href="<?= (string) esc($urlRenovar, 'attr') ?>"
               style="display:inline-block;margin:4px;padding:12px 16px;background:#1769d2;color:white;text-decoration:none;border-radius:8px">Renovar por 30 dias</a>
            <a href="<?= (string) esc($urlExpirar, 'attr') ?>"
               style="display:inline-block;margin:4px;padding:12px 16px;background:#fff;color:#1254b5;border:1px solid #1769d2;text-decoration:none;border-radius:8px">Deixar expirar</a>
        </p>
        <p style="font-size:14px">Ao abrir um botão, confirme sua escolha no BargainCar.</p>
    </div>
</body>
</html>
