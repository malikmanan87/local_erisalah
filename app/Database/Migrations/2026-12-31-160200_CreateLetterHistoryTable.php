<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLetterHistoryTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'letter_id'  => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'action'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'note'       => ['type' => 'TEXT', 'null' => true],
            // List of {field, old, new}.
            'changes'    => ['type' => 'JSON', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['letter_id', 'id']);
        $this->forge->addForeignKey('letter_id', 'letters', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('letter_history', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('letter_history');
    }
}
