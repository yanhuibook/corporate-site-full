<template>
  <el-dialog v-model="visible" :title="title" width="920px" top="6vh">
    <div class="picker-toolbar">
      <el-radio-group v-model="category" @change="onCategoryChange">
        <el-radio-button v-for="item in availableCategories" :key="item.value" :value="item.value">{{ item.label }}</el-radio-button>
      </el-radio-group>
      <el-input v-model="keyword" class="picker-search" placeholder="搜索文件名" clearable @keyup.enter="load(1)" />
      <el-button @click="load(1)">搜索</el-button>
      <el-upload
        ref="uploadRef"
        :auto-upload="false"
        :show-file-list="false"
        :accept="currentAccept"
        :on-change="handleFileChange"
      >
        <template #trigger><el-button>选择本地文件</el-button></template>
      </el-upload>
      <el-button v-if="pending" type="primary" :disabled="!pending || !!pendingError" :loading="uploading" @click="uploadPending">上传</el-button>
    </div>
    <div v-if="pending" class="upload-pending">
      <span class="upload-pending__name">{{ pending.name }}</span>
      <span class="upload-pending__size">{{ formatFileSize(pending.size) }} / 上限 {{ currentMaxSizeMb }} MB</span>
      <el-button link type="danger" @click="clearPending">移除</el-button>
    </div>

    <el-table :data="rows" v-loading="loading" height="360" border :row-class-name="rowClassName" @row-click="chooseRow">
      <el-table-column width="52">
        <template #default="{ row }">
          <span class="picker-check" :class="{ 'is-selected': isSelected(row) }">
            <span v-if="isSelected(row)" class="picker-check-mark">✓</span>
          </span>
        </template>
      </el-table-column>
      <el-table-column label="预览" width="86">
        <template #default="{ row }">
          <img v-if="row.category === 'image'" class="picker-thumb" :class="{ 'is-selected': isSelected(row) }" :src="row.url" alt="" />
          <span v-else class="picker-file-type" :class="{ 'is-selected': isSelected(row) }">{{ String(row.ext || 'file').toUpperCase() }}</span>
        </template>
      </el-table-column>
      <el-table-column prop="original_name" label="文件名" min-width="180" show-overflow-tooltip />
      <el-table-column label="分类" width="90"><template #default="{ row }">{{ fileCategoryLabel(row.category) }}</template></el-table-column>
      <el-table-column label="大小" width="100"><template #default="{ row }">{{ formatFileSize(row.size) }}</template></el-table-column>
      <el-table-column label="上传时间" width="150"><template #default="{ row }">{{ formatDateTime(row.created_at) }}</template></el-table-column>
    </el-table>

    <template #footer>
      <div class="picker-footer">
        <PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" />
        <div class="picker-actions">
          <el-button @click="visible = false">取消</el-button>
          <el-button type="primary" :disabled="!selected" @click="confirm">选用</el-button>
        </div>
      </div>
    </template>
  </el-dialog>
</template>

<script setup>
import { computed, ref } from 'vue';
import { ElMessage } from 'element-plus';
import PaginationBar from './PaginationBar.vue';
import { listFileCategories, listFiles, uploadFile } from '../api/file.api';
import { acceptForCategory, fileCategoryLabel, FILE_CATEGORY_OPTIONS, formatFileSize, validateUploadFile } from '../utils/files';
import { formatDateTime } from '../utils/datetime';

const props = defineProps({
  title: { type: String, default: '选择文件' },
  categories: { type: Array, default: () => [] }
});
const emit = defineEmits(['select']);

const visible = ref(false);
const category = ref('');
const keyword = ref('');
const rows = ref([]);
const total = ref(0);
const page = ref(1);
const pageSize = ref(12);
const loading = ref(false);
const uploading = ref(false);
const selected = ref(null);
const pending = ref(null);
const pendingError = ref('');
const uploadRef = ref(null);
const categoryOptions = ref(FILE_CATEGORY_OPTIONS);

const availableCategories = computed(() => {
  const options = categoryOptions.value.length ? categoryOptions.value : FILE_CATEGORY_OPTIONS;
  if (!props.categories || props.categories.length === 0) return options;
  return options.filter((item) => props.categories.includes(item.value));
});
const currentConfig = computed(() => availableCategories.value.find((item) => item.value === category.value) || null);
const currentAccept = computed(() => currentConfig.value?.accept || acceptForCategory(category.value));
const currentMaxSizeMb = computed(() => currentConfig.value?.max_size_mb || '—');

