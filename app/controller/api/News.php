<?php
declare(strict_types=1);

namespace app\controller\api;

use app\service\NewsService;
use app\service\OperationLogger;
use app\validate\NewsValidate;

class News extends \app\BaseController
{
    private NewsService $service;

    public function __construct()
    {
        $this->service = new NewsService();
    }

    public function index()
    {
        return $this->success($this->service->paginate(request()->param()));
    }

    public function show($id)
    {
        return $this->success($this->service->find((int) $id));
    }

    public function store()
    {
        $data = request()->param();
        (new NewsValidate())->goCheck($data);
        $payload = $this->payload($data, null);
        $id = $this->service->transaction(fn () => $this->service->create($payload));
        OperationLogger::log(request(), 'news.create', 'news', (int) $id, ['title' => $payload['title']]);

        return $this->success(['id' => $id]);
    }

    public function update($id)
    {
        $data = request()->param();
        (new NewsValidate())->goCheck($data);
        $existing = $this->service->find((int) $id);
        $current = is_array($existing) ? ($existing['published_at'] ?? null) : null;
        $payload = $this->payload($data, $current);
        $payload['updated_at'] = date('Y-m-d H:i:s');
        $this->service->transaction(fn () => $this->service->update((int) $id, $payload));
        OperationLogger::log(request(), 'news.update', 'news', (int) $id, ['title' => $payload['title']]);

        return $this->success(null, 'ok');
    }

    public function delete($id)
    {
        $this->service->transaction(fn () => $this->service->softDelete((int) $id));
        OperationLogger::log(request(), 'news.delete', 'news', (int) $id, ['id' => (int) $id]);

        return $this->success(null, 'ok');
    }

    private function payload(array $data, $currentPublishedAt = null): array
    {
        $status = (string) ($data['status'] ?? 'draft');

        return [
            'title'        => (string) ($data['title'] ?? ''),
            'category_id'  => (int) ($data['category_id'] ?? 0),
            'summary'      => (string) ($data['summary'] ?? ''),
            'cover_image'  => (string) ($data['cover_image'] ?? ''),
            'content'      => (string) ($data['content'] ?? ''),
            'status'       => $status,
            'published_at' => $this->service->publishTime($status, ['published'], $currentPublishedAt),
            'created_at'   => date('Y-m-d H:i:s'),
        ];
    }
}
