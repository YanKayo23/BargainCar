<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AdicionarControleDeRenovacao extends Migration
{
    public function up()
    {
        $this->forge->addColumn('anuncios', [
            'renovacao_notificada_em' => ['type' => 'DATETIME', 'null' => true],
            'renovacao_recusada_em' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('anuncios', ['renovacao_notificada_em', 'renovacao_recusada_em']);
    }
}
