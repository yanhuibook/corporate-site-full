import { request } from '../utils/request';

export function login(data) { return request('post', '/api/admin/login', data); }

export function logout() { return request('post', '/api/admin/logout'); }

export function me() { return request('get', '/api/admin/me'); }

export function csrf() { return request('get', '/api/admin/csrf'); }

export function changePassword(data) { return request('post', '/api/admin/profile/password', data); }

