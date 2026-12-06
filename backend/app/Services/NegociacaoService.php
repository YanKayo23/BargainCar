<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Session\SessionInterface;
use DateTimeImmutable;
use DateTimeZone;

class NegociacaoService
{
    private const LIMITE_PERGUNTAS = 5;
    private const DIAS_ACOMPANHAMENTO = 30;

    public function __construct(private BaseConnection $db)
    {
    }

    public static function urlWhatsapp(string $contato): ?string
    {
        $numero = preg_replace('/\D/', '', $contato);

        return match (true) {
            strlen($numero) === 11 => 'https://wa.me/55' . $numero,
            strlen($numero) === 13 && str_starts_with($numero, '55') => 'https://wa.me/' . $numero,
            default => null,
        };
    }

    public function registrarContato(int $anuncioId, int $vendedorId, SessionInterface $sessao): void
    {
        if ((int) $sessao->get('usuario_id') === $vendedorId) {
            return;
        }

        if (!$sessao->get('usuario_id') && !$sessao->get('negociacao_visitante')) {
            $sessao->set('negociacao_visitante', bin2hex(random_bytes(32)));
        }

        $this->db->query(
            'INSERT INTO anuncio_contatos_whatsapp (anuncio_id, ator, dia, registrado_em) VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON DUPLICATE KEY UPDATE id = id',
            [$anuncioId, $this->atores($sessao)[0], $this->hoje()->format('Y-m-d')]
        );
    }

    public function comprasPendentes(SessionInterface $sessao): array
    {
        $atores = $this->atores($sessao);
        if (!$atores) {
            return [];
        }

        $ultimosContatos = $this->db->table('anuncio_contatos_whatsapp')
            ->selectMax('id')
            ->whereIn('ator', $atores)
            ->groupBy('anuncio_id');

        return $this->db->table('anuncio_contatos_whatsapp c')
            ->select('c.id, a.titulo')
            ->join('anuncios a', 'a.id = c.anuncio_id')
            ->whereIn('c.id', $ultimosContatos)
            ->where('c.resposta_comprador', null)
            ->where('c.dia >=', $this->inicioAcompanhamento())
            ->where('c.registrado_em <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 5 MINUTE)', null, false)
            ->groupStart()
                ->where('a.motivo_indisponibilidade', null)
                ->orWhereNotIn('a.motivo_indisponibilidade', ['moderacao', 'exclusao_definitiva'])
            ->groupEnd()
            ->orderBy('c.id', 'DESC')
            ->limit(self::LIMITE_PERGUNTAS)
            ->get()->getResultArray();
    }

    public function vendasPendentes(int $usuarioId): array
    {
        if ($usuarioId <= 0) {
            return [];
        }

        $recentes = $this->db->table('anuncio_contatos_whatsapp')
            ->select('anuncio_id')
            ->where('dia >=', $this->inicioAcompanhamento())
            ->where('registrado_em <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 5 MINUTE)', null, false);

        return $this->db->table('anuncios a')
            ->select('a.id, a.titulo')
            ->join('anuncio_respostas_venda v', 'v.anuncio_id = a.id', 'left')
            ->where('a.usuario_id', $usuarioId)
            ->whereIn('a.id', $recentes)
            ->groupStart()
                ->where('a.motivo_indisponibilidade', null)
                ->orWhereNotIn('a.motivo_indisponibilidade', ['moderacao', 'exclusao_definitiva'])
            ->groupEnd()
            ->groupStart()
                ->where('v.anuncio_id', null)
                ->orGroupStart()
                    ->where('v.vendido', 0)
                    ->where('v.dia_resposta <', $this->hoje()->format('Y-m-d'))
                ->groupEnd()
            ->groupEnd()
            ->orderBy('a.id', 'DESC')
            ->limit(self::LIMITE_PERGUNTAS)
            ->get()->getResultArray();
    }

    public function responderCompra(int $contatoId, bool $comprou, SessionInterface $sessao): void
    {
        $atores = $this->atores($sessao);
        if (!$atores) {
            return;
        }

        $anunciosElegiveis = $this->db->table('anuncios')
            ->select('id')
            ->groupStart()
                ->where('motivo_indisponibilidade', null)
                ->orWhereNotIn('motivo_indisponibilidade', ['moderacao', 'exclusao_definitiva'])
            ->groupEnd();

        $this->db->table('anuncio_contatos_whatsapp')
            ->where('id', $contatoId)
            ->where('registrado_em <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 5 MINUTE)', null, false)
            ->whereIn('ator', $atores)
            ->where('dia >=', $this->inicioAcompanhamento())
            ->where('resposta_comprador', null)
            ->whereIn('anuncio_id', $anunciosElegiveis)
            ->update(['resposta_comprador' => (int) $comprou]);
    }

