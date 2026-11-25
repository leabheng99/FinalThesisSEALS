<template>
  <footer class="app-footer">
    <div class="float-end d-none d-sm-inline">Version 1.0</div>
    <strong>&copy; {{ year }} School Management System.</strong>
  </footer>
</template>

<script setup>
const year = new Date().getFullYear();
</script>
