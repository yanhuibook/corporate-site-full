<template>
  <PageContainer title="仪表盘" description="站点内容概览">
    <div class="card-grid">
      <div class="card"><div class="card-body"><div class="card-title">新闻</div><div v-if="stats" class="card-meta">{{ stats.news }}</div></div></div>
      <div class="card"><div class="card-body"><div class="card-title">产品</div><div v-if="stats" class="card-meta">{{ stats.products }}</div></div></div>
      <div class="card"><div class="card-body"><div class="card-title">案例</div><div v-if="stats" class="card-meta">{{ stats.cases }}</div></div></div>
    </div>
  </PageContainer>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import PageContainer from '../../components/PageContainer.vue';
import { dashboard } from '../../api/dashboard.api';

const stats = ref(null);
onMounted(async () => {
  const res = await dashboard();
  stats.value = res.data;
});
</script>
