<template>
  <div class="text-center text-secondary py-5" role="status">
    <div class="spinner-border text-primary mb-2" aria-hidden="true"></div>
    <div>{{ $t(text) }}</div>
  </div>
</template>

<script setup>
defineProps({
  text: { type: String, default: "Loading..." },
});
</script>
