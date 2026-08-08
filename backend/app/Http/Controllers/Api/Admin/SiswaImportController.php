<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SiswaImportController extends Controller
{
    /**
     * Download Plain CSV Template for Bulk Import
     */
    public function downloadTemplate()
    {
        $csvHeader = [
            "Nama Lengkap",
            "Email",
            "No Telepon",
            "Domisili",
            "Password Initial"
        ];

        $exampleRow1 = [
            "Muhammad Faqih Sofyan",
            "faqihsofyan0@gmail.com",
            "085227903191",
            "Aceh",
            "btqr123"
        ];

        $exampleRow2 = [
            "Siti Aisha",
            "aisha.pribadi@gmail.com",
            "085678901234",
            "Bandung",
            "btqr123"
        ];

        $output = fopen('php://temp', 'r+');
        fputcsv($output, $csvHeader);
        fputcsv($output, $exampleRow1);
        fputcsv($output, $exampleRow2);
        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        // Add UTF-8 BOM for Excel compatibility
        $csvContent = "\xEF\xBB\xBF" . $csvContent;

        return response($csvContent, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Template_Import_Siswa_BTQR.csv"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Parse & Preview CSV or Excel (.xls) Uploaded File
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();
        $content = file_get_contents($path);

        $rawRows = [];

        // Check if file is HTML table (.xls format)
        if (str_contains($content, '<table') || str_contains($content, '<tr')) {
            $dom = new \DOMDocument();
            @$dom->loadHTML(mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8'));
            $trList = $dom->getElementsByTagName('tr');

            foreach ($trList as $tr) {
                $cells = [];
                foreach ($tr->childNodes as $node) {
                    if ($node->nodeName === 'td' || $node->nodeName === 'th') {
                        $cells[] = trim($node->textContent);
                    }
                }
                if (count($cells) > 0) {
                    $rawRows[] = $cells;
                }
            }
        } else {
            // Standard CSV parsing
            if (($handle = fopen($path, 'r')) !== false) {
                $bom = fread($handle, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($handle);
                }

                $delimiter = ',';
                $firstLine = fgets($handle);
                if (str_contains($firstLine, ';') && !str_contains($firstLine, ',')) {
                    $delimiter = ';';
                }
                rewind($handle);
                if ($bom === "\xEF\xBB\xBF") fread($handle, 3);

                while (($data = fgetcsv($handle, 1000, $delimiter)) !== false) {
                    if (count(array_filter($data)) === 0) continue;
                    $rawRows[] = $data;
                }
                fclose($handle);
            }
        }

        if (count($rawRows) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'File kosong atau format tidak dapat dibaca.'
            ], 422);
        }

        // Find header row (first row with matching column keywords)
        $headerIdx = 0;
        foreach ($rawRows as $idx => $rowCells) {
            $rowStr = strtolower(implode(' ', $rowCells));
            if (str_contains($rowStr, 'nama') || str_contains($rowStr, 'email')) {
                $headerIdx = $idx;
                break;
            }
        }

        $header = $rawRows[$headerIdx];
        $dataRows = array_slice($rawRows, $headerIdx + 1);

        // Normalize headers
        $normalizedHeader = array_map(function ($h) {
            $clean = strtolower(trim(preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $h)));
            if (str_contains($clean, 'nama')) return 'name';
            if (str_contains($clean, 'siakad') || str_contains($clean, 'btqr')) return 'email_siakad';
            if (str_contains($clean, 'pribadi') || str_contains($clean, 'siswa')) return 'email_pribadi';
            if (str_contains($clean, 'email')) return 'email_general';
            if (str_contains($clean, 'telepon') || str_contains($clean, 'phone') || str_contains($clean, 'wa') || str_contains($clean, 'hp') || str_contains($clean, 'kontak')) return 'phone';
            if (str_contains($clean, 'domisili') || str_contains($clean, 'kota') || str_contains($clean, 'alamat')) return 'domisili';
            if (str_contains($clean, 'foto') || str_contains($clean, 'gambar') || str_contains($clean, 'photo') || str_contains($clean, 'drive')) return 'photo';
            if (str_contains($clean, 'password') || str_contains($clean, 'sandi') || str_contains($clean, 'initial')) return 'password';
            return $clean;
        }, $header);

        $existingEmails = Siswa::pluck('email')->map(fn($e) => strtolower($e))->toArray();
        $seenEmailsInFile = [];

        $rows = [];
        $rowIdx = 0;

        foreach ($dataRows as $data) {
            $rowIdx++;
            if (count(array_filter($data)) === 0) continue;

            $row = [];
            foreach ($normalizedHeader as $idx => $key) {
                $row[$key] = isset($data[$idx]) ? trim($data[$idx]) : '';
            }

            // Fallback column index if header names were non-standard
            $name = !empty($row['name']) ? $row['name'] : ($data[0] ?? '');
            
            $rawEmail = strtolower(trim($row['email_siakad'] ?? ($row['email_pribadi'] ?? ($row['email_general'] ?? ($data[1] ?? '')))));

            // Automatic domain transformation: converts any email (e.g. faqihsofyan0@gmail.com) into username@btqr.com
            $email = '';
            if (!empty($rawEmail)) {
                if (str_contains($rawEmail, '@')) {
                    $parts = explode('@', $rawEmail);
                    $username = trim($parts[0]);
                } else {
                    $username = trim($rawEmail);
                }
                
                // Sanitize username to valid email username characters
                $username = preg_replace('/[^a-zA-Z0-9._-]/', '', $username);

                if (!empty($username)) {
                    $email = strtolower($username) . '@btqr.com';
                }
            }

            $phone    = !empty($row['phone']) ? $row['phone'] : ($data[2] ?? '');
            if (!empty($phone)) {
                $phone = preg_replace('/[^0-9+]/', '', $phone);
                if (str_starts_with($phone, '8')) {
                    $phone = '0' . $phone;
                }
            }

            $domisili = !empty($row['domisili']) ? $row['domisili'] : ($data[3] ?? '');
            $photo    = !empty($row['photo']) ? $row['photo'] : '';
            $password = !empty($row['password']) ? $row['password'] : ($data[4] ?? '');

            $errors = [];

            if (empty($name)) {
                $errors[] = 'Nama wajib diisi.';
            }

            if (empty($email)) {
                $errors[] = 'Email wajib diisi.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Format email tidak valid.';
            } elseif (in_array($email, $existingEmails)) {
                $errors[] = 'Email sudah terdaftar di database.';
            } elseif (in_array($email, $seenEmailsInFile)) {
                $errors[] = 'Email ganda dalam file ini.';
            } else {
                $seenEmailsInFile[] = $email;
            }

            $rows[] = [
                'row_num'       => $rowIdx,
                'name'          => $name,
                'raw_email'     => $rawEmail,
                'email'         => $email,
                'phone'         => $phone,
                'domisili'      => $domisili,
                'photo'         => $photo,
                'password'      => !empty($password) ? $password : 'btqr123',
                'is_valid'      => count($errors) === 0,
                'errors'        => $errors,
            ];
        }

        $validCount = count(array_filter($rows, fn($r) => $r['is_valid']));
        $invalidCount = count($rows) - $validCount;

        return response()->json([
            'success'       => true,
            'rows'          => $rows,
            'total_rows'    => count($rows),
            'valid_count'   => $validCount,
            'invalid_count' => $invalidCount,
        ]);
    }

    /**
     * Process Bulk Import of Validated Rows
     */
    public function import(Request $request)
    {
        $request->validate([
            'students'            => 'required|array|min:1',
            'students.*.name'     => 'required|string|max:200',
            'students.*.email'    => 'required|email',
            'students.*.phone'    => 'nullable|string|max:30',
            'students.*.domisili' => 'nullable|string|max:200',
            'students.*.password' => 'nullable|string|min:6',
            'students.*.photo'    => 'nullable|string',
        ]);

        $students = $request->input('students');
        $importedCount = 0;
        $skippedCount = 0;
        $errors = [];

        foreach ($students as $data) {
            $email = strtolower(trim($data['email']));

            // Extra check to prevent duplicate insertion
            if (Siswa::where('email', $email)->exists()) {
                $skippedCount++;
                continue;
            }

            try {
                Siswa::create([
                    'name'      => trim($data['name']),
                    'email'     => $email,
                    'password'  => Hash::make(!empty($data['password']) ? $data['password'] : 'btqr123'),
                    'phone'     => !empty($data['phone']) ? trim($data['phone']) : null,
                    'domisili'  => !empty($data['domisili']) ? trim($data['domisili']) : null,
                    'photo'     => !empty($data['photo']) ? trim($data['photo']) : null,
                    'is_active' => true,
                ]);
                $importedCount++;
            } catch (\Exception $e) {
                $skippedCount++;
                $errors[] = "Gagal mengimpor {$email}: " . $e->getMessage();
            }
        }

        return response()->json([
            'success'        => true,
            'message'        => "Berhasil mengimpor {$importedCount} data siswa baru.",
            'imported_count' => $importedCount,
            'skipped_count'  => $skippedCount,
            'errors'         => $errors,
        ]);
    }
}
