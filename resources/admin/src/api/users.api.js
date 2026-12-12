import { request } from '../utils/request';

export function listUsers(params) { return request('get', '/api/admin/users', params); }
export function listRoles() { return request('get', '/api/admin/roles').then((res) => ({ ...res, data: Array.isArray(res.data) ? res.data : (res.data?.list || []) })); }
export function createUser(data) { return request('post', '/api/admin/users', data); }
export function updateUser(id, data) { return request('put', '/api/admin/users/' + id, data); }
export function resetPassword(id, password) { return request('post', '/api/admin/users/' + id + '/password', { password }); }
export function deleteUser(id) { return request('delete', '/api/admin/users/' + id); }
