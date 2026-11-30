<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RegistrarNegociacoes extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'anuncio_id' => ['type' => 'INT', 'unsigned' => true],
            'ator' => ['type' => 'CHAR', 'constraint' => 64],
            'dia' => ['type' => 'DATE'],
            'resposta_comprador' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['anuncio_id', 'ator', 'dia']);
        $this->forge->addKey(['ator', 'anuncio_id']);
        $this->forge->addKey(['dia', 'ator']);
        $this->forge->addForeignKey('anuncio_id', 'anuncios', 'id', '', 'CASCADE');
        $this->forge->createTable('anuncio_contatos_whatsapp', true, ['ENGINE' => 'InnoDB']);

        $this->forge->addField([
            'anuncio_id' => ['type' => 'INT', 'unsigned' => true],
            'vendido' => ['type' => 'TINYINT', 'unsigned' => true],
            'dia_resposta' => ['type' => 'DATE'],
        ]);
        $this->forge->addKey('anuncio_id', true);
        $this->forge->addKey(['vendido', 'dia_resposta']);
        $this->forge->addForeignKey('anuncio_id', 'anuncios', 'id', '', 'CASCADE');
        $this->forge->createTable('anuncio_respostas_venda', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        $this->forge->dropTable('anuncio_respostas_venda', true);
        $this->forge->dropTable('anuncio_contatos_whatsapp', true);
    }
}
