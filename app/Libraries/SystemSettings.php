<?php

namespace App\Libraries;

use App\Models\AuditLogModel;
use App\Models\DepartmentSettingModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Settings of the whole system. Read once per request.
 */
class SystemSettings
{
    /**
     * @var array<string, int|string>|null
     */
    private ?array $settings = null;

    public function __construct(private readonly BaseConnection $db)
    {
    }

    /**
     * @return array<string, int|string>
     */
    public function all(): array
    {
        if ($this->settings === null) {
            $row      = $this->db->table('system_settings')->where('id', 1)->get()->getRowArray() ?? [];
            $defaults = [
                'organization_name' => '', 'logo_file' => '', 'default_locale' => config('App')->defaultLocale, 'max_file_mb' => 20,
            ] + DepartmentSettingModel::DEFAULTS;

            foreach ($defaults as $name => $default) {
                $this->settings[$name] = is_int($default) ? (int) ($row[$name] ?? $default) : ($row[$name] ?? $default);
            }
        }

        return $this->settings;
    }

    public function get(string $name): int|string
    {
        return $this->all()[$name];
    }

    /**
     * What a new department starts with.
     *
     * @return array<string, int|string>
     */
    public function forNewDepartment(): array
    {
        return array_intersect_key($this->all(), DepartmentSettingModel::DEFAULTS);
    }

    /**
     * @param array<string, int|string> $settings Already validated
     * @param array<string, mixed>      $user
     */
    public function save(array $settings, array $user): void
    {
        $changes = [];

        foreach ($settings as $name => $value) {
            if ($this->get($name) !== $value) {
                $changes[$name] = [$this->get($name), $value];
            }
        }

        if ($changes === []) {
            return;
        }

        $this->db->transException(true)->transStart();
        $this->db->table('system_settings')->upsert($settings + $this->all() + ['id' => 1, 'updated_at' => date('Y-m-d H:i:s')]);
        model(AuditLogModel::class)->record('system_settings_updated', $user, 'system', null, $changes);
        $this->db->transComplete();
        $this->settings = null;
    }
}
