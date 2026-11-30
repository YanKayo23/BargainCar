<?php
use App\Libraries\VeiculoDados;
$veiculo = $veiculo ?? [];
$selecionados = old('opcionais');
if ($selecionados === null) {
    // Um formulário enviado sem caixas marcadas significa seleção vazia.
    $selecionados = old('titulo') !== null ? [] : VeiculoDados::opcionaisSelecionados($veiculo['opcionais'] ?? null);
}
$selecionados = is_array($selecionados) ? $selecionados : [];
?>
<div class="linha-campos">
    <div class="campo">
        <label for="fabricante">Fabricante *</label>
        <input id="fabricante" name="fabricante" list="fabricantes-veiculo" data-lista-veiculo aria-describedby="fabricante-ajuda" maxlength="80" required
               value="<?= esc(old('fabricante', $veiculo['fabricante'] ?? ''), 'attr') ?>" placeholder="Ex.: Chevrolet">
        <datalist id="fabricantes-veiculo">
            <?php foreach (VeiculoDados::FABRICANTES as $marca): ?><option value="<?= esc($marca, 'attr') ?>"><?php endforeach; ?>
        </datalist>
        <small class="ajuda" id="fabricante-ajuda">Escolha uma sugestão ou informe outro fabricante.</small>
    </div>
    <div class="campo">
        <label for="modelo">Modelo *</label>
        <input id="modelo" name="modelo" maxlength="100" required placeholder="Ex.: Onix"
               value="<?= esc(old('modelo', $veiculo['modelo'] ?? ''), 'attr') ?>">
    </div>
</div>
<div class="campo">
    <label for="versao">Versão (opcional)</label>
    <input id="versao" name="versao" maxlength="120" placeholder="Ex.: LT 1.0 Turbo"
           value="<?= esc(old('versao', $veiculo['versao'] ?? ''), 'attr') ?>">
</div>
<div class="linha-campos">
    <?php foreach (['ano_fabricacao' => 'Ano de fabricação', 'ano_modelo' => 'Ano do modelo'] as $campo => $rotulo): ?>
        <?php $valorAno = (string) old($campo, $veiculo[$campo] ?? ($campo === 'ano_modelo' ? ($veiculo['ano'] ?? '') : '')); ?>
        <div class="campo">
            <label for="<?= $campo ?>"><?= $rotulo ?> *</label>
            <input type="number" id="<?= $campo ?>" name="<?= $campo ?>" required
                   min="1900" max="<?= (int) date('Y') + ($campo === 'ano_modelo' ? 1 : 0) ?>"
                   step="1" inputmode="numeric" placeholder="AAAA"
                   value="<?= esc($valorAno, 'attr') ?>" aria-describedby="<?= $campo ?>-ajuda">
            <small class="ajuda" id="<?= $campo ?>-ajuda">Informe os 4 dígitos do ano.</small>
        </div>
    <?php endforeach; ?>
</div>
<div class="linha-campos">
    <div class="campo">
        <label for="quilometragem">Quilometragem (km) *</label>
        <input type="number" id="quilometragem" name="quilometragem" min="0" max="4294967295" step="1"
               inputmode="numeric" required placeholder="Ex.: 45000"
               value="<?= esc(old('quilometragem', $veiculo['quilometragem'] ?? ''), 'attr') ?>">
    </div>
    <div class="campo">
        <label for="preco">Preço (R$) *</label>
        <input type="number" id="preco" name="preco" min="0.01" max="9999999999.99" step="0.01" required
               placeholder="45000.00" value="<?= esc(old('preco', $veiculo['preco'] ?? ''), 'attr') ?>">
    </div>
</div>
<div class="linha-campos">
    <?php foreach (['combustivel' => ['Tipo de combustível', VeiculoDados::COMBUSTIVEIS], 'cambio' => ['Câmbio', VeiculoDados::CAMBIOS]] as $campo => [$rotulo, $opcoes]): ?>
        <div class="campo">
            <label for="<?= $campo ?>"><?= $rotulo ?> *</label>
            <select id="<?= $campo ?>" name="<?= $campo ?>" data-lista-veiculo required>
                <option value="">Selecione</option>
                <?php foreach ($opcoes as $valor => $texto): ?>
                    <option value="<?= $valor ?>" <?= old($campo, $veiculo[$campo] ?? '') === $valor ? 'selected' : '' ?>><?= esc($texto) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endforeach; ?>
</div>
<fieldset class="opcionais-veiculo">
    <legend>Opcionais e equipamentos</legend>
    <p class="ajuda">Marque os itens que o veículo possui.</p>
    <div class="opcionais-grade">
        <?php foreach (VeiculoDados::OPCIONAIS as $valor => $rotulo): ?>
            <label><input type="checkbox" name="opcionais[]" value="<?= $valor ?>"
                <?= in_array($valor, $selecionados, true) ? 'checked' : '' ?>> <?= esc($rotulo) ?></label>
        <?php endforeach; ?>
    </div>
</fieldset>
