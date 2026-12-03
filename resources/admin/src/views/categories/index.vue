<template>
  <PageContainer title="新闻分类" description="管理新闻分类">
    <template #toolbar><el-button type="primary" @click="openCreate">新增分类</el-button></template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="分类名称" />
      <el-table-column prop="sort" label="排序" width="100" />
      <el-table-column label="创建时间" width="180"><template #default="{ row }">{{ formatDateTime(row.created_at) }}</template></el-table-column>
      <el-table-column label="操作" width="140">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>
  </PageContainer>
  <el-dialog v-model="dialog" :title="editing ? '编辑分类' : '新增分类'" width="420px">
    <el-form :model="form" label-width="80px">
      <el-form-item label="名称"><el-input v-model="form.name" /></el-form-item>
      <el-form-item label="排序"><el-input-number v-model="form.sort" /></el-form-item>
    </el-form>
    <template #footer><el-button @click="dialog = false">取消</el-button><el-button type="primary" :loading="saving" @click="save">确定</el-button></template>
  </el-dialog>
</template>
<script setup>
import { onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import { formatDateTime } from '../../utils/datetime';
import { listCategories, createCategory, updateCategory, deleteCategory } from '../../api/category.api';
const list = ref([]);
const loading = ref(false);
const dialog = ref(false);
const saving = ref(false);
const editing = ref(null);
const form = reactive({ name: '', sort: 0 });
async function load() {
  loading.value = true;
  try {
    const res = await listCategories();
    list.value = res.data || [];
  } catch (e) {
    ElMessage.error(e.message || '加载失败');
  } finally {
    loading.value = false;
  }
}
function openCreate() {
  editing.value = null; form.name = ''; form.sort = 0; dialog.value = true;
}
function openEdit(row) {
  editing.value = row.id; form.name = row.name || ''; form.sort = Number(row.sort) || 0; dialog.value = true;
}
async function save() {
  if (!form.name) { ElMessage.warning('请填写名称'); return; }
  saving.value = true;
  try {
    if (editing.value) await updateCategory(editing.value, { ...form });
    else await createCategory({ ...form });
    ElMessage.success(editing.value ? '已更新' : '已新增');
    dialog.value = false;
    await load();
  } catch (e) { ElMessage.error(e.message); }
  finally { saving.value = false; }
}
async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除分类「' + row.name + '」？', '提示', { type: 'warning' });
    await deleteCategory(row.id);
    ElMessage.success('已删除');
    await load();
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
onMounted(load);
</script>
