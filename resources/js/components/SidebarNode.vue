<template>
  <li v-for="cat in categories" :key="cat.id" class="sidebar-item">
    <a
      href="#"
      class="sidebar-link"
      :class="{ active: activeId === cat.id, 'has-children': cat.children?.length > 0, 'sub-link': level > 0 }"
      @click.prevent="onClick(cat)"
    >
      <i v-if="cat.icon" :class="'io ' + cat.icon + ' icon-fw'"></i>
      <span class="sidebar-text">{{ cat.name }}</span>
      <svg
        v-if="cat.children?.length > 0"
        class="sidebar-arrow"
        :class="{ open: expanded }"
        width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
      ><polyline points="9 18 15 12 9 6" /></svg>
    </a>
    <ul v-if="hasChildren && expanded" class="sidebar-sub">
      <SidebarNode
        :categories="cat.children"
        :active-id="activeId"
        :level="level + 1"
        @navigate="emit('navigate', $event)"
      />
    </ul>
  </li>
</template>

<script setup>
import { ref } from 'vue';

// Referencing itself by name makes this component recursively render the
// full category tree returned by the API.
defineOptions({ name: 'SidebarNode' });

const props = defineProps({
  categories: { type: Array, default: () => [] },
  activeId: { type: [Number, String], default: null },
  level: { type: Number, default: 0 },
});
const emit = defineEmits(['navigate']);

const expanded = ref(false);

function onClick(cat) {
  if (cat.children?.length) {
    expanded.value = !expanded.value;
  }
  emit('navigate', cat.id);
}
</script>
