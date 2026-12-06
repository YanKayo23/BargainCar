<?php

namespace App\Commands;

use App\Services\NegociacaoService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExportarNegociacoes extends BaseCommand
{
    protected $group = 'BargainCar';
    protected $name = 'negociacoes:exportar';
    protected $description = 'Exporta pessoas que abriram o WhatsApp vendas confirmadas e visualizações por dia.';
    protected $usage = 'negociacoes:exportar';

    public function run(array $params)
    {
        $linhas = (new NegociacaoService(db_connect()))->resumoDiario();
        $arquivo = WRITEPATH . 'negociacoes-diarias.csv';
        $temporario = tempnam(WRITEPATH, 'negociacoes-');
        if ($temporario === false) {
            CLI::error('Não foi possível preparar o relatório.');
            return EXIT_ERROR;
        }

        try {
            $saida = fopen($temporario, 'wb');
            if ($saida === false) {
                CLI::error('Não foi possível abrir o relatório para escrita.');
                return EXIT_ERROR;
            }

            try {
                $gravado = fputcsv($saida, ['dia', 'pessoas_whatsapp', 'vendas_confirmadas', 'visualizacoes'], ';', '"', '') !== false;
                foreach ($linhas as $linha) {
                    if (!$gravado || fputcsv($saida, $linha, ';', '"', '') === false) {
                        $gravado = false;
                        break;
                    }
                }
                $gravado = fflush($saida) && $gravado;
            } finally {
                fclose($saida);
            }

            if (!$gravado || !rename($temporario, $arquivo)) {
                CLI::error('Não foi possível gravar o relatório.');
                return EXIT_ERROR;
            }
        } finally {
            if (is_file($temporario)) {
                unlink($temporario);
            }
        }

        CLI::write('Relatório salvo em ' . $arquivo);
        return EXIT_SUCCESS;
    }
}
