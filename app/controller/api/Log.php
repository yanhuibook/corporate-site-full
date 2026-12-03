<?php
declare(strict_types=1);

namespace app\controller\api;

use app\BaseController;
use think\facade\Db;
use think\Response;

class Log extends BaseController
{
    public function index(): Response
    {
        $query = Db::name('operation_logs')->alias('l')
            ->leftJoin('admins a', 'a.id = l.admin_id')
            ->field('l.*, a.username AS admin_username')
            ->whereNull('l.deleted_at');

        $keyword = trim((string) request()->get('keyword', ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->whereLike('l.action', '%' . $keyword . '%')
                    ->whereOr('l.detail', 'like', '%' . $keyword . '%')
                    ->whereOr('a.username', 'like', '%' . $keyword . '%');
            });
        }

        $action = trim((string) request()->get('action', ''));
        if ($action !== '') {
            $query->whereLike('l.action', '%' . $action . '%');
        }

        $adminId = (int) request()->get('admin_id', 0);
        if ($adminId > 0) {
            $query->where('l.admin_id', $adminId);
        }

        $start = trim((string) request()->get('start_date', ''));
        if ($start !== '') {
            $query->where('l.created_at', '>=', $start . ' 00:00:00');
        }
        $end = trim((string) request()->get('end_date', ''));
        if ($end !== '') {
            $query->where('l.created_at', '<=', $end . ' 23:59:59');
        }

        $query->order('l.id', 'desc');
        $data = $this->paginate($query, 10);
        foreach ($data['list'] as &$row) {
            $detail = json_decode((string) ($row['detail'] ?? ''), true);
            $row['detail_text'] = is_array($detail) ? implode('，', array_map('strval', array_values($detail))) : (string) ($row['detail'] ?? '');
        }
        unset($row);

        return $this->success($data);
    }
}
