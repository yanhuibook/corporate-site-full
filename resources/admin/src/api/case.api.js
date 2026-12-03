import { request } from '../utils/request';

export function listCases(params) { return request('get', '/api/admin/cases', params); }

export function getCase(id) { return request('get', `/api/admin/cases/${id}`); }

export function createCase(data) { return request('post', '/api/admin/cases', data); }

export function updateCase(id, data) { return request('put', `/api/admin/cases/${id}`, data); }

export function deleteCase(id) { return request('delete', `/api/admin/cases/${id}`); }

