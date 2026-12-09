<template>
  <footer class="app-footer">
    <div class="float-end d-none d-sm-inline">{{ $t("Version 1.0") }}</div>
    &copy; {{ year }} <strong class="text-primary">{{ $t("Southeast Asia Language School") }}</strong>{{ $t(". All rights reserved.") }}
  </footer>
</template>

<script setup>
const year = new Date().getFullYear();
</script>
