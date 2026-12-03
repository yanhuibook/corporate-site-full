<template>
  <PageContainer title="仪表盘" description="内容概览与系统运行状态">
    <div class="dashboard">
      <section class="section">
        <h2 class="section-title">内容概览</h2>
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
      </section>

      <section class="section">
        <div class="section-header">
          <h2 class="section-title">系统状态</h2>
          <div class="section-actions">
            <el-tag :type="statusMeta.type" effect="dark" size="small">{{ statusMeta.text }}</el-tag>
            <span v-if="system" class="checked-at">检测于 {{ system.checked_at }}</span>
            <el-button size="small" :loading="loading" @click="load">
              <el-icon><Refresh /></el-icon>
              <span>刷新</span>
            </el-button>
          </div>
        </div>

        <el-alert v-if="error" class="system-alert" type="error" :closable="false" :title="error" />

        <template v-if="system">
          <el-alert
            v-for="(notice, index) in system.notices"
            :key="index"
            class="system-alert"
            type="warning"
            :closable="false"
            :title="notice"
          />

          <div class="info-grid">
            <article class="info-card">
              <div class="info-card__title"><el-icon><Coin /></el-icon><span>数据库信息</span></div>
              <el-descriptions :column="2" border size="small">
                <el-descriptions-item label="数据库类型">{{ system.database.type }}</el-descriptions-item>
                <el-descriptions-item label="当前数据库">{{ system.database.name }}</el-descriptions-item>
                <el-descriptions-item label="数据库版本">{{ system.database.version || '-' }}</el-descriptions-item>
                <el-descriptions-item label="字符集">{{ system.database.charset || '-' }}</el-descriptions-item>
                <el-descriptions-item label="表前缀">{{ system.database.prefix || '-' }}</el-descriptions-item>
                <el-descriptions-item label="连接状态">
                  <el-tag :type="system.database.connection === 'ok' ? 'success' : 'danger'" size="small">
                    {{ system.database.connection === 'ok' ? '正常' : '异常' }}
                  </el-tag>
                </el-descriptions-item>
              </el-descriptions>
            </article>

            <article class="info-card">
              <div class="info-card__title"><el-icon><Monitor /></el-icon><span>运行环境</span></div>
              <el-descriptions :column="2" border size="small">
                <el-descriptions-item label="PHP 版本">{{ system.runtime.php_version }}</el-descriptions-item>
                <el-descriptions-item label="框架版本">{{ system.runtime.framework }}</el-descriptions-item>
                <el-descriptions-item label="运行环境">{{ system.runtime.app_env === 'dev' ? '开发' : '生产' }}</el-descriptions-item>
                <el-descriptions-item label="时区">{{ system.runtime.timezone }}</el-descriptions-item>
              </el-descriptions>
            </article>
          </div>

          <article class="info-card info-card--full">
            <div class="info-card__title"><el-icon><Cpu /></el-icon><span>组件支持</span></div>
            <el-table :data="system.components" border size="small" class="component-table">
              <el-table-column prop="name" label="组件" min-width="180" />
              <el-table-column label="类型" width="90">
                <template #default="{ row }">
                  <el-tag :type="row.required ? 'warning' : 'info'" size="small">
                    {{ row.required ? '必需' : '可选' }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column label="支持状态" width="100">
                <template #default="{ row }">
                  <el-tag :type="row.supported ? 'success' : 'danger'" size="small">
                    {{ row.supported ? '已支持' : '未支持' }}
                  </el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="note" label="说明" min-width="220" />
            </el-table>
          </article>

          <article class="info-card info-card--full">
            <div class="info-card__title"><el-icon><Tools /></el-icon><span>业务能力</span></div>
            <div class="capability-grid">
              <div class="capability-item">
                <span class="capability-label">文件上传</span>
                <el-tag :type="system.capabilities.upload_enabled ? 'success' : 'warning'" size="small">
                  {{ system.capabilities.upload_enabled ? '已开启' : '已关闭' }}
                </el-tag>
              </div>
              <div class="capability-item">
                <span class="capability-label">启用文件分类</span>
                <strong>{{ system.capabilities.enabled_file_categories }}</strong>
              </div>
              <div class="capability-item">
                <span class="capability-label">日志保留天数</span>
                <strong>{{ system.capabilities.log_retention_days }}</strong>
              </div>
              <div class="capability-item">
                <span class="capability-label">日志清理命令</span>
                <el-tag :type="system.capabilities.log_cleanup_registered ? 'success' : 'warning'" size="small">
                  {{ yesNo(system.capabilities.log_cleanup_registered) }}
                </el-tag>
              </div>
              <div class="capability-item">
                <span class="capability-label">富文本编辑器</span>
                <el-tag :type="system.capabilities.richeditor_enabled ? 'success' : 'warning'" size="small">
                  {{ yesNo(system.capabilities.richeditor_enabled) }}
                </el-tag>
              </div>
              <div class="capability-item">
                <span class="capability-label">上传目录可写</span>
                <el-tag :type="system.capabilities.upload_directory_writable ? 'success' : 'danger'" size="small">
                  {{ yesNo(system.capabilities.upload_directory_writable) }}
                </el-tag>
              </div>
            </div>
          </article>
        </template>
      </section>
    </div>
  </PageContainer>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Cpu, Coin, Document, Goods, Monitor, Picture, Refresh, Tools } from '@element-plus/icons-vue';
import PageContainer from '../../components/PageContainer.vue';
import { dashboard } from '../../api/dashboard.api';

const stats = ref(null);
const loading = ref(false);
const error = ref('');

const system = computed(() => stats.value?.system ?? null);
const statusMeta = computed(() => {
  if (!system.value) return { text: '未检测', type: 'info' };
  return system.value.status === 'healthy'
    ? { text: '运行正常', type: 'success' }
    : { text: '需要关注', type: 'warning' };
});

function yesNo(value) {
  return value ? '是' : '否';
}

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const res = await dashboard();
    stats.value = res.data;
  } catch (e) {
    error.value = e.message || '系统信息加载失败';
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>

<style scoped>
.dashboard { display: flex; flex-direction: column; gap: 24px; }
.section { display: flex; flex-direction: column; gap: 14px; }
.section-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.section-title { margin: 0; font-size: 15px; font-weight: 600; color: var(--el-text-color-primary); }
.section-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.checked-at { font-size: 12px; color: var(--el-text-color-secondary); }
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
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 16px; }
.info-card {
  min-width: 0;
  padding: 18px;
  border: 1px solid var(--border-color);
  border-radius: var(--card-radius);
  background: var(--card-bg);
  box-shadow: var(--card-shadow);
}
.info-card--full { grid-column: 1 / -1; }
.info-card__title {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 14px;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}
.system-alert { margin-bottom: 12px; }
.component-table { width: 100%; }
.capability-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
.capability-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 12px 14px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  background: var(--el-fill-color-lighter);
}
.capability-label { font-size: 13px; color: var(--el-text-color-regular); }
.capability-item strong { font-size: 16px; color: var(--el-text-color-primary); }
@media (max-width: 768px) {
  .info-grid { grid-template-columns: 1fr; }
}
</style>
