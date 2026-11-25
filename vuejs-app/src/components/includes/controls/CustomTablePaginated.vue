<template>
  <div class="card position-relative">
    <div class="card-header">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <h3 class="card-title mb-0 me-auto">{{ title }}</h3>
        <!-- Page-specific filters / buttons -->
        <slot name="tools"></slot>
        <form class="input-group" style="width: 240px" role="search" @submit.prevent="emit('search', keyword)">
          <input v-model="keyword" type="search" class="form-control" :placeholder="searchPlaceholder"
            aria-label="Search" />
          <button class="btn btn-outline-secondary" type="submit" aria-label="Search">
            <i class="bi bi-search"></i>
          </button>
        </form>
      </div>
    </div>

    <div class="card-body table-responsive p-0">
      <table class="table table-hover table-striped table-data mb-0">
        <thead>
          <tr>
            <th v-for="col in columns" :key="col.key" :class="col.class">{{ col.label }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in items" :key="item.id ?? index">
            <td v-for="col in columns" :key="col.key" :class="col.class">
              <slot :name="`cell-${col.key}`" :item="item" :index="index">
                {{ item[col.key] ?? "-" }}
              </slot>
            </td>
          </tr>
          <tr v-if="!loading && items.length === 0">
            <td :colspan="columns.length" class="text-center text-secondary py-5">
              <i class="bi bi-inbox fs-1 d-block mb-2"></i>
              {{ emptyText }}
            </td>
          </tr>
          <tr v-if="loading && items.length === 0">
            <td :colspan="columns.length" class="py-5"></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="card-footer">
      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 text-secondary small">
          <span>Show</span>
          <select v-model.number="pageSize" class="form-select form-select-sm" style="width: auto" aria-label="Rows per page">
            <option v-for="size in PAGE_SIZES" :key="size" :value="size">{{ size }}</option>
          </select>
          <span>
            {{ total === 0 ? 0 : (currentPage - 1) * pageSize + 1 }}–{{ Math.min(currentPage * pageSize, total) }}
            of {{ total }}
          </span>
        </div>
        <nav aria-label="Pagination">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item" :class="{ disabled: currentPage <= 1 }">
              <button class="page-link" type="button" aria-label="First page" @click="go(1)"><i class="bi bi-chevron-double-left"></i></button>
            </li>
            <li class="page-item" :class="{ disabled: currentPage <= 1 }">
              <button class="page-link" type="button" aria-label="Previous page" @click="go(currentPage - 1)"><i class="bi bi-chevron-left"></i></button>
            </li>
            <li v-for="p in pages" :key="p" class="page-item" :class="{ active: p === currentPage }">
              <button class="page-link" type="button" @click="go(p)">{{ p }}</button>
            </li>
            <li class="page-item" :class="{ disabled: currentPage >= lastPage }">
              <button class="page-link" type="button" aria-label="Next page" @click="go(currentPage + 1)"><i class="bi bi-chevron-right"></i></button>
            </li>
            <li class="page-item" :class="{ disabled: currentPage >= lastPage }">
              <button class="page-link" type="button" aria-label="Last page" @click="go(lastPage)"><i class="bi bi-chevron-double-right"></i></button>
            </li>
          </ul>
        </nav>
      </div>
    </div>

    <div v-if="loading" class="card-loading-overlay">
      <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";

const PAGE_SIZES = [10, 25, 50, 100];

const props = defineProps({
  title: { type: String, required: true },
  // [{ key: 'branch_code', label: 'Branch Code', class: 'text-center' }]
  columns: { type: Array, required: true },
  items: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  emptyText: { type: String, default: "No records found." },
  searchPlaceholder: { type: String, default: "Search..." },
});

const emit = defineEmits(["search"]);

const currentPage = defineModel("currentPage", { type: Number, default: 1 });
const pageSize = defineModel("pageSize", { type: Number, default: 10 });
const lastPage = defineModel("lastPage", { type: Number, default: 1 });
const total = defineModel("total", { type: Number, default: 0 });
const keyword = defineModel("keyword", { type: String, default: "" });

// Window of up to 5 page numbers around the current page
const pages = computed(() => {
  const span = 2;
  const start = Math.max(1, Math.min(currentPage.value - span, lastPage.value - span * 2));
  const end = Math.min(lastPage.value, start + span * 2);
  const result = [];
  for (let p = start; p <= end; p++) result.push(p);
  return result;
});

function go(page) {
  if (page >= 1 && page <= lastPage.value && page !== currentPage.value && !props.loading) {
    currentPage.value = page;
  }
}
</script>
