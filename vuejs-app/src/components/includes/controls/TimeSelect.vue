<template>
  <!-- 24-hour time picker (hour + minute) — avoids AM/PM mistakes of the native time input -->
  <div class="input-group has-validation time-select">
    <select :id="id" v-model="hour" class="form-select time-hour" :class="{ 'is-invalid': invalid }" :aria-label="`${label} hour`">
      <option value="" disabled>{{ $t("Hour") }}</option>
      <option v-for="h in HOURS" :key="h.value" :value="h.value">{{ $t(h.label) }}</option>
    </select>
    <span class="input-group-text">:</span>
    <select v-model="minute" class="form-select" :class="{ 'is-invalid': invalid }" :aria-label="`${label} minute`">
      <option value="" disabled>{{ $t("Min") }}</option>
      <option v-for="m in minutes" :key="m" :value="m">{{ m }}</option>
    </select>
    <slot></slot>
  </div>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({
  id: { type: String, default: undefined },
  label: { type: String, default: "Time" },
  invalid: { type: Boolean, default: false },
  minuteStep: { type: Number, default: 5 },
});

// "HH:MM" (24-hour) or ""
const model = defineModel({ type: String, default: "" });

const pad = (n) => String(n).padStart(2, "0");

// e.g. "08 (8 AM)", "12 (12 PM noon)", "20 (8 PM)"
const HOURS = Array.from({ length: 24 }, (_, h) => {
  const twelve = h % 12 === 0 ? 12 : h % 12;
  const suffix = h < 12 ? "AM" : "PM";
  const note = h === 0 ? " midnight" : h === 12 ? " noon" : "";
  return { value: pad(h), label: `${pad(h)} (${twelve} ${suffix}${note})` };
});

const hour = computed({
  get: () => (model.value ? model.value.slice(0, 2) : ""),
  set: (h) => (model.value = `${h}:${minute.value || "00"}`),
});

const minute = computed({
  get: () => (model.value ? model.value.slice(3, 5) : ""),
  set: (m) => (model.value = `${hour.value || "08"}:${m}`),
});

// 00, 05, 10 ... 55 — plus the current value if it is off-step (e.g. an existing 17:31)
const minutes = computed(() => {
  const list = [];
  for (let m = 0; m < 60; m += props.minuteStep) list.push(pad(m));
  if (minute.value && !list.includes(minute.value)) list.push(minute.value);
  return list.sort();
});
</script>

<style scoped>
/* The hour label ("19 (7 PM)") needs more room than the minute */
.time-select .time-hour {
  flex: 1.7 1 0;
}

/* Keep the red border but drop Bootstrap's error icon, which would hide the selected text */
.time-select .form-select.is-invalid {
  --bs-form-select-bg-icon: none;
  padding-right: 2.25rem;
}
</style>
