<template>
  <div>
    <PageToolbar>
      <template #left>
        <a-input-search v-model:value="keyword" placeholder="搜索用户名/邮箱" style="width: 250px" @search="handleSearch" allow-clear />
      </template>
    </PageToolbar>

    <div class="admin-card">
      <a-table :dataSource="store.items" :columns="columns" :loading="store.loading" :pagination="pagination" @change="handleTableChange" row-key="id" size="middle">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'role'">
            <a-select
              :value="record.role || 'user'"
              size="small"
              style="width: 110px"
              :disabled="record.id === currentUserId"
              @change="(val) => onRoleChange(record, val)"
            >
              <a-select-option value="user">普通用户</a-select-option>
              <a-select-option value="vip">VIP</a-select-option>
              <a-select-option value="admin">管理员</a-select-option>
              <a-select-option value="super_admin">超级管理员</a-select-option>
            </a-select>
          </template>
          <template v-if="column.key === 'email_verified_at'">
            <a-tag :color="record.email_verified_at ? 'green' : 'orange'">{{ record.email_verified_at ? '已验证' : '未验证' }}</a-tag>
          </template>
          <template v-if="column.key === 'created_at'">
            {{ formatDate(record.created_at) }}
          </template>
          <template v-if="column.key === 'actions'">
            <a-popconfirm v-if="record.id !== currentUserId" title="确定删除此用户？该操作不可恢复。" @confirm="handleDelete(record.id)">
              <a-tooltip title="删除">
                <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
              </a-tooltip>
            </a-popconfirm>
          </template>
        </template>
      </a-table>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { message, Modal } from 'antdv-next';
import { DeleteOutlined } from '@ant-design/icons-vue';
import PageToolbar from '../components/PageToolbar.vue';
import { useAdminUsersStore } from '../stores/adminUsers';

const store = useAdminUsersStore();
const keyword = ref('');

const ROLE_LABELS = { user: '普通用户', vip: 'VIP', admin: '管理员', super_admin: '超级管理员' };

const currentUserId = computed(() => {
  // 后台管理员账号与前台用户体系独立，无自删风险；保留字段占位
  return -1;
});

const columns = [
  { title: 'ID', dataIndex: 'id', key: 'id', width: 60 },
  { title: '用户名', dataIndex: 'name', key: 'name' },
  { title: '邮箱', dataIndex: 'email', key: 'email' },
  { title: '角色', dataIndex: 'role', key: 'role', width: 130 },
  { title: '邮箱状态', key: 'email_verified_at', width: 90 },
  { title: '注册时间', dataIndex: 'created_at', key: 'created_at', width: 120 },
  { title: '操作', key: 'actions', width: 100 },
];

const pagination = computed(() => ({
  total: store.total,
  current: store.currentFilters.page,
  pageSize: store.currentFilters.limit,
  showTotal: (total) => `共 ${total} 条`,
}));

onMounted(() => {
  store.fetchList();
});

function handleSearch(val) {
  store.fetchList({ keyword: val, page: 1 });
}

function handleTableChange(pag) {
  store.fetchList({ page: pag.current, limit: pag.pageSize });
}

function onRoleChange(record, newRole) {
  const oldRole = record.role || 'user';
  if (oldRole === newRole) return;
  Modal.confirm({
    title: '确认修改角色？',
    content: `将 ${record.name} 从「${ROLE_LABELS[oldRole] || oldRole}」改为「${ROLE_LABELS[newRole]}」`,
    okText: '确定',
    cancelText: '取消',
    onOk: async () => {
      try {
        await store.update(record.id, { role: newRole });
        message.success('角色已更新');
        store.fetchList();
      } catch {
        // 错误提示已由 request 拦截器统一弹出
      }
    },
  });
}

async function handleDelete(id) {
  try {
    await store.remove(id);
    message.success('删除成功');
    store.fetchList();
  } catch {
    // 错误提示已由 request 拦截器统一弹出
  }
}

function formatDate(date) {
  if (!date) return '';
  return new Date(date).toLocaleDateString('zh-CN');
}
</script>

<style scoped>
.page-toolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 16px;
}
</style>