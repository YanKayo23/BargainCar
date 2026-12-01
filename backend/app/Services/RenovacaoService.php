<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

class RenovacaoService
{
    private const JANELA = 3 * 24 * 60 * 60;

    public function __construct(private BaseConnection $db)
    {
    }

    public function pendentes(int $usuarioId): array
    {
        if ($usuarioId <= 0) {
            return [];
        }

        return $this->elegiveis(time())->select('anuncios.id, anuncios.titulo, anuncios.data_expiracao')
            ->where('anuncios.usuario_id', $usuarioId)
            ->orderBy('anuncios.data_expiracao')->get()->getResultArray();
    }

    public function encontrar(int $id, int $usuarioId, int $prazo): ?array
    {
        return $this->elegiveis(time())->where('anuncios.id', $id)
            ->where('anuncios.usuario_id', $usuarioId)
            ->where('anuncios.data_expiracao', date('Y-m-d H:i:s', $prazo))
            ->get()->getRowArray();
    }

    public function responder(int $id, int $usuarioId, int $prazo, bool $renovar): bool
    {
        return $this->comBloqueio($id, function (array $anuncio) use ($usuarioId, $prazo, $renovar): bool {
            if ((int) $anuncio['usuario_id'] !== $usuarioId || strtotime($anuncio['data_expiracao']) !== $prazo) {
                return false;
            }

            $agora = time();
            if ($prazo <= $agora) {
                return false;
            }

            $dados = $renovar
                ? [
                    'status' => 'ativo',
                    'data_expiracao' => date('Y-m-d H:i:s', strtotime('+30 days', $prazo)),
                    'renovacao_notificada_em' => null,
                    'renovacao_recusada_em' => null,
                ]
                : ['status' => 'pendente', 'renovacao_recusada_em' => date('Y-m-d H:i:s', $agora)];

            return $this->db->table('anuncios')->where('id', $anuncio['id'])->update($dados);
        });
    }

    public function sincronizar(): array
    {
        $agora = time();
        $this->db->table('anuncios')
            ->whereIn('status', ['ativo', 'pendente'])
            ->where('data_expiracao <=', date('Y-m-d H:i:s', $agora))
            ->update(['status' => 'expirado']);
        $expirados = $this->db->affectedRows();

        $this->elegiveis($agora)->where('anuncios.status', 'ativo')->update(['status' => 'pendente']);

        return ['expirados' => $expirados, 'pendentes' => $this->db->affectedRows()];
    }

    public function paraNotificar(): array
    {
        return $this->elegiveis(time())->select('anuncios.id')->where('renovacao_notificada_em', null)
            ->orderBy('anuncios.data_expiracao')->get()->getResultArray();
    }

    public function notificar(int $id, callable $enviar): bool
    {
        return $this->comBloqueio($id, function (array $anuncio) use ($enviar): bool {
            if ($anuncio['renovacao_notificada_em'] !== null) {
                return false;
            }

            $usuario = $this->db->table('usuarios')->select('email')->where('id', $anuncio['usuario_id'])
                ->get()->getRowArray();
            $email = $usuario['email'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$enviar($anuncio, $email)) {
                throw new RuntimeException('Falha no envio do aviso de renovação.');
            }

            return $this->db->table('anuncios')->where('id', $anuncio['id'])
                ->update(['renovacao_notificada_em' => date('Y-m-d H:i:s')]);
        });
    }

    public static function urlResposta(int $id, int $prazo, string $resposta): string
    {
        return site_url("anuncios/$id/renovar/$prazo/$resposta");
    }

    public static function prazoLocal(string $prazo): string
    {
        return (new DateTimeImmutable($prazo))->setTimezone(new DateTimeZone('America/Sao_Paulo'))
            ->format('d/m/Y \à\s H:i');
    }

    private function elegiveis(int $agora): BaseBuilder
    {
        return $this->db->table('anuncios')
            ->whereIn('anuncios.status', ['ativo', 'pendente'])
            ->where('anuncios.deleted_at', null)
            ->where('anuncios.motivo_indisponibilidade', null)
            ->where('anuncios.renovacao_recusada_em', null)
            ->where('anuncios.data_expiracao >', date('Y-m-d H:i:s', $agora))
            ->where('anuncios.data_expiracao <=', date('Y-m-d H:i:s', $agora + self::JANELA))
            ->groupStart()
                ->where('anuncios.tipo_anunciante', 'pessoa')
                ->orGroupStart()
                    ->where('anuncios.tipo_anunciante', 'loja')
                    ->where('EXISTS (SELECT 1 FROM lojas WHERE lojas.id = anuncios.loja_id
                        AND lojas.usuario_id = anuncios.usuario_id AND lojas.deleted_at IS NULL)', null, false)
                ->groupEnd()
            ->groupEnd();
    }

    private function comBloqueio(int $id, callable $operacao): bool
    {
        // Usa a mesma ordem de bloqueio que a desativação da loja e o histórico.
        $identidade = $this->db->table('anuncios')->select('tipo_anunciante, loja_id, usuario_id')
            ->where('id', $id)->get()->getRowArray();
        if (!$identidade) {
            return false;
        }
        if (!$this->db->transBegin()) {
            throw new RuntimeException('Não foi possível iniciar a atualização de renovação.');
        }

        try {
            if ($identidade['tipo_anunciante'] === 'loja') {
                $loja = $this->db->query(
                    'SELECT id FROM lojas WHERE id = ? AND usuario_id = ? AND deleted_at IS NULL FOR UPDATE',
                    [$identidade['loja_id'], $identidade['usuario_id']]
                )->getRowArray();
                if (!$loja) {
                    $this->db->transRollback();
                    return false;
                }
            }

            $consulta = $this->elegiveis(time())->where('anuncios.id', $id)->getCompiledSelect();
            $anuncio = $this->db->query($consulta . ' FOR UPDATE')->getRowArray();
            if (!$anuncio || !$operacao($anuncio)) {
                $this->db->transRollback();
                return false;
            }
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('Não foi possível salvar a renovação.');
            }

            return true;
        } catch (Throwable $erro) {
            $this->db->transRollback();
            throw $erro;
        }
    }
}
