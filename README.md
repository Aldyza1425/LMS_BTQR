# 🕌 BTQR-LMS — Learning Management System Bait Tahfiz Al-Qur'an Ridhallah

Sistem Manajemen Pembelajaran (LMS) berbasis web untuk Bait Tahfiz Al-Qur'an Ridhallah, dirancang untuk mempermudah proses belajar mengajar, pengelolaan modul, tryout & kuis, absensi, serta pemantauan perkembangan hafalan dan nilai santri/siswa.

---

## 🛠️ Teknologi (Tech Stack)

### **Backend**
- **Framework**: [Laravel 12](https://laravel.com/)
- **Authentication**: [Laravel Sanctum](https://laravel.com/docs/sanctum)
- **Language**: PHP 8.2+
- **Database**: MySQL / MariaDB

### **Frontend**
- **Framework**: [Vue 3](https://vuejs.org/) (Composition API) + TypeScript
- **Build Tool**: [Vite](https://vitejs.dev/)
- **State Management**: [Pinia](https://pinia.vuejs.org/)
- **Routing**: [Vue Router 4](https://router.vuejs.org/)
- **Styling**: [Tailwind CSS 4](https://tailwindcss.com/)
- **HTTP Client**: [Axios](https://axios-http.com/)

---

## ✨ Fitur Utama

- 📚 **Manajemen Modul & Pembelajaran**: Akses materi pembelajaran dan modul tahfiz secara terstruktur.
- 📝 **Tryout & Kuis Interaktif**: Pengerjaan kuis dan tryout secara online dengan kalkulasi nilai otomatis.
- 📊 **Laporan & Transkrip Nilai**: Pemantauan hasil kuis dan tryout bagi siswa dan pengajar.
- 👤 **Manajemen Profil & Akun**: Pengaturan data diri, foto profil, dan keamanan akun.
- 🔐 **Autentikasi Berbasis Peran**: Sistem akses terpisah sesuai peran pengembang dan pengguna.

---

## 📁 Struktur Proyek

```text
LMS-BTQR/
├── backend/            # Aplikasi Laravel 12 (REST API)
│   ├── app/            # Controllers, Middleware, Services
│   ├── config/         # Konfigurasi aplikasi
│   ├── database/       # Migrations, Seeders, Factories
│   └── routes/         # Route API (api.php)
│
├── frontend/           # Aplikasi Vue 3 + Vite
│   ├── src/            # Source code (Components, Views, Stores, Router)
│   └── public/         # Aset publik
│
└── start.bat           # Script otomatis menjalankan Backend & Frontend (Windows)
```

---

## 🚀 Panduan Instalasi & Penggunaan

### 1. Prasyarat Sistem
- **Node.js**: v20.19.0 atau v22+
- **PHP**: v8.2+
- **Composer**: v2.x
- **Database**: MySQL / MariaDB (Laragon / XAMPP)

### 2. Setup Backend (Laravel)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

### 3. Setup Frontend (Vue 3)
```bash
cd ../frontend
npm install
```

---

## ⚡ Menjalankan Aplikasi

### Cara Cepat (Windows)
Cukup jalankan file `start.bat` di direktori utama:
```cmd
start.bat
```

### Cara Manual
1. **Menjalankan Backend**:
   ```bash
   cd backend
   php artisan serve --host=127.0.0.1 --port=8000
   ```
2. **Menjalankan Frontend**:
   ```bash
   cd frontend
   npm run dev
   ```

Aplikasi dapat diakses di browser melalui:
- **Frontend**: [http://localhost:5173](http://localhost:5173)
- **Backend API**: [http://127.0.0.1:8000](http://127.0.0.1:8000)
