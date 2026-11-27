<template>
  <div>
    <PageToolbar>
      <template #right>
        <a-button v-if="embedUrl" :loading="loading" @click="reload"><ReloadOutlined /> 刷新</a-button>
      </template>
    </PageToolbar>

    <a-skeleton v-if="loading" active :paragraph="{ rows: 10 }" class="admin-card" style="padding: 24px" />

    <div v-else-if="!enabled" class="admin-card docker-disabled" style="padding: 32px; text-align: center">
      <HddOutlined style="font-size: 40px; color: var(--admin-text-muted, #999)" />
      <div style="margin-top: 12px; font-weight: 600">Docker 管理未启用</div>
      <div style="margin-top: 6px; color: var(--admin-text-muted, #999); font-size: 13px">
        请在环境变量中配置 <code>NAVIO_URL</code> 指向你的 Navio 面板地址后重启应用。
      </div>
    </div>

    <div v-else class="admin-card docker-embed-card">
      <iframe
        :key="iframeKey"
        :src="embedUrl"
        class="docker-embed-frame"
        title="Docker 管理"
        allow="clipboard-write"
        referrerpolicy="no-referrer"
      ></iframe>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { ReloadOutlined, HddOutlined } from '@ant-design/icons-vue';
import request from '../utils/request';
import PageToolbar from '../components/PageToolbar.vue';

const loading = ref(true);
const enabled = ref(false);
const embedUrl = ref('');
const iframeKey = ref(0);

async function load() {
  loading.value = true;
  try {
    const { data } = await request.get('/admin/api/docker/embed');
    enabled.value = !!data?.enabled;
    embedUrl.value = data?.url || '';
  } catch {
    enabled.value = false;
    embedUrl.value = '';
  } finally {
    loading.value = false;
  }
}

function reload() {
  iframeKey.value += 1; // 强制 iframe 重新加载 Navio
}

onMounted(load);
</script>

<style scoped>
.docker-embed-card {
  padding: 0;
  overflow: hidden;
}
.docker-embed-frame {
  display: block;
  width: 100%;
  /* 占满内容区剩余高度；AdminLayout 的内容区是 flex 纵向布局 */
  height: calc(100vh - 130px);
  border: 0;
  background: #fff;
}
.docker-disabled code {
  background: rgba(0, 0, 0, 0.06);
  padding: 2px 6px;
  border-radius: 4px;
  font-family: monospace;
}
</style>
