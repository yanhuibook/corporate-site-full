import { request } from '../utils/request';

export function listCategories() { return request('get', '/api/admin/news-categories'); }

export function createCategory(data) { return request('post', '/api/admin/news-categories', data); }

export function updateCategory(id, data) { return request('put', `/api/admin/news-categories/${id}`, data); }

export function deleteCategory(id) { return request('delete', `/api/admin/news-categories/${id}`); }

