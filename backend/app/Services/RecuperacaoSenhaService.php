<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Email;
use RuntimeException;
use Throwable;

class RecuperacaoSenhaService
{
    private const MINUTOS_VALIDADE = 30;
    private const TABELA = 'tokens_recuperacao_senha';

    public function __construct(private BaseConnection $db)
    {
    }

    public function solicitar(string $endereco): void
    {
        $usuario = $this->db->table('usuarios')->select('id, email')->where('email', $endereco)->get()->getRowArray();
        if (!$usuario) {
            return;
        }

        $config = config(Email::class);
        if ($config->protocol !== 'smtp' || !$config->SMTPHost || !$config->SMTPUser
            || !$config->SMTPPass || !filter_var($config->fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP indisponível.');
        }

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $gravado = $this->db->table(self::TABELA)->insert([
            'usuario_id' => $usuario['id'],
            'token_hash' => $hash,
            'data_expiracao' => date('Y-m-d H:i:s', time() + self::MINUTOS_VALIDADE * 60),
        ]);
        if (!$gravado) {
            throw new RuntimeException('Não foi possível gravar a solicitação.');
        }

        try {
            $url = site_url('redefinir-senha/' . $token);
            $minutos = self::MINUTOS_VALIDADE;
            $email = service('email', $config, false);
            $email->setFrom($config->fromEmail, $config->fromName ?: 'BargainCar');
            $email->setTo($usuario['email']);
            $email->setSubject('Redefina sua senha do BargainCar');
            $email->setMailType('html');
            $email->setMessage(view('auth/email_redefinir_senha', compact('url', 'minutos')));
            $email->setAltMessage("Redefina sua senha em: $url\nO link expira em $minutos minutos.\n"
                . 'Se você não fez este pedido, ignore a mensagem.');
            if (!$email->send()) {
                throw new RuntimeException('Não foi possível enviar a solicitação.');
            }
        } catch (Throwable $erro) {
            $this->db->table(self::TABELA)->where('token_hash', $hash)->delete();
            throw $erro;
        }
    }

    public function validar(string $hash): bool
    {
        return $this->pendente($hash) !== null;
    }

    public function redefinir(string $hash, string $senha): bool
    {
        $token = $this->pendente($hash);
        if (!$token) {
            return false;
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        if (!$this->db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a redefinição.');
        }

        try {
            // Serializa redefinições simultâneas para a mesma conta.
            $usuario = $this->db->query(
                'SELECT id, cpf FROM usuarios WHERE id = ? FOR UPDATE',
                [$token['usuario_id']]
            )->getRowArray();
            $atual = $this->pendente($hash);
            if (!$usuario || !$atual) {
                $this->db->transRollback();
                return false;
            }

            $senhaGravada = $this->db->table('usuarios')->where('id', $usuario['id'])
                ->update(['senha_hash' => $senhaHash]);
            $linksInutilizados = $this->db->table(self::TABELA)->where('usuario_id', $usuario['id'])
                ->where('usado', 0)->update(['usado' => 1]);
            if (!$senhaGravada || !$linksInutilizados || !$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('Não foi possível concluir a redefinição.');
            }
        } catch (Throwable $erro) {
            $this->db->transRollback();
            throw $erro;
        }

        cache()->delete('login_' . hash('sha256', $usuario['cpf']));
        return true;
    }

    private function pendente(string $hash): ?array
    {
        return $this->db->table(self::TABELA)->select('usuario_id')
            ->where('token_hash', $hash)->where('usado', 0)
            ->where('data_expiracao >', date('Y-m-d H:i:s'))->get()->getRowArray();
    }
}
