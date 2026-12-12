<template>
  <PageContainer title="页面管理" description="维护关于我们、联系我们及页内章节">
    <el-tabs v-model="activeTab" class="pages-tabs">
      <el-tab-pane v-for="root in rootOrder" :key="root.code" :label="root.label" :name="root.code">
        <el-form :model="form[root.code]" label-width="120px" class="pages-form" @submit.prevent="save">
          <el-card shadow="never" class="settings-card">
            <template #header>
              <div class="settings-card__title">基础信息</div>
              <div class="settings-card__desc">固定页面 `{{ root.label }}`，路由与标识不可修改</div>
            </template>
            <el-form-item label="页面标题">
              <el-input v-model="form[root.code].title" class="ctrl" placeholder="请输入页面标题" />
            </el-form-item>
            <el-form-item label="副标题">
              <el-input v-model="form[root.code].subtitle" class="ctrl" placeholder="可选，展示在标题下方" />
            </el-form-item>
            <el-form-item label="摘要">
              <el-input v-model="form[root.code].summary" placeholder="可选，用于章节卡片和 SEO 摘要" />
            </el-form-item>
            <el-form-item label="状态">
              <el-select v-model="form[root.code].status" class="ctrl">
                <el-option label="发布" value="published" />
                <el-option label="草稿" value="draft" />
              </el-select>
            </el-form-item>
          </el-card>

          <el-card shadow="never" class="settings-card">
            <template #header>
              <div class="settings-card__title">正文内容</div>
              <div class="settings-card__desc">内容少时直接写正文即可，无需创建章节</div>
            </template>
            <el-form-item label="正文">
              <el-input v-model="form[root.code].content" type="textarea" :rows="8" placeholder="支持简单 HTML；联系方式请到站点设置维护" />
            </el-form-item>
            <el-form-item label="SEO 标题">
              <el-input v-model="form[root.code].seo_title" class="ctrl" placeholder="留空则使用页面标题" />
            </el-form-item>
            <el-form-item label="SEO 描述">
              <el-input v-model="form[root.code].seo_description" type="textarea" :rows="2" placeholder="用于搜索引擎摘要" />
            </el-form-item>
          </el-card>

          <el-card shadow="never" class="settings-card">
            <template #header>
              <div class="page-card-header">
                <div>
                  <div class="settings-card__title">页内章节</div>
                  <div class="settings-card__desc">默认在当前页内展示；内容变长后可改为独立子页</div>
                </div>
                <el-button @click="addChild(root.code)">新增章节</el-button>
              </div>
            </template>
            <el-collapse v-if="form[root.code].children.length" v-model="openChildren[root.code]" class="page-children">
              <el-collapse-item v-for="(child, index) in form[root.code].children" :key="child.key" :name="child.key">
                <template #title>
                  <span class="page-child-title">{{ child.title || '未命名章节' }}</span>
                  <span class="page-child-code">{{ child.code }}</span>
                </template>
                <div class="page-child-form">
                  <el-form-item label="标识">
                    <el-input v-model="child.code" class="ctrl" placeholder="如 history，只能小写字母、数字和连字符" />
                  </el-form-item>
                  <el-form-item label="标题">
                    <el-input v-model="child.title" class="ctrl" placeholder="请输入章节标题" />
                  </el-form-item>
                  <el-form-item label="副标题">
                    <el-input v-model="child.subtitle" class="ctrl" placeholder="可选" />
                  </el-form-item>
                  <el-form-item label="摘要">
                    <el-input v-model="child.summary" placeholder="页内卡片摘要" />
                  </el-form-item>
                  <el-form-item label="展示方式">
                    <el-select v-model="child.view_mode" class="ctrl">
                      <el-option label="页内章节" value="section" />
                      <el-option label="独立子页" value="page" />
                    </el-select>
                  </el-form-item>
                  <el-form-item label="状态">
                    <el-select v-model="child.status" class="ctrl">
                      <el-option label="发布" value="published" />
                      <el-option label="草稿" value="draft" />
                    </el-select>
                  </el-form-item>
                  <el-form-item label="排序">
                    <el-input-number v-model="child.sort" :min="0" :max="9999" />
                  </el-form-item>
                  <el-form-item label="正文">
                    <el-input v-model="child.content" type="textarea" :rows="5" placeholder="章节正文，支持简单 HTML" />
                  </el-form-item>
                  <div class="page-child-actions">
                    <el-button type="danger" plain @click="removeChild(root.code, index)">删除章节</el-button>
                  </div>
                </div>
              </el-collapse-item>
            </el-collapse>
            <el-empty v-else description="暂无章节，内容少时直接填正文即可" />
          </el-card>
        </el-form>
      </el-tab-pane>
    </el-tabs>

    <template #footer>
      <el-button type="primary" :loading="saving" @click="save">保存页面</el-button>
      <el-button :disabled="saving" @click="load">重新载入</el-button>
    </template>
  </PageContainer>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { ElMessage } from 'element-plus';
