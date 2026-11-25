import { ref, watch } from 'vue';
import { ErrorModal } from '@/functions/swal';

/**
 * Server-side paginated list state shared by list pages.
 *
 * @param {Function} fetcher  (params) => axios promise
 * @param {String}   dataKey  key of the array inside response.data (e.g. 'branches')
 * @param {Object}   filters  reactive object of extra query params (e.g. { status: '' })
 */
export function usePaginatedList(fetcher, dataKey, filters = {}) {
  const items = ref([]);
  const currentPage = ref(1);
  const pageSize = ref(10);
  const total = ref(0);
  const lastPage = ref(1);
  const keyword = ref('');
  const loading = ref(false);

  let requestId = 0;

  async function load() {
    const id = ++requestId;
    loading.value = true;
    try {
      // Drop empty filters so they are not sent as "status=" etc.
      const extra = Object.fromEntries(
        Object.entries(filters).filter(([, v]) => v !== '' && v !== null && v !== undefined)
      );
      const response = await fetcher({
        keyword: keyword.value || undefined,
        page: currentPage.value,
        per_page: pageSize.value,
        ...extra,
      });
      if (id !== requestId) return; // a newer request superseded this one

      const { meta } = response.data;
      items.value = response.data[dataKey];
      total.value = meta.total;
      lastPage.value = Math.max(meta.last_page, 1);

      // Requested page no longer exists (e.g. after deleting the last row of the last page)
      if (currentPage.value > lastPage.value) {
        currentPage.value = lastPage.value;
      }
    } catch (error) {
      if (id === requestId && error.response?.status !== 401) ErrorModal(error);
    } finally {
      if (id === requestId) loading.value = false;
    }
  }

  // Go back to page 1; the currentPage watcher loads when the page actually changes
  function reloadFromFirstPage() {
    if (currentPage.value !== 1) {
      currentPage.value = 1;
    } else {
      load();
    }
  }

  function onSearch(searchKeyword) {
    keyword.value = (searchKeyword || '').trim();
    reloadFromFirstPage();
  }

  watch(currentPage, (n, o) => n !== o && load());
  watch(pageSize, (n, o) => n !== o && reloadFromFirstPage());
  watch(() => ({ ...filters }), reloadFromFirstPage, { deep: true });

  // Row number across pages ("No." column)
  function rowNumber(index) {
    return (currentPage.value - 1) * pageSize.value + index + 1;
  }

  return { items, currentPage, pageSize, total, lastPage, keyword, loading, load, onSearch, rowNumber };
}
