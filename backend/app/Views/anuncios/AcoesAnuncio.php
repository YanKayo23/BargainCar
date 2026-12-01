<?php
/** @var array{id: int|string, titulo: string} $anuncio */
$url = 'anuncios/' . (int) $anuncio['id'] . '/';
$tituloAnuncio = (string) esc($anuncio['titulo'], 'attr');
?>
<form method="post" action="<?= site_url($url . 'marcar-vendido') ?>"
      data-confirmar-titulo="Marcar como vendido?"
      data-confirmar-mensagem="O anúncio «<?= $tituloAnuncio ?>» será movido para o histórico e a venda entrará no relatório."
      data-confirmar-botao="Sim, marcar como vendido">
    <?= csrf_field() ?>
    <input type="hidden" name="confirmar" value="0">
    <button type="submit" class="anuncio-acao">Marcar como vendido</button>
</form>
<form method="post" action="<?= site_url($url . 'excluir') ?>"
      data-confirmar-titulo="Excluir anúncio?"
      data-confirmar-mensagem="O anúncio «<?= $tituloAnuncio ?>» deixará de aparecer publicamente e irá para o histórico."
      data-confirmar-botao="Sim, excluir" data-confirmar-perigo>
    <?= csrf_field() ?>
    <input type="hidden" name="confirmar" value="0">
    <button type="submit" class="anuncio-acao anuncio-acao-perigo">Excluir</button>
</form>
