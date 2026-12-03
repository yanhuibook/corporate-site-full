<template>
  <PageContainer title="用户管理" description="管理后台账号与角色">
    <template #toolbar><el-button type="primary" @click="openCreate">新增用户</el-button></template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="username" label="用户名" />
      <el-table-column label="创建时间" width="180"><template #default="{ row }">{{ formatDateTime(row.created_at) }}</template></el-table-column>
      <el-table-column label="操作" width="240">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="warning" @click="resetPwd(row)">重置密码</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>
    <template #footer>
      <PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" />
    </template>
  </PageContainer>
  <el-dialog v-model="dialog" :title="editing ? '编辑用户' : '新增用户'" width="480px">
    <el-form :model="form" label-width="80px">
      <el-form-item label="用户名"><el-input v-model="form.username" /></el-form-item>
      <el-form-item v-if="!editing" label="密码"><el-input v-model="form.password" type="password" show-password /></el-form-item>
      <el-form-item label="角色">
        <el-select v-model="form.role_ids" multiple class="ctrl wide">
          <el-option v-for="r in roles" :key="r.id" :label="r.name" :value="r.id" />
        </el-select>
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="dialog = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="save">确定</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { formatDateTime } from '../../utils/datetime';
import { useTable } from '../../composables/useTable';
import { listUsers, listRoles, createUser, updateUser, resetPassword, deleteUser } from '../../api/users.api';

const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listUsers(params), 10);
const dialog = ref(false);
const saving = ref(false);
const editing = ref(null);
const roles = ref([]);
const form = reactive({ username: '', password: '', role_ids: [] });

onMounted(async () => {
  try {
    const res = await listRoles();
    roles.value = res.data || [];
  } catch (e) {
    ElMessage.error(e.message || '角色加载失败');
  }
});
function openCreate() {
  editing.value = null;
  form.username = '';
  form.password = '';
  form.role_ids = [];
  dialog.value = true;
}
function openEdit(row) {
  editing.value = row.id;
  form.username = row.username;
  form.role_ids = Array.isArray(row.role_ids) ? [...row.role_ids] : [];
  dialog.value = true;
}
async function save() {
  if (!form.username || (!editing.value && form.password.length < 10)) {
    ElMessage.warning('用户名必填；新增时密码至少 10 位');
    return;
  }
  saving.value = true;
  try {
    if (editing.value) {
      await updateUser(editing.value, { username: form.username, role_ids: form.role_ids });
      ElMessage.success('已更新');
    } else {
      await createUser({ username: form.username, password: form.password, role_ids: form.role_ids });
      ElMessage.success('已创建');
    }
    dialog.value = false;
    load(page.value);
  } catch (e) {
    ElMessage.error(e.message);
  } finally {
    saving.value = false;
  }
}
async function resetPwd(row) {
  try {
    const { value } = await ElMessageBox.prompt('新密码（至少 10 位）', '重置密码：' + row.username, {
      inputType: 'password',
      inputValidator: (v) => (v && v.length >= 10) || '密码至少 10 位'
    });
    await resetPassword(row.id, value);
    ElMessage.success('已重置密码');
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除用户 ' + row.username + '？', '提示', { type: 'warning' });
    await deleteUser(row.id);
    ElMessage.success('已删除');
    load(page.value);
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
</script>
