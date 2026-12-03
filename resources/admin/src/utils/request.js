let csrfToken = '';

export function setCsrfToken(token) {
  csrfToken = token || '';
}

export function getCsrfToken() {
  return csrfToken;
}

export async function request(method, url, body) {
  const verb = String(method || 'get').toUpperCase();
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;
  const headers = isFormData ? {} : { 'Content-Type': 'application/json' };
  if (csrfToken && verb !== 'GET' && verb !== 'HEAD') {
    headers['X-CSRF-Token'] = csrfToken;
  }

  let target = url;
  const options = { method: verb, credentials: 'same-origin', headers };
  if (body && !isFormData && (verb === 'GET' || verb === 'HEAD')) {
    const query = new URLSearchParams(body).toString();
    if (query) target += (url.includes('?') ? '&' : '?') + query;
  } else if (body !== undefined && body !== null) {
    options.body = isFormData ? body : JSON.stringify(body);
  }

  const res = await fetch(target, options);
  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    const err = new Error(data.message || '请求失败');
    err.status = res.status;
    throw err;
  }
  return data;
}
