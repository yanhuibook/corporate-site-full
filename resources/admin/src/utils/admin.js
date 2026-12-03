import { reactive } from 'vue';

export const currentAdmin = reactive({ id: 0, username: '' });

export function setCurrentAdmin(admin) {
  currentAdmin.id = Number(admin?.id || 0);
  currentAdmin.username = String(admin?.username || '');
}

export function clearCurrentAdmin() {
  setCurrentAdmin(null);
}
