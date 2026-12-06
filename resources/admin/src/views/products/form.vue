<template>
  <PageContainer :title="isEdit ? '编辑产品' : '新增产品'" description="完整字段与富文本内容">
    <template #actions>
      <el-button @click="router.push('/admin/products')">返回列表</el-button>
      <el-button type="primary" :loading="saving" @click="save">保存产品</el-button>
    </template>
    <el-form :model="form" label-width="100px" class="form-narrow">
      <el-form-item label="名称"><el-input v-model="form.name" maxlength="200" show-word-limit /></el-form-item>
      <el-form-item label="分类">
        <el-select v-model="form.category_id" class="ctrl" placeholder="请选择产品分类" filterable>
          <el-option v-for="item in categoryOptions" :key="item.id" :label="item.path || item.name" :value="Number(item.id)" />
        </el-select>
      </el-form-item>
      <el-form-item label="摘要"><el-input v-model="form.summary" type="textarea" :rows="3" maxlength="500" show-word-limit /></el-form-item>
      <el-form-item label="封面图">
        <div class="cover-field">
          <img v-if="form.cover_image" class="cover-preview" :src="form.cover_image" alt="封面预览" />
          <div v-else class="cover-placeholder">未选择封面</div>
          <div class="cover-actions">
            <div class="cover-buttons">
              <el-button @click="coverPicker.open('image')">从文件管理选择</el-button>
              <el-button @click="triggerCoverUpload">本地上传</el-button>
              <input ref="coverInput" type="file" accept="image/*" hidden @change="uploadCover" />
            </div>
            <el-input class="cover-url" v-model="form.cover_image" readonly placeholder="请先选择或上传封面图" />
          </div>
        </div>
      </el-form-item>
      <el-form-item label="状态">
        <el-radio-group v-model="form.status" class="status-radios">
          <el-radio v-for="opt in statusOptions('product')" :key="opt.value" :value="opt.value">{{ opt.label }}</el-radio>
        </el-radio-group>
      </el-form-item>
      <el-form-item label="推荐"><el-switch v-model="form.featured" :active-value="1" :inactive-value="0" /></el-form-item>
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
import { getProduct, createProduct, updateProduct } from '../../api/product.api';
import { productCategoryOptions } from '../../api/product-category.api';
import { uploadFile } from '../../api/file.api';

const route = useRoute();
const router = useRouter();
const id = computed(() => Number(route.params.id || 0));
const isEdit = computed(() => id.value > 0);
const saving = ref(false);
const categoryOptions = ref([]);
const form = reactive({ name: '', category_id: 0, category: '', summary: '', cover_image: '', status: 'on_sale', featured: 0, content: '' });
const coverPicker = ref(null);
const coverInput = ref(null);

onMounted(async () => {
  categoryOptions.value = await productCategoryOptions();
  if (!isEdit.value) return;
  const res = await getProduct(id.value);
  const row = res.data || {};
  Object.assign(form, {
    name: row.name || '',
    category_id: Number(row.category_id) || 0,
    category: row.category || '',
    summary: row.summary || '',
    cover_image: row.cover_image || '',
    status: row.status || 'on_sale',
    featured: Number(row.featured) || 0,
    content: row.content || ''
  });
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
  if (!form.name) {
    ElMessage.warning('请填写名称');
    return;
  }
  if (!form.category_id) {
    ElMessage.warning('请选择产品分类');
    return;
  }
  saving.value = true;
  try {
    if (isEdit.value) await updateProduct(id.value, { ...form });
    else await createProduct({ ...form });
    ElMessage.success(isEdit.value ? '已更新' : '已新增');
    router.push('/admin/products');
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
.cover-field { display: grid; grid-template-columns: 120px minmax(0, 1fr); gap: 12px; width: 100%; align-items: start; }
.cover-preview { width: 120px; height: 80px; object-fit: cover; border: 1px solid var(--border-color); border-radius: 6px; }
.cover-placeholder { width: 120px; height: 80px; display: flex; align-items: center; justify-content: center; border: 1px dashed var(--border-color); border-radius: 6px; color: var(--el-text-color-secondary); font-size: 12px; }
.cover-actions { min-width: 0; display: flex; flex-direction: column; gap: 8px; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: var(--ctrl-radius); background: var(--el-fill-color-lighter); }
.cover-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
.cover-buttons .el-button { margin-left: 0; }
.cover-url :deep(.el-input__wrapper) { background: var(--el-fill-color-blank); }
.status-radios { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
.status-radios :deep(.el-radio) { margin-right: 0; }
</style>
