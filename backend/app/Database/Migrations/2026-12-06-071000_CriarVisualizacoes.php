<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CriarVisualizacoes extends Migration
{
    public function up()
    {
        $this->db->query('CREATE TABLE anuncio_visualizacoes (
            anuncio_id INT UNSIGNED NOT NULL,
            ator CHAR(64) NOT NULL,
            dia DATE NOT NULL,
            PRIMARY KEY (anuncio_id, ator, dia),
            INDEX (dia),
            FOREIGN KEY (anuncio_id) REFERENCES anuncios(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
    }
    public function down()
    {
        $this->forge->dropTable('anuncio_visualizacoes', true);
    }
}
