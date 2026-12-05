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

export function validateUploadFile(file, config, label) {
  if (!file) return '请先选择文件';
  const formats = Array.isArray(config?.formats) && config.formats.length
    ? config.formats
    : (Array.isArray(config?.ext) ? config.ext : []);
  const ext = String(file.name || '').split('.').pop().toLowerCase();
  if (formats.length && !formats.includes(ext)) {
    return (label || '文件') + '仅支持：' + formats.join('、');
  }
  const maxMb = Number(config?.max_size_mb || 0);
  if (maxMb > 0 && Number(file.size || 0) > maxMb * 1024 * 1024) {
    return (label || '文件') + '不能超过 ' + maxMb + ' MB（当前 ' + formatFileSize(file.size) + '）';
  }
  return '';
}
