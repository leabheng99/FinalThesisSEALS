<template>
  <!-- Profile photo, or the user's initials on a coloured circle when there is no photo -->
  <span class="user-avatar" :class="photo ? 'has-photo' : variantClass"
    :style="{ width: `${size}px`, height: `${size}px`, flexBasis: `${size}px`, fontSize: `${Math.round(size * 0.38)}px` }"
    :title="name || undefined">
    <img v-if="photo" :src="photo" :alt="name ? `${name}'s photo` : 'Profile photo'" @error="broken = true" />
    <template v-else>{{ initials }}</template>
  </span>
</template>

<script setup>
import { computed, ref, watch } from "vue";

const props = defineProps({
  name: { type: String, default: "" },
  // "data:image/...;base64,..." from the API (user.avatar)
  src: { type: String, default: "" },
  size: { type: Number, default: 36 },
  // Bootstrap colour for the initials circle (primary, danger, ...); empty = school gradient
  variant: { type: String, default: "" },
});

const broken = ref(false);
watch(() => props.src, () => (broken.value = false));

const photo = computed(() => (props.src && !broken.value ? props.src : ""));
const variantClass = computed(() => (props.variant ? `text-bg-${props.variant}` : "brand"));

// "Sok Dara" -> "SD"; one word -> first two letters (works for Khmer names too)
const initials = computed(() => {
  const parts = (props.name || "").trim().split(/\s+/).filter(Boolean);
  if (!parts.length) return "?";
  const letters = parts.length > 1 ? [...parts[0]][0] + [...parts[parts.length - 1]][0] : [...parts[0]].slice(0, 2).join("");
  return letters.toUpperCase();
});
</script>

<style scoped>
.user-avatar {
  flex: 0 0 auto;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  letter-spacing: 0.02em;
  overflow: hidden;
  user-select: none;
}

.user-avatar.brand {
  color: #fff;
  background: linear-gradient(135deg, #2160c4, #0d2147);
}

.user-avatar.has-photo {
  background: #e9edf3;
}

.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
</style>
