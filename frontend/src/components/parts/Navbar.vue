<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import TransparentLogo from './TransparentLogo.vue';

const route = useRoute();
const isHomePage = computed(() => route.path === '/');

const isScrolled = ref(false);
const isMobileMenuOpen = ref(false);

const handleScroll = () => {
  isScrolled.value = window.scrollY > 50;
};

onMounted(() => {
  window.addEventListener('scroll', handleScroll);
  handleScroll();
});

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll);
});

const isCompact = computed(() => isScrolled.value || !isHomePage.value);
</script>

<template>
  <nav
    :style="{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      zIndex: 50,
      padding: isCompact ? '0.5rem 1.5rem' : '0.85rem 1.5rem',
      backgroundColor: isCompact ? '#ffffff' : 'transparent',
      boxShadow: isCompact ? '0 1px 3px rgba(0,0,0,0.08), 0 2px 8px rgba(0,0,0,0.05)' : 'none',
      borderBottom: isCompact ? '1px solid #f0f0f0' : 'none',
      transition: 'all 0.3s ease',
    }"
  >
    <div style="max-width: 80rem; margin: 0 auto; display: flex; align-items: center; justify-content: space-between;">
      <!-- Logo + Brand -->
      <RouterLink to="/" style="display: flex; align-items: center; gap: 0.75rem; text-decoration: none;">
        <TransparentLogo 
          :container-class="isCompact ? 'h-9 w-9' : 'h-11 w-11'"
          :style="{ transition: 'all 0.3s ease' }"
        />
        <span
          :style="{
            fontFamily: 'var(--font-headline)',
            fontWeight: 800,
            fontSize: isCompact ? '1.1rem' : '1.25rem',
            color: isCompact ? 'var(--color-primary)' : '#ffffff',
            letterSpacing: '0.02em',
            transition: 'all 0.3s ease',
          }"
        >BTQR</span>
      </RouterLink>

      <!-- Desktop Menu -->
      <div class="hidden md:flex" style="align-items: center; gap: 1.5rem;">
        <a 
          href="/login"
          :style="{
            padding: '0.55rem 1.75rem',
            borderRadius: '0.5rem',
            fontWeight: 700,
            fontSize: '0.85rem',
            cursor: 'pointer',
            transition: 'all 0.3s ease',
            backgroundColor: isCompact ? 'var(--color-primary)' : '#ffffff',
            color: isCompact ? '#ffffff' : 'var(--color-primary)',
            boxShadow: '0 2px 8px rgba(0,0,0,0.1)',
            textDecoration: 'none',
          }"
        >
          Masuk LMS
        </a>
      </div>

      <!-- Mobile Toggle -->
      <button 
        @click="isMobileMenuOpen = !isMobileMenuOpen"
        class="md:hidden"
        :style="{
          padding: '0.5rem',
          color: isCompact ? '#1a1a1a' : '#ffffff',
          transition: 'color 0.3s ease',
          background: 'none',
          border: 'none',
          cursor: 'pointer',
        }"
      >
        <span class="material-symbols-outlined">
          {{ isMobileMenuOpen ? 'close' : 'menu' }}
        </span>
      </button>
    </div>

    <!-- Mobile Menu -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="translate-y-[-20px] opacity-0"
      enter-to-class="translate-y-0 opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="translate-y-0 opacity-100"
      leave-to-class="translate-y-[-20px] opacity-0"
    >
      <div 
        v-if="isMobileMenuOpen"
        class="md:hidden"
        :style="{
          position: 'absolute',
          top: '100%',
          left: 0,
          right: 0,
          backgroundColor: '#ffffff',
          boxShadow: '0 10px 30px rgba(0,0,0,0.1)',
          borderTop: '1px solid #f3f4f6',
          overflow: 'hidden',
        }"
      >
        <div style="display: flex; flex-direction: column; padding: 1.5rem; gap: 1rem;">
          <a 
            href="/login"
            :style="{
              fontSize: '1rem',
              fontWeight: 700,
              textAlign: 'center',
              padding: '0.75rem 1.5rem',
              borderRadius: '0.5rem',
              backgroundColor: 'var(--color-primary)',
              color: '#ffffff',
              boxShadow: '0 4px 12px rgba(0,109,62,0.2)',
              textDecoration: 'none',
              transition: 'all 0.3s ease',
            }"
            @click="isMobileMenuOpen = false"
          >
            Masuk LMS
          </a>
        </div>
      </div>
    </Transition>
  </nav>
</template>
