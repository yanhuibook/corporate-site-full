import { request } from '../utils/request';

export function getPages() {
  return request('get', '/api/admin/pages').then((res) => ({ ...res, data: res.data?.list ?? [] }));
}
export function savePages(payload) { return request('post', '/api/admin/pages', payload); }
