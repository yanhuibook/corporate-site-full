import { request } from '../utils/request';

export function listRoles(params) { return request('get', '/api/admin/roles', params); }
export function listMenuRules() { return request('get', '/api/admin/roles/menus'); }
export function createRole(data) { return request('post', '/api/admin/roles', data); }
export function updateRole(id, data) { return request('put', '/api/admin/roles/' + id, data); }
export function deleteRole(id) { return request('delete', '/api/admin/roles/' + id); }
export function assignRoleMenus(id, menuIds) { return request('put', '/api/admin/roles/' + id + '/menus', { menu_ids: menuIds }); }
