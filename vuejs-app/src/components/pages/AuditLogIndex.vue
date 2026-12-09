<template>
  <main class="app-main">
    <PageHeader :title="$t('Audit Log')" :breadcrumbs="[{ label: 'Administration' }, { label: 'Audit Log' }]" />

    <div class="app-content">
      <div class="container-fluid">
        <CustomTablePaginated :title="$t('Activity')" :columns="columns" :items="items" :loading="loading"
          empty-text="No activity recorded." search-placeholder="Description or record ID..."
          v-model:current-page="currentPage" v-model:page-size="pageSize" v-model:last-page="lastPage"
          v-model:total="total" v-model:keyword="keyword" @search="onSearch">
          <template #tools>
            <input v-model="filters.date_from" type="date" class="form-control" style="width: auto" :aria-label="$t('From')" />
            <input v-model="filters.date_to" type="date" class="form-control" style="width: auto" :aria-label="$t('To')" />
            <select v-model="filters.action" class="form-select" style="width: auto" :aria-label="$t('Action')">
              <option value="">{{ $t("All actions") }}</option>
              <option v-for="a in actions" :key="a" :value="a">{{ a }}</option>
            </select>
            <select v-model="filters.auditable_type" class="form-select" style="width: auto" :aria-label="$t('Record type')">
              <option value="">{{ $t("All records") }}</option>
              <option v-for="t in types" :key="t" :value="t">{{ t }}</option>
            </select>
          </template>

          <template #cell-created_at="{ item }"><span class="text-nowrap">{{ formatDateTime(item.created_at) }}</span></template>
          <template #cell-user="{ item }">{{ item.user?.name || $t("System") }}<div class="small text-secondary">{{ item.ip_address }}</div></template>
          <template #cell-action="{ item }"><span class="badge" :class="actionBadge(item.action)">{{ item.action }}</span></template>
          <template #cell-record="{ item }">{{ $t(item.auditable_type ? `${item.auditable_type} #${item.auditable_id}` : "-") }}</template>
          <template #cell-details="{ item }">
            <div v-if="item.description" class="small">{{ item.description }}</div>
            <details v-if="item.new_values || item.old_values" class="small">
              <summary class="text-primary">{{ changeSummary(item) }}</summary>
              <table class="table table-sm table-bordered mb-0 mt-1">
                <thead><tr><th>{{ $t("Field") }}</th><th>{{ $t("Before") }}</th><th>{{ $t("After") }}</th></tr></thead>
                <tbody>
                  <tr v-for="f in changedFields(item)" :key="f">
                    <td><code>{{ f }}</code></td>
                    <td class="text-break">{{ show(item.old_values?.[f]) }}</td>
                    <td class="text-break">{{ show(item.new_values?.[f]) }}</td>
                  </tr>
                </tbody>
              </table>
            </details>
          </template>
        </CustomTablePaginated>
      </div>
    </div>
  </main>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import CustomTablePaginated from "@/components/includes/controls/CustomTablePaginated.vue";
import PageHeader from "@/components/includes/controls/PageHeader.vue";
import { apiGetAuditLogs } from "@/functions/api/admin";
import { formatDateTime } from "@/functions/format";
import { usePaginatedList } from "@/functions/paginatedList";

const columns = [
  { key: "created_at", label: "When" },
  { key: "user", label: "User" },
  { key: "action", label: "Action", class: "text-center" },
  { key: "record", label: "Record" },
  { key: "details", label: "Details" },
];

const filters = reactive({ date_from: "", date_to: "", action: "", auditable_type: "" });
const actions = ref([]);
const types = ref([]);

// Keep the action/type lists that come back with each page
async function fetchLogs(params) {
  const response = await apiGetAuditLogs(params);
  actions.value = response.data.actions;
  types.value = response.data.types;
  return response;
}

const { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch } =
  usePaginatedList(fetchLogs, "logs", filters);

onMounted(load);

function changedFields(item) {
  return [...new Set([...Object.keys(item.old_values || {}), ...Object.keys(item.new_values || {})])];
}

function changeSummary(item) {
  const n = changedFields(item).length;
  return `${n} field(s)`;
}

function show(value) {
  if (value === null || value === undefined) return "—";
  return typeof value === "object" ? JSON.stringify(value) : String(value);
}

function actionBadge(action) {
  return {
    created: "text-bg-success",
    updated: "text-bg-primary",
    deleted: "text-bg-danger",
    void: "text-bg-danger",
    refund: "text-bg-warning",
    capacity_override: "text-bg-warning",
    signin: "text-bg-light border",
    signout: "text-bg-light border",
  }[action] || "text-bg-secondary";
}
</script>
