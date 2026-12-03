import { request } from '../utils/request';

export function listLogs(params) { return request('get', '/api/admin/logs', params); }
