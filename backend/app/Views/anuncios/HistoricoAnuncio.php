<?php
use App\Services\AnuncioCicloVidaService as Ciclo;

/** @var array<string, mixed> $item */
/** @var bool|null $somenteConsulta */
$situacao = $item['situacao_historico'];
$acao = Ciclo::acao($item);
$data = $situacao === 'expirado' ? $item['data_expiracao'] : $item['deleted_at'];
$url = 'anuncios/' . (int) $item['id'] . '/';
$rotulos = [
    'excluido' => 'Excluído',
    'expirado' => 'Expirado',
    'moderacao' => 'Removido por moderação',
    'vendido' => 'Vendido',
    'exclusao_definitiva' => 'Apagado definitivamente',
];
?>
<article class="pl-historico-item" data-situacao="<?= esc($situacao, 'attr') ?>">
    <div class="pl-historico-foto">
        <?php if ($situacao !== 'exclusao_definitiva' && !empty($item['foto_id'])): ?>
            <img loading="lazy" src="<?= site_url($url . 'midias-historico/' . (int) $item['foto_id']) ?>" alt="Foto do veículo">
        <?php else: ?>Sem foto<?php endif; ?>
    </div>
    <div class="pl-historico-dados">
        <h3><?= esc($item['titulo']) ?></h3>
        <strong>R$ <?= number_format((float) $item['preco'], 2, ',', '.') ?></strong>
        <p><?= esc($rotulos[$situacao]) ?> · <?= $data ? date('d/m/Y', strtotime($data)) : 'Data não informada' ?></p>
        <?php if (!($somenteConsulta ?? false)): ?>
            <div class="anuncio-historico-acoes">
                <?php if ($acao === 'restaurar'): ?>
                    <form method="post" action="<?= site_url($url . 'restaurar') ?>"
                          data-confirmar-titulo="Restaurar anúncio?"
                          data-confirmar-mensagem="O anúncio voltará a ficar público com a validade original."
                          data-confirmar-botao="Sim, restaurar">
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirmar" value="0">
                        <button class="anuncio-acao" type="submit">Restaurar</button>
                    </form>
                <?php elseif ($acao === 'republicar'): ?>
                    <a class="pl-btn pl-contorno" href="<?= site_url($url . 'republicar') ?>">Republicar</a>
                <?php endif; ?>
                <?php if (Ciclo::podeApagar($item)): ?>
                    <form method="post" action="<?= site_url($url . 'apagar-definitivamente') ?>"
                          data-confirmar-titulo="Apagar anúncio definitivamente?"
                          data-confirmar-mensagem="As fotos, os vídeos, as perguntas e os detalhes serão apagados. Ficará apenas o registro no histórico, sem possibilidade de restaurar ou republicar."
                          data-confirmar-botao="Sim, apagar definitivamente" data-confirmar-perigo>
                        <?= csrf_field() ?>
                        <input type="hidden" name="confirmar" value="0">
                        <button class="anuncio-acao anuncio-acao-perigo" type="submit">Apagar definitivamente</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</article>
