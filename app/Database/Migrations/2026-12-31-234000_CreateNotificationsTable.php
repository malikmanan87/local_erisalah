<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNotificationsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            // The user's department at the time: after a move the old department's letters are hidden.
            'department_id' => ['type' => 'INT', 'unsigned' => true],
            'letter_id'     => ['type' => 'INT', 'unsigned' => true],
            'type'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'path'          => ['type' => 'VARCHAR', 'constraint' => 100],
            // Only for reminders. The unique key then allows each reminder once per due date.
            'due_date'      => ['type' => 'DATE', 'null' => true],
            'created_at'    => ['type' => 'DATETIME'],
            'read_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'read_at']);
        $this->forge->addUniqueKey(['user_id', 'letter_id', 'type', 'due_date']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('letter_id', 'letters', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('notifications', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('notifications');
    }
}
