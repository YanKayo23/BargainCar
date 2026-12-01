<?php

namespace App\Commands;

use App\Services\RenovacaoService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Email;
use Throwable;

class ProcessarRenovacoes extends BaseCommand
{
    protected $group = 'BargainCar';
    protected $name = 'anuncios:processar-renovacoes';
    protected $description = 'Atualiza os prazos dos anúncios e envia os avisos de renovação.';
    protected $options = ['--somente-status' => 'Atualiza os prazos sem enviar e-mails.'];

    public function run(array $params)
    {
        $servico = new RenovacaoService(db_connect());
        $totais = $servico->sincronizar();
        CLI::write(sprintf('Anúncios expirados: %d | Novos pendentes: %d.', $totais['expirados'], $totais['pendentes']));
        if (array_key_exists('somente-status', $params) || CLI::getOption('somente-status') !== null) {
            return EXIT_SUCCESS;
        }

        $avisos = $servico->paraNotificar();
        if (!$avisos) {
            return EXIT_SUCCESS;
        }

        $config = config(Email::class);
        if ($config->protocol !== 'smtp' || !$config->SMTPHost || !$config->SMTPUser
            || !$config->SMTPPass || !filter_var($config->fromEmail, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Configure o SMTP no arquivo backend/.env antes de enviar os avisos.');
            return EXIT_ERROR;
        }

        $enviados = 0;
        $falhas = 0;
        foreach ($avisos as $aviso) {
            try {
                if ($servico->notificar((int) $aviso['id'], fn (array $anuncio, string $destinatario): bool =>
                    $this->enviar($config, $anuncio, $destinatario)
                )) {
                    $enviados++;
                }
            } catch (Throwable $erro) {
                $falhas++;
                log_message('error', 'Não foi possível enviar ou registrar o aviso de renovação do anúncio {id}.', ['id' => $aviso['id']]);
            }
        }
        CLI::write(sprintf('Avisos enviados: %d | Falhas: %d.', $enviados, $falhas));

        return $falhas > 0 ? EXIT_ERROR : EXIT_SUCCESS;
    }

    private function enviar(Email $config, array $anuncio, string $destinatario): bool
    {
        $id = (int) $anuncio['id'];
        $prazo = strtotime($anuncio['data_expiracao']);
        $dados = [
            'titulo' => $anuncio['titulo'],
            'prazo' => RenovacaoService::prazoLocal($anuncio['data_expiracao']),
            'urlRenovar' => RenovacaoService::urlResposta($id, $prazo, 'sim'),
            'urlExpirar' => RenovacaoService::urlResposta($id, $prazo, 'nao'),
        ];

        $email = service('email', $config, false);
        $email->setFrom($config->fromEmail, $config->fromName ?: 'BargainCar');
        $email->setTo($destinatario);
        $email->setSubject('Quer renovar seu anúncio no BargainCar?');
        $email->setMailType('html');
        $email->setMessage(view('anuncios/EmailRenovacao', $dados));
        $email->setAltMessage("Seu anúncio {$dados['titulo']} vence em {$dados['prazo']} (horário de Brasília).\n"
            . "Renovar por 30 dias: {$dados['urlRenovar']}\nDeixar expirar: {$dados['urlExpirar']}");

        return $email->send();
    }
}
