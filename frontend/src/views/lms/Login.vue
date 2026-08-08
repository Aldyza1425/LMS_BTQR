<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/api';
import { useToast } from '@/composables/useToast';
import ToastNotification from '@/components/ToastNotification.vue';

const router = useRouter();
const { success, error: showError } = useToast();
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const isLoading = ref(false);

// Bersihkan sesi lama saat halaman login dibuka
onMounted(() => {
  localStorage.removeItem('btqr_token');
  localStorage.removeItem('btqr_role');
  localStorage.removeItem('btqr_user');
});

const handleLogin = async () => {
  if (!email.value || !password.value) return;
  
  try {
    isLoading.value = true;
    const response = await api.post('/login', {
      login: email.value,
      email: email.value,
      password: password.value
    });

    if (response.data.success) {
      const { token, role } = response.data.data;
      localStorage.setItem('btqr_token', token);
      localStorage.setItem('btqr_role', role);
      success(`Selamat datang! Anda login sebagai ${role}.`)

      if (role === 'admin') {
        router.push('/admin');
      } else if (role === 'pengajar') {
        router.push('/pengajar');
      } else {
        router.push('/siswa');
      }
    }
  } catch (err: any) {
    console.error('Login error:', err);
    const message = err.response?.data?.message || 'Login gagal. Periksa kembali email/username dan password Anda.';
    showError(message);
  } finally {
    isLoading.value = false;
  }
};
</script>

<template>
  <div class="login-page">
    <ToastNotification />
    
    <div class="login-wrapper">
      <!-- LEFT: Branding Panel -->
      <div class="panel-left">
        <!-- Background image + overlay -->
        <img src="/hero_bg.png" alt="" class="panel-bg" />
        <div class="panel-overlay"></div>
        
        <!-- Content -->
        <div class="panel-content">
          <!-- Top: Logo row -->
          <div class="panel-top">
            <div class="logo-row">
              <img src="/logo_btqr.png" alt="BTQR" class="panel-logo" />
              <span class="logo-label">BTQR</span>
            </div>
          </div>

          <!-- Center: Main text -->
          <div class="panel-center">
            <h1 class="panel-title">
              Platform<br/>
              <span class="title-highlight">Bimbingan Bahasa Arab</span>
            </h1>
            <p class="panel-desc">
              Belajar Bahasa Arab secara interaktif bersama Bait Tahfizh Al-Qur'an Ridhallah — persiapan menuju kampus impian di Timur Tengah.
            </p>
          </div>

          <!-- Bottom: Stats -->
          <div class="panel-bottom">
            <div class="stat-row">
              <div class="stat-item">
                <span class="material-symbols-outlined stat-icon">translate</span>
                <span class="stat-text">Bahasa Arab</span>
              </div>
              <div class="stat-divider"></div>
              <div class="stat-item">
                <span class="material-symbols-outlined stat-icon">quiz</span>
                <span class="stat-text">Try Out</span>
              </div>
              <div class="stat-divider"></div>
              <div class="stat-item">
                <span class="material-symbols-outlined stat-icon">play_circle</span>
                <span class="stat-text">Video Modul</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- RIGHT: Form Panel -->
      <div class="panel-right">
        <div class="form-wrapper">
          <!-- Header -->
          <div class="form-header">
            <h2 class="form-title">Masuk ke Akun</h2>
            <p class="form-subtitle">Masukkan kredensial Anda untuk melanjutkan</p>
          </div>

          <!-- Form -->
          <form @submit.prevent="handleLogin" class="login-form">
            <div class="field">
              <label class="field-label">Email atau Username</label>
              <div class="field-box">
                <span class="material-symbols-outlined field-icon">person</span>
                <input 
                  v-model="email"
                  type="text" 
                  placeholder="Email atau nama/username"
                  required
                />
              </div>
            </div>

            <div class="field">
              <div class="label-row">
                <label class="field-label">Kata Sandi</label>
                <a href="#" class="forgot">Lupa password?</a>
              </div>
              <div class="field-box">
                <span class="material-symbols-outlined field-icon">lock</span>
                <input 
                  v-model="password"
                  :type="showPassword ? 'text' : 'password'" 
                  placeholder="Masukkan kata sandi"
                  required
                />
                <button type="button" @click="showPassword = !showPassword" class="eye-toggle">
                  <span class="material-symbols-outlined">{{ showPassword ? 'visibility_off' : 'visibility' }}</span>
                </button>
              </div>
            </div>

            <button type="submit" class="btn-submit" :disabled="isLoading">
              <span v-if="isLoading" class="spinner"></span>
              <span v-else class="material-symbols-outlined" style="font-size:20px">arrow_forward</span>
              {{ isLoading ? 'Memproses...' : 'Masuk Sekarang' }}
            </button>
          </form>

          <!-- Footer -->
          <div class="form-footer">
            <a href="/" class="back-home">
              <span class="material-symbols-outlined" style="font-size:16px">arrow_back</span>
              Kembali ke Beranda
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* ===== Page ===== */
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1.5rem;
  background: #eef1ee;
}

/* ===== Wrapper ===== */
.login-wrapper {
  display: flex;
  width: 100%;
  max-width: 960px;
  min-height: 560px;
  border-radius: 24px;
  overflow: hidden;
  box-shadow:
    0 0 0 1px rgba(0,0,0,0.04),
    0 4px 8px rgba(0,0,0,0.03),
    0 16px 48px rgba(0,0,0,0.08);
}

