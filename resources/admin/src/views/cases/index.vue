<template>
  <PageContainer title="案例管理" description="管理客户案例">
    <template #toolbar><el-button type="primary" @click="openCreate">新增案例</el-button></template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="title" label="案例标题" />
      <el-table-column prop="client" label="客户" />
      <el-table-column label="状态" width="100"><template #default="{ row }"><StatusTag kind="case" :value="row.status" /></template></el-table-column>
      <el-table-column label="时间" width="180"><template #default="{ row }">{{ formatDateTime(row.published_at || row.created_at) }}</template></el-table-column>
      <el-table-column label="操作" width="140">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>
    <template #footer><PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" /></template>
  </PageContainer>
  <el-dialog v-model="dialog" :title="editing ? '编辑案例' : '新增案例'" width="520px">
    <el-form :model="form" label-width="80px">
      <el-form-item label="标题"><el-input v-model="form.title" /></el-form-item>
      <el-form-item label="客户"><el-input v-model="form.client" /></el-form-item>
      <el-form-item label="状态"><el-select v-model="form.status" class="ctrl wide"><el-option v-for="opt in caseStatusOptions" :key="opt.value" :label="opt.label" :value="opt.value" /></el-select></el-form-item>
    </el-form>
    <template #footer><el-button @click="dialog = false">取消</el-button><el-button type="primary" :loading="saving" @click="save">确定</el-button></template>
  </el-dialog>
</template>
<script setup>
import { reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import StatusTag from '../../components/StatusTag.vue';
import { useTable } from '../../composables/useTable';
import { statusOptions } from '../../utils/status';
import { formatDateTime } from '../../utils/datetime';
import { listCases, createCase, updateCase, deleteCase } from '../../api/case.api';
const caseStatusOptions = statusOptions('case');
const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listCases(params), 10);
const dialog = ref(false);
const saving = ref(false);
const editing = ref(null);
const form = reactive({ title: '', client: '', status: 'published' });
function openCreate() {
  editing.value = null;
  form.title = ''; form.client = ''; form.status = 'published';
  dialog.value = true;
}
function openEdit(row) {
  editing.value = row.id;
  form.title = row.title || ''; form.client = row.client || ''; form.status = row.status || 'published';
  dialog.value = true;
}
async function save() {
  if (!form.title) { ElMessage.warning('请填写标题'); return; }
  saving.value = true;
  try {
    if (editing.value) await updateCase(editing.value, { ...form });
    else await createCase({ ...form });
    ElMessage.success(editing.value ? '已更新' : '已新增');
    dialog.value = false;
    load(page.value);
  } catch (e) { ElMessage.error(e.message); }
  finally { saving.value = false; }
}
async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除案例「' + row.title + '」？', '提示', { type: 'warning' });
    await deleteCase(row.id);
    ElMessage.success('已删除');
    load(page.value);
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
</script>
