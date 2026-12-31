<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPublicTokenToLetters extends Migration
{
    public function up(): void
    {
        // Part of the link in a QR code. Empty until a label is made for the letter.
        $this->db->query('ALTER TABLE letters
            ADD COLUMN public_token CHAR(20) CHARACTER SET ascii COLLATE ascii_bin NULL,
            ADD UNIQUE KEY letters_public_token (public_token)');
    }

    public function down(): void
    {
        $this->db->query('ALTER TABLE letters DROP KEY letters_public_token, DROP COLUMN public_token');
    }
}
