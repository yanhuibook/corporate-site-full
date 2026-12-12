import { Odometer, Document, Files, FolderOpened, Goods, Lock, Picture, Setting, Tickets, Tools, User } from '@element-plus/icons-vue';

const ICONS = {
  dashboard: Odometer,
  news: Document,
  categories: Files,
  'product-categories': Files,
  products: Goods,
  cases: Picture,
  pages: Document,
  files: FolderOpened,
  settings: Tools,
  'system-settings': Setting,
  users: User,
  roles: Lock,
  profile: User,
  logs: Tickets
};

/** 菜单图标兜底：meta.icon 优先，其次按路由路径映射，最后统一回退到 Document。 */
export function resolveMenuIcon(item) {
  const icon = item?.meta?.icon;
  if (icon) return icon;
  return ICONS[item?.path] || Document;
}
