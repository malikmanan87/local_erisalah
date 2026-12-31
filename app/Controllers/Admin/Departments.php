<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\DepartmentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class Departments extends BaseController
{
    public function index(): string
    {
        return view('admin/departments/index', [
            'title'       => lang('App.departments.title'),
            'departments' => model(DepartmentModel::class)->withStaffCounts(),
        ]);
    }

    public function create(): string
    {
        return $this->form(lang('App.departments.register'), null);
    }

    public function store(): RedirectResponse
    {
        return $this->save(null);
    }

    public function edit(string $id): string
    {
        return $this->form(lang('App.departments.edit'), $this->findOrFail($id));
    }

    public function update(string $id): RedirectResponse
    {
        return $this->save($this->findOrFail($id));
    }

    public function toggle(string $id): RedirectResponse
    {
        $department = $this->findOrFail($id);
        $active     = ! $department['is_active'];

        model(DepartmentModel::class)->update($department['id'], ['is_active' => (int) $active]);
        $this->audit($active ? 'department_activated' : 'department_deactivated', (int) $department['id']);

        return redirect()->to(site_url('admin/departments'))
            ->with('message', lang($active ? 'App.common.activated' : 'App.common.deactivated', [$department['name']]));
    }

    /**
     * @param array<string, mixed>|null $department
     */
    private function form(string $title, ?array $department): string
    {
        return view('admin/departments/form', ['title' => $title, 'department' => $department]);
    }

    /**
     * @param array<string, mixed>|null $department
     */
    private function save(?array $department): RedirectResponse
    {
        $model = model(DepartmentModel::class);
        $data  = ['code' => mb_strtoupper($this->postText('code')), 'name' => $this->postText('name')];
        $saved = $department === null
            ? $model->register($data, service('systemSettings')->forNewDepartment())
            : $model->update($department['id'], $data + ['id' => $department['id']]);

        if ($saved === false) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        $id = $department === null ? (int) $saved : (int) $department['id'];
        $this->audit($department === null ? 'department_created' : 'department_updated', $id, $data);

        return redirect()->to(site_url('admin/departments'))->with('message', lang('App.common.saved', [$data['name']]));
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        return model(DepartmentModel::class)->find((int) $id) ?? throw PageNotFoundException::forPageNotFound();
    }

    /**
     * @param array<string, mixed> $details
     */
    private function audit(string $action, int $id, array $details = []): void
    {
        model(AuditLogModel::class)->record($action, service('currentUser')->get(), 'department', $id, $details);
    }
}
