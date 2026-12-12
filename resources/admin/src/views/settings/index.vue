<template>
  <PageContainer title="站点设置" description="维护站点品牌、联系方式与搜索引擎信息">
    <el-form :model="form" label-width="120px" class="site-settings-form" @submit.prevent="save">
      <el-card shadow="never" class="settings-card">
        <template #header>
          <div class="settings-card__title">基础信息</div>
          <div class="settings-card__desc">展示在公开站页头、首页与页脚的品牌内容</div>
        </template>
        <el-form-item label="站点名称">
          <el-input v-model="form.site_name" class="ctrl" placeholder="请输入站点名称" />
        </el-form-item>
        <el-form-item label="站点 Logo">
          <div class="logo-field">
            <img v-if="form.site_logo" class="logo-preview" :src="form.site_logo" alt="站点 Logo 预览" />
            <div v-else class="logo-placeholder">未设置 Logo</div>
            <div class="logo-actions">
              <div class="logo-buttons">
                <el-button @click="logoPicker.open('image')">从文件管理选择</el-button>
                <el-button @click="triggerLogoUpload">本地上传</el-button>
                <el-button v-if="form.site_logo" @click="removeLogo">移除</el-button>
                <input ref="logoInput" type="file" accept="image/*" hidden @change="uploadLogo" />
              </div>
              <el-input v-model="form.site_logo" readonly class="logo-url" placeholder="请先选择或上传 Logo" />
              <div class="field-hint">建议使用透明底 PNG，宽度不超过 240px；上传文件统一进入文件管理。</div>
            </div>
          </div>
        </el-form-item>
        <el-form-item label="公司简介">
          <el-input v-model="form.company_intro" type="textarea" :rows="4" maxlength="500" show-word-limit placeholder="一句话介绍公司与主营业务" />
        </el-form-item>
      </el-card>

      <el-card shadow="never" class="settings-card">
        <template #header>
          <div class="settings-card__title">联系方式</div>
          <div class="settings-card__desc">展示在联系页与公开站页脚</div>
        </template>
        <el-form-item label="联系地址">
          <el-input v-model="form.contact_address" class="ctrl" placeholder="请输入联系地址" />
        </el-form-item>
        <el-form-item label="联系电话">
          <el-input v-model="form.contact_phone" class="ctrl" placeholder="请输入联系电话" />
        </el-form-item>
        <el-form-item label="联系邮箱">
          <el-input v-model="form.contact_email" class="ctrl" placeholder="请输入联系邮箱" />
        </el-form-item>
      </el-card>

      <el-card shadow="never" class="settings-card">
        <template #header>
          <div class="settings-card__title">搜索引擎</div>
          <div class="settings-card__desc">设置公开站标题与描述，不展示在页面正文中</div>
        </template>
        <el-form-item label="SEO 标题">
          <el-input v-model="form.seo_title" class="ctrl" placeholder="留空则使用站点名称" />
        </el-form-item>
        <el-form-item label="SEO 描述">
          <el-input v-model="form.seo_description" type="textarea" :rows="3" maxlength="300" show-word-limit placeholder="用于搜索引擎摘要" />
        </el-form-item>
      </el-card>
    </el-form>

    <FilePicker ref="logoPicker" title="选择站点 Logo" :categories="['image']" @select="onLogoSelected" />

    <template #footer>
      <el-button type="primary" :loading="saving" @click="save">保存设置</el-button>
      <el-button :disabled="saving" @click="load">重新载入</el-button>
    </template>
  </PageContainer>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import FilePicker from '../../components/FilePicker.vue';
import { getSettings, saveSettings } from '../../api/settings.api';
import { uploadFile } from '../../api/file.api';

const defaults = {
  site_name: '',
  site_logo: '',
  company_intro: '',
  contact_address: '',
  contact_phone: '',
  contact_email: '',
  seo_title: '',
  seo_description: ''
};
const form = reactive({ ...defaults });
const saving = ref(false);
const logoPicker = ref(null);
const logoInput = ref(null);

async function load() {
  try {
    const res = await getSettings();
    Object.assign(form, defaults, res.data || {});
  } catch (e) {
    ElMessage.error(e.message || '站点设置加载失败');
  }
}

function onLogoSelected(url) {
  form.site_logo = url || '';
}

function triggerLogoUpload() {
  if (logoInput.value) logoInput.value.click();
}

async function uploadLogo(event) {
  const file = event.target.files?.[0];
  if (!file) return;
  try {
    const res = await uploadFile(file, 'image');
    form.site_logo = res.data?.url || '';
    ElMessage.success('Logo 已上传，保存后前台生效');
  } catch (e) {
    ElMessage.error(e.message || 'Logo 上传失败');
  } finally {
    event.target.value = '';
  }
}

function removeLogo() {
  form.site_logo = '';
}

async function save() {
  if (!form.site_name) {
    ElMessage.warning('请填写站点名称');
    return;
  }
  saving.value = true;
  try {
    await saveSettings({ ...form });
    ElMessage.success('已保存');
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}

onMounted(load);
</script>
