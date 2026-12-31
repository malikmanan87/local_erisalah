<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLettersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            // The department that owns this record.
            'department_id'   => ['type' => 'INT', 'unsigned' => true],
            'direction'       => ['type' => 'VARCHAR', 'constraint' => 10],
            // Null for outgoing letters until they are approved.
            'registration_no' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'reference_no'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'letter_date'     => ['type' => 'DATE'],
            'received_date'   => ['type' => 'DATE', 'null' => true],
            'sender_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'subject'         => ['type' => 'VARCHAR', 'constraint' => 255],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'priority'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'confidentiality' => ['type' => 'VARCHAR', 'constraint' => 20],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 20],
            'created_by'      => ['type' => 'INT', 'unsigned' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['department_id', 'registration_no']);
        $this->forge->addKey(['department_id', 'direction', 'status']);
        $this->forge->addKey(['department_id', 'direction', 'received_date']);
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('letters', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('letters');
    }
}
