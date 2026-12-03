import { request } from '../utils/request';

export function listNews(params) { return request('get', '/api/admin/news', params); }

export function getNews(id) { return request('get', `/api/admin/news/${id}`); }

export function createNews(data) { return request('post', '/api/admin/news', data); }

export function updateNews(id, data) { return request('put', `/api/admin/news/${id}`, data); }

export function deleteNews(id) { return request('delete', `/api/admin/news/${id}`); }