import PageContainer from '../../components/PageContainer.vue';
import { getPages, savePages } from '../../api/pages.api';

const rootOrder = [
  { code: 'about', label: '关于我们', defaultTitle: '关于我们' },
  { code: 'contact', label: '联系我们', defaultTitle: '联系我们' }
];

function makeRoot(meta) {
  return {
    title: meta.defaultTitle,
    subtitle: '',
    summary: '',
    content: '',
    status: 'published',
    seo_title: '',
    seo_description: '',
    children: []
  };
}

function normalizeRoot(meta, data = {}) {
  const base = makeRoot(meta);
  return {
    ...base,
    ...data,
    title: data.title || base.title,
    status: data.status || base.status,
    children: (data.children || []).map((child) => ({
      ...child,
      key: child.id ? `id-${child.id}` : `new-${child.code}-${Math.random().toString(36).slice(2)}`,
      sort: Number(child.sort || 0),
      view_mode: child.view_mode || 'section',
      status: child.status || 'published'
    }))
  };
}

const activeTab = ref('about');
const saving = ref(false);
const form = reactive({
  about: makeRoot(rootOrder[0]),
  contact: makeRoot(rootOrder[1])
});
const openChildren = reactive({ about: [], contact: [] });

async function load() {
  try {
    const res = await getPages();
    const map = new Map((res.data || []).map((root) => [root.code, root]));
    for (const meta of rootOrder) {
      Object.assign(form[meta.code], normalizeRoot(meta, map.get(meta.code)));
      openChildren[meta.code] = [];
    }
  } catch (e) {
    ElMessage.error(e.message || '页面内容加载失败');
  }
}

function addChild(code) {
  const child = {
    id: 0,
    key: `new-${Date.now()}-${Math.random().toString(36).slice(2)}`,
    code: `section-${Date.now().toString(36)}`,
    title: '新章节',
    subtitle: '',
    summary: '',
    content: '',
    view_mode: 'section',
    status: 'published',
    sort: form[code].children.length * 10
  };
  form[code].children.push(child);
  openChildren[code].push(child.key);
}

function removeChild(code, index) {
  form[code].children.splice(index, 1);
}

function buildPayload() {
  const payload = {};
  for (const meta of rootOrder) {
    const root = form[meta.code];
    payload[meta.code] = {
      title: root.title,
      subtitle: root.subtitle,
      summary: root.summary,
      content: root.content,
      status: root.status,
      seo_title: root.seo_title,
      seo_description: root.seo_description,
      children: root.children.map((child) => {
        const { key, ...rest } = child;
        return rest;
      })
    };
  }
  return payload;
}

async function save() {
  saving.value = true;
  try {
    await savePages(buildPayload());
    ElMessage.success('已保存');
    await load();
  } catch (e) {
    ElMessage.error(e.message || '保存失败');
  } finally {
    saving.value = false;
  }
}

onMounted(load);
</script>
