<?php
declare(strict_types=1);

namespace app\service;

use think\db\Query;
use think\facade\Db;

/**
 * 企业官网内容域服务基类：列表走 BaseService DSL，写操作统一收口。
 */
abstract class ContentService extends BaseService
{
    protected string $table = '';
    protected string $alias = '';

    public function baseQuery(): Query
    {
        return Db::name($this->table)->alias($this->alias)->whereNull($this->alias . '.deleted_at');
    }

    /** @return array{list: array<int, mixed>, total: int, page: int, page_size: int} */
    public function paginate(array $input): array
    {
        return $this->list($this->baseQuery(), $input);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        /** @var array<string, mixed>|null $row */
        $row = $this->baseQuery()->where($this->alias . '.id', $id)->find();

        return $row;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        return (int) Db::name($this->table)->insertGetId($data);
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): int
    {
        return (int) Db::name($this->table)->where('id', $id)->update($data);
    }

    /**
     * 发布态写入发布时间：草稿态清空；已发布且尚无时间时补当前时间。
     *
     * @param array<int, string> $publishedStatuses
     */
    public function publishTime($status, array $publishedStatuses, $current = null): ?string
    {
        if (!in_array((string) $status, $publishedStatuses, true)) {
            return null;
        }

        return is_blank($current) ? now() : (string) $current;
    }

    public function softDelete(int $id): int
    {
        return (int) Db::name($this->table)->where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
    }
}
