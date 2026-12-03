import { request } from '../utils/request';

export function getSettings() { return request('get', '/api/admin/settings'); }

export function saveSettings(data) { return request('post', '/api/admin/settings', data); }

