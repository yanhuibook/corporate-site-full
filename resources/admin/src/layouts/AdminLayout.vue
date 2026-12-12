<template>
  <el-container class="admin-layout">
    <el-aside class="admin-aside">
      <div class="admin-logo">
        <span class="admin-logo__mark">CS</span>
        <span class="admin-logo__text">企业官网后台</span>
      </div>
      <el-menu class="admin-menu" :default-active="route.path" router>
        <template v-for="item in menuRoutes" :key="item.path">
          <el-sub-menu v-if="item.children && item.children.length" :index="item.fullPath">
            <template #title>
              <el-icon><component :is="resolveMenuIcon(item)" /></el-icon>
              <span>{{ item.meta.title }}</span>
            </template>
            <el-menu-item v-for="child in item.children" :key="child.path" :index="child.fullPath">
              <span>{{ child.meta.title }}</span>
            </el-menu-item>
          </el-sub-menu>
          <el-menu-item v-else :index="item.fullPath">
            <el-icon><component :is="resolveMenuIcon(item)" /></el-icon>
            <span>{{ item.meta.title }}</span>
          </el-menu-item>
        </template>
      </el-menu>
    </el-aside>

    <el-container class="admin-main">
      <el-header class="admin-header">
        <el-breadcrumb separator="/">
          <el-breadcrumb-item>企业官网后台</el-breadcrumb-item>
          <el-breadcrumb-item>{{ route.meta.title || '页面' }}</el-breadcrumb-item>
        </el-breadcrumb>
        <div class="admin-header__right">
          <span class="admin-header__user">{{ currentAdmin.username || '管理员' }}</span>
          <el-button text @click="logout">退出登录</el-button>
        </div>
      </el-header>
      <el-main class="admin-content"><router-view /></el-main>
    </el-container>
  </el-container>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { Files } from '@element-plus/icons-vue';
import { logout as logoutApi } from '../api/auth.api';
import { clearCurrentAdmin, currentAdmin } from '../utils/admin';
import { resolveMenuIcon } from '../utils/menuIcons';

const route = useRoute();
const router = useRouter();

const menuRoutes = computed(() => {
  // 菜单可见性由角色决定：无 node 的页面（如用户中心）对所有登录用户可见；
  // 后端 AdminAuth 仍按节点做 403 兜底，前端只负责不显示无权菜单。
  const allowed = new Set(currentAdmin.menus || []);
  const children = router.options.routes
    .find((r) => r.path === '/admin')
    .children.filter((c) => c.meta?.title && !c.meta?.hidden
      && (!c.meta?.node || currentAdmin.isSuper || allowed.has(c.meta.node)));
  const groups = new Map();
  const result = [];
  for (const child of children) {
    const fullPath = '/admin/' + child.path;
    const group = child.meta?.group;
    if (!group) {
      result.push({ ...child, fullPath });
      continue;
    }
    if (!groups.has(group)) {
      const path = group === '内容管理' ? 'content' : group;
      const groupRoute = { path, meta: { title: group, icon: Files }, fullPath: '/admin/' + path, children: [] };
      groups.set(group, groupRoute);
      result.push(groupRoute);
    }
    groups.get(group).children.push({ ...child, fullPath });
  }
  return result;
});

async function logout() {
  try {
    await logoutApi();
  } catch (e) {
    /* ignore */
  }
  clearCurrentAdmin();
  router.push('/admin/login');
}
</script>

<style scoped>
.admin-layout { min-height: 100vh; }

.admin-aside {
  width: var(--aside-width);
  background: var(--aside-bg);
}

.admin-logo {
  height: var(--header-height);
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.admin-logo__mark {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  background: var(--brand-color);
  color: #fff;
  font-weight: 700;
  font-size: 13px;
}
.admin-logo__text { color: #fff; font-weight: 600; font-size: 16px; }

.admin-menu {
  border-right: none;
  --el-menu-bg-color: var(--aside-bg);
  --el-menu-text-color: var(--aside-text);
  --el-menu-active-color: var(--aside-active);
  --el-menu-hover-bg-color: rgba(255, 255, 255, 0.06);
}

.admin-main { min-width: 0; }

.admin-header {
  height: var(--header-height);
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--header-bg);
  border-bottom: 1px solid var(--border-color);
}
.admin-header__right { display: flex; align-items: center; gap: 12px; }
.admin-header__user { font-size: 13px; color: var(--el-text-color-regular); }

.admin-content {
  background: var(--content-bg);
  padding: 0;
}
.admin-menu .el-menu-item .el-icon { width: 16px; height: 16px; margin-right: 8px; }
.admin-menu .el-menu-item .el-icon svg { display: block; width: 1em; height: 1em; }
</style>
