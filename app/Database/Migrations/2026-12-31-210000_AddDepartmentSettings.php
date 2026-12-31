<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDepartmentSettings extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'department_id'    => ['type' => 'INT', 'unsigned' => true],
            'incoming_format'  => ['type' => 'VARCHAR', 'constraint' => 60],
            'outgoing_format'  => ['type' => 'VARCHAR', 'constraint' => 60],
            // Empty when the department types every reference number itself.
            'reference_format' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'number_digits'    => ['type' => 'TINYINT', 'unsigned' => true],
            'restart_yearly'   => ['type' => 'TINYINT', 'constraint' => 1],
            'due_days'         => ['type' => 'SMALLINT', 'unsigned' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('department_id', true);
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('department_settings', false, ['ENGINE' => 'InnoDB']);

        // A letter keeps the format it was numbered with. The year is 0 when the series does not restart.
        $this->db->query('ALTER TABLE letters
            ADD COLUMN running_no INT UNSIGNED NULL AFTER registration_no,
            ADD COLUMN number_base VARCHAR(60) NULL AFTER running_no,
            ADD COLUMN number_year SMALLINT UNSIGNED NULL AFTER number_base,
            ADD KEY letters_number (department_id, registration_no)');
        $this->db->query("UPDATE letters SET
            running_no  = CAST(SUBSTRING_INDEX(registration_no, '/', -1) AS UNSIGNED),
            number_base = CONCAT(SUBSTRING_INDEX(registration_no, '/', 3), '/{NO}'),
            number_year = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(registration_no, '/', 3), '/', -1) AS UNSIGNED)
            WHERE registration_no REGEXP '^[A-Z0-9]+/(IN|OUT)/[0-9]{4}/[0-9]+$'");
    }

    /**
     * Letters keep their numbers. A series that did not restart goes on as this year's series.
     */
    public function down(): void
    {
        $this->db->query("DELETE FROM number_sequences WHERE direction = 'reference'");
        $this->db->query('INSERT INTO number_sequences (department_id, direction, year, last_number)
            SELECT department_id, direction, YEAR(NOW()), last_number FROM (SELECT * FROM number_sequences WHERE year = 0) AS endless
            ON DUPLICATE KEY UPDATE last_number = GREATEST(number_sequences.last_number, VALUES(last_number))');
        $this->db->query('DELETE FROM number_sequences WHERE year = 0');
        $this->db->query('ALTER TABLE letters
            DROP INDEX letters_number,
            DROP COLUMN running_no,
            DROP COLUMN number_base,
            DROP COLUMN number_year');
        $this->forge->dropTable('department_settings');
    }
}
