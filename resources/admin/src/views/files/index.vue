<template>
  <PageContainer title="文件管理" description="统一管理文章正文图片、封面图、视频、音频和文档">
    <template #search>
      <el-form inline :model="filters" @submit.prevent="search">
        <el-form-item>
          <el-select v-model="filters.category" class="ctrl" placeholder="全部分类" clearable @change="search">
            <el-option v-for="item in categoryOptions" :key="item.value" :label="item.label" :value="item.value" />
          </el-select>
        </el-form-item>
        <el-form-item><el-input v-model="filters.keyword" class="ctrl" placeholder="搜索文件名" clearable @keyup.enter="search" /></el-form-item>
        <el-form-item>
          <el-button type="primary" @click="search">查询</el-button>
          <el-button @click="reset">重置</el-button>
        </el-form-item>
      </el-form>
    </template>

    <template #toolbar>
      <el-radio-group v-model="uploadCategory" @change="onUploadCategoryChange">
        <el-radio-button v-for="item in categoryOptions" :key="item.value" :value="item.value">{{ item.label }}</el-radio-button>
      </el-radio-group>
      <el-upload
        ref="uploadRef"
        :auto-upload="false"
        :show-file-list="false"
        :accept="currentAccept"
        :on-change="handleFileChange"
      >
        <template #trigger><el-button type="primary">选择文件</el-button></template>
      </el-upload>
      <el-button type="success" :disabled="!pending || !!pendingError" :loading="uploading" @click="uploadPending">上传到{{ categoryLabel(uploadCategory) }}</el-button>
      <div v-if="pending" class="upload-pending">
        <span class="upload-pending__name">{{ pending.name }}</span>
        <span class="upload-pending__size">{{ formatFileSize(pending.size) }} / 上限 {{ currentMaxSizeMb }} MB</span>
        <el-button link type="danger" @click="clearPending">移除</el-button>
      </div>
    </template>

    <el-table :data="list" v-loading="loading" border>
      <el-table-column label="预览" width="88">
        <template #default="{ row }">
          <img v-if="row.category === 'image'" class="file-thumb" :src="row.url" alt="" />
          <span v-else class="file-kind">{{ String(row.ext || 'file').toUpperCase() }}</span>
        </template>
      </el-table-column>
      <el-table-column prop="original_name" label="文件名" min-width="190" show-overflow-tooltip />
      <el-table-column label="分类" width="90"><template #default="{ row }">{{ fileCategoryLabel(row.category) }}</template></el-table-column>
      <el-table-column label="大小" width="100"><template #default="{ row }">{{ formatFileSize(row.size) }}</template></el-table-column>
      <el-table-column label="尺寸" width="110">
        <template #default="{ row }">{{ row.category === 'image' && row.width ? row.width + ' × ' + row.height : '-' }}</template>
      </el-table-column>
      <el-table-column label="上传时间" width="160"><template #default="{ row }">{{ formatDateTime(row.created_at) }}</template></el-table-column>
      <el-table-column prop="uploader_id" label="上传者" width="90" />
      <el-table-column label="URL" min-width="220" show-overflow-tooltip>
        <template #default="{ row }"><span class="file-url">{{ row.url }}</span></template>
      </el-table-column>
      <el-table-column label="操作" width="190" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="openPreview(row)">预览</el-button>
          <el-button link type="primary" @click="copyUrl(row)">复制 URL</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <template #footer><PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" /></template>
  </PageContainer>

  <el-dialog v-model="previewVisible" :title="preview?.original_name || '文件预览'" width="800px">
    <div v-if="preview" class="preview-body">
      <img v-if="preview.category === 'image'" :src="preview.url" class="preview-image" alt="" />
      <video v-else-if="preview.category === 'video'" :src="preview.url" class="preview-media" controls />
      <audio v-else-if="preview.category === 'audio'" class="preview-audio" :src="preview.url" controls />
      <div v-else class="preview-document">
        <el-link type="primary" :href="preview.url" target="_blank">打开文档：{{ preview.original_name }}</el-link>
      </div>
      <div class="preview-url">{{ preview.url }}</div>
    </div>
  </el-dialog>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';
