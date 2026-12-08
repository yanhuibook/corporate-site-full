<template>
  <PageContainer title="用户中心" description="查看当前账号并修改登录密码">
    <div class="stack-gap">
      <el-card shadow="never">
        <template #header>账号信息</template>
        <el-descriptions :column="1" border>
          <el-descriptions-item label="用户 ID">{{ currentAdmin.id }}</el-descriptions-item>
          <el-descriptions-item label="用户名">{{ currentAdmin.username }}</el-descriptions-item>
        </el-descriptions>
      </el-card>
      <el-card shadow="never">
        <template #header>修改密码</template>
        <el-form ref="formRef" :model="form" :rules="rules" label-width="96px" class="form-narrow" @submit.prevent="submit">
          <el-form-item label="当前密码" prop="old_password">
            <el-input v-model="form.old_password" type="password" show-password class="ctrl" autocomplete="current-password" />
          </el-form-item>
          <el-form-item label="新密码" prop="new_password">
            <el-input v-model="form.new_password" type="password" show-password class="ctrl" autocomplete="new-password" />
          </el-form-item>
          <el-form-item label="确认新密码" prop="confirm_password">
            <el-input v-model="form.confirm_password" type="password" show-password class="ctrl" autocomplete="new-password" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :loading="saving" @click="submit">保存修改</el-button>
            <el-button @click="reset">重置</el-button>
          </el-form-item>
        </el-form>
      </el-card>
    </div>
  </PageContainer>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import { changePassword } from '../../api/auth.api';
import { currentAdmin } from '../../utils/admin';

const formRef = ref(null);
const saving = ref(false);
const form = reactive({ old_password: '', new_password: '', confirm_password: '' });

const rules = {
  old_password: [{ required: true, message: '请输入当前密码', trigger: 'blur' }],
  new_password: [
    { required: true, message: '请输入新密码', trigger: 'blur' },
    { min: 10, message: '新密码至少 10 位', trigger: 'blur' }
  ],
  confirm_password: [
    { required: true, message: '请再次输入新密码', trigger: 'blur' },
    {
      validator: (_rule, value, callback) => {
        if (value !== form.new_password) {
          callback(new Error('两次输入的新密码不一致'));
        } else {
          callback();
        }
      },
      trigger: 'blur'
    }
  ]
};

async function submit() {
  if (!formRef.value) return;
  try {
    await formRef.value.validate();
  } catch {
    return;
  }
  saving.value = true;
  try {
    await changePassword({ ...form });
    ElMessage.success('密码已修改');
    reset();
  } catch (e) {
    ElMessage.error(e?.message || '修改密码失败');
  } finally {
    saving.value = false;
  }
}

function reset() {
  form.old_password = '';
  form.new_password = '';
  form.confirm_password = '';
  formRef.value?.clearValidate();
}
</script>
