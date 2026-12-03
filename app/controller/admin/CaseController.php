<?php

namespace app\controller\admin;

use app\model\CaseModel;
use think\Request;

class CaseController
{
    public function index(Request $request)
    {
        $page = max(1, (int) $request->get('page', 1));
        $pageSize = min(100, max(1, (int) $request->get('page_size', 10)));
        $keyword = trim((string) $request->get('keyword', ''));

        $query = CaseModel::order('id', 'desc');
        if ($keyword !== '') {
            $query->whereLike('title', '%' . $keyword . '%');
        }
        $total = $query->count();
        $list = $query->page($page, $pageSize)->select()->toArray();

        return json(['code' => 0, 'data' => ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize]]);
    }

    public function read($id)
    {
        $case = CaseModel::find((int) $id);
        if (!$case) {
            return json(['code' => 404, 'message' => '案例不存在'], 404);
        }
        return json(['code' => 0, 'data' => $case]);
    }

    public function save(Request $request)
    {
        $data = $this->validateData($request);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        $case = CaseModel::create($data);
        return json(['code' => 0, 'data' => $case]);
    }

    public function update(Request $request, $id)
    {
        $case = CaseModel::find((int) $id);
        if (!$case) {
            return json(['code' => 404, 'message' => '案例不存在'], 404);
        }
        $data = $this->validateData($request);
        if (isset($data['error'])) {
            return json(['code' => 422, 'message' => $data['error']], 422);
        }
        $case->save($data);
        return json(['code' => 0, 'data' => $case]);
    }

    public function delete($id)
    {
        $case = CaseModel::find((int) $id);
        if (!$case) {
            return json(['code' => 404, 'message' => '案例不存在'], 404);
        }
        $case->delete();
        return json(['code' => 0]);
    }

    private function validateData(Request $request): array
    {
        $title = trim((string) $request->post('title', ''));
        if ($title === '') {
            return ['error' => '案例标题不能为空'];
        }
        $status = (string) $request->post('status', 'published');
        if (!in_array($status, ['published', 'draft'], true)) {
            return ['error' => '状态不合法'];
        }
        return [
            'title' => $title,
            'client' => (string) $request->post('client', ''),
            'summary' => (string) $request->post('summary', ''),
            'content' => (string) $request->post('content', ''),
            'cover_image' => (string) $request->post('cover_image', ''),
            'status' => $status,
            'featured' => (int) $request->post('featured', 0) ? 1 : 0,
            'published_at' => $request->post('published_at') ?: date('Y-m-d H:i:s'),
        ];
    }
}
