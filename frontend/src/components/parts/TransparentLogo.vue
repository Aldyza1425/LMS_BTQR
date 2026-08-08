<template>
  <div 
    class="flex items-center justify-center overflow-hidden rounded-full"
    :class="containerClass"
    :style="{
      backgroundColor: '#ffffff',
      boxShadow: '0 1px 4px rgba(0,0,0,0.1)',
    }"
  >
    <img 
      src="/logo_btqr.png" 
      alt="Logo BTQR" 
      class="w-full h-full object-cover"
    />
  </div>
</template>

<script setup lang="ts">
defineProps<{
  containerClass?: string;
  scale?: number;
}>();
</script>
