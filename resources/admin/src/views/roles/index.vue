<template>
  <PageContainer title="角色管理" description="管理后台角色与其可见菜单">
    <template #search>
      <el-form inline :model="filters" @submit.prevent="load(1)">
        <el-form-item>
          <el-input v-model="filters.keyword" placeholder="角色名称" clearable class="ctrl" @keyup.enter="load(1)" />
        </el-form-item>
        <el-form-item>
          <el-select v-model="filters.status" placeholder="状态" clearable class="ctrl">
            <el-option label="启用" value="enabled" />
            <el-option label="停用" value="disabled" />
          </el-select>
        </el-form-item>
        <el-form-item><el-button type="primary" @click="load(1)">查询</el-button></el-form-item>
        <el-form-item><el-button @click="resetFilters">重置</el-button></el-form-item>
      </el-form>
    </template>
    <template #toolbar>
      <el-button type="primary" @click="openCreate">新增角色</el-button>
    </template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="角色名称" />
      <el-table-column prop="code" label="角色标识" />
      <el-table-column prop="sort" label="排序" width="90" />
      <el-table-column label="状态" width="100">
        <template #default="{ row }">
          <el-tag :type="row.status === 'enabled' ? 'success' : 'info'">{{ row.status === 'enabled' ? '启用' : '停用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="创建时间" width="180">
        <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
      </el-table-column>
      <el-table-column label="操作" width="300">
        <template #default="{ row }">
          <el-button link type="primary" :disabled="row.code === 'super'" @click="openEdit(row)">编辑</el-button>
          <el-button link type="primary" :disabled="row.code === 'super'" @click="openMenus(row)">分配菜单</el-button>
          <el-button link type="warning" :disabled="row.code === 'super'" @click="toggleStatus(row)">{{ row.status === 'enabled' ? '停用' : '启用' }}</el-button>
          <el-button link type="danger" :disabled="row.code === 'super'" @click="remove(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>
    <template #footer>
      <PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" />
    </template>
  </PageContainer>

  <el-dialog v-model="dialog" :title="editing ? '编辑角色' : '新增角色'" width="480px">
    <el-form :model="form" label-width="90px">
      <el-form-item label="角色名称"><el-input v-model="form.name" class="ctrl" /></el-form-item>
      <el-form-item label="角色标识">
        <el-input v-model="form.code" class="ctrl" :disabled="!!editing" placeholder="小写字母、数字、下划线" />
      </el-form-item>
      <el-form-item label="排序"><el-input v-model.number="form.sort" class="ctrl" /></el-form-item>
      <el-form-item label="状态">
        <el-select v-model="form.status" class="ctrl">
          <el-option label="启用" value="enabled" />
          <el-option label="停用" value="disabled" />
        </el-select>
      </el-form-item>
      <el-form-item label="备注"><el-input v-model="form.remark" class="ctrl" /></el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="dialog = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="save">确定</el-button>
    </template>
  </el-dialog>

  <el-dialog v-model="menuDialog" :title="'分配菜单：' + menuRoleName" width="720px" class="menu-dialog">
    <div class="menu-toolbar">
      <el-input v-model="menuKeyword" placeholder="筛选栏目" clearable class="ctrl menu-search" @input="filterMenu" />
      <el-checkbox v-model="expandAll" @change="applyExpandAll">展开 / 折叠</el-checkbox>
      <el-checkbox v-model="selectAll" @change="applySelectAll">全选 / 全不选</el-checkbox>
      <el-checkbox v-model="linkage">父子联动</el-checkbox>
    </div>
    <div class="menu-tree-wrap">
      <el-tree
        v-if="menuTree.length"
        ref="menuTreeRef"
        :data="menuTree"
        :props="{ label: 'label', children: 'children' }"
        node-key="id"
        show-checkbox
        :check-strictly="!linkage"
        :filter-node-method="filterMenuNode"
        @check-change="syncMenuIds"
      >
        <template #default="{ data }">
          <span class="menu-tree__node">
            <el-icon class="menu-tree__icon"><component :is="data.children ? FolderOpened : Document" /></el-icon>
            <span>{{ data.label }}</span>
          </span>
        </template>
      </el-tree>
      <div v-else class="menu-empty">暂无可分配栏目，请先执行 php think rule:scan。</div>
    </div>
    <template #footer>
      <span class="menu-count">已选 {{ menuIds.length }} 个栏目</span>
      <el-button @click="menuDialog = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="saveMenus">确定</el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { Document, FolderOpened } from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { formatDateTime } from '../../utils/datetime';
import { useTable } from '../../composables/useTable';
import {
  listRoles, listMenuRules, createRole, updateRole, deleteRole, assignRoleMenus
} from '../../api/roles.api';

const filters = reactive({ keyword: '', status: '' });
const { list, total, page, pageSize, loading, load } = useTable(
  (params) => listRoles({ ...params, ...filters }),
  10
);
const dialog = ref(false);
const menuDialog = ref(false);
const saving = ref(false);
const editing = ref(null);
const menuRoleId = ref(0);
const menuRoleName = ref('');
const menuIds = ref([]);
const menuRules = ref([]);
const form = reactive({ name: '', code: '', remark: '', sort: 0, status: 'enabled' });
const router = useRouter();

// 按路由 meta.group 生成可勾选树；栏目名取自 meta.title（菜单标题唯一数据源）。
// 父级是分组节点，保存时只取叶子 id（getCheckedKeys(true)），不会把分组写进权限。
const menuTree = computed(() => {
  const byNode = new Map(menuRules.value.map((item) => [item.node, item]));
  const roots = [];
  const groups = new Map();
  for (const child of router.options.routes.find((r) => r.path === '/admin')?.children || []) {
    if (!child.meta?.node) continue;
    const rule = byNode.get(child.meta.node);
    if (!rule) continue;
    const leaf = { id: rule.id, label: child.meta.title, node: child.meta.node };
    const group = child.meta?.group;
    if (group) {
      if (!groups.has(group)) {
        const parent = { id: 'group:' + group, label: group, children: [] };
        groups.set(group, parent);
        roots.push(parent);
      }
      groups.get(group).children.push(leaf);
    } else {
      roots.push(leaf);
    }
  }
  return roots;
});
const allLeafIds = computed(() => {
  const ids = [];
  const walk = (nodes) => nodes.forEach((node) => {
    if (node.children) walk(node.children);
    else ids.push(node.id);
  });
  walk(menuTree.value);
  return ids;
});
const allNodeIds = computed(() => {
  const ids = [];
  const walk = (nodes) => nodes.forEach((node) => {
    ids.push(node.id);
    if (node.children) walk(node.children);
  });
  walk(menuTree.value);
  return ids;
});

const menuTreeRef = ref(null);
const menuKeyword = ref('');
const expandAll = ref(true);
const selectAll = ref(false);
const linkage = ref(true);

function filterMenuNode(value, data) {
  if (!value) return true;
  if (String(data.label || '').includes(value)) return true;
  return (data.children || []).some((child) => filterMenuNode(value, child));
}
function filterMenu(value) {
  menuTreeRef.value?.filter(value);
}
function syncMenuIds() {
  menuIds.value = menuTreeRef.value?.getCheckedKeys(true) || [];
}
function setTreeExpandedKeys(keys) {
  const tree = menuTreeRef.value;
  if (!tree) return;
  const expanded = new Set(keys);
  allNodeIds.value.forEach((id) => {
    const node = tree.getNode?.(id);
    if (!node) return;
    if (expanded.has(id)) node.expand?.();
    else node.collapse?.();
  });
}
async function applyExpandAll(checked) {
  await nextTick();
  setTreeExpandedKeys(checked ? allNodeIds.value : []);
}
async function applySelectAll(checked) {
  await nextTick();
  menuTreeRef.value?.setCheckedKeys(checked ? allLeafIds.value : []);
  syncMenuIds();
}

onMounted(async () => {
  try {
    const res = await listMenuRules();
    menuRules.value = res.data || [];
  } catch (e) {
    ElMessage.error(e.message || '菜单节点加载失败');
  }
});

function resetFilters() {
  filters.keyword = '';
  filters.status = '';
  load(1);
}
function openCreate() {
  editing.value = null;
  form.name = '';
  form.code = '';
  form.remark = '';
  form.sort = 0;
  form.status = 'enabled';
  dialog.value = true;
}
function openEdit(row) {
  editing.value = row.id;
  form.name = row.name;
  form.code = row.code;
  form.remark = row.remark || '';
  form.sort = Number(row.sort || 0);
  form.status = row.status;
  dialog.value = true;
}
async function save() {
  if (!form.name || (!editing.value && !form.code)) {
    ElMessage.warning('角色名称与标识必填');
    return;
  }
  saving.value = true;
  try {
    const payload = { name: form.name, remark: form.remark, sort: form.sort, status: form.status };
    if (editing.value) {
      await updateRole(editing.value, payload);
      ElMessage.success('已更新');
    } else {
      await createRole({ ...payload, code: form.code });
      ElMessage.success('已创建');
    }
    dialog.value = false;
    load(1);
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}
async function openMenus(row) {
  menuRoleId.value = row.id;
  menuRoleName.value = row.name;
  const validIds = new Set(allLeafIds.value);
  menuIds.value = (Array.isArray(row.menu_ids) ? row.menu_ids : []).filter((id) => validIds.has(id));
  menuKeyword.value = '';
  selectAll.value = menuIds.value.length === allLeafIds.value.length;
  menuDialog.value = true;
  await nextTick();
  menuTreeRef.value?.setCheckedKeys(menuIds.value);
  setTreeExpandedKeys(expandAll.value ? allNodeIds.value : []);
}
async function saveMenus() {
  syncMenuIds();
  saving.value = true;
  try {
    await assignRoleMenus(menuRoleId.value, menuIds.value);
    ElMessage.success('菜单已保存');
    menuDialog.value = false;
    load(1);
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}
async function toggleStatus(row) {
  try {
    await updateRole(row.id, {
      name: row.name,
      remark: row.remark || '',
      sort: row.sort,
      status: row.status === 'enabled' ? 'disabled' : 'enabled'
    });
    ElMessage.success('状态已更新');
    load(1);
  } catch (e) {
    ElMessage.error(e.message || '操作失败');
  }
}
async function remove(row) {
  await ElMessageBox.confirm('确认删除角色 ' + row.name + '？', '提示', { type: 'warning' });
  try {
    await deleteRole(row.id);
    ElMessage.success('已删除');
    load(1);
  } catch (e) {
    ElMessage.error(e.message || '删除失败');
  }
}
</script>

<style scoped>
.menu-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color); }
.menu-search { width: 220px; }
.menu-tree-wrap { min-height: 320px; max-height: 420px; overflow-y: auto; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--card-bg); }
.menu-tree__node { display: inline-flex; align-items: center; gap: 8px; min-height: 28px; }
.menu-tree__icon { color: var(--el-text-color-secondary); }
.menu-count { float: left; color: var(--el-text-color-secondary); font-size: 0.85rem; }
.menu-empty { color: var(--el-text-color-secondary); font-size: 0.85rem; padding: 24px 0; text-align: center; }
</style>
