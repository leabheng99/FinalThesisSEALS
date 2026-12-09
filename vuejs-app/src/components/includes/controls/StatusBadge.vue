<template>
  <span class="badge" :class="`text-bg-${meta.badge}`">{{ $t(meta.label) }}</span>
</template>

<script setup>
import { computed } from "vue";
import { getStatusMeta } from "@/functions/status";

const props = defineProps({
  // branch, classroom, user, course, teacher, schedule, term, level, category, class, student,
  // enrollment, payment, transaction, invoice
  type: { type: String, required: true },
  status: { type: String, default: "" },
});

const meta = computed(() => getStatusMeta(props.type, props.status));
</script>
