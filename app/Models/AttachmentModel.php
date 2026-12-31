<?php

namespace App\Models;

use CodeIgniter\Model;

class AttachmentModel extends Model
{
    protected $table         = 'attachments';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'letter_id', 'assignment_update_id', 'original_name', 'stored_name', 'size', 'sha256', 'uploaded_by', 'created_at', 'replaced_at',
    ];
}