import { deleteFile, listFileCategories, listFiles, uploadFile } from '../../api/file.api';
import { fileCategoryLabel, FILE_CATEGORY_OPTIONS, formatFileSize, validateUploadFile } from '../../utils/files';
import { formatDateTime } from '../../utils/datetime';

const filters = reactive({ category: '', keyword: '' });
const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listFiles({ ...params, ...filters }), 12);

const categoryOptions = ref(FILE_CATEGORY_OPTIONS);
const uploadCategory = ref('image');
const pending = ref(null);
const pendingError = ref('');
const uploading = ref(false);
const uploadRef = ref(null);
const previewVisible = ref(false);
const preview = ref(null);
const currentConfig = computed(() => categoryOptions.value.find((item) => item.value === uploadCategory.value) || null);
const currentAccept = computed(() => currentConfig.value?.accept || '*/*');
const currentMaxSizeMb = computed(() => currentConfig.value?.max_size_mb || '—');

onMounted(async () => {
  try {
    const res = await listFileCategories();
    const categories = res.data?.['list'] || [];
    if (categories.length) {
      categoryOptions.value = categories;
      if (!categories.some((item) => item.value === uploadCategory.value)) {
        uploadCategory.value = categories[0].value;
      }
    }
  } catch (e) {
    categoryOptions.value = FILE_CATEGORY_OPTIONS;
  }
});

function categoryLabel(value) {
  return fileCategoryLabel(value);
}

function search() {
  page.value = 1;
  return load(1);
}

function reset() {
  filters.category = '';
  filters.keyword = '';
  search();
}

function clearPending() {
  pending.value = null;
  pendingError.value = '';
  if (uploadRef.value) uploadRef.value.clearFiles();
}

function onUploadCategoryChange() {
  clearPending();
  search();
}

function handleFileChange(item) {
  const file = item.raw || null;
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
    ElMessage.warning(pendingError.value || '请先选择文件');
    return;
  }
  uploading.value = true;
  try {
    await uploadFile(pending.value, uploadCategory.value);
    ElMessage.success('上传成功');
    pending.value = null;
    pendingError.value = '';
    if (uploadRef.value) uploadRef.value.clearFiles();
    await search();
  } catch (e) {
    ElMessage.error(e.message || '上传失败');
  } finally {
    uploading.value = false;
  }
}

function openPreview(row) {
  preview.value = row;
  previewVisible.value = true;
}

async function copyUrl(row) {
  try {
    await navigator.clipboard.writeText(row.url);
    ElMessage.success('URL 已复制');
  } catch (e) {
    ElMessage.warning('复制失败，请手动复制 URL');
  }
}

async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除文件「' + row.original_name + '」？', '提示', { type: 'warning' });
    await deleteFile(row.id);
    ElMessage.success('已删除');
    await load(page.value);
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '删除失败');
  }
}
</script>

<style scoped>
.file-thumb { width: 54px; height: 42px; object-fit: cover; border-radius: 4px; }
.file-kind { font-size: 12px; color: var(--el-text-color-secondary); }
.upload-pending { display: flex; align-items: center; gap: 12px; padding: 8px 12px; border: 1px solid var(--el-border-color-light); border-radius: var(--card-radius); background: var(--el-fill-color-lighter); }
.upload-pending__name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.upload-pending__size { color: var(--el-text-color-secondary); font-size: 12px; }
.file-url { color: var(--el-text-color-secondary); }
.preview-body { display: flex; flex-direction: column; gap: 12px; }
.preview-image { max-width: 100%; max-height: 520px; object-fit: contain; }
.preview-media { width: 100%; max-height: 520px; }
.preview-audio { width: 100%; }
.preview-document { min-height: 120px; display: flex; align-items: center; justify-content: center; }
.preview-url { font-size: 12px; color: var(--el-text-color-secondary); word-break: break-all; }
</style>
