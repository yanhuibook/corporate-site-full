<template>
  <PageContainer title="日志管理" description="查看后台关键操作记录">
    <template #search>
      <el-form inline :model="filters" class="log-search" @submit.prevent="search">
        <el-form-item>
          <el-input v-model="filters.keyword" class="ctrl log-keyword" placeholder="搜索动作/管理员/摘要" clearable @keyup.enter="search" />
        </el-form-item>
        <el-form-item>
          <el-input v-model="filters.action" class="ctrl log-action" placeholder="动作，例如 news.create" clearable @keyup.enter="search" />
        </el-form-item>
        <el-form-item>
          <el-input v-model="filters.admin_id" class="ctrl log-admin" placeholder="管理员 ID" clearable @keyup.enter="search" />
        </el-form-item>
        <el-form-item>
          <el-date-picker v-model="dateRange" class="log-date" type="daterange" value-format="YYYY-MM-DD" start-placeholder="开始日期" end-placeholder="结束日期" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="search">查询</el-button>
          <el-button @click="reset">重置</el-button>
        </el-form-item>
      </el-form>
    </template>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="90" />
      <el-table-column prop="admin_username" label="操作人" width="130">
        <template #default="{ row }">{{ row.admin_username || ('管理员 #' + row.admin_id) }}</template>
      </el-table-column>
      <el-table-column prop="action" label="动作" width="180" />
      <el-table-column label="对象" width="150">
        <template #default="{ row }">{{ row.target_type || '-' }}{{ row.target_id ? ' #' + row.target_id : '' }}</template>
      </el-table-column>
      <el-table-column prop="detail_text" label="摘要" min-width="220" show-overflow-tooltip />
      <el-table-column prop="ip" label="IP" width="140" />
      <el-table-column label="操作时间" width="160">
        <template #default="{ row }">{{ formatDateTime(row.created_at) }}</template>
      </el-table-column>
    </el-table>
    <template #footer><PaginationBar :total="total" :page="page" :page-size="pageSize" @change="load" @size-change="setPageSize" /></template>
  </PageContainer>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import PageContainer from '../../components/PageContainer.vue';
import PaginationBar from '../../components/PaginationBar.vue';
import { useTable } from '../../composables/useTable';
import { listLogs } from '../../api/log.api';
import { formatDateTime } from '../../utils/datetime';

const filters = reactive({ keyword: '', action: '', admin_id: '', start_date: '', end_date: '' });
const dateRange = ref([]);
const { list, total, page, pageSize, loading, load, setPageSize } = useTable((params) => listLogs(Object.assign({}, params, filters)));

function applyDates() {
  filters.start_date = dateRange.value?.[0] || '';
  filters.end_date = dateRange.value?.[1] || '';
}

function search() {
  applyDates();
  page.value = 1;
  return load(1);
}

function reset() {
  filters.keyword = '';
  filters.action = '';
  filters.admin_id = '';
  filters.start_date = '';
  filters.end_date = '';
  dateRange.value = [];
  search();
}

onMounted(() => load(1));
</script>

<style scoped>
.log-search { display: flex; flex-wrap: wrap; align-items: center; row-gap: 12px; }
.log-search :deep(.el-form-item) { margin-right: 20px; margin-bottom: 0; }
.log-search :deep(.el-form-item:last-child) { margin-right: 0; }
.log-search :deep(.el-form-item__content) { display: flex; align-items: center; gap: 8px; }
.log-keyword { width: 220px; }
.log-action { width: 200px; }
.log-admin { width: 140px; }
.log-date { width: 260px; }
</style>
