<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryToRecipients extends Migration
{
    public function up(): void
    {
        // The status stays null for outside recipients and until the letter is sent.
        $this->db->query('ALTER TABLE letter_recipients
            ADD COLUMN status VARCHAR(10) NULL,
            ADD COLUMN reject_reason VARCHAR(500) NULL,
            ADD COLUMN incoming_letter_id INT UNSIGNED NULL,
            ADD COLUMN handled_by INT UNSIGNED NULL,
            ADD COLUMN handled_at DATETIME NULL,
            ADD KEY recipients_inbox (status, department_id),
            ADD UNIQUE KEY recipients_incoming (incoming_letter_id),
            ADD CONSTRAINT recipients_incoming_fk FOREIGN KEY (incoming_letter_id) REFERENCES letters (id),
            ADD CONSTRAINT recipients_handled_by_fk FOREIGN KEY (handled_by) REFERENCES users (id)');
    }

    /**
     * Letters that were received stay as ordinary incoming letters.
     */
    public function down(): void
    {
        $this->db->query('ALTER TABLE letter_recipients
            DROP FOREIGN KEY recipients_incoming_fk,
            DROP FOREIGN KEY recipients_handled_by_fk,
            DROP INDEX recipients_inbox,
            DROP INDEX recipients_incoming,
            DROP COLUMN status,
            DROP COLUMN reject_reason,
            DROP COLUMN incoming_letter_id,
            DROP COLUMN handled_by,
            DROP COLUMN handled_at');
    }
}
