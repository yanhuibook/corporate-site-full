export const STATUS_META = {
  news: { draft: { label: '草稿', type: 'info' }, published: { label: '发布', type: 'success' } },
  product: { on_sale: { label: '上架', type: 'success' }, off_sale: { label: '下架', type: 'info' } },
  case: { draft: { label: '草稿', type: 'info' }, published: { label: '发布', type: 'success' } }
};

export function statusMeta(kind, value) {
  const map = STATUS_META[kind] || {};
  return map[value] || { label: value || '-', type: 'info' };
}

export function statusOptions(kind) {
  return Object.entries(STATUS_META[kind] || {}).map(([value, meta]) => ({ value, label: meta.label }));
}
