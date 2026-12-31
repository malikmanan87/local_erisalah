<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNumberSequencesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'department_id' => ['type' => 'INT', 'unsigned' => true],
            'direction'     => ['type' => 'VARCHAR', 'constraint' => 10],
            'year'          => ['type' => 'SMALLINT', 'unsigned' => true],
            'last_number'   => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey(['department_id', 'direction', 'year'], true);
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('number_sequences', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('number_sequences');
    }
}
