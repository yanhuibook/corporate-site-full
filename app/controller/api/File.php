<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\FileService;
use app\service\OperationLogger;

class File extends \app\BaseController
{
    private FileService $service;

    public function __construct()
    {
        $this->service = new FileService();
    }

    public function index()
    {
        return $this->success($this->service->paginate(request()->param()));
    }

    public function categories()
    {
        return $this->success(['list' => $this->service->categories()]);
    }

    public function show($id)
    {
        return $this->success($this->service->find((int) $id));
    }

    public function upload()
    {
        $category = (string) request()->param('category', '');
        $file = request()->file('file');
        $row = $this->service->upload($file, $category, $this->currentAdminId());
        OperationLogger::log(request(), 'file.upload', 'file', (int) ($row['id'] ?? 0), ['name' => $row['original_name'] ?? '', 'category' => $row['category'] ?? '']);

        return $this->success($row, '上传成功');
    }

    public function delete($id)
    {
        $this->service->delete((int) $id);
        OperationLogger::log(request(), 'file.delete', 'file', (int) $id, ['id' => (int) $id]);

        return $this->success(null, 'ok');
    }
}
