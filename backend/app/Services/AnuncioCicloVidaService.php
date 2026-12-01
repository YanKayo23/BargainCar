<?php
namespace App\Services;

class AnuncioCicloVidaService
{
    public static function situacao(array $a): ?string
    {
        $motivo = $a['motivo_indisponibilidade'] ?? null;
        if (in_array($motivo, ['moderacao', 'vendido', 'exclusao_definitiva'], true)) {
            return $motivo;
        }
        if ($a['status'] === 'expirado' || strtotime($a['data_expiracao']) <= time()) return 'expirado';
        if (!empty($a['deleted_at']) || !empty($a['motivo_indisponibilidade'])) return 'excluido';
        return null;
    }
    public static function podeApagar(array $a): bool
    {
        return !empty($a['deleted_at'])
            && in_array($a['motivo_indisponibilidade'] ?? null, ['exclusao_vendedor', 'exclusao_loja'], true);
    }

    public static function acao(array $a): ?string
    {
        $motivo = $a['motivo_indisponibilidade'] ?? null;
        if ($motivo !== null && !in_array($motivo, ['exclusao_vendedor','exclusao_loja'], true)) return null;
        if (!empty($a['deleted_at']) && $motivo === null) return null;
        return match (self::situacao($a)) {
            'expirado' => 'republicar',
            'excluido' => $motivo !== null && !empty($a['deleted_at']) ? 'restaurar' : null,
            default => null,
        };
    }
}
