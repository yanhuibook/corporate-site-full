<?php
declare(strict_types=1);

use app\controller\About;
use app\controller\AdminEntry;
use app\controller\CaseController;
use app\controller\Contact;
use app\controller\Index;
use app\controller\News as PublicNews;
use app\controller\Product as PublicProduct;
use app\controller\api\Auth;
use app\controller\api\CaseController as ApiCase;
use app\controller\api\Dashboard;
use app\controller\api\File as ApiFile;
use app\controller\api\Log as ApiLog;
use app\controller\api\News as ApiNews;
use app\controller\api\NewsCategory;
use app\controller\api\Pages as ApiPages;
use app\controller\api\Product as ApiProduct;
use app\controller\api\ProductCategory as ApiProductCategory;
use app\controller\api\Role as ApiRole;
use app\controller\api\Settings;
use app\controller\api\SystemSettings;
use app\controller\api\User as ApiUser;
use app\middleware\AdminAuth;
use think\facade\Route;

Route::get('/', [Index::class, 'index']);
Route::get('/news', [PublicNews::class, 'index']);
Route::get('/news/<id>', [PublicNews::class, 'read']);
Route::get('/products', [PublicProduct::class, 'index']);
Route::get('/products/<id>', [PublicProduct::class, 'read']);
Route::get('/cases', [CaseController::class, 'index']);
Route::get('/cases/<id>', [CaseController::class, 'read']);
Route::get('/about', [About::class, 'index'])->completeMatch();
Route::get('/about/<code>', [About::class, 'section'])->pattern(['code' => '[a-z0-9][a-z0-9-]*'])->completeMatch();
Route::get('/contact', [Contact::class, 'index'])->completeMatch();
Route::get('/contact/<code>', [Contact::class, 'section'])->pattern(['code' => '[a-z0-9][a-z0-9-]*'])->completeMatch();

Route::get('/admin/login', [AdminEntry::class, 'index']);
Route::get('/admin/<path>', [AdminEntry::class, 'index'])->pattern(['path' => '.*']);

Route::post('api/admin/login', [Auth::class, 'login']);
Route::post('api/admin/logout', [Auth::class, 'logout']);
Route::get('api/admin/csrf', [Auth::class, 'csrf']);

Route::group('api/admin', function () {
    Route::get('me', [Auth::class, 'me']);
    Route::post('profile/password', [Auth::class, 'changePassword']);
    Route::get('dashboard', [Dashboard::class, 'index']);

    Route::get('news', [ApiNews::class, 'index']);
    Route::post('news', [ApiNews::class, 'store']);
    Route::get('news/<id>', [ApiNews::class, 'show']);
    Route::put('news/<id>', [ApiNews::class, 'update']);
    Route::delete('news/<id>', [ApiNews::class, 'delete']);

    Route::get('news-categories', [NewsCategory::class, 'index']);
    Route::post('news-categories', [NewsCategory::class, 'store']);
    Route::put('news-categories/<id>', [NewsCategory::class, 'update']);
    Route::delete('news-categories/<id>', [NewsCategory::class, 'delete']);

    Route::get('product-categories', [ApiProductCategory::class, 'index']);
    Route::get('product-categories/options', [ApiProductCategory::class, 'options']);
    Route::post('product-categories', [ApiProductCategory::class, 'store']);
    Route::put('product-categories/<id>', [ApiProductCategory::class, 'update']);
    Route::delete('product-categories/<id>', [ApiProductCategory::class, 'delete']);

    Route::get('products', [ApiProduct::class, 'index']);
    Route::post('products', [ApiProduct::class, 'store']);
    Route::get('products/<id>', [ApiProduct::class, 'show']);
    Route::put('products/<id>', [ApiProduct::class, 'update']);
    Route::delete('products/<id>', [ApiProduct::class, 'delete']);

    Route::get('cases', [ApiCase::class, 'index']);
    Route::post('cases', [ApiCase::class, 'store']);
    Route::get('cases/<id>', [ApiCase::class, 'show']);
    Route::put('cases/<id>', [ApiCase::class, 'update']);
    Route::delete('cases/<id>', [ApiCase::class, 'delete']);

    Route::get('files', [ApiFile::class, 'index']);
    Route::get('files/categories', [ApiFile::class, 'categories']);
    Route::post('files/upload', [ApiFile::class, 'upload']);
    Route::get('files/<id>', [ApiFile::class, 'show']);
    Route::delete('files/<id>', [ApiFile::class, 'delete']);

    Route::get('settings', [Settings::class, 'index']);
    Route::post('settings', [Settings::class, 'save']);

    Route::get('pages', [ApiPages::class, 'index']);
    Route::post('pages', [ApiPages::class, 'save']);

    Route::get('system-settings', [SystemSettings::class, 'index']);
    Route::get('system-settings/upload', [SystemSettings::class, 'upload']);
    Route::post('system-settings', [SystemSettings::class, 'save']);

    Route::get('users', [ApiUser::class, 'index']);
    Route::get('roles', [ApiRole::class, 'index']);
    Route::get('roles/menus', [ApiRole::class, 'menus']);
    Route::post('roles', [ApiRole::class, 'store']);
    Route::put('roles/<id>', [ApiRole::class, 'update']);
    Route::delete('roles/<id>', [ApiRole::class, 'delete']);
    Route::put('roles/<id>/menus', [ApiRole::class, 'assignMenus']);
    Route::post('users', [ApiUser::class, 'store']);
    Route::put('users/<id>', [ApiUser::class, 'update']);
    Route::post('users/<id>/password', [ApiUser::class, 'resetPassword']);
    Route::delete('users/<id>', [ApiUser::class, 'delete']);

    Route::get('logs', [ApiLog::class, 'index']);
})->middleware([AdminAuth::class])->completeMatch();
