import type { Directive } from 'vue';

/**
 * v-animate directive
 * Menggunakan IntersectionObserver untuk trigger animasi saat elemen masuk viewport.
 * 
 * Usage:
 *   v-animate                          → default fade-up
 *   v-animate="'fade-left'"            → slide dari kiri
 *   v-animate="'fade-right'"           → slide dari kanan
 *   v-animate="'fade-up'"              → slide dari bawah (default)
 *   v-animate="'zoom-in'"              → zoom in
 *   v-animate="'fade-in'"              → fade saja
 * 
 * Modifiers:
 *   v-animate.delay-100                → delay 100ms
 *   v-animate.delay-200                → delay 200ms
 *   v-animate.delay-300                → delay 300ms
 *   v-animate.delay-400                → delay 400ms
 */

const animateDirective: Directive = {
  mounted(el: HTMLElement, binding) {
    const animationType = binding.value || 'fade-up';

    // Set initial state
    el.classList.add('scroll-animate', `animate-${animationType}`);
    el.style.opacity = '0';

    // Apply delay from modifiers
    if (binding.modifiers) {
      for (const mod of Object.keys(binding.modifiers)) {
        if (mod.startsWith('delay-')) {
          const delay = mod.replace('delay-', '');
          el.style.transitionDelay = `${delay}ms`;
        }
      }
    }

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            // Small timeout to ensure CSS transition works
            requestAnimationFrame(() => {
              el.classList.add('animate-visible');
              el.style.opacity = '';
            });
            observer.unobserve(el);
          }
        });
      },
      {
        threshold: 0.12,
        rootMargin: '0px 0px -40px 0px',
      }
    );

    observer.observe(el);

    // Store observer for cleanup
    (el as any)._scrollObserver = observer;
  },

  unmounted(el: HTMLElement) {
    const observer = (el as any)._scrollObserver;
    if (observer) {
      observer.unobserve(el);
      observer.disconnect();
    }
  },
};

export default animateDirective;
