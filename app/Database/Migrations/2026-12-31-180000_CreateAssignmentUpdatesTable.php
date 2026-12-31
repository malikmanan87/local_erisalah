<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAssignmentUpdatesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'assignment_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'note'          => ['type' => 'TEXT'],
            'created_at'    => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('assignment_id', 'letter_assignments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('assignment_updates', false, ['ENGINE' => 'InnoDB']);

        // Null for the letter itself, set for a document an officer added.
        $this->db->query('ALTER TABLE attachments
            ADD COLUMN assignment_update_id INT UNSIGNED NULL AFTER letter_id,
            ADD CONSTRAINT attachments_update_fk FOREIGN KEY (assignment_update_id) REFERENCES assignment_updates (id)');
    }

    /**
     * Officers' documents stay on record as old files, so they are not mistaken for the letter.
     */
    public function down(): void
    {
        $this->db->query('UPDATE attachments SET replaced_at = created_at WHERE assignment_update_id IS NOT NULL');
        $this->db->query('ALTER TABLE attachments DROP FOREIGN KEY attachments_update_fk, DROP COLUMN assignment_update_id');
        $this->forge->dropTable('assignment_updates');
    }
}
