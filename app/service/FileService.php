<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ApiException;
use app\support\ApiCode;
use think\facade\App;
use think\facade\Db;
use think\file\UploadedFile;

/**
 * 统一文件资源库：图片、视频、音频、文档共用一套上传、入库与删除检查。
 */
class FileService extends ContentService
{
    protected string $table = 'files';
    protected string $alias = 'f';

    private const CATEGORIES = [
        'image' => [
            'label' => '图片',
            'dir' => 'images',
            'ext' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'mime' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
            'max_size' => 5242880,
            'accept' => '.jpg,.jpeg,.png,.gif,.webp,image/*',
        ],
        'video' => [
            'label' => '视频',
            'dir' => 'videos',
            'ext' => ['mp4'],
            'mime' => ['video/mp4'],
            'max_size' => 104857600,
            'accept' => '.mp4,video/mp4',
        ],
        'audio' => [
            'label' => '音频',
            'dir' => 'audios',
            'ext' => ['mp3'],
            'mime' => ['audio/mpeg', 'audio/mp3'],
            'max_size' => 20971520,
            'accept' => '.mp3,audio/mpeg',
        ],
        'document' => [
            'label' => '文档',
            'dir' => 'documents',
            'ext' => ['txt', 'docx', 'xlsx', 'pdf'],
            'mime' => [
                'text/plain',
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'max_size' => 20971520,
            'accept' => '.txt,.docx,.xlsx,.pdf',
        ],
    ];

    protected array $filterRules = [
        'keyword'  => ['field' => 'f.original_name', 'type' => 'like'],
        'category' => ['field' => 'f.category', 'type' => 'enum', 'values' => ['image', 'video', 'audio', 'document']],
        'ext'      => ['field' => 'f.ext', 'type' => 'eq'],
    ];

    protected array $sortRules = [
        'id'         => 'f.id',
        'created_at' => 'f.created_at',
        'size'       => 'f.size',
    ];

    protected string $defaultSort = 'f.id desc';

    /** @return array<int, array<string, mixed>> */
    public function categories(): array
    {
        return SystemSettingsService::categoryOptions();
    }

    /** @return array<string, mixed> */
    public function upload($file, string $category, int $uploaderId): array
    {
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            throw ApiException::param('请选择有效的上传文件');
        }

        $global = SystemSettingsService::all()[SystemSettingsService::KEY_UPLOAD_GLOBAL];
        if (!$global['enabled']) {
            throw ApiException::param('系统已关闭文件上传');
        }

        $originalName = $this->originalName($file);
        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        $category = $this->resolveCategory($category, $ext);
        $config = SystemSettingsService::categoryConfig($category);
        if (!$config) {
            throw ApiException::param('文件分类已停用：' . $category);
        }

        if (!in_array($ext, $config['formats'], true)) {
            throw ApiException::param(sprintf('%s仅支持：%s', $config['label'], implode('、', $config['formats'])));
        }

        $mime = $this->normalizeMime((string) $file->getMime());
        $expectedMime = SystemSettingsService::mimeForExt($category, $ext);
        if ($expectedMime === '' || $mime !== $expectedMime) {
            throw ApiException::param('文件类型与扩展名不匹配：' . ($mime !== '' ? $mime : '未知类型'));
        }

        $maxSize = min((int) $config['max_size'], (int) $global['max_file_size_mb'] * 1048576);
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxSize) {
            throw ApiException::param(sprintf('文件大小需在 1B 到 %s 之间', $this->humanSize($maxSize)));
        }

        $hash = md5_file($file->getRealPath());
        if ($hash === false) {
            throw ApiException::param('无法读取文件内容');
        }

        if ($global['hash_dedupe']) {
            $existing = Db::name($this->table)->where('hash', $hash)->whereNull('deleted_at')->find();
            if ($existing) {
                return $existing->toArray();
            }
        }

        $date = date('Ymd');
        $relativeDir = 'uploads/' . $config['dir'] . '/' . $date;
        $absoluteDir = App::getRootPath() . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
            throw ApiException::business('创建上传目录失败');
        }

        $savedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $moved = $file->move($absoluteDir, $savedName);
        if (!$moved) {
            throw ApiException::business('文件保存失败');
        }

        $width = 0;
        $height = 0;
        if ($category === 'image') {
            $info = @getimagesize($absoluteDir . DIRECTORY_SEPARATOR . $savedName);
            if (is_array($info)) {
                $width = (int) ($info[0] ?? 0);
                $height = (int) ($info[1] ?? 0);
            }
        }

        $path = $relativeDir . '/' . $savedName;
        $data = [
            'category' => $category,
            'original_name' => mb_substr($originalName, 0, 255),
            'saved_name' => $savedName,
            'path' => $path,
            'url' => '/' . $path,
            'mime' => $mime,
            'ext' => $ext,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'hash' => $hash,
            'uploader_id' => $uploaderId,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $id = (int) Db::name($this->table)->insertGetId($data);
        $data['id'] = $id;

        return $data;
    }

    public function delete(int $id): int
    {
        $row = $this->find($id);
        if (!$row) {
            throw ApiException::notFound('文件不存在');
        }

        $url = (string) ($row['url'] ?? '');
        if ($url !== '' && $this->isReferenced($url)) {
            throw ApiException::business('该文件已被正文或封面引用，不能删除');
        }

        $affected = $this->softDelete($id);
        $path = (string) ($row['path'] ?? '');
        if ($path !== '') {
            $absolute = App::getRootPath() . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (is_file($absolute)) {
                @unlink($absolute);
            }
        }

        return $affected;
    }

    private function resolveCategory(string $category, string $ext): string
    {
        $options = SystemSettingsService::categoryOptions();
        $category = trim($category);
        if ($category !== '') {
            foreach ($options as $option) {
                if ($option['value'] === $category) {
                    return $category;
                }
            }
            throw ApiException::param('文件分类不存在或已停用：' . $category);
        }

        foreach ($options as $option) {
            if (in_array($ext, $option['formats'], true)) {
                return $option['value'];
            }
        }

        throw ApiException::param('不支持的文件类型：' . ($ext !== '' ? $ext : '未知'));
    }

    private function originalName(UploadedFile $file): string
    {
        $raw = str_replace('\\', '/', (string) $file->getOriginalName());
        $name = basename($raw);
        if ($name === '' || $name === '.' || $name === '..') {
            throw ApiException::param('文件名不合法');
        }

        return $name;
    }

    private function normalizeMime(string $mime): string
    {
        $mime = strtolower(trim($mime));
        if ($mime === '') {
            return '';
        }

        return strtok($mime, ';') ?: '';
    }

    private function isReferenced(string $url): bool
    {
        foreach (['news', 'products', 'cases'] as $table) {
            $cover = (int) Db::name($table)
                ->whereNull('deleted_at')
                ->where('cover_image', $url)
                ->count();
            if ($cover > 0) {
                return true;
            }

            $content = (int) Db::name($table)
                ->whereNull('deleted_at')
                ->where('content', 'like', '%' . $url . '%')
                ->count();
            if ($content > 0) {
                return true;
            }
        }

        return false;
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return rtrim(rtrim(number_format($bytes / 1048576, 1), '0'), '.') . 'MB';
        }

        return rtrim(rtrim(number_format($bytes / 1024, 1), '0'), '.') . 'KB';
    }
}
