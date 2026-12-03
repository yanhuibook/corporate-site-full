import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

// 源码在 resources/admin（Web 根之外），产物输出到 public/admin/dist，
// 由 ThinkPHP 的 /admin/* 路由返回该 dist 的 index.html。
// base 必须指向产物实际 URL，否则静态资源 404 或被入口控制器当 HTML 返回。
export default defineConfig({
  plugins: [vue()],
  base: '/admin/dist/',
  build: {
    outDir: '../../public/admin/dist',
    emptyOutDir: true
  },
  server: {
    proxy: {
      '/api': 'http://127.0.0.1:8000'
    }
  }
});
