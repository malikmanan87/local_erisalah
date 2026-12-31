<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOutgoingLetters extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('letters', [
            // Outgoing letters only, filled in when the letter has left the department.
            'sent_date'   => ['type' => 'DATE', 'null' => true, 'after' => 'received_date'],
            'sent_method' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'sent_date'],
        ]);

        // Each row is either a registered department or a name outside the system.
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'letter_id'     => ['type' => 'INT', 'unsigned' => true],
            'department_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'external_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['letter_id', 'department_id']);
        $this->forge->addForeignKey('letter_id', 'letters', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('letter_recipients', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('letter_recipients');
        $this->forge->dropColumn('letters', ['sent_date', 'sent_method']);
    }
}
