# 企业官网内容管理系统（corporate-site-full）

基于 ThinkPHP 8 + MySQL 8.4 的企业官网，公开站服务端渲染（用 topthink/think-template 的 {extend}/{block}/{volist} 模板语法，由 app\service\PublicView 渲染），后台为 Vue 3 + Vite 5 + Element Plus 2.13.2 单页应用。

## 目录结构

```
app/                      ThinkPHP 应用
  controller/             公开站控制器（调 PublicView::fetch 渲染模板）
  controller/api/         后台 API 控制器
  service/PublicView.php  公开站模板渲染封装
  middleware/             中间件（AdminAuth、Csrf）
  model/                  模型（BaseModel 全局启用 SoftDelete）
  middleware.php          全局中间件注册
config/                   配置
  view.php                type=php（公开站不走 view()，由 PublicView 独立渲染）
database/schema.sql       MySQL 建表脚本（表均含 deleted_at；产品分类树字段见 007 迁移）
public/                   公开站入口与静态资源
  static/site.css         公开站样式（骨架注入）
  favicon.svg             站点图标
resources/admin/          后台 SPA 源码（不在 web 根下）
  index.html
  src/
  package.json
  vite.config.js
view/                     公开站 Think 模板（{extend}/{block}/{volist}）
```

## 环境要求

- PHP 8.0+（含 pdo_mysql）
- MySQL 8.4（建议 caching_sha2_password 认证）
- Node.js 18+（仅构建后台）
- Composer（安装 ThinkPHP 8 / think-template / think-orm 依赖）

## 安装步骤

1. 安装 PHP 依赖（含 think-template）：

   ```bash
   composer install
   ```

2. 创建数据库并导入表结构：

   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS corporate_site DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p corporate_site < database/schema.sql
   ```

3. 创建应用用户并授权（认证插件用 caching_sha2_password，适配 MySQL 8.4）：

   ```sql
   CREATE USER IF NOT EXISTS 'corporate_app'@'127.0.0.1' IDENTIFIED WITH caching_sha2_password BY '换成你自己的密码';
   GRANT ALL PRIVILEGES ON corporate_site.* TO 'corporate_app'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```

4. 复制环境文件并填写本地数据库密码（**必须是 DB_* 扁平变量，不要用 [DATABASE] 段式**）：

   ```bash
   cp .env.example .env
   ```

   编辑 `.env`：

   ```ini
   APP_DEBUG = true
   DB_TYPE = mysql
   DB_HOST = 127.0.0.1
   DB_NAME = corporate_site
   DB_USER = corporate_app
   DB_PASSWORD = 你上面设置的密码
   DB_PORT = 3306
   DB_CHARSET = utf8mb4
   ```

   `prefix` 不用写，config/database.php 固定为 `yc_`。不要提交 `.env`。

5. 构建后台 SPA：

   ```bash
   cd resources/admin
   npm install
   npm run build
   ```

   构建输出到 `public/admin/dist`。构建后 `public/admin` 下应只有 `dist`。

6. 创建首个管理员（一次性本地 CLI，隐藏密码输入）：

   ```bash
   php think admin:bootstrap
   ```

   按提示输入用户名和密码。密码使用 PHP `password_hash` 存储，不会打印或记录。

7. 启动开发服务器：

   ```bash
   php think run
   ```

   公开站：`http://127.0.0.1:8000/`
   后台：`http://127.0.0.1:8000/admin/`

## 产品分类树（2026-12-06）

- 产品分类最多三级，列表、编辑与产品表单显示完整路径；产品只挂启用叶子分类。
- 分类表新增 `parent_id` / `level` / `path`，产品表新增 `category_id` / `ancestor_ids`；保存产品时同时写入分类名称、分类 id 与祖先链。
- 父级选择排除自身和后代；删除仍有子分类的父级、删除仍被产品引用的叶子分类都会被拒绝。
- 迁移文件为 `database/migrations/007_product_category_tree.sql`；已应用环境会记录在 `database/migrations/applied.log`，不要修改已应用的 `006_product_categories.sql`。
- 新环境按正常安装流程执行 `php think migrate`，迁移完毕后重新登录后台查看“产品分类 / 产品管理”。

## 说明

- 公开站只展示已发布新闻、在售产品、已发布案例。
- 后台 API 位于 `/api/admin`，除登录/登出/CSRF 外均需认证。
- 状态变更请求需携带 CSRF token（请求头 `X-CSRF-Token`）。
- 未提供自助注册。
- 未包含锁文件、node_modules、vendor、构建产物或部署配置。
- 本文只描述安装与使用；实际命令与数据库连接需在对应环境按上述步骤执行。本地验收时 007 迁移已应用，换环境请重新执行 `php think migrate`。
- 若 ThinkPHP 8 的某些目录/API 约定与本文不一致，请以官方文档为准。
