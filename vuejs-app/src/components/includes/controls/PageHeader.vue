<template>
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h3 class="mb-0">{{ title }}</h3>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item">
              <router-link :to="{ name: 'dashboard' }">Home</router-link>
            </li>
            <li v-for="(crumb, i) in breadcrumbs" :key="i" class="breadcrumb-item"
              :class="{ active: i === breadcrumbs.length - 1 }"
              :aria-current="i === breadcrumbs.length - 1 ? 'page' : undefined">
              <router-link v-if="crumb.to && i !== breadcrumbs.length - 1" :to="crumb.to">{{ crumb.label }}</router-link>
              <template v-else>{{ crumb.label }}</template>
            </li>
          </ol>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  // [{ label: 'Branches', to: { name: 'branches' } }, { label: 'Create' }]
  breadcrumbs: { type: Array, default: () => [] },
});
</script>
