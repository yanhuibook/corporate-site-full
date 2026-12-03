<template>
  <PageContainer title="系统设置" description="配置后台运行规则、文件上传格式与大小限制">
    <el-tabs v-model="activeTab" class="system-tabs">
      <el-tab-pane label="文件上传" name="upload">
        <el-form :model="form" label-width="160px" class="settings-form">
          <div class="settings-section-title">全局上传设置</div>
          <el-form-item label="允许文件上传">
            <el-switch v-model="form.global.enabled" />
          </el-form-item>
          <el-form-item label="全局单文件上限">
            <el-input-number v-model="form.global.max_file_size_mb" :min="1" :max="1024" :disabled="!form.global.enabled" />
            <span class="unit">MB</span>
          </el-form-item>
          <el-form-item label="单次最多上传">
            <el-input-number v-model="form.global.max_files" :min="1" :max="20" :disabled="!form.global.enabled" />
            <span class="unit">个</span>
          </el-form-item>
          <el-form-item label="相同文件去重">
            <el-switch v-model="form.global.hash_dedupe" :disabled="!form.global.enabled" />
          </el-form-item>

          <div class="settings-section-title">分类上传设置</div>
          <div class="category-grid">
            <div v-for="meta in categoryMeta" :key="meta.value" class="category-card">
              <div class="category-card__header">
                <span>{{ meta.label }}</span>
                <el-switch v-model="form.categories[meta.value].enabled" :disabled="!form.global.enabled" />
              </div>
              <el-form-item label="允许格式" label-width="86px">
                <el-checkbox-group v-model="form.categories[meta.value].formats" :disabled="!form.global.enabled || !form.categories[meta.value].enabled">
                  <el-checkbox v-for="format in meta.formats" :key="format" :value="format">{{ format }}</el-checkbox>
                </el-checkbox-group>
              </el-form-item>
              <el-form-item label="单文件上限" label-width="86px">
                <el-input-number
                  v-model="form.categories[meta.value].max_size_mb"
                  :min="1"
                  :max="form.global.max_file_size_mb"
                  :disabled="!form.global.enabled || !form.categories[meta.value].enabled"
                />
                <span class="unit">MB</span>
              </el-form-item>
            </div>
          </div>
        </el-form>
      </el-tab-pane>

      <el-tab-pane label="运行维护" name="maintenance">
        <el-form :model="form" label-width="180px" class="settings-form">
          <el-form-item label="日志保留天数">
            <el-input-number v-model="form.maintenance.log_retention_days" :min="1" :max="3650" />
            <span class="unit">天</span>
          </el-form-item>
          <el-form-item label="记录系统设置变更">
            <el-switch v-model="form.maintenance.log_settings_changes" />
          </el-form-item>
          <el-alert type="info" :closable="false" title="日志清理" description="日志保留天数由 log:cleanup 命令读取；禁用分类或格式只影响新上传，不影响已有文件访问。" />
        </el-form>
      </el-tab-pane>
    </el-tabs>

    <template #footer>
      <el-button type="primary" :loading="saving" @click="save">保存设置</el-button>
    </template>
  </PageContainer>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import { getSystemSettings, saveSystemSettings } from '../../api/system-settings.api';

const categoryMeta = [
  { value: 'image', label: '图片', formats: ['jpg', 'jpeg', 'png', 'gif', 'webp'] },
  { value: 'video', label: '视频', formats: ['mp4'] },
  { value: 'audio', label: '音频', formats: ['mp3'] },
  { value: 'document', label: '文档', formats: ['txt', 'docx', 'xlsx', 'pdf'] }
];

const activeTab = ref('upload');
const saving = ref(false);
const form = reactive({
  global: { enabled: true, max_file_size_mb: 100, max_files: 5, hash_dedupe: true },
  categories: {
    image: { enabled: true, formats: ['jpg', 'jpeg', 'png', 'gif', 'webp'], max_size_mb: 5 },
    video: { enabled: true, formats: ['mp4'], max_size_mb: 100 },
    audio: { enabled: true, formats: ['mp3'], max_size_mb: 20 },
    document: { enabled: true, formats: ['txt', 'docx', 'xlsx', 'pdf'], max_size_mb: 20 }
  },
  maintenance: { log_retention_days: 180, log_settings_changes: true }
});

onMounted(async () => {
  const res = await getSystemSettings();
  const data = res.data || {};
  Object.assign(form.global, data['system.upload.global'] || {});
  for (const meta of categoryMeta) {
    Object.assign(form.categories[meta.value], (data['system.upload.categories'] || {})[meta.value] || {});
  }
  Object.assign(form.maintenance, data['system.maintenance'] || {});
});

async function save() {
  saving.value = true;
  try {
    await saveSystemSettings({
      global: form.global,
      categories: form.categories,
      maintenance: form.maintenance
    });
    ElMessage.success('已保存');
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}
</script>

<style scoped>
.settings-form { max-width: 960px; }
.settings-section-title { margin: 4px 0 16px; padding-left: 10px; border-left: 3px solid var(--el-color-primary); font-weight: 600; }
.category-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; width: 100%; }
.category-card { padding: 16px; border: 1px solid var(--border-color); border-radius: var(--card-radius); background: var(--el-fill-color-lighter); }
.category-card__header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; font-weight: 600; }
.unit { margin-left: 8px; color: var(--el-text-color-secondary); }
.system-tabs :deep(.el-tabs__content) { padding-top: 16px; }
.settings-form :deep(.el-input-number) { width: 220px; }
</style>
