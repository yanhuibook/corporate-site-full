<template>
  <div class="rich-editor">
    <Toolbar :editor="editorRef" :defaultConfig="toolbarConfig" mode="default" />
    <Editor v-model="innerValue" :defaultConfig="editorConfig" mode="default" @onCreated="handleCreated" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, shallowRef } from 'vue';
import { ElMessage } from 'element-plus';
import '@wangeditor/editor/dist/css/style.css';
import { Editor, Toolbar } from '@wangeditor/editor-for-vue';
import { uploadFile } from '../api/file.api';

const props = defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);

const innerValue = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value)
});

const editorRef = shallowRef(null);
const toolbarConfig = { excludeMenuKeys: ['uploadVideo'] };
const editorConfig = {
  placeholder: '请输入详细内容…',
  MENU_CONF: {
    uploadImage: {
      customUpload(file, insertFn) {
        uploadEditorImage(file, insertFn);
      }
    }
  }
};

async function uploadEditorImage(file, insertFn) {
  try {
    const res = await uploadFile(file, 'image');
    const data = res.data || {};
    insertFn(data.url, data.original_name || '', data.url);
  } catch (e) {
    ElMessage.error(e.message || '图片上传失败');
  }
}

function handleCreated(editor) {
  editorRef.value = editor;
}

onBeforeUnmount(() => {
  if (editorRef.value) editorRef.value.destroy();
  editorRef.value = null;
});
</script>

<style scoped>
.rich-editor { border: 1px solid var(--border-color); border-radius: var(--ctrl-radius); overflow: hidden; background: #fff; }
.rich-editor :deep(.w-e-toolbar) { border-bottom: 1px solid var(--border-color); flex-wrap: wrap; }
.rich-editor :deep(.w-e-text-container),
.rich-editor :deep(.w-e-scroll),
.rich-editor :deep([data-slate-editor]) { min-height: 320px; }
.rich-editor :deep(.w-e-text-container [data-slate-editor]) { padding: 12px 16px; line-height: 1.7; }
</style>