    public function responderVenda(int $anuncioId, int $usuarioId, bool $vendeu, bool $exigirContato = true): void
    {
        if ($usuarioId <= 0) {
            return;
        }

        // Uma confirmação encerra a pergunta e conserva a primeira data de confirmação.
        $this->db->query(
            'INSERT INTO anuncio_respostas_venda (anuncio_id, vendido, dia_resposta)
             SELECT a.id, ?, ? FROM anuncios a
             WHERE a.id = ? AND a.usuario_id = ?
               AND (a.motivo_indisponibilidade IS NULL OR a.motivo_indisponibilidade NOT IN (?, ?))
               AND (? = 0 OR EXISTS (
                   SELECT 1 FROM anuncio_contatos_whatsapp c
                   WHERE c.anuncio_id = a.id AND c.dia >= ? AND c.registrado_em <= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 5 MINUTE)
               ))
             ON DUPLICATE KEY UPDATE
                 dia_resposta = IF(vendido = 1, dia_resposta, VALUES(dia_resposta)),
                 vendido = GREATEST(vendido, VALUES(vendido))',
            [(int) $vendeu, $this->hoje()->format('Y-m-d'), $anuncioId, $usuarioId, 'moderacao', 'exclusao_definitiva', (int) $exigirContato, $this->inicioAcompanhamento()]
        );
    }

    public function registrarVisualizacao(int $anuncioId, int $vendedorId, SessionInterface $sessao): void
    {
        if ((int) $sessao->get('usuario_id') === $vendedorId) return;
        if (!$sessao->get('usuario_id') && !$sessao->get('negociacao_visitante')) {
            $sessao->set('negociacao_visitante', bin2hex(random_bytes(32)));
        }
        $atores = $this->atores($sessao);
        $dia = $this->hoje()->format('Y-m-d');
        if (count($atores) > 1) {
            $this->db->query('DELETE FROM anuncio_visualizacoes WHERE anuncio_id = ? AND dia = ? AND ator = ?', [$anuncioId, $dia, $atores[1]]);
        }
        $this->db->query('INSERT INTO anuncio_visualizacoes (anuncio_id, ator, dia) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE ator = ator', [$anuncioId, $atores[0], $dia]);
    }

    public function resumoDiario(): array
    {
        return $this->db->query(
            'SELECT dia, SUM(pessoas_whatsapp) AS pessoas_whatsapp,
                    SUM(vendas_confirmadas) AS vendas_confirmadas, SUM(visualizacoes) AS visualizacoes
             FROM (
                 SELECT dia, COUNT(DISTINCT ator) AS pessoas_whatsapp, 0 AS vendas_confirmadas, 0 AS visualizacoes
                 FROM anuncio_contatos_whatsapp GROUP BY dia
                 UNION ALL
                 SELECT dia_resposta AS dia, 0 AS pessoas_whatsapp, COUNT(*) AS vendas_confirmadas, 0 AS visualizacoes
                 FROM anuncio_respostas_venda WHERE vendido = 1 GROUP BY dia_resposta
                 UNION ALL
                 SELECT dia, 0, 0, COUNT(*) FROM anuncio_visualizacoes GROUP BY dia
             ) t
             GROUP BY dia ORDER BY dia'
        )->getResultArray();
    }

    private function atores(SessionInterface $sessao): array
    {
        $atores = [];
        if ($usuarioId = (int) $sessao->get('usuario_id')) {
            $atores[] = hash('sha256', 'usuario:' . $usuarioId);
        }
        if ($visitante = $sessao->get('negociacao_visitante')) {
            $atores[] = hash('sha256', 'visitante:' . $visitante);
        }
        return $atores;
    }

    private function hoje(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo'));
    }

    private function inicioAcompanhamento(): string
    {
        return $this->hoje()->modify('-' . (self::DIAS_ACOMPANHAMENTO - 1) . ' days')->format('Y-m-d');
    }
}
