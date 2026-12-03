<template>
  <PageContainer :title="isEdit ? '编辑新闻' : '新增新闻'" description="完整字段与富文本内容">
    <template #actions>
      <el-button @click="router.push('/admin/news')">返回列表</el-button>
      <el-button type="primary" :loading="saving" @click="save">保存新闻</el-button>
    </template>
    <el-form :model="form" label-width="100px" class="form-narrow">
      <el-form-item label="标题"><el-input v-model="form.title" maxlength="200" show-word-limit /></el-form-item>
      <el-form-item label="分类">
        <el-select v-model="form.category_id" class="ctrl wide">
          <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
        </el-select>
      </el-form-item>
      <el-form-item label="摘要"><el-input v-model="form.summary" type="textarea" :rows="3" maxlength="500" show-word-limit /></el-form-item>
      <el-form-item label="封面图">
        <div class="cover-field">
          <img v-if="form.cover_image" class="cover-preview" :src="form.cover_image" alt="封面预览" />
          <div v-else class="cover-placeholder">未选择封面</div>
          <div class="cover-actions">
            <el-button @click="coverPicker.open('image')">从文件管理选择</el-button>
            <el-button @click="triggerCoverUpload">本地上传</el-button>
            <input ref="coverInput" type="file" accept="image/*" hidden @change="uploadCover" />
            <el-input v-model="form.cover_image" readonly placeholder="请先选择或上传封面图" />
          </div>
        </div>
      </el-form-item>
      <el-form-item label="状态">
        <el-select v-model="form.status" class="ctrl wide">
          <el-option v-for="opt in statusOptions('news')" :key="opt.value" :label="opt.label" :value="opt.value" />
        </el-select>
      </el-form-item>
      <el-form-item label="内容" class="editor-item">
        <RichTextEditor v-model="form.content" />
      </el-form-item>
    </el-form>
    <FilePicker ref="coverPicker" title="选择封面图片" :categories="['image']" @select="onCoverSelected" />
  </PageContainer>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ElMessage } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import RichTextEditor from '../../components/RichTextEditor.vue';
import FilePicker from '../../components/FilePicker.vue';
import { statusOptions } from '../../utils/status';
import { getNews, createNews, updateNews } from '../../api/news.api';
import { listCategories } from '../../api/category.api';
import { uploadFile } from '../../api/file.api';

const route = useRoute();
const router = useRouter();
const id = computed(() => Number(route.params.id || 0));
const isEdit = computed(() => id.value > 0);
const saving = ref(false);
const categories = ref([]);
const form = reactive({ title: '', category_id: 0, summary: '', cover_image: '', status: 'draft', content: '' });
const coverPicker = ref(null);
const coverInput = ref(null);

onMounted(async () => {
  const catRes = await listCategories();
  categories.value = catRes.data || [];
  if (!isEdit.value && categories.value.length) form.category_id = categories.value[0].id;
  if (isEdit.value) {
    const res = await getNews(id.value);
    const row = res.data || {};
    Object.assign(form, {
      title: row.title || '',
      category_id: Number(row.category_id) || 0,
      summary: row.summary || '',
      cover_image: row.cover_image || '',
      status: row.status || 'draft',
      content: row.content || ''
    });
  }
});

function onCoverSelected(url) {
  form.cover_image = url || '';
}

function triggerCoverUpload() {
  if (coverInput.value) coverInput.value.click();
}

async function uploadCover(event) {
  const file = event.target.files?.[0];
  if (!file) return;
  try {
    const res = await uploadFile(file, 'image');
    form.cover_image = res.data?.url || '';
    ElMessage.success('封面已上传');
  } catch (e) {
    ElMessage.error(e.message || '封面上传失败');
  } finally {
    event.target.value = '';
  }
}

async function save() {
  if (!form.title) {
    ElMessage.warning('请填写标题');
    return;
  }
  saving.value = true;
  try {
    if (isEdit.value) await updateNews(id.value, { ...form });
    else await createNews({ ...form });
    ElMessage.success(isEdit.value ? '已更新' : '已新增');
    router.push('/admin/news');
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}
</script>

<style scoped>
.editor-item :deep(.el-form-item__content) { min-width: 0; }
.form-narrow { max-width: none; }
.cover-field { display: flex; align-items: flex-start; gap: 12px; width: 100%; }
.cover-preview { width: 120px; height: 80px; object-fit: cover; border: 1px solid var(--border-color); border-radius: 6px; }
.cover-placeholder { width: 120px; height: 80px; display: flex; align-items: center; justify-content: center; border: 1px dashed var(--border-color); border-radius: 6px; color: var(--el-text-color-secondary); font-size: 12px; }
.cover-actions { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8px; align-items: flex-start; }
.cover-actions :deep(.el-input) { width: 100%; }
</style>
