export function formatDateTime(value) {
  if (value === null || value === undefined || value === '') return '-';

  const source = typeof value === 'number' ? value : String(value).replace(/-/g, '/');
  const date = value instanceof Date ? value : new Date(source);
  if (Number.isNaN(date.getTime())) return '-';

  const pad = (n) => String(n).padStart(2, '0');
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}
