<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReviewToLetters extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('letters', [
            // Raised by every change, so that a form opened earlier cannot overwrite a newer letter.
            'version'            => ['type' => 'INT', 'unsigned' => true, 'default' => 1, 'after' => 'status'],
            'edited_in_review'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'version'],
            'reviewed_by'        => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'created_by'],
            'reviewed_at'        => ['type' => 'DATETIME', 'null' => true, 'after' => 'reviewed_by'],
            'cancel_reason'      => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true, 'after' => 'reviewed_at'],
            // The cancelled letter whose number this letter uses again.
            'replaces_letter_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'cancel_reason'],
        ]);
        // A number may repeat on cancelled letters, but only one active letter can hold it.
        $this->db->query("ALTER TABLE letters
            ADD COLUMN active_registration_no VARCHAR(40)
                GENERATED ALWAYS AS (IF(status = 'cancelled', NULL, registration_no)) STORED,
            ADD UNIQUE KEY letters_active_number (department_id, active_registration_no),
            ADD UNIQUE KEY letters_replaces (replaces_letter_id),
            DROP INDEX department_id_registration_no,
            ADD CONSTRAINT letters_reviewed_by_fk FOREIGN KEY (reviewed_by) REFERENCES users (id),
            ADD CONSTRAINT letters_replaces_fk FOREIGN KEY (replaces_letter_id) REFERENCES letters (id)");
        $this->forge->addColumn('attachments', [
            // Set when a newer PDF took its place. The old file is kept.
            'replaced_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    /**
     * The old unique key allows a number only once, so a cancelled letter whose number was
     * used again gets its id added to the number.
     */
    public function down(): void
    {
        $this->db->query("UPDATE letters old JOIN letters newer ON newer.replaces_letter_id = old.id
            SET old.registration_no = CONCAT(old.registration_no, ' #', old.id)");
        $this->db->query('ALTER TABLE letters
            ADD UNIQUE KEY department_id_registration_no (department_id, registration_no),
            DROP FOREIGN KEY letters_reviewed_by_fk,
            DROP FOREIGN KEY letters_replaces_fk,
            DROP INDEX letters_active_number,
            DROP INDEX letters_replaces,
            DROP COLUMN active_registration_no,
            DROP COLUMN version,
            DROP COLUMN edited_in_review,
            DROP COLUMN reviewed_by,
            DROP COLUMN reviewed_at,
            DROP COLUMN cancel_reason,
            DROP COLUMN replaces_letter_id');
        $this->forge->dropColumn('attachments', 'replaced_at');
    }
}
