<?php
/** @var string $url */
/** @var int $minutos */
?>
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><title>Redefina sua senha</title></head>
<body style="margin:0;padding:24px;background:#f3f5f9;color:#202a3b;font-family:Arial,sans-serif">
    <div style="max-width:540px;margin:auto;padding:24px;background:#fff;border:1px solid #e0e5ee;border-radius:12px">
        <p style="color:#1769d2;font-weight:bold">BargainCar</p>
        <h1 style="margin-top:0;font-size:24px">Redefina sua senha</h1>
        <p>Use o botão abaixo para criar uma nova senha. O link vale por <?= (int) $minutos ?> minutos.</p>
        <p><a href="<?= (string) esc($url, 'attr') ?>"
              style="display:inline-block;padding:12px 16px;background:#1769d2;color:#fff;text-decoration:none;border-radius:8px">Redefinir senha</a></p>
        <p style="font-size:14px">Se você não fez este pedido, ignore esta mensagem.</p>
    </div>
</body>
</html>
