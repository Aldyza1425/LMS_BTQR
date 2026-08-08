<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    // ── Profil Lembaga ──────────────────────────────────────
    public function getLembaga()
    {
        $settings = [
            'nama'    => config('btqr.nama',    'BTQR - Baca Tulis Qur\'an & Relevansi'),
            'telepon' => config('btqr.telepon', '08123456789'),
            'email'   => config('btqr.email',   'info@btqr.ac.id'),
            'alamat'  => config('btqr.alamat',  'Jl. Pendidikan No. 1, Jakarta'),
        ];

        // Ambil dari DB jika sudah pernah disimpan
        $stored = \App\Models\Setting::whereIn('key', ['nama','telepon','email','alamat'])->pluck('value','key');
        foreach ($stored as $key => $val) {
            $settings[$key] = $val;
        }

        return response()->json($settings);
    }

    public function saveLembaga(Request $request)
    {
        $data = $request->validate([
            'nama'    => 'required|string|max:200',
            'telepon' => 'required|string|max:20',
            'email'   => 'required|email|max:100',
            'alamat'  => 'required|string|max:300',
        ]);

        foreach ($data as $key => $value) {
            \App\Models\Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return response()->json(['message' => 'Profil lembaga berhasil disimpan.']);
    }

    // ── Pengaturan Sistem ────────────────────────────────────
    public function getSystem()
    {
        $passing = \App\Models\Setting::where('key', 'passing_grade')->value('value') ?? 70;

        return response()->json([
            'passing_grade' => (int) $passing,
        ]);
    }

    public function saveSystem(Request $request)
    {
        $data = $request->validate([
            'passing_grade' => 'required|integer|min:0|max:100',
        ]);

        \App\Models\Setting::updateOrCreate(
            ['key' => 'passing_grade'],
            ['value' => $data['passing_grade']]
        );

        return response()->json(['message' => 'Pengaturan sistem berhasil disimpan.']);
    }

    // ── Ganti Password Admin ─────────────────────────────────
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        $admin = $request->user();

        if (!Hash::check($data['current_password'], $admin->password)) {
            return response()->json([
                'message' => 'Password lama tidak sesuai.'
            ], 422);
        }

        $admin->update(['password' => Hash::make($data['new_password'])]);

        return response()->json(['message' => 'Password berhasil diubah.']);
    }

    // ── Backup Database (Excel Format) ───────────────────────
    public function backup(Request $request)
    {
        $type = $request->input('type', 'all'); // all | siswa | modul | try_out | nilai

        $timestamp = now()->format('Ymd_His');
        $filename  = "Backup_{$type}_{$timestamp}.xls";

        $htmlContent = match ($type) {
            'siswa'   => $this->exportSiswaHtml(),
            'modul'   => $this->exportModulHtml(),
            'try_out' => $this->exportTryOutHtml(),
            'nilai'   => $this->exportNilaiHtml(),
            default   => $this->exportAllHtml(),
        };

        return response($htmlContent, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    private function wrapExcelHtml(string $title, string $bodyContent): string
    {
        $exportedAt = now()->isoFormat('D MMMM YYYY, HH:mm') . ' WIB';
        return <<<HTML
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<!--[if gte mso 9]>
<xml>
 <x:ExcelWorkbook>
  <x:ExcelWorksheets>
   <x:ExcelWorksheet>
    <x:Name>Sheet1</x:Name>
    <x:WorksheetOptions>
     <x:DisplayGridlines/>
    </x:WorksheetOptions>
   </x:ExcelWorksheet>
  </x:ExcelWorksheets>
 </x:ExcelWorkbook>
</xml>
<![endif]-->
<style>
  body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
  .title-header { font-size: 16pt; font-weight: bold; color: #006D3E; text-align: center; padding: 12px; }
  .subtitle-header { font-size: 10pt; color: #6B7280; text-align: center; padding-bottom: 15px; }
  .section-banner { font-size: 12pt; font-weight: bold; color: #FFFFFF; background-color: #1F2937; padding: 8px 12px; text-align: left; }
  table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
  th { background-color: #006D3E; color: #FFFFFF; font-weight: bold; text-align: center; vertical-align: middle; border: 1px solid #004D2C; padding: 8px 12px; }
  td { border: 1px solid #D1D5DB; padding: 7px 10px; vertical-align: middle; }
  tr:nth-child(even) td { background-color: #F9FAFB; }
  .text-center { text-align: center; }
  .text-right { text-align: right; }
  .badge-success { background-color: #DEF7EC; color: #03543F; font-weight: bold; padding: 3px 8px; }
  .badge-danger { background-color: #FDE8E8; color: #9B1C1C; font-weight: bold; padding: 3px 8px; }
</style>
</head>
<body>
  <div class="title-header">LMS BTQR - {$title}</div>
  <div class="subtitle-header">Tanggal Dieksport: {$exportedAt}</div>
  {$bodyContent}
</body>
</html>
HTML;
    }

    private function exportSiswaHtml(): string
    {
        $siswas = \App\Models\Siswa::latest()->get();
        $rows = '';

        foreach ($siswas as $idx => $s) {
            $no = $idx + 1;
            $status = $s->is_active !== false ? '<span class="badge-success">Aktif</span>' : '<span class="badge-danger">Non-Aktif</span>';
            $tgl = $s->created_at ? $s->created_at->format('d/m/Y H:i') : '-';
            $domisili = htmlspecialchars($s->domisili ?? '-');
            $phone = htmlspecialchars($s->phone ?? '-');
            $email = htmlspecialchars($s->email ?? '-');
            $name = htmlspecialchars($s->name ?? '-');

            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td>{$name}</td>
                <td>{$email}</td>
                <td>'{$phone}</td>
                <td>{$domisili}</td>
                <td class='text-center'>{$status}</td>
                <td class='text-center'>{$tgl}</td>
            </tr>";
        }

        $table = "
        <table>
            <thead>
                <tr>
                    <th width='50'>No</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Domisili</th>
                    <th>Status</th>
                    <th>Tanggal Terdaftar</th>
                </tr>
            </thead>
            <tbody>
                {$rows}
            </tbody>
        </table>";

        return $this->wrapExcelHtml('DATA SISWA & AKUN', $table);
    }

    private function exportModulHtml(): string
    {
        $moduls = \App\Models\Modul::with('materis')->orderBy('urutan', 'asc')->get();
        $rows = '';

        foreach ($moduls as $idx => $m) {
            $no = $idx + 1;
            $materiList = $m->materis->pluck('judul')->map(fn($j) => '• ' . htmlspecialchars($j))->implode('<br>');
            $jumlahMateri = $m->materis->count();
            $status = $m->is_active ? '<span class="badge-success">Aktif</span>' : '<span class="badge-danger">Non-Aktif</span>';
            $judul = htmlspecialchars($m->judul ?? '-');
            $arabic = htmlspecialchars($m->arabic_title ?? '-');
            $slug = htmlspecialchars($m->slug ?? '-');
            $mapel = htmlspecialchars($m->mata_pelajaran ?? 'BTQR');

            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td><b>{$judul}</b></td>
                <td>{$arabic}</td>
                <td>{$slug}</td>
                <td class='text-center'>{$mapel}</td>
                <td class='text-center'>{$jumlahMateri} Materi</td>
                <td>{$materiList}</td>
                <td class='text-center'>{$status}</td>
            </tr>";
        }

        $table = "
        <table>
            <thead>
                <tr>
                    <th width='40'>No</th>
                    <th>Nama Modul</th>
                    <th>Judul Arab</th>
                    <th>Slug</th>
                    <th>Mata Pelajaran</th>
                    <th>Total Materi</th>
                    <th>Daftar Materi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                {$rows}
            </tbody>
        </table>";

        return $this->wrapExcelHtml('MODUL & MATERI PEMBELAJARAN', $table);
    }

    private function exportTryOutHtml(): string
    {
        $tryOuts = \App\Models\TryOut::withCount('soals')->latest()->get();
        $rows = '';

        foreach ($tryOuts as $idx => $to) {
            $no = $idx + 1;
            $status = $to->is_active ? '<span class="badge-success">Aktif</span>' : '<span class="badge-danger">Non-Aktif</span>';
            $tgl = $to->created_at ? $to->created_at->format('d/m/Y H:i') : '-';
            $judul = htmlspecialchars($to->judul ?? '-');
            $durasi = $to->durasi_menit ?? 0;
            $passing = $to->nilai_lulus ?? 70;
            $soalCount = $to->soals_count ?? 0;

            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td><b>{$judul}</b></td>
                <td class='text-center'>{$durasi} Menit</td>
                <td class='text-center'>{$passing}</td>
                <td class='text-center'>{$soalCount} Soal</td>
                <td class='text-center'>{$status}</td>
                <td class='text-center'>{$tgl}</td>
            </tr>";
        }

        $table = "
        <table>
            <thead>
                <tr>
                    <th width='40'>No</th>
                    <th>Judul Try Out</th>
                    <th>Durasi</th>
                    <th>Nilai Lulus (KKM)</th>
                    <th>Jumlah Soal</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                </tr>
            </thead>
            <tbody>
                {$rows}
            </tbody>
        </table>";

        return $this->wrapExcelHtml('BANK SOAL & KONFIGURASI TRY OUT', $table);
    }

    private function exportNilaiHtml(): string
    {
        $hasils = \App\Models\TryOutHasil::with(['user', 'tryOut'])->latest()->get();
        $rows = '';

        foreach ($hasils as $idx => $h) {
            $no = $idx + 1;
            $siswaName = htmlspecialchars($h->user->name ?? 'Siswa Terhapus');
            $siswaEmail = htmlspecialchars($h->user->email ?? '-');
            $tryOutTitle = htmlspecialchars($h->tryOut->judul ?? 'Try Out Terhapus');
            $passingGrade = $h->tryOut->nilai_lulus ?? 70;
            $skor = $h->nilai ?? 0;

            $isLulus = $h->lulus ?? ($skor >= $passingGrade);
            $statusBadge = $isLulus ? '<span class="badge-success">LULUS</span>' : '<span class="badge-danger">TIDAK LULUS</span>';
            $tgl = $h->created_at ? $h->created_at->format('d/m/Y H:i') : '-';

            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td><b>{$siswaName}</b></td>
                <td>{$siswaEmail}</td>
                <td>{$tryOutTitle}</td>
                <td class='text-center'><b>{$skor}</b></td>
                <td class='text-center'>{$passingGrade}</td>
                <td class='text-center'>{$statusBadge}</td>
                <td class='text-center'>{$tgl}</td>
            </tr>";
        }

        $table = "
        <table>
            <thead>
                <tr>
                    <th width='40'>No</th>
                    <th>Nama Siswa</th>
                    <th>Email Siswa</th>
                    <th>Judul Try Out</th>
                    <th>Nilai / Skor</th>
                    <th>KKM</th>
                    <th>Status Hasil</th>
                    <th>Tanggal Ujian</th>
                </tr>
            </thead>
            <tbody>
                {$rows}
            </tbody>
        </table>";

        return $this->wrapExcelHtml('REKAP HASIL UJIAN SISWA', $table);
    }

    private function exportAllHtml(): string
    {
        $siswaHtml = $this->exportSiswaHtmlContent();
        $modulHtml = $this->exportModulHtmlContent();
        $tryOutHtml = $this->exportTryOutHtmlContent();
        $nilaiHtml = $this->exportNilaiHtmlContent();

        $content = "
        <div class='section-banner'>1. REKAP DATA SISWA</div><br>
        {$siswaHtml}<br><br>
        <div class='section-banner'>2. DATA MODUL & MATERI</div><br>
        {$modulHtml}<br><br>
        <div class='section-banner'>3. BANK SOAL & TRY OUT</div><br>
        {$tryOutHtml}<br><br>
        <div class='section-banner'>4. REKAP HASIL UJIAN & NILAI</div><br>
        {$nilaiHtml}";

        return $this->wrapExcelHtml('FULL BACKUP SISTEM', $content);
    }

    private function exportSiswaHtmlContent(): string
    {
        $siswas = \App\Models\Siswa::latest()->get();
        $rows = '';
        foreach ($siswas as $idx => $s) {
            $no = $idx + 1;
            $status = $s->is_active !== false ? '<span class="badge-success">Aktif</span>' : '<span class="badge-danger">Non-Aktif</span>';
            $tgl = $s->created_at ? $s->created_at->format('d/m/Y H:i') : '-';
            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td>".htmlspecialchars($s->name ?? '-')."</td>
                <td>".htmlspecialchars($s->email ?? '-')."</td>
                <td>'".htmlspecialchars($s->phone ?? '-')."</td>
                <td>".htmlspecialchars($s->domisili ?? '-')."</td>
                <td class='text-center'>{$status}</td>
                <td class='text-center'>{$tgl}</td>
            </tr>";
        }
        return "<table><thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Domisili</th><th>Status</th><th>Terdaftar</th></tr></thead><tbody>{$rows}</tbody></table>";
    }

    private function exportModulHtmlContent(): string
    {
        $moduls = \App\Models\Modul::with('materis')->orderBy('urutan', 'asc')->get();
        $rows = '';
        foreach ($moduls as $idx => $m) {
            $no = $idx + 1;
            $materiList = $m->materis->pluck('judul')->map(fn($j) => '• ' . htmlspecialchars($j))->implode('<br>');
            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td><b>".htmlspecialchars($m->judul ?? '-')."</b></td>
                <td>".htmlspecialchars($m->arabic_title ?? '-')."</td>
                <td class='text-center'>".$m->materis->count()." Materi</td>
                <td>{$materiList}</td>
            </tr>";
        }
        return "<table><thead><tr><th>No</th><th>Nama Modul</th><th>Judul Arab</th><th>Total Materi</th><th>Daftar Materi</th></tr></thead><tbody>{$rows}</tbody></table>";
    }

    private function exportTryOutHtmlContent(): string
    {
        $tryOuts = \App\Models\TryOut::withCount('soals')->latest()->get();
        $rows = '';
        foreach ($tryOuts as $idx => $to) {
            $no = $idx + 1;
            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td><b>".htmlspecialchars($to->judul ?? '-')."</b></td>
                <td class='text-center'>".($to->durasi_menit ?? 0)." Menit</td>
                <td class='text-center'>".($to->nilai_lulus ?? 70)."</td>
                <td class='text-center'>".($to->soals_count ?? 0)." Soal</td>
            </tr>";
        }
        return "<table><thead><tr><th>No</th><th>Judul Try Out</th><th>Durasi</th><th>KKM</th><th>Jumlah Soal</th></tr></thead><tbody>{$rows}</tbody></table>";
    }

    private function exportNilaiHtmlContent(): string
    {
        $hasils = \App\Models\TryOutHasil::with(['user', 'tryOut'])->latest()->get();
        $rows = '';
        foreach ($hasils as $idx => $h) {
            $no = $idx + 1;
            $passingGrade = $h->tryOut->nilai_lulus ?? 70;
            $skor = $h->nilai ?? 0;
            $isLulus = $h->lulus ?? ($skor >= $passingGrade);
            $statusBadge = $isLulus ? '<span class="badge-success">LULUS</span>' : '<span class="badge-danger">TIDAK LULUS</span>';
            $rows .= "
            <tr>
                <td class='text-center'>{$no}</td>
                <td><b>".htmlspecialchars($h->user->name ?? 'Siswa Terhapus')."</b></td>
                <td>".htmlspecialchars($h->tryOut->judul ?? 'Try Out Terhapus')."</td>
                <td class='text-center'><b>{$skor}</b></td>
                <td class='text-center'>{$statusBadge}</td>
            </tr>";
        }
        return "<table><thead><tr><th>No</th><th>Nama Siswa</th><th>Judul Try Out</th><th>Nilai</th><th>Status</th></tr></thead><tbody>{$rows}</tbody></table>";
    }
}

