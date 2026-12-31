<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateActingHeadsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'department_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            // Both days are included.
            'starts_on'     => ['type' => 'DATE'],
            'ends_on'       => ['type' => 'DATE'],
            'appointed_by'  => ['type' => 'INT', 'unsigned' => true],
            'created_at'    => ['type' => 'DATETIME'],
            // Only when it was stopped early.
            'ended_at'      => ['type' => 'DATETIME', 'null' => true],
            'ended_by'      => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['department_id', 'ends_on']);
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('appointed_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('ended_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('acting_heads', false, ['ENGINE' => 'InnoDB']);

        $this->forge->addColumn('letter_history', [
            'acting' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0, 'after' => 'action'],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('letter_history', 'acting');
        $this->forge->dropTable('acting_heads');
    }
}
