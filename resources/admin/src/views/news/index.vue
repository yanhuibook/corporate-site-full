<template>
  <PageContainer title="新闻管理" description="管理已发布与草稿新闻">
    <template #search>
      <el-form inline :model="filters" @submit.prevent="load(1)">
        <el-form-item><el-input v-model="filters.keyword" placeholder="按标题搜索" clearable class="ctrl" @keyup.enter="load(1)" /></el-form-item>
        <el-form-item><el-button type="primary" @click="load(1)">查询</el-button></el-form-item>
      </el-form>
    </template>
    <template #toolbar><el-button type="primary" @click="openCreate">新增新闻</el-button></template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="80" />
      <el-table-column prop="title" label="标题" />
      <el-table-column label="状态" width="100"><template #default="{ row }"><StatusTag kind="news" :value="row.status" /></template></el-table-column>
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
import { reactive } from 'vue';
import { useRouter } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import StatusTag from '../../components/StatusTag.vue';
import { useTable } from '../../composables/useTable';
import { formatDateTime } from '../../utils/datetime';
import { listNews, deleteNews } from '../../api/news.api';

const router = useRouter();
const filters = reactive({ keyword: '' });
const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listNews({ ...params, ...filters }), 10);

function openCreate() {
  router.push('/admin/news/create');
}
function openEdit(row) {
  router.push('/admin/news/edit/' + row.id);
}
async function remove(row) {
  try {
    await ElMessageBox.confirm('确认删除新闻「' + row.title + '」？', '提示', { type: 'warning' });
    await deleteNews(row.id);
    ElMessage.success('已删除');
    load(page.value);
  } catch (e) {
    if (e !== 'cancel' && e !== 'close') ElMessage.error(e.message || '操作失败');
  }
}
</script>
