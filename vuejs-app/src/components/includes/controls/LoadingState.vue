<template>
  <!-- Same look as the LoadingModal popup (functions/swal.js): a title with the blue ring under it.
       overlay: cover the parent card (position: relative) while its data reloads. -->
  <div :class="overlay ? 'card-loading-overlay' : 'loading-state'" role="status" aria-live="polite">
    <div class="loading-box">
      <div class="loading-title">{{ $t(text) }}</div>
      <span class="loading-ring" aria-hidden="true"></span>
    </div>
  </div>
</template>

<script setup>
defineProps({
  text: { type: String, default: "Loading..." },
  overlay: { type: Boolean, default: false },
});
</script>

<style scoped>
.loading-state {
  display: flex;
  justify-content: center;
  padding: 2.5rem 1rem;
}

.loading-box {
  min-width: 220px;
  max-width: 90%;
  padding: 1.5rem 1.5rem 1.75rem;
  text-align: center;
  background: #fff;
  border-radius: 0.75rem;
  box-shadow: 0 1px 2px rgba(16, 24, 40, 0.06), 0 10px 28px rgba(16, 24, 40, 0.1);
}

.loading-title {
  font-size: 1.35rem;
  font-weight: 400;
  color: #595959;
  margin-bottom: 1rem;
}

.loading-ring {
  display: inline-block;
  width: 2.5rem;
  height: 2.5rem;
  border: 0.3rem solid;
  border-color: var(--seals-primary, #2160c4) transparent var(--seals-primary, #2160c4) transparent;
  border-radius: 50%;
  animation: loading-spin 1.2s linear infinite;
}

@keyframes loading-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .loading-ring {
    animation-duration: 3s;
  }
}
</style>
