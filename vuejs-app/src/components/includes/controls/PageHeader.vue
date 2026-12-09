<template>
  <div class="app-content-header">
    <div class="container-fluid">
      <ol class="breadcrumb mb-1">
        <li class="breadcrumb-item">
          <router-link :to="{ name: 'dashboard' }"><i class="bi bi-house-door me-1"></i>{{ $t("Home") }}</router-link>
        </li>
        <li v-for="(crumb, i) in breadcrumbs" :key="i" class="breadcrumb-item"
          :class="{ active: i === breadcrumbs.length - 1 }"
          :aria-current="i === breadcrumbs.length - 1 ? 'page' : undefined">
          <router-link v-if="crumb.to && i !== breadcrumbs.length - 1" :to="crumb.to">{{ $t(crumb.label) }}</router-link>
          <template v-else>{{ $t(crumb.label) }}</template>
        </li>
      </ol>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="me-auto">
          <h3 class="mb-0">{{ $t(title) }}</h3>
          <p v-if="subtitle" class="page-subtitle mb-0">{{ $t(subtitle) }}</p>
        </div>
        <!-- Optional page actions (buttons) -->
        <slot></slot>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: "" },
  // [{ label: 'Branches', to: { name: 'branches' } }, { label: 'Create' }]
  breadcrumbs: { type: Array, default: () => [] },
});
</script>

<style scoped>
.breadcrumb {
  font-size: 0.82rem;
}

.breadcrumb a {
  text-decoration: none;
  color: #64748b;
}

.breadcrumb a:hover {
  color: var(--seals-primary);
}

.page-subtitle {
  color: #64748b;
  font-size: 0.92rem;
  margin-top: 0.15rem;
}
</style>
