<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AdicionarHorarioContato extends Migration
{
    public function up()
    {
        $this->db->query("ALTER TABLE anuncio_contatos_whatsapp ADD registrado_em DATETIME NULL");
        $this->db->query("UPDATE anuncio_contatos_whatsapp SET registrado_em = CONCAT(dia, ' 00:00:00') WHERE registrado_em IS NULL");
        $this->db->query("ALTER TABLE anuncio_contatos_whatsapp MODIFY registrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }
    public function down()
    {
        $this->forge->dropColumn('anuncio_contatos_whatsapp', 'registrado_em');
    }
}
