<?php
/** @var array|null $cidade */
/** @var bool $cidadeAutomatica */
/** @var array $anuncios */
/** @var string|null $erro */
/** @var list<array{id: int|string, titulo: string, data_expiracao: string}> $renovacoesPendentes */
/** @var list<array{id: int|string, titulo: string}> $comprasPendentes */
/** @var list<array{id: int|string, titulo: string}> $vendasPendentes */
$cidade = $cidade ?? null;
$anuncios = $anuncios ?? [];
$erro = $erro ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Início | BargainCar</title>
    <link rel="stylesheet" href="<?= base_url('css/Home.css') ?>?v=aviso-renovacao">
    <script src="<?= base_url('js/Home.js') ?>" defer></script>
    <link rel="stylesheet" href="<?= base_url('css/Favoritos.css') ?>">
    <script defer src="<?= base_url('js/Favoritos.js') ?>"></script>
</head>
<body>
    <?= view('layouts/Navbar') ?>

    <main class="home-container">
        <?php if ($mensagem = session()->getFlashdata('sucesso')): ?>
            <div class="home-mensagem home-sucesso" role="status"><?= esc($mensagem) ?></div>
        <?php endif; ?>
        <?php if ($mensagem = session()->getFlashdata('erro')): ?>
            <div class="home-mensagem home-erro" role="alert"><?= esc($mensagem) ?></div>
        <?php endif; ?>

        <?php if ($renovacoesPendentes): ?>
            <section class="home-renovacoes" aria-labelledby="home-renovacoes-titulo">
                <h2 id="home-renovacoes-titulo">Anúncios perto de vencer</h2>
                <?php foreach ($renovacoesPendentes as $renovacao): ?>
                    <form class="home-renovacao" method="post"
                          action="<?= site_url('anuncios/' . (int) $renovacao['id'] . '/renovar') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="prazo" value="<?= strtotime($renovacao['data_expiracao']) ?>">
                        <div class="home-renovacao-texto">
                            <strong><?= esc($renovacao['titulo']) ?></strong>
                            <p>Vence em <?= esc(\App\Services\RenovacaoService::prazoLocal($renovacao['data_expiracao'])) ?> (Brasília)</p>
                        </div>
                        <div class="home-negociacao-acoes">
                            <button type="submit" name="resposta" value="sim">Renovar por 30 dias</button>
                            <button type="submit" name="resposta" value="nao">Deixar expirar</button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($comprasPendentes || $vendasPendentes): ?>
            <section class="home-regiao home-negociacoes" aria-labelledby="home-negociacoes-titulo">
                <div class="home-secao-cabecalho">
                    <h2 id="home-negociacoes-titulo">Acompanhamento de negociações</h2>
                </div>
                <?php foreach ($comprasPendentes as $compra): ?>
                    <form class="home-negociacao" method="post"
                          action="<?= site_url('contatos-whatsapp/' . (int) $compra['id'] . '/responder-compra') ?>">
                        <?= csrf_field() ?>
                        <p>Você comprou o veículo do anúncio <strong><?= esc($compra['titulo']) ?></strong>?</p>
                        <div class="home-negociacao-acoes">
                            <button type="submit" name="resposta" value="sim">Sim, comprei</button>
                            <button type="submit" name="resposta" value="nao">Não comprei</button>
                        </div>
                    </form>
                <?php endforeach; ?>
                <?php foreach ($vendasPendentes as $venda): ?>
                    <form class="home-negociacao" method="post"
                          action="<?= site_url('anuncios/' . (int) $venda['id'] . '/responder-venda') ?>">
                        <?= csrf_field() ?>
                        <p>O veículo do seu anúncio <strong><?= esc($venda['titulo']) ?></strong> já foi vendido?</p>
                        <div class="home-negociacao-acoes">
                            <button type="submit" name="resposta" value="sim">Sim, vendi</button>
                            <button type="submit" name="resposta" value="nao">Ainda não</button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <section class="home-hero">
            <div>
                <span class="home-selo">BargainCar · anúncios da sua região</span>
                <h1>Encontre seu próximo carro perto de você.</h1>
                <p>Veja veículos anunciados na sua cidade e em municípios a até 100 km de distância.</p>
                <?php if ($cidade): ?>
                    <div class="home-local-atual">
                        <span aria-hidden="true">⌖</span>
                        <strong><?= esc($cidade['nome'] . ' - ' . $cidade['uf']) ?></strong>
                        <span>· raio de <?= (int) $raioKm ?> km</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="home-hero-icone" aria-hidden="true">🚘</div>
        </section>

        <section class="home-regiao" aria-labelledby="titulo-regiao">
            <div class="home-secao-cabecalho">
                <div>
                    <h2 id="titulo-regiao">Sua região</h2>
                    <?php if ($cidadeAutomatica ?? false): ?>
                        <p>Cidade estimada pelo IP da sua conexão. Se precisar, escolha outra abaixo.</p>
                    <?php elseif ($cidade): ?>
                        <p>Escolha outra cidade para ver os anúncios próximos dela.</p>
                    <?php else: ?>
                        <p>Escolha uma cidade para ver os anúncios próximos dela.</p>
                    <?php endif; ?>
                </div>
            </div>
            <form class="home-form-cidade" id="home-form-cidade"
                  action="<?= site_url('/') ?>" method="get"
                  data-url-cidades="<?= esc(site_url('cidades'), 'attr') ?>">
                <div class="home-cidade-campo">
                    <label for="home-cidade-busca">Cidade de referência</label>
                    <input id="home-cidade-busca" type="text" autocomplete="off"
                           placeholder="Digite o nome da cidade"
                           value="<?= esc($cidade ? $cidade['nome'] . ' - ' . $cidade['uf'] : '', 'attr') ?>"
                           aria-controls="home-cidade-sugestoes" aria-autocomplete="list">
                    <input id="home-cidade-id" type="hidden" name="cidade_id"
                           value="<?= esc($cidade['codigo_ibge'] ?? '', 'attr') ?>">
                    <div id="home-cidade-sugestoes" class="home-sugestoes" role="listbox" hidden></div>
                </div>
                <button type="submit">Ver anúncios</button>
            </form>
            <?php if ($erro): ?>
                <p class="home-erro-texto" role="alert"><?= esc($erro) ?></p>
            <?php endif; ?>
        </section>

        <section class="home-listagem" aria-labelledby="titulo-anuncios">
            <div class="home-secao-cabecalho">
                <div>
                    <h2 id="titulo-anuncios">Anúncios da sua região</h2>
                    <p>
                        <?php if ($cidade): ?>
                            <?= count($anuncios) ?> anúncio(s) encontrado(s) em até <?= (int) $raioKm ?> km de <?= esc($cidade['nome']) ?>.
                        <?php else: ?>
                            Selecione uma cidade para encontrar veículos próximos.
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <?php if (! $cidade): ?>
                <div class="home-vazio">
                    <span aria-hidden="true">⌖</span>
                    <h3>Onde você deseja procurar?</h3>
                    <p>Selecione uma cidade acima para carregar anúncios da região.</p>
                </div>
            <?php elseif ($anuncios === []): ?>
                <div class="home-vazio">
                    <span aria-hidden="true">🚗</span>
                    <h3>Nenhum anúncio encontrado nesta região</h3>
                    <p>Experimente escolher outra cidade ou volte mais tarde.</p>
                </div>
            <?php else: ?>
                <div class="home-grid">
                    <?php foreach ($anuncios as $anuncio): ?>
                        <div class="bc-fav-wrap"><a class="home-anuncio" href="<?= site_url('anuncios/' . (int) $anuncio['id']) ?>">
                            <div class="home-anuncio-foto">
                                <?php if ($anuncio['foto_id']): ?>
                                    <img loading="lazy"
                                         src="<?= site_url('anuncios/' . (int) $anuncio['id'] . '/midias/' . (int) $anuncio['foto_id']) ?>"
                                         alt="Foto do veículo <?= esc($anuncio['titulo'], 'attr') ?>">
                                <?php else: ?>
                                    <div class="home-sem-foto" aria-label="Sem foto disponível">🚗</div>
                                <?php endif; ?>
                                <span class="home-tipo"><?= $anuncio['tipo_anunciante'] === 'loja' ? 'Loja' : 'Pessoa' ?></span>
                            </div>
                            <div class="home-anuncio-dados">
                                <h3><?= esc($anuncio['titulo']) ?></h3>
                                <strong class="home-preco">R$ <?= number_format((float) $anuncio['preco'], 2, ',', '.') ?></strong>
                                <p class="home-ano">Ano <?= esc((string) $anuncio['ano']) ?></p>
                                <?php if ($anuncio['tipo_anunciante'] === 'loja' && ! empty($anuncio['nome_loja'])): ?>
                                    <p class="home-loja"><?= esc($anuncio['nome_loja']) ?></p>
                                <?php endif; ?>
                                <div class="home-anuncio-rodape">
                                    <span>⌖ <?= esc($anuncio['cidade_nome'] . ' - ' . $anuncio['cidade_uf']) ?></span>
                                    <span><?= number_format((float) $anuncio['distancia_km'], 0, ',', '.') ?> km</span>
                                </div>
                            </div>
                        </a>
<?= view('layouts/CoracaoFavorito',['anuncioId'=>$anuncio['id']]) ?>
</div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
