import { reactive } from 'vue';

export const currentAdmin = reactive({ id: 0, username: '', menus: [], isSuper: false });

export function setCurrentAdmin(admin) {
  currentAdmin.id = Number(admin?.id || 0);
  currentAdmin.username = String(admin?.username || '');
  currentAdmin.menus = Array.isArray(admin?.menus) ? [...admin.menus] : [];
  currentAdmin.isSuper = Boolean(admin?.is_super);
}

export function clearCurrentAdmin() {
  setCurrentAdmin(null);
}

// 登录落点：按当前角色落到首个可见后台页；无 node 的用户中心对所有登录用户可见。
export function firstAllowedAdminPath(routes, fallback = '/admin/profile') {
  const allowed = new Set(currentAdmin.menus || []);
  const admin = (routes || []).find((r) => r.path === '/admin');
  const visible = (admin?.children || []).filter((c) => c.meta?.title && !c.meta?.hidden
    && (!c.meta?.node || currentAdmin.isSuper || allowed.has(c.meta.node)));
  const first = visible[0];
  return first ? '/admin/' + String(first.path || '').replace(/^\//, '') : fallback;
}
