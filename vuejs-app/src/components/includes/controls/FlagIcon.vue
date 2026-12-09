<template>
  <!-- Small inline flags (flag emoji do not render on Windows) -->
  <svg v-if="code === 'km'" class="flag" viewBox="0 0 60 40" role="img" aria-label="Cambodia flag">
    <rect width="60" height="40" fill="#032EA1" />
    <rect y="10" width="60" height="20" fill="#E00025" />
    <!-- Angkor Wat (simplified) -->
    <g fill="#fff" stroke="#000" stroke-width="0.35">
      <rect x="15" y="25.2" width="30" height="2.3" />
      <rect x="17" y="22.6" width="26" height="2.6" />
      <path d="M18.5 22.6v-4h3v4zM38.5 22.6v-4h3v4z" />
      <path d="M19 18.6l1-4.2 1 4.2zM39 18.6l1-4.2 1 4.2z" />
      <path d="M23.5 22.6v-5h3v5zM33.5 22.6v-5h3v5z" />
      <path d="M24 17.6l1-4.6 1 4.6zM34 17.6l1-4.6 1 4.6z" />
      <path d="M27.5 22.6v-6.4h5v6.4z" />
      <path d="M28.2 16.2l1.8-6.6 1.8 6.6z" />
    </g>
  </svg>
  <svg v-else class="flag" viewBox="0 0 60 40" role="img" aria-label="United Kingdom flag">
    <clipPath id="flag-uk-clip"><rect width="60" height="40" /></clipPath>
    <g clip-path="url(#flag-uk-clip)">
      <rect width="60" height="40" fill="#012169" />
      <path d="M0 0L60 40M60 0L0 40" stroke="#fff" stroke-width="8" />
      <path d="M0 0L60 40M60 0L0 40" stroke="#C8102E" stroke-width="3" />
      <path d="M30 0v40M0 20h60" stroke="#fff" stroke-width="12" />
      <path d="M30 0v40M0 20h60" stroke="#C8102E" stroke-width="7" />
    </g>
  </svg>
</template>

<script setup>
defineProps({
  // 'km' (Cambodia) or 'en' (United Kingdom)
  code: { type: String, required: true },
});
</script>

<style scoped>
.flag {
  width: 1.5em;
  height: 1em;
  border-radius: 2px;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.12);
  flex: 0 0 auto;
  vertical-align: middle;
}
</style>
