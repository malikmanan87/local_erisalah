<?php

namespace App\Libraries;

use App\Enums\Role;
use App\Models\UserModel;

/**
 * The logged-in user for this request. Filled by AuthFilter, which reloads it from the
 * database each time so that a deactivated account loses access at once.
 */
class CurrentUser
{
    /**
     * @var array<string, mixed>|null
     */
    private ?array $user = null;

    /**
     * @param array<string, mixed>|null $user
     */
    public function set(?array $user): void
    {
        $this->user = $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(): ?array
    {
        return $this->user;
    }

    public function id(): ?int
    {
        return $this->user === null ? null : (int) $this->user['id'];
    }

    /**
     * An officer who acts as head is both.
     */
    public function is(Role ...$roles): bool
    {
        return $this->user !== null && (in_array(Role::from($this->user['role']), $roles, true)
            || ($this->isActing() && in_array(Role::DepartmentHead, $roles, true)));
    }

    public function isActing(): bool
    {
        return $this->user !== null && UserModel::isActing($this->user);
    }
}
