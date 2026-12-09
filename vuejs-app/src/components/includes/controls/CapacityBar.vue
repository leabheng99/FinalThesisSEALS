<template>
  <div class="capacity-bar" :title="$t('{a} of {b} seats taken', { a: enrolled, b: capacity })">
    <div class="d-flex justify-content-between small mb-1">
      <span><strong>{{ enrolled }}</strong> / {{ capacity }}</span>
      <span v-if="isFull" class="badge text-bg-danger">{{ $t("FULL") }}</span>
      <span v-else class="text-secondary">{{ $t("{n} left", { n: capacity - enrolled }) }}</span>
    </div>
    <div class="progress" role="progressbar" :aria-valuenow="percent" aria-valuemin="0" aria-valuemax="100" style="height: 6px">
      <div class="progress-bar" :class="barClass" :style="{ width: `${percent}%` }"></div>
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({
  enrolled: { type: Number, default: 0 },
  capacity: { type: Number, default: 0 },
});

const isFull = computed(() => props.capacity > 0 && props.enrolled >= props.capacity);
const percent = computed(() => (props.capacity ? Math.min(100, Math.round((props.enrolled / props.capacity) * 100)) : 0));
const barClass = computed(() => (isFull.value ? "bg-danger" : percent.value >= 80 ? "bg-warning" : "bg-success"));
</script>

<style scoped>
.capacity-bar {
  min-width: 120px;
}
</style>
