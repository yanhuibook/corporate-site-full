import { createRouter, createWebHistory } from 'vue-router';
import { Odometer, Document, Files, FolderOpened, Goods, Lock, Picture, Setting, Tickets, Tools, User } from '@element-plus/icons-vue';
import { me } from './api/auth.api';
import { setCsrfToken } from './utils/request';
import { firstAllowedAdminPath, setCurrentAdmin } from './utils/admin';

const routes = [
  { path: '/admin/login', component: () => import('./views/Login.vue'), meta: { public: true } },
  {
    path: '/admin',
    component: () => import('./layouts/AdminLayout.vue'),
    children: [
      { path: '', meta: { hidden: true } },
      { path: 'dashboard', component: () => import('./views/dashboard/index.vue'), meta: { title: '仪表盘', icon: Odometer, node: 'dashboard/index' } },
      { path: 'news', component: () => import('./views/news/index.vue'), meta: { title: '新闻管理', icon: Document, group: '内容管理', node: 'news/index' } },
      { path: 'news/create', component: () => import('./views/news/form.vue'), meta: { title: '新增新闻', hidden: true } },
      { path: 'news/edit/:id', component: () => import('./views/news/form.vue'), meta: { title: '编辑新闻', hidden: true } },
      { path: 'categories', component: () => import('./views/categories/index.vue'), meta: { title: '新闻分类', icon: Files, group: '内容管理', node: 'news_category/index' } },
      { path: 'product-categories', component: () => import('./views/product-categories/index.vue'), meta: { title: '产品分类', icon: Files, group: '内容管理', node: 'product_category/index' } },
      { path: 'products', component: () => import('./views/products/index.vue'), meta: { title: '产品管理', icon: Goods, group: '内容管理', node: 'product/index' } },
      { path: 'products/create', component: () => import('./views/products/form.vue'), meta: { title: '新增产品', hidden: true } },
      { path: 'products/edit/:id', component: () => import('./views/products/form.vue'), meta: { title: '编辑产品', hidden: true } },
      { path: 'cases', component: () => import('./views/cases/index.vue'), meta: { title: '案例管理', icon: Picture, group: '内容管理', node: 'case_controller/index' } },
      { path: 'pages', component: () => import('./views/pages/index.vue'), meta: { title: '页面管理', icon: Document, group: '内容管理', node: 'pages/index' } },
      { path: 'files', component: () => import('./views/files/index.vue'), meta: { title: '文件管理', icon: FolderOpened, node: 'file/index' } },
      { path: 'settings', component: () => import('./views/settings/index.vue'), meta: { title: '站点设置', icon: Tools, node: 'settings/index' } },
      { path: 'system-settings', component: () => import('./views/system-settings/index.vue'), meta: { title: '系统设置', icon: Setting, node: 'system_settings/index' } },
      { path: 'users', component: () => import('./views/users/index.vue'), meta: { title: '用户管理', icon: User, node: 'user/index' } },
      { path: 'roles', component: () => import('./views/roles/index.vue'), meta: { title: '角色管理', icon: Lock, node: 'role/index' } },
      { path: 'profile', component: () => import('./views/profile/index.vue'), meta: { title: '用户中心', icon: User } },
      { path: 'logs', component: () => import('./views/logs/index.vue'), meta: { title: '日志管理', icon: Tickets, node: 'log/index' } }
    ]
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

router.beforeEach(async (to) => {
  if (to.meta.public) return true;
  try {
    const res = await me();
    setCsrfToken(res.data?.csrf_token);
    setCurrentAdmin(res.data?.admin);
    if (to.path === '/admin' || to.path === '/admin/') {
      return firstAllowedAdminPath(routes);
    }
    return true;
  } catch (e) {
    return '/admin/login';
  }
});

export default router;
