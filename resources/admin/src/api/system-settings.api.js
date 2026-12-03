import { request } from '../utils/request';

export function getSystemSettings() { return request('get', '/api/admin/system-settings'); }

export function getUploadSettings() { return request('get', '/api/admin/system-settings/upload'); }

export function saveSystemSettings(payload) { return request('post', '/api/admin/system-settings', payload); }
