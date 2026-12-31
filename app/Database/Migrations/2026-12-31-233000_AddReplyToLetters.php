<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReplyToLetters extends Migration
{
    public function up(): void
    {
        // The letter this one answers. Both always belong to the same department: each side of a
        // conversation links its own copies.
        $this->db->query('ALTER TABLE letters
            ADD COLUMN reply_to_letter_id INT UNSIGNED NULL AFTER replaces_letter_id,
            ADD CONSTRAINT letters_reply_to_fk FOREIGN KEY (reply_to_letter_id) REFERENCES letters (id)');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE letters DROP FOREIGN KEY letters_reply_to_fk, DROP COLUMN reply_to_letter_id');
    }
}
