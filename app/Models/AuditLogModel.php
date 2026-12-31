<?php

namespace App\Models;

use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table         = 'audit_logs';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'user_id', 'department_id', 'action', 'subject_type', 'subject_id', 'details', 'ip_address', 'created_at',
    ];

    /**
     * @param array<string, mixed>|null $user    Who did it; null when nobody is logged in
     * @param array<string, mixed>      $details Never put passwords or letter contents here
     */
    public function record(string $action, ?array $user, ?string $subjectType = null, ?int $subjectId = null, array $details = []): void
    {
        $request = service('request');

        $this->insert([
            'user_id'       => $user['id'] ?? null,
            'department_id' => $user['department_id'] ?? null,
            'action'        => $action,
            'subject_type'  => $subjectType,
            'subject_id'    => $subjectId,
            'details'       => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
            'ip_address'    => $request instanceof IncomingRequest ? $request->getIPAddress() : 'cli',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
