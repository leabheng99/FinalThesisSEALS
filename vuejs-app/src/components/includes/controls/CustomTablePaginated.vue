<template>
  <div class="card position-relative">
    <div class="card-header">
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <h3 class="card-title mb-0 me-auto">{{ $t(title) }}</h3>
        <!-- Page-specific filters / buttons -->
        <slot name="tools"></slot>
        <!-- Searches as you type (short pause), Enter searches at once, × clears -->
        <form class="table-search" role="search" @submit.prevent="searchNow">
          <i class="bi bi-search search-icon" aria-hidden="true"></i>
          <input v-model="keyword" type="text" class="form-control" :placeholder="$t(searchPlaceholder)"
            :aria-label="$t('Search')" @keydown.esc="clearSearch" />
          <button v-if="keyword" type="button" class="search-clear" :title="$t('Clear search')" :aria-label="$t('Clear search')"
            @click="clearSearch">
            <i class="bi bi-x-circle-fill"></i>
          </button>
        </form>
      </div>
    </div>

    <div class="card-body table-responsive p-0">
      <table class="table table-hover table-striped table-data mb-0">
        <thead>
          <tr>
            <th v-for="col in columns" :key="col.key" :class="col.class">{{ $t(col.label) }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in items" :key="item.id ?? index">
            <td v-for="col in columns" :key="col.key" :class="col.class">
              <slot :name="`cell-${col.key}`" :item="item" :index="index">
                {{ $t(item[col.key] ?? "-") }}
              </slot>
            </td>
          </tr>
          <tr v-if="!loading && items.length === 0">
            <td :colspan="columns.length" class="text-center text-secondary py-5">
              <div class="empty-icon"><i class="bi" :class="keyword ? 'bi-search' : 'bi-inbox'"></i></div>
              <div class="fw-semibold">{{ keyword ? $t('No results for "{q}"', { q: keyword }) : $t(emptyText) }}</div>
              <button v-if="keyword" type="button" class="btn btn-sm btn-link mt-1" @click="clearSearch">{{ $t("Clear search") }}</button>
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
          <span>{{ $t("Show") }}</span>
          <select v-model.number="pageSize" class="form-select form-select-sm" style="width: auto" :aria-label="$t('Rows per page')">
            <option v-for="size in PAGE_SIZES" :key="size" :value="size">{{ size }}</option>
          </select>
          <span>{{ $t("{a}–{b} of {total}", { a: total === 0 ? 0 : (currentPage - 1) * pageSize + 1, b: Math.min(currentPage * pageSize, total), total }) }}</span>
        </div>
        <nav :aria-label="$t('Pagination')">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item" :class="{ disabled: currentPage <= 1 }">
              <button class="page-link" type="button" :aria-label="$t('First page')" @click="go(1)"><i class="bi bi-chevron-double-left"></i></button>
            </li>
            <li class="page-item" :class="{ disabled: currentPage <= 1 }">
              <button class="page-link" type="button" :aria-label="$t('Previous page')" @click="go(currentPage - 1)"><i class="bi bi-chevron-left"></i></button>
            </li>
            <li v-for="p in pages" :key="p" class="page-item" :class="{ active: p === currentPage }">
              <button class="page-link" type="button" @click="go(p)">{{ p }}</button>
            </li>
            <li class="page-item" :class="{ disabled: currentPage >= lastPage }">
              <button class="page-link" type="button" :aria-label="$t('Next page')" @click="go(currentPage + 1)"><i class="bi bi-chevron-right"></i></button>
            </li>
            <li class="page-item" :class="{ disabled: currentPage >= lastPage }">
              <button class="page-link" type="button" :aria-label="$t('Last page')" @click="go(lastPage)"><i class="bi bi-chevron-double-right"></i></button>
            </li>
          </ul>
        </nav>
      </div>
    </div>

    <div v-if="loading" class="card-loading-overlay">
      <div class="spinner-border text-primary" role="status"><span class="visually-hidden">{{ $t("Loading...") }}</span></div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, watch } from "vue";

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

// Live search: wait for a short pause in typing, and skip if the text did not really change
const SEARCH_DELAY_MS = 400;
let searchTimer = null;
let lastSearched = (keyword.value || "").trim();

function searchNow() {
  clearTimeout(searchTimer);
  const text = (keyword.value || "").trim();
  if (text === lastSearched) return;
  lastSearched = text;
  emit("search", text);
}

function clearSearch() {
  keyword.value = "";
  searchNow();
}

watch(keyword, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(searchNow, SEARCH_DELAY_MS);
});

onBeforeUnmount(() => clearTimeout(searchTimer));
</script>

<style scoped>
.table-search {
  position: relative;
  width: 260px;
  max-width: 100%;
}

.table-search .form-control {
  padding-left: 2.25rem;
  padding-right: 2rem;
  background-color: #f8fafc;
}

.table-search .form-control:focus {
  background-color: #fff;
}

.search-icon {
  position: absolute;
  left: 0.8rem;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  pointer-events: none;
}

.search-clear {
  position: absolute;
  right: 0.4rem;
  top: 50%;
  transform: translateY(-50%);
  border: 0;
  background: transparent;
  color: #94a3b8;
  padding: 0.15rem 0.3rem;
  line-height: 1;
}

.search-clear:hover {
  color: #475569;
}

.empty-icon {
  width: 3.5rem;
  height: 3.5rem;
  margin: 0 auto 0.75rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f1f4f9;
  color: #94a3b8;
  font-size: 1.6rem;
}

/* Small screens: search takes the full row under the title and filters */
@media (max-width: 575.98px) {
  .table-search {
    width: 100%;
  }
}
</style>
