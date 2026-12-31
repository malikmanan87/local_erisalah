<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSystemSettingsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            // Always 1: the whole system shares one row.
            'id'                => ['type' => 'TINYINT', 'unsigned' => true],
            'organization_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            'logo_file'         => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => ''],
            'default_locale'    => ['type' => 'VARCHAR', 'constraint' => 5],
            'max_file_mb'       => ['type' => 'SMALLINT', 'unsigned' => true],
            // Copied to a department when it is registered.
            'incoming_format'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'outgoing_format'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'reference_format'  => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'number_digits'     => ['type' => 'TINYINT', 'unsigned' => true],
            'restart_yearly'    => ['type' => 'TINYINT', 'constraint' => 1],
            'due_days'          => ['type' => 'SMALLINT', 'unsigned' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('system_settings', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('system_settings');
    }
}
