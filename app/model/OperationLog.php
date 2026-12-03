<?php
declare(strict_types=1);

namespace app\model;

class OperationLog extends BaseModel
{
    protected $name = 'operation_logs';

    protected $type = ['id' => 'integer', 'admin_id' => 'integer', 'target_id' => 'integer'];
}
