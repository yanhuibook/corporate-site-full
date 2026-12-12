<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ApiException;
use think\facade\Db;

/**
 * 单页内容：固定根页 + 可选章节/子页。
 * 联系方式不在这里复制，仍以 yc_settings 为唯一数据源。
 */
class PageService
{
    private const ROOT_PAGES = [
        'about' => '关于我们',
        'contact' => '联系我们',
    ];

    private const VIEW_MODES = ['section', 'page'];
    private const STATUSES = ['published', 'draft'];

    private function normalize(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['parent_id'] = (int) ($row['parent_id'] ?? 0);
        $row['sort'] = (int) ($row['sort'] ?? 0);

        return $row;
    }

    private function findRecord(int $parentId, string $code): ?array
    {
        $row = Db::name('pages')
            ->where('parent_id', $parentId)
            ->where('code', $code)
            ->find();

        return $row ? $this->normalize($row) : null;
    }

    public function adminTree(): array
    {
        $rows = Db::name('pages')
            ->whereNull('deleted_at')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $roots = [];
        $children = [];
        foreach ($rows as $row) {
            $row = $this->normalize($row);
            if ($row['parent_id'] === 0) {
                $row['children'] = [];
                $roots[$row['code']] = $row;
                continue;
            }
            $children[$row['parent_id']][] = $row;
        }

        foreach ($roots as $key => $root) {
            $roots[$key]['children'] = $children[$root['id']] ?? [];
        }

        $result = [];
        foreach (array_keys(self::ROOT_PAGES) as $code) {
            if (isset($roots[$code])) {
                $result[] = $roots[$code];
            }
        }

        return $result;
    }

    public function publicRoot(string $code): ?array
    {
        if (!isset(self::ROOT_PAGES[$code])) {
            return null;
        }
        $root = Db::name('pages')
            ->whereNull('deleted_at')
            ->where('parent_id', 0)
            ->where('code', $code)
            ->where('status', 'published')
            ->find();
        if (!$root) {
            return null;
        }
        $root = $this->normalize($root);
        $root['children'] = Db::name('pages')
            ->whereNull('deleted_at')
            ->where('parent_id', $root['id'])
            ->where('status', 'published')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
        foreach ($root['children'] as &$child) {
            $child = $this->normalize($child);
        }
        unset($child);

        return $root;
    }

    public function publicChild(string $rootCode, string $childCode): ?array
    {
        $root = $this->publicRoot($rootCode);
        if (!$root) {
            return null;
        }
        foreach ($root['children'] as $child) {
            if ($child['code'] === $childCode && $child['view_mode'] === 'page') {
                $child['root_code'] = $root['code'];
                $child['root_title'] = $root['title'];

                return $child;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $payload */
    public function saveTree(array $payload): void
    {
        Db::transaction(function () use ($payload): void {
            foreach (self::ROOT_PAGES as $code => $defaultTitle) {
                $data = $payload[$code] ?? [];
                if (!is_array($data)) {
                    $data = [];
                }
                $this->saveRoot($code, $defaultTitle, $data);
            }
        });
    }

    /** @param array<string, mixed> $data */
    private function saveRoot(string $code, string $defaultTitle, array $data): void
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $title = $defaultTitle;
        }
        $status = (string) ($data['status'] ?? 'published');
        if (!in_array($status, self::STATUSES, true)) {
            $status = 'published';
        }
        $rootData = [
            'code' => $code,
            'title' => $title,
            'subtitle' => trim((string) ($data['subtitle'] ?? '')),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'content' => (string) ($data['content'] ?? ''),
            'view_mode' => 'page',
            'status' => $status,
            'sort' => max(0, (int) ($data['sort'] ?? 0)),
            'seo_title' => trim((string) ($data['seo_title'] ?? '')),
            'seo_description' => trim((string) ($data['seo_description'] ?? '')),
            'deleted_at' => null,
            'updated_at' => now(),
        ];

        $root = $this->findRecord(0, $code);
        if ($root) {
            Db::name('pages')->where('id', $root['id'])->update($rootData);
            $rootId = $root['id'];
        } else {
            $rootData['parent_id'] = 0;
            $rootData['created_at'] = now();
            $rootId = (int) Db::name('pages')->insertGetId($rootData);
        }

        $children = $data['children'] ?? [];
        if (!is_array($children)) {
            $children = [];
        }
        $keepIds = [];
        $seenCodes = [];
        foreach ($children as $child) {
            if (!is_array($child)) {
                continue;
            }
            $childCode = trim((string) ($child['code'] ?? ''));
            if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $childCode)) {
                throw ApiException::param('子页标识只能用小写字母、数字和连字符');
            }
            if (isset($seenCodes[$childCode])) {
                throw ApiException::param('子页标识不能重复：' . $childCode);
            }
            $seenCodes[$childCode] = true;
            $childTitle = trim((string) ($child['title'] ?? ''));
            if ($childTitle === '') {
                throw ApiException::param('请填写子页标题');
            }
            $viewMode = (string) ($child['view_mode'] ?? 'section');
            if (!in_array($viewMode, self::VIEW_MODES, true)) {
                throw ApiException::param('子页展示模式只能是 section 或 page');
            }
            $childStatus = (string) ($child['status'] ?? 'published');
            if (!in_array($childStatus, self::STATUSES, true)) {
                $childStatus = 'published';
            }
            $childData = [
                'parent_id' => $rootId,
                'code' => $childCode,
                'title' => $childTitle,
                'subtitle' => trim((string) ($child['subtitle'] ?? '')),
                'summary' => trim((string) ($child['summary'] ?? '')),
                'content' => (string) ($child['content'] ?? ''),
                'view_mode' => $viewMode,
                'status' => $childStatus,
                'sort' => max(0, (int) ($child['sort'] ?? 0)),
                'deleted_at' => null,
                'updated_at' => now(),
            ];

            $existing = null;
            $childId = (int) ($child['id'] ?? 0);
            if ($childId > 0) {
                $existingRow = Db::name('pages')->where('id', $childId)->where('parent_id', $rootId)->find();
                $existing = $existingRow ? $this->normalize($existingRow) : null;
            }
            if (!$existing) {
                $existing = $this->findRecord($rootId, $childCode);
            }
            if ($existing) {
                Db::name('pages')->where('id', $existing['id'])->update($childData);
                $keepIds[] = $existing['id'];
            } else {
                $childData['created_at'] = now();
                $keepIds[] = (int) Db::name('pages')->insertGetId($childData);
            }
        }

        $query = Db::name('pages')->where('parent_id', $rootId)->whereNull('deleted_at');
        if ($keepIds) {
            $query->whereNotIn('id', $keepIds);
        }
        $query->update(['deleted_at' => now(), 'updated_at' => now()]);
    }
}
