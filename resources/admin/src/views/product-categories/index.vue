<template>
  <PageContainer title="产品分类" description="最多三级分类，新增产品时只能选择启用叶子分类">
    <template #search>
      <el-form inline :model="filters" @submit.prevent="search">
        <el-form-item>
          <el-input v-model="filters.keyword" class="ctrl" placeholder="搜索分类名称" clearable @keyup.enter="search" />
        </el-form-item>
        <el-form-item>
          <el-select v-model="filters.status" class="ctrl" placeholder="全部状态" clearable @change="search">
            <el-option label="启用" value="enabled" />
            <el-option label="停用" value="disabled" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="search">查询</el-button>
          <el-button @click="reset">重置</el-button>
        </el-form-item>
      </el-form>
    </template>
    <template #toolbar><el-button type="primary" @click="openCreate">新增分类</el-button></template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="分类名称" />
      <el-table-column label="层级" width="80"><template #default="{ row }">{{ Number(row.level) || 1 }} 级</template></el-table-column>
      <el-table-column label="完整路径"><template #default="{ row }">{{ row.path || row.name }}</template></el-table-column>
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 'enabled' ? 'success' : 'info'">{{ row.status === 'enabled' ? '启用' : '停用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="创建时间" width="180"><template #default="{ row }">{{ formatDateTime(row.created_at) }}</template></el-table-column>
      <el-table-column label="操作" width="140">
        <template #default="{ row }">
          <el-button link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button link type="danger" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>
    <template #footer><PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" /></template>
  </PageContainer>
  <el-dialog v-model="dialog" :title="editing ? '编辑分类' : '新增分类'" width="480px">
    <el-form :model="form" label-width="80px">
      <el-form-item label="父级分类">
        <el-select v-model="form.parent_id" class="ctrl" placeholder="顶级分类" clearable>
          <el-option label="顶级分类" :value="0" />
          <el-option v-for="item in parentOptions" :key="item.id" :label="item.path || item.name" :value="Number(item.id)" />
        </el-select>
      </el-form-item>
      <el-form-item label="名称"><el-input v-model="form.name" maxlength="100" /></el-form-item>
      <el-form-item label="排序"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
      <el-form-item label="状态">
        <el-radio-group v-model="form.status">
          <el-radio value="enabled">启用</el-radio>
          <el-radio value="disabled">停用</el-radio>
        </el-radio-group>
      </el-form-item>
    </el-form>
    <template #footer><el-button @click="dialog = false">取消</el-button><el-button type="primary" :loading="saving" @click="save">确定</el-button></template>
  </el-dialog>
</template>
<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';
import { formatDateTime } from '../../utils/datetime';
import { listProductCategories, createProductCategory, updateProductCategory, deleteProductCategory, productCategoryOptions } from '../../api/product-category.api';

const filters = reactive({ keyword: '', status: '' });
const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listProductCategories({ ...params, ...filters }), 10);
const dialog = ref(false);
const saving = ref(false);
const editing = ref(null);
const allCategoryOptions = ref([]);
const excludedParentIds = ref([]);
const form = reactive({ name: '', parent_id: 0, sort: 0, status: 'enabled' });

const parentOptions = computed(() => allCategoryOptions.value.filter((item) => !excludedParentIds.value.includes(Number(item.id))));

function search() { load(1); }
function reset() { filters.keyword = ''; filters.status = ''; search(); }
function collectDescendantIds(rootId, rows) {
  const ids = new Set([Number(rootId)]);
  let changed = true;
  while (changed) {
    changed = false;
    rows.forEach((item) => {
      const id = Number(item.id);
      const parentId = Number(item.parent_id) || 0;
      if (parentId && ids.has(parentId) && !ids.has(id)) {
        ids.add(id);
        changed = true;
      }
    });
  }
  return Array.from(ids);
}
async function loadParentOptions() {
  allCategoryOptions.value = await productCategoryOptions({ includeParents: true });
}
function openCreate() {
  editing.value = null;
  excludedParentIds.value = [];
  Object.assign(form, { name: '', parent_id: 0, sort: 0, status: 'enabled' });
  dialog.value = true;
}
function openEdit(row) {
  editing.value = row.id;
  excludedParentIds.value = collectDescendantIds(row.id, allCategoryOptions.value);
  Object.assign(form, { name: row.name || '', parent_id: Number(row.parent_id) || 0, sort: Number(row.sort) || 0, status: row.status || 'enabled' });
  dialog.value = true;
}
async function save() {
  if (!form.name) { ElMessage.warning('请填写分类名称'); return; }
  saving.value = true;
  try {
    if (editing.value) await updateProductCategory(editing.value, { ...form });
    else await createProductCategory({ ...form });
    ElMessage.success(editing.value ? '已更新' : '已新增');
    dialog.value = false;
    await Promise.all([load(), loadParentOptions()]);
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}
async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除分类「' + row.name + '」？', '提示', { type: 'warning' });
    await deleteProductCategory(row.id);
    ElMessage.success('已删除');
    await Promise.all([load(), loadParentOptions()]);
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
onMounted(async () => {
  await Promise.all([load(1), loadParentOptions()]);
});
</script>
