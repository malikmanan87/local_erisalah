<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddParentToAssignments extends Migration
{
    public function up(): void
    {
        // The assignment of the officer who passed the work on. Null when the head assigned it.
        $this->db->query('ALTER TABLE letter_assignments
            ADD COLUMN parent_id INT UNSIGNED NULL AFTER letter_id,
            ADD CONSTRAINT letter_assignments_parent_fk FOREIGN KEY (parent_id) REFERENCES letter_assignments (id)');
    }

    /**
     * Without this change only officers can report, so what viewers still had to do is closed.
     */
    public function down(): void
    {
        $this->db->query("UPDATE letter_assignments a JOIN users u ON u.id = a.officer_id
            SET a.status = 'completed', a.completed_at = NOW() WHERE u.role = 'viewer' AND a.status <> 'completed'");
        $this->db->query('ALTER TABLE letter_assignments DROP FOREIGN KEY letter_assignments_parent_fk, DROP COLUMN parent_id');
    }
}
