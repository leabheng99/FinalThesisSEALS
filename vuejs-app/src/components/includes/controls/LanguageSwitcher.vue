<template>
  <!-- Flag button: click to switch between Khmer and English -->
  <div class="dropdown lang-switcher">
    <button type="button" class="lang-toggle" data-bs-toggle="dropdown" aria-expanded="false"
      :title="current.code === 'km' ? 'ប្ដូរភាសា / Change language' : 'Change language / ប្ដូរភាសា'"
      :aria-label="`Language: ${current.name}`">
      <FlagIcon :code="current.code" />
      <span v-if="showLabel" class="lang-label">{{ current.label }}</span>
      <i class="bi bi-chevron-down small"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end p-1">
      <li v-for="l in LOCALES" :key="l.code">
        <button type="button" class="dropdown-item rounded d-flex align-items-center gap-2"
          :class="{ active: l.code === locale }" :lang="l.code" @click="setLocale(l.code)">
          <FlagIcon :code="l.code" />
          <span class="me-auto">{{ l.label }}</span>
          <i v-if="l.code === locale" class="bi bi-check2"></i>
        </button>
      </li>
    </ul>
  </div>
</template>

<script setup>
import { computed } from "vue";
import FlagIcon from "@/components/includes/controls/FlagIcon.vue";
import { LOCALES, locale, setLocale } from "@/i18n";

defineProps({
  // Show the language name next to the flag
  showLabel: { type: Boolean, default: true },
});

const current = computed(() => LOCALES.find((l) => l.code === locale.value) || LOCALES[0]);
</script>

<style scoped>
.lang-toggle {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  height: 2.4rem;
  padding: 0 0.65rem;
  border: 1px solid var(--seals-border);
  border-radius: 0.6rem;
  background: #fff;
  color: #374151;
  font-weight: 600;
  font-size: 0.9rem;
  line-height: 1;
}

.lang-toggle:hover {
  background: #f1f4f9;
}

.lang-toggle .flag {
  font-size: 1.05rem;
}

.dropdown-menu {
  min-width: 10rem;
}

.dropdown-item.active {
  background: var(--seals-primary-soft);
  color: var(--seals-primary-dark);
  font-weight: 600;
}
</style>
