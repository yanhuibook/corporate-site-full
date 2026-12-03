<?php

namespace app\controller\admin;

use app\model\News;
use think\Request;

class NewsController
{
    public function index(Request $request)
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageSize = min(100, max(1, (int) $request->get('page_size', 10)));
        $keyword = trim((string) $request->get('keyword', ''));

        $query = News::order('id', 'desc');
        if ($keyword !== '') {
            $query->whereLike('title', '%' . $keyword . '%');
        }
        $total = $query->count();
        $list = $query->page($page, $pageSize)->select()->toArray();

        return json(['code' => 0, 'data' => ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize]]);
    }

    public function read($id)
    {
        $news = News::find((int) $id);
        if (!$news) {
            return json(['code' => 404, 'message' => '新闻不存在'], 404);
        }
        return json(['code' => 0, 'data' => $news]);
    }

    public function save(Request $request)
    {
        $data = $this->validateData($request);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        $news = News::create($data);
        return json(['code' => 0, 'data' => $news]);
    }

    public function update(Request $request, $id)
    {
        $news = News::find((int) $id);
        if (!$news) {
            return json(['code' => 404, 'message' => '新闻不存在'], 404);
        }
        $data = $this->validateData($request);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        $news->save($data);
        return json(['code' => 0, 'data' => $news]);
    }

    public function delete($id)
    {
        $news = News::find((int) $id);
        if (!$news) {
            return json(['code' => 404, 'message' => '新闻不存在'], 404);
        }
        $news->delete();
        return json(['code' => 0]);
    }

    private function validateData(Request $request): array
    {
        $title = trim((string) $request->post('title', ''));
        if ($title === '') {
            return ['error' => '标题不能为空'];
        }
        $status = (string) $request->post('status', 'published');
        if (!in_array($status, ['published', 'draft'], true)) {
            return ['error' => '状态不合法'];
        }
        return [
            'title' => $title,
            'category_id' => (int) $request->post('category_id', 0),
            'summary' => (string) $request->post('summary', ''),
            'content' => (string) $request->post('content', ''),
            'cover_image' => (string) $request->post('cover_image', ''),
            'status' => $status,
            'published_at' => $request->post('published_at') ?: date('Y-m-d H:i:s'),
        ];
    }
}
