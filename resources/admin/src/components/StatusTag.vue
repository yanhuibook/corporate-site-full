<template>
  <el-tag :type="meta.type" size="small">{{ meta.label }}</el-tag>
</template>

<script setup>
import { computed } from 'vue';
import { statusMeta } from '../utils/status';
const props = defineProps({ kind: { type: String, required: true }, value: { type: [String, Number], default: '' } });
const meta = computed(() => statusMeta(props.kind, props.value));
</script>
