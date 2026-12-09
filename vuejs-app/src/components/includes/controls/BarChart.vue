<template>
  <!-- Single-series column chart (SVG, no chart library). One hue, recessive grid,
       the last column labelled, the rest on hover. -->
  <div ref="root" class="bar-chart" :style="{ height: `${height}px` }">
    <svg v-if="width" :width="width" :height="height" role="img" :aria-label="ariaLabel">
      <!-- Grid + y-axis values -->
      <g v-for="tick in ticks" :key="tick">
        <line :x1="PAD.left" :x2="width - PAD.right" :y1="y(tick)" :y2="y(tick)" class="grid" :class="{ base: tick === 0 }" />
        <text :x="PAD.left - 8" :y="y(tick)" class="axis-label" text-anchor="end" dominant-baseline="middle">{{ formatAxis(tick) }}</text>
      </g>

      <g v-for="(item, i) in items" :key="item.label">
        <!-- Wide invisible hit area: easier to hover than the thin column -->
        <rect :x="slotX(i)" :y="PAD.top" :width="slot" :height="plotH" fill="transparent"
          @mouseenter="hover = i" @mouseleave="hover = null" />
        <path :d="columnPath(i, item.value)" class="column" :class="{ dim: hover !== null && hover !== i }" />
        <text :x="slotX(i) + slot / 2" :y="height - PAD.bottom + 18" class="axis-label" text-anchor="middle">{{ item.label }}</text>
        <text v-if="i === items.length - 1 && item.value > 0 && hover === null" :x="slotX(i) + slot / 2" :y="y(item.value) - 8"
          class="value-label" text-anchor="middle">{{ format(item.value) }}</text>
      </g>
    </svg>

    <div v-if="hover !== null && width" class="chart-tip" :style="tipStyle">
      <div class="tip-label">{{ items[hover].label }}</div>
      <div class="tip-value">{{ format(items[hover].value) }}</div>
    </div>

    <!-- Same numbers as a table for screen readers -->
    <table class="visually-hidden">
      <caption>{{ ariaLabel }}</caption>
      <tbody>
        <tr v-for="item in items" :key="item.label"><th scope="row">{{ item.label }}</th><td>{{ format(item.value) }}</td></tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";

const props = defineProps({
  items: { type: Array, required: true }, // [{ label, value }]
  format: { type: Function, default: (v) => String(v) },
  formatAxis: { type: Function, default: (v) => String(v) },
  ariaLabel: { type: String, default: "" },
  integer: { type: Boolean, default: false }, // counts: whole-number axis steps
  height: { type: Number, default: 240 },
});

const PAD = { top: 24, right: 8, bottom: 28, left: 48 };
const root = ref(null);
const width = ref(0);
const hover = ref(null);
let observer = null;

onMounted(() => {
  observer = new ResizeObserver(([entry]) => (width.value = Math.floor(entry.contentRect.width)));
  observer.observe(root.value);
});
onBeforeUnmount(() => observer?.disconnect());

const plotH = computed(() => props.height - PAD.top - PAD.bottom);
const slot = computed(() => (width.value - PAD.left - PAD.right) / Math.max(props.items.length, 1));
const slotX = (i) => PAD.left + i * slot.value;

// A "nice" axis maximum (1, 2, 2.5, 5 × 10ⁿ) split into 4 steps
const ticks = computed(() => {
  const max = Math.max(...props.items.map((d) => d.value), 0);
  if (max <= 0) return [0, 1, 2, 3, 4];
  const rough = max / 4;
  const pow = 10 ** Math.floor(Math.log10(rough));
  const step = [1, 2, 2.5, 5, 10].map((m) => m * pow).find((s) => s >= rough);
  const niceStep = props.integer ? Math.max(1, Math.ceil(step)) : step;
  return [0, 1, 2, 3, 4].map((n) => +(n * niceStep).toFixed(6));
});
const top = computed(() => ticks.value[ticks.value.length - 1]);
const y = (v) => PAD.top + plotH.value - (v / top.value) * plotH.value;

// Column with 4px rounded top, square on the baseline
function columnPath(i, value) {
  const w = Math.min(Math.max(slot.value * 0.5, 8), 44);
  const x = slotX(i) + (slot.value - w) / 2;
  const base = y(0);
  const h = Math.max(base - y(value), value > 0 ? 2 : 0);
  if (h === 0) return "";
  const r = Math.min(4, h, w / 2);
  const t = base - h;
  return `M${x},${base} V${t + r} Q${x},${t} ${x + r},${t} H${x + w - r} Q${x + w},${t} ${x + w},${t + r} V${base} Z`;
}

const tipStyle = computed(() => {
  const i = hover.value;
  const left = Math.min(Math.max(slotX(i) + slot.value / 2, 60), width.value - 60);
  return { left: `${left}px`, top: `${Math.max(y(props.items[i].value) - 12, 0)}px` };
});
</script>

<style scoped>
.bar-chart {
  position: relative;
  width: 100%;
}

svg {
  display: block;
  overflow: visible;
}

.grid {
  stroke: #e9edf2;
  stroke-width: 1;
}

.grid.base {
  stroke: #cbd2db;
}

.axis-label {
  font-size: 11px;
  fill: #6b7280;
}

.value-label {
  font-size: 12px;
  font-weight: 700;
  fill: #1f2937;
}

.column {
  fill: var(--seals-primary, #2160c4);
  transition: opacity 0.15s;
}

.column.dim {
  opacity: 0.35;
}

.chart-tip {
  position: absolute;
  transform: translate(-50%, -100%);
  pointer-events: none;
  background: #1f2937;
  color: #fff;
  border-radius: 0.4rem;
  padding: 0.35rem 0.6rem;
  font-size: 0.8rem;
  white-space: nowrap;
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
}

.tip-label {
  opacity: 0.75;
}

.tip-value {
  font-weight: 700;
}
</style>
