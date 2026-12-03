export const FILE_CATEGORY_OPTIONS = [
  { value: 'image', label: '图片', accept: '.jpg,.jpeg,.png,.gif,.webp,image/*' },
  { value: 'video', label: '视频', accept: '.mp4,video/mp4' },
  { value: 'audio', label: '音频', accept: '.mp3,audio/mpeg' },
  { value: 'document', label: '文档', accept: '.txt,.docx,.xlsx,.pdf' }
];

export function fileCategoryLabel(value) {
  return FILE_CATEGORY_OPTIONS.find((item) => item.value === value)?.label || '未知';
}

export function acceptForCategory(value) {
  return FILE_CATEGORY_OPTIONS.find((item) => item.value === value)?.accept || '*/*';
}

export function formatFileSize(bytes) {
  const size = Number(bytes || 0);
  if (size <= 0) return '-';
  if (size < 1024) return size + ' B';
  if (size < 1024 * 1024) return (size / 1024).toFixed(1) + ' KB';
  return (size / 1024 / 1024).toFixed(1) + ' MB';
}
