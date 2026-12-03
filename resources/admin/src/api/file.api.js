import { request } from '../utils/request';

export function listFiles(params) { return request('get', '/api/admin/files', params); }

export function getFile(id) { return request('get', '/api/admin/files/' + id); }

export function listFileCategories() { return request('get', '/api/admin/files/categories'); }

export function uploadFile(file, category) {
  const formData = new FormData();
  formData.append('file', file);
  formData.append('category', category || '');
  return request('post', '/api/admin/files/upload', formData);
}

export function deleteFile(id) { return request('delete', '/api/admin/files/' + id); }