/* ===== Left Panel ===== */
.panel-left {
  width: 45%;
  position: relative;
  overflow: hidden;
  display: flex;
}

.panel-bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.panel-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(
    160deg,
    rgba(0, 77, 46, 0.92) 0%,
    rgba(0, 109, 62, 0.88) 40%,
    rgba(0, 85, 48, 0.94) 100%
  );
}

.panel-content {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 2.25rem;
  width: 100%;
}

/* Top */
.panel-top {
  flex-shrink: 0;
}

.logo-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.panel-logo {
  width: 44px;
  height: 44px;
  border-radius: 11px;
  object-fit: cover;
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

.logo-label {
  font-family: var(--font-headline, 'Plus Jakarta Sans', sans-serif);
  font-weight: 800;
  font-size: 1.15rem;
  color: #ffffff;
  letter-spacing: 0.04em;
}

/* Center */
.panel-center {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 0.75rem 0;
}

.panel-title {
  font-family: var(--font-headline, 'Plus Jakarta Sans', sans-serif);
  font-size: 1.85rem;
  font-weight: 800;
  color: rgba(255,255,255,0.9);
  line-height: 1.25;
  margin-bottom: 1rem;
}

.title-highlight {
  color: #ffffff;
  position: relative;
}

.panel-desc {
  font-size: 0.88rem;
  color: rgba(255,255,255,0.6);
  line-height: 1.65;
  max-width: 320px;
}

/* Bottom */
.panel-bottom {
  flex-shrink: 0;
}

.stat-row {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.85rem 1rem;
  background: rgba(255,255,255,0.08);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 14px;
  backdrop-filter: blur(8px);
}

.stat-item {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex: 1;
  justify-content: center;
}

.stat-icon {
  font-size: 16px;
  color: rgba(255,255,255,0.5);
}

.stat-text {
  font-size: 0.7rem;
  font-weight: 600;
  color: rgba(255,255,255,0.7);
  white-space: nowrap;
}

.stat-divider {
  width: 1px;
  height: 20px;
  background: rgba(255,255,255,0.12);
  flex-shrink: 0;
}

/* ===== Right Panel ===== */
.panel-right {
  width: 55%;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem;
}

.form-wrapper {
  width: 100%;
  max-width: 360px;
}

/* Header */
.form-header {
  margin-bottom: 2rem;
}

.form-title {
  font-family: var(--font-headline, 'Plus Jakarta Sans', sans-serif);
  font-size: 1.6rem;
  font-weight: 800;
  color: #111;
  margin-bottom: 0.3rem;
}

.form-subtitle {
  font-size: 0.85rem;
  color: #aaa;
}

/* Form */
.login-form {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.field-label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #555;
  padding-left: 2px;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.forgot {
  font-size: 0.73rem;
  font-weight: 600;
  color: var(--color-primary);
  text-decoration: none;
  opacity: 0.75;
  transition: opacity 0.2s;
}
.forgot:hover { opacity: 1; }

/* Input box */
.field-box {
  display: flex;
  align-items: center;
  background: #f6f7f8;
  border: 1.5px solid transparent;
  border-radius: 12px;
  transition: all 0.25s ease;
}

.field-box:hover {
  background: #f0f1f3;
}

.field-box:focus-within {
  background: #fff;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px rgba(0,109,62,0.1);
}

.field-icon {
  padding-left: 14px;
  font-size: 20px;
  color: #c5c5c5;
  transition: color 0.2s;
  user-select: none;
}

.field-box:focus-within .field-icon {
  color: var(--color-primary);
}

.field-box input {
  flex: 1;
  padding: 12px 14px;
  border: none;
  background: transparent;
  outline: none;
  font-size: 0.88rem;
  color: #1a1a1a;
  font-family: inherit;
}

.field-box input::placeholder {
  color: #ccc;
}

.eye-toggle {
  padding: 0 12px;
  background: none;
  border: none;
  cursor: pointer;
  color: #c5c5c5;
  display: flex;
  align-items: center;
  transition: color 0.2s;
}
.eye-toggle:hover { color: #777; }
.eye-toggle .material-symbols-outlined { font-size: 20px; }

/* Submit */
.btn-submit {
  margin-top: 0.6rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  width: 100%;
  padding: 13px;
  background: var(--color-primary);
  color: #fff;
  border: none;
  border-radius: 12px;
  font-size: 0.92rem;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  transition: all 0.25s ease;
  box-shadow: 0 4px 16px rgba(0,109,62,0.22);
}

.btn-submit:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 24px rgba(0,109,62,0.32);
}

.btn-submit:active:not(:disabled) {
  transform: translateY(0);
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinner {
  width: 18px;
  height: 18px;
  border: 2.5px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Footer */
.form-footer {
  margin-top: 2rem;
  padding-top: 1.25rem;
  border-top: 1px solid #f2f2f2;
  text-align: center;
}

.back-home {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.82rem;
  font-weight: 500;
  color: #bbb;
  text-decoration: none;
  transition: color 0.2s;
}
.back-home:hover { color: var(--color-primary); }

/* ===== Responsive ===== */
@media (max-width: 768px) {
  .login-wrapper {
    flex-direction: column;
    max-width: 440px;
    min-height: auto;
  }

  .panel-left {
    width: 100%;
    min-height: 220px;
  }

  .panel-title {
    font-size: 1.4rem;
  }

  .panel-right {
    width: 100%;
    padding: 2rem 1.75rem;
  }
}
</style>
