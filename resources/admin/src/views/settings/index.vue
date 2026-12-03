<template>
  <PageContainer title="站点设置" description="编辑站点信息与联系方式">
    <el-form :model="form" label-width="140px" class="form-narrow" @submit.prevent="save">
      <el-form-item label="站点名称"><el-input v-model="form.site_name" class="ctrl" /></el-form-item>
      <el-form-item label="公司简介"><el-input v-model="form.company_intro" type="textarea" class="ctrl" /></el-form-item>
      <el-form-item label="联系地址"><el-input v-model="form.contact_address" class="ctrl" /></el-form-item>
      <el-form-item label="联系电话"><el-input v-model="form.contact_phone" class="ctrl" /></el-form-item>
      <el-form-item label="联系邮箱"><el-input v-model="form.contact_email" class="ctrl" /></el-form-item>
      <el-form-item><el-button type="primary" @click="save">保存</el-button></el-form-item>
    </el-form>
  </PageContainer>
</template>

<script setup>
import { reactive, onMounted } from 'vue';
import { ElMessage } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import { getSettings, saveSettings } from '../../api/settings.api';

const form = reactive({});
onMounted(async () => {
  const res = await getSettings();
  Object.assign(form, res.data);
});
async function save() {
  try {
    await saveSettings(form);
    ElMessage.success('已保存');
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  }
}
</script>
