import { request } from '../utils/request';

export function listProducts(params) { return request('get', '/api/admin/products', params); }

export function getProduct(id) { return request('get', `/api/admin/products/${id}`); }

export function createProduct(data) { return request('post', '/api/admin/products', data); }

export function updateProduct(id, data) { return request('put', `/api/admin/products/${id}`, data); }

export function deleteProduct(id) { return request('delete', `/api/admin/products/${id}`); }

