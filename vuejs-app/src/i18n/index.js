/**
 * Small two-language (English / Khmer) translation helper, no extra package.
 *
 * The English text is the key:  t("Students")  ->  "សិស្ស" in Khmer, "Students" in English.
 * A text missing from km.js simply stays in English, so nothing breaks while translating.
 * Placeholders:  t("{n} new this month", { n: 5 })
 *
 * Templates use $t(...) (registered in main.js); scripts import { t } from '@/i18n'.
 * t() reads the reactive locale, so everything re-renders when the language changes.
 */
import { ref, watch } from 'vue';
import km from './km';

export const LOCALES = [
  { code: 'km', label: 'ខ្មែរ', name: 'Khmer' },
  { code: 'en', label: 'English', name: 'English' },
];

const STORAGE_KEY = 'locale';
const DICTIONARIES = { km };

function initialLocale() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (LOCALES.some((l) => l.code === saved)) return saved;
  } catch {
    /* storage unavailable */
  }
  return 'km';
}

export const locale = ref(initialLocale());

export function setLocale(code) {
  if (LOCALES.some((l) => l.code === code)) locale.value = code;
}

export function t(text, params) {
  if (text === null || text === undefined) return '';
  const key = String(text);
  const translated = DICTIONARIES[locale.value]?.[key] ?? key;
  if (!params) return translated;
  return translated.replace(/\{(\w+)\}/g, (match, name) => (params[name] ?? match));
}

// Keep <html lang>, a body class (Khmer needs taller lines) and the saved choice in step
watch(
  locale,
  (code) => {
    document.documentElement.lang = code;
    document.body.classList.toggle('lang-km', code === 'km');
    try {
      localStorage.setItem(STORAGE_KEY, code);
    } catch {
      /* storage unavailable */
    }
  },
  { immediate: true }
);

export default {
  install(app) {
    app.config.globalProperties.$t = t;
    app.config.globalProperties.$locale = locale;
  },
};

// Browsers often ship no Khmer (km-KH) date names, so Khmer dates are built here.
const KM_DAYS = ['អាទិត្យ', 'ចន្ទ', 'អង្គារ', 'ពុធ', 'ព្រហស្បតិ៍', 'សុក្រ', 'សៅរ៍'];
const KM_MONTHS = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];
export const khmerDigits = (value) => String(value).replace(/\d/g, (d) => '០១២៣៤៥៦៧៨៩'[d]);

/** Weekday name of a date in the current language, e.g. "ថ្ងៃពុធ" / "Wednesday". */
export function formatWeekday(date = new Date()) {
  if (locale.value === 'km') return `ថ្ងៃ${KM_DAYS[date.getDay()]}`;
  return date.toLocaleDateString('en-GB', { weekday: 'long' });
}

/** Full date in the current language, e.g. "ថ្ងៃពុធ ទី៩ ខែធ្នូ ឆ្នាំ២០២៦" / "Wednesday, 9 December 2026". */
export function formatLongDate(date = new Date()) {
  if (locale.value === 'km') {
    return `${formatWeekday(date)} ទី${khmerDigits(date.getDate())} ខែ${KM_MONTHS[date.getMonth()]} ឆ្នាំ${khmerDigits(date.getFullYear())}`;
  }
  return date.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
}

/** Month and year, e.g. "ធ្នូ ២០២៦" / "December 2026". */
export function formatMonthYear(date) {
  if (locale.value === 'km') return `${KM_MONTHS[date.getMonth()]} ${khmerDigits(date.getFullYear())}`;
  return date.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
}

/** Short month name for chart axes, e.g. "ធ្នូ" / "Dec". */
export function formatMonthShort(date) {
  if (locale.value === 'km') return KM_MONTHS[date.getMonth()];
  return date.toLocaleDateString('en-GB', { month: 'short' });
}