function isSelected(row) {
  return Boolean(selected.value && row && selected.value.id === row.id);
}

function chooseRow(row) {
  selected.value = row;
}

function rowClassName({ row }) {
  return isSelected(row) ? 'picker-selected-row' : '';
}

async function loadCategoryOptions() {
  try {
    const res = await listFileCategories();
    const list = res.data?.list || [];
    categoryOptions.value = list.length ? list : FILE_CATEGORY_OPTIONS;
  } catch (e) {
    categoryOptions.value = FILE_CATEGORY_OPTIONS;
  }
}

async function open(preferred = '') {
  await loadCategoryOptions();
  const wanted = String(preferred || '');
  category.value = availableCategories.value.some((item) => item.value === wanted)
    ? wanted
    : (availableCategories.value[0]?.value || 'image');
  keyword.value = '';
  selected.value = null;
  pending.value = null;
  pendingError.value = '';
  visible.value = true;
  load(1);
}

async function load(target = page.value) {
  loading.value = true;
  try {
    const res = await listFiles({ page: target, page_size: pageSize.value, category: category.value, keyword: keyword.value });
    rows.value = res.data?.list || [];
    total.value = Number(res.data?.total || 0);
    page.value = Number(res.data?.page || target);
  } catch (e) {
    ElMessage.error(e.message || '文件列表加载失败');
  } finally {
    loading.value = false;
  }
}

function setPageSize(size) {
  pageSize.value = size;
  load(1);
}

function clearPending() {
  pending.value = null;
  pendingError.value = '';
  if (uploadRef.value) uploadRef.value.clearFiles();
}

function onCategoryChange() {
  clearPending();
  load(1);
}

function handleFileChange(uploadFileItem) {
  const file = uploadFileItem.raw || null;
  if (!file) return;
  const message = validateUploadFile(file, currentConfig.value, currentConfig.value?.label);
  if (message) {
    ElMessage.warning(message);
    pending.value = null;
    pendingError.value = message;
    if (uploadRef.value) uploadRef.value.clearFiles();
    return;
  }
  pending.value = file;
  pendingError.value = '';
}

async function uploadPending() {
  if (!pending.value || pendingError.value) {
    ElMessage.warning(pendingError.value || '请先选择本地文件');
    return;
  }
  uploading.value = true;
  try {
    const res = await uploadFile(pending.value, category.value);
    selected.value = res.data || null;
    ElMessage.success('上传成功');
    pending.value = null;
    pendingError.value = '';
    if (uploadRef.value) uploadRef.value.clearFiles();
    await load(1);
  } catch (e) {
    ElMessage.error(e.message || '上传失败');
  } finally {
    uploading.value = false;
  }
}

function confirm() {
  if (!selected.value) {
    ElMessage.warning('请先选择文件');
    return;
  }
  emit('select', selected.value.url || '', selected.value);
  visible.value = false;
}

defineExpose({ open });
</script>

<style scoped>
.picker-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
.upload-pending { display: flex; align-items: center; gap: 12px; padding: 8px 12px; margin-bottom: 12px; border: 1px solid var(--el-border-color-light); border-radius: var(--card-radius); background: var(--el-fill-color-lighter); }
.upload-pending__name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.upload-pending__size { color: var(--el-text-color-secondary); font-size: 12px; }
.picker-search { width: 220px; }
.picker-check { width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--border-color); border-radius: 50%; color: #fff; }
.picker-check.is-selected { background: var(--el-color-primary); border-color: var(--el-color-primary); }
.picker-check-mark { font-size: 12px; line-height: 1; }
.picker-thumb { width: 52px; height: 42px; object-fit: cover; border: 2px solid transparent; border-radius: 4px; }
.picker-thumb.is-selected { border-color: var(--el-color-primary); box-shadow: 0 0 0 2px var(--el-color-primary-light-8); }
.picker-file-type { display: inline-flex; align-items: center; justify-content: center; min-width: 52px; height: 42px; border: 1px solid transparent; border-radius: 4px; font-size: 12px; color: var(--el-text-color-secondary); }
.picker-file-type.is-selected { border-color: var(--el-color-primary); color: var(--el-color-primary); background: var(--el-color-primary-light-9); }
.picker-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.picker-actions { display: flex; gap: 8px; }
:deep(.picker-selected-row) > td.el-table__cell { background: var(--el-table-row-hover-bg-color) !important; }
</style>
