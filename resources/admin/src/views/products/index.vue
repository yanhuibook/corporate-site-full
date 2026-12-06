<template>
  <PageContainer title="产品管理" description="管理上架产品">
    <template #search>
      <el-form inline :model="filters" @submit.prevent="search">
        <el-form-item>
          <el-select v-model="filters.category_id" class="ctrl" placeholder="全部分类" clearable @change="search">
            <el-option v-for="item in categoryOptions" :key="item.id" :label="item.path || item.name" :value="Number(item.id)" />
          </el-select>
        </el-form-item>
        <el-form-item><el-input v-model="filters.keyword" class="ctrl" placeholder="搜索产品名称" clearable @keyup.enter="search" /></el-form-item>
        <el-form-item><el-button type="primary" @click="search">查询</el-button></el-form-item>
      </el-form>
    </template>
    <template #toolbar><el-button type="primary" @click="openCreate">新增产品</el-button></template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="name" label="产品名称" />
      <el-table-column prop="category_name" label="分类" />
      <el-table-column label="状态" width="100"><template #default="{ row }"><StatusTag kind="product" :value="row.status" /></template></el-table-column>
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
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import StatusTag from '../../components/StatusTag.vue';
import { useTable } from '../../composables/useTable';
import { formatDateTime } from '../../utils/datetime';
import { listProducts, deleteProduct } from '../../api/product.api';
import { productCategoryOptions } from '../../api/product-category.api';

const router = useRouter();
const filters = reactive({ category_id: '', keyword: '' });
const categoryOptions = ref([]);
const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listProducts({ ...params, ...filters }), 10);

function search() { load(1); }
onMounted(async () => {
  categoryOptions.value = await productCategoryOptions();
});

function openCreate() {
  router.push('/admin/products/create');
}
function openEdit(row) {
  router.push('/admin/products/edit/' + row.id);
}
async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除产品「' + row.name + '」？', '提示', { type: 'warning' });
    await deleteProduct(row.id);
    ElMessage.success('已删除');
    load(page.value);
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
</script>
