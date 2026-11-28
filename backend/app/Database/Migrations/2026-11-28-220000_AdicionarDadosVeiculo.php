<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AdicionarDadosVeiculo extends Migration
{
    public function up()
    {
        $this->forge->addColumn('anuncios', [
            'ano_fabricacao' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'ano_modelo' => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
            'quilometragem' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'combustivel' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'cambio' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'fabricante' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'modelo' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'versao' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'opcionais' => ['type' => 'TEXT', 'null' => true],
        ]);
        // O ano já informado continua sendo usado nos cartões dos anúncios antigos.
    }

    public function down()
    {
        $this->forge->dropColumn('anuncios', [
            'ano_fabricacao', 'ano_modelo', 'quilometragem', 'combustivel',
            'cambio', 'fabricante', 'modelo', 'versao', 'opcionais',
        ]);
    }
}
