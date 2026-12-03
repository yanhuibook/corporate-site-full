<?php

namespace app\model;

use think\Model;

class CaseModel extends Model
{
    protected $name = 'cases';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';
}
