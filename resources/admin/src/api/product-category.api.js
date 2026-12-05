import { request } from '../utils/request';

export function listProductCategories(params) { return request('get', '/api/admin/product-categories', params); }
export async function productCategoryOptions() {
  const res = await request('get', '/api/admin/product-categories/options');
  return res.data?.list ?? [];
}
export function createProductCategory(payload) { return request('post', '/api/admin/product-categories', payload); }
export function updateProductCategory(id, payload) { return request('put', '/api/admin/product-categories/' + id, payload); }
export function deleteProductCategory(id) { return request('delete', '/api/admin/product-categories/' + id); }
