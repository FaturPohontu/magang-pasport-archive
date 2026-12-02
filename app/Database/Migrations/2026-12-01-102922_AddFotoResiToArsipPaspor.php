<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFotoResiToArsipPaspor extends Migration
{
    public function up()
    {
        $this->forge->addColumn('arsip_paspor', [
            'foto_resi' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'dicetak_tanggal',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('arsip_paspor', 'foto_resi');
    }
}
