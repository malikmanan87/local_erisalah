<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            // Null only for super admins, who belong to no department.
            'department_id'        => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'name'                 => ['type' => 'VARCHAR', 'constraint' => 150],
            'username'             => ['type' => 'VARCHAR', 'constraint' => 50],
            'email'                => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'password_hash'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'                 => ['type' => 'VARCHAR', 'constraint' => 30],
            'is_active'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'must_change_password' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            // Null until the user picks a language.
            'locale'               => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => true],
            'last_login_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->addUniqueKey('email');
        $this->forge->addKey(['department_id', 'role']);
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('users', false, ['ENGINE' => 'InnoDB']);
    }

    public function down(): void
    {
        $this->forge->dropTable('users');
    }
}
