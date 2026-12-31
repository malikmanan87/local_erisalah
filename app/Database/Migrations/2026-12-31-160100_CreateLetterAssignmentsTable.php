<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLetterAssignmentsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'letter_id'    => ['type' => 'INT', 'unsigned' => true],
            'officer_id'   => ['type' => 'INT', 'unsigned' => true],
            'assigned_by'  => ['type' => 'INT', 'unsigned' => true],
            'instruction'  => ['type' => 'TEXT'],
            'due_date'     => ['type' => 'DATE'],
            'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'assigned'],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['letter_id', 'officer_id']);
        $this->forge->addKey(['officer_id', 'status', 'due_date']);
        $this->forge->addForeignKey('letter_id', 'letters', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('assigned_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('letter_assignments', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('letter_assignments');
    }
}
