<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class EncerrarAnuncios extends Migration
{
    public function up()
    {
        $this->db->query(
            "ALTER TABLE anuncios MODIFY motivo_indisponibilidade
            ENUM('exclusao_vendedor', 'exclusao_loja', 'moderacao', 'vendido', 'exclusao_definitiva') DEFAULT NULL"
        );
    }

    public function down()
    {
        if ($this->db->table('anuncios')->whereIn('motivo_indisponibilidade', ['vendido', 'exclusao_definitiva'])->countAllResults() > 0) {
            throw new RuntimeException('A reversão apagaria estados definitivos do histórico.');
        }

        $this->db->query(
            "ALTER TABLE anuncios MODIFY motivo_indisponibilidade
            ENUM('exclusao_vendedor', 'exclusao_loja', 'moderacao') DEFAULT NULL"
        );
    }
}
