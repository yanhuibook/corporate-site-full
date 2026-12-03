<template>
  <PageContainer title="仪表盘" description="站点内容概览">
    <div class="card-grid">
      <article class="stat-card stat-card--news">
        <div class="stat-card__icon"><el-icon><Document /></el-icon></div>
        <div class="stat-card__body">
          <div class="stat-card__title">新闻</div>
          <div class="stat-card__value">{{ stats?.news ?? 0 }}</div>
          <div class="stat-card__hint">篇内容</div>
        </div>
      </article>
      <article class="stat-card stat-card--products">
        <div class="stat-card__icon"><el-icon><Goods /></el-icon></div>
        <div class="stat-card__body">
          <div class="stat-card__title">产品</div>
          <div class="stat-card__value">{{ stats?.products ?? 0 }}</div>
          <div class="stat-card__hint">个产品</div>
        </div>
      </article>
      <article class="stat-card stat-card--cases">
        <div class="stat-card__icon"><el-icon><Picture /></el-icon></div>
        <div class="stat-card__body">
          <div class="stat-card__title">案例</div>
          <div class="stat-card__value">{{ stats?.cases ?? 0 }}</div>
          <div class="stat-card__hint">个案例</div>
        </div>
      </article>
    </div>
  </PageContainer>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Document, Goods, Picture } from '@element-plus/icons-vue';
import PageContainer from '../../components/PageContainer.vue';
import { dashboard } from '../../api/dashboard.api';

const stats = ref(null);
onMounted(async () => {
  const res = await dashboard();
  stats.value = res.data;
});
</script>

<style scoped>
.card-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
.stat-card {
  position: relative;
  display: flex;
  align-items: center;
  gap: 14px;
  min-height: 112px;
  padding: 18px;
  border: 1px solid var(--border-color);
  border-radius: var(--card-radius);
  background: var(--card-bg);
  box-shadow: var(--card-shadow);
  overflow: hidden;
  transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}
.stat-card::after {
  content: '';
  position: absolute;
  right: -28px;
  bottom: -52px;
  width: 96px;
  height: 96px;
  border-radius: 50%;
  background: var(--stat-soft);
  pointer-events: none;
}
.stat-card:hover {
  transform: translateY(-2px);
  border-color: var(--stat-color);
  box-shadow: 0 10px 24px color-mix(in srgb, var(--stat-color) 18%, transparent);
}
.stat-card__icon {
  position: relative;
  z-index: 1;
  width: 48px;
  height: 48px;
  flex: 0 0 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: var(--stat-soft);
  color: var(--stat-color);
  font-size: 22px;
}
.stat-card__body { position: relative; z-index: 1; min-width: 0; }
.stat-card__title { font-size: 13px; color: var(--el-text-color-secondary); }
.stat-card__value { margin-top: 6px; font-size: 28px; font-weight: 700; line-height: 1.1; color: var(--el-text-color-primary); }
.stat-card__hint { margin-top: 4px; font-size: 12px; color: var(--el-text-color-secondary); }
.stat-card--news { --stat-color: var(--el-color-primary); --stat-soft: var(--el-color-primary-light-9); }
.stat-card--products { --stat-color: var(--el-color-success); --stat-soft: var(--el-color-success-light-9); }
.stat-card--cases { --stat-color: var(--el-color-warning); --stat-soft: var(--el-color-warning-light-9); }
</style>
