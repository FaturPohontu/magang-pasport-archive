<?php

namespace App\Controllers;

use App\Libraries\OcrService;
use App\Libraries\GoogleSheetService; // Import Service Google Sheet
use App\Models\ArsipPasporModel;
use Config\Database;

class HomeController extends BaseController
{
    public function index()
    {
        return view('passport/index', ['title' => 'Scan & Verifikasi Paspor']);
    }

    public function processBatch()
    {
        ini_set('max_execution_time', '120');

        $images = $this->request->getFileMultiple('passport_images');

        if (empty($images)) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Tidak ada file gambar yang diunggah.'
            ]);
        }

        // Batasi maksimal 5 foto dalam 1 proses 
        if (count($images) > 5) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Maksimal 5 foto yang dapat diproses sekaligus.'
            ]);
        }

        $uploadPath = WRITEPATH . 'uploads/';

        if(!is_dir($uploadPath)) {
            mkdir($uploadPath, 0750, true);
        }

        $ocrService = new OcrService();
        $extractedData = [];

        foreach ($images as $imgFile) {

            if (!$imgFile || !$imgFile->isValid() || $imgFile->hasMoved()) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message'=> 'File gambar tidak valid atau tidak ditemukan.'
                ]);
            }
            
            $newName = $imgFile->getRandomName();
            $filePath = $uploadPath . $newName;

            try {
                $imgFile->move($uploadPath, $newName);

                // Jalankan OCR dan parsing melalui OCRService
                $result = $ocrService->scanImage($filePath);

                if(empty($result['status']) || empty($result['data'])) {
                    log_message(
                        'error',
                        'OCR gagal untuk file: ' . ($result['error'] ?? 'Hasil OCR tidak tersedia.')
                    );

                    return $this->response->setJSON([
                        'status' => 'error',
                        'message' => 'Gagal membaca salah satu gambar. Silahkan periksa kualitas gambar dan coba lagi.'
                    ]);
                }

                $extractedData[] = [
                    'kode_permohonan'  => $result['data']['kode_permohonan'] ?? '',
                    'nama_billing'     => $result['data']['nama_billing'] ?? '',
                    'tgl_lahir'        => $result['data']['tgl_lahir'] ?? '',
                    'jenis_permohonan' => $result['data']['jenis_permohonan'] ?? '',
                    'dicetak_tanggal'  => $result['data']['dicetak_tanggal'] ?? ''
                ];

            } catch (\Throwable $e) {
                log_message('error', 'Kesalahan proses OCR:' . $e->getMessage());

                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Terjadi Kesalahan saat memproses gambar.'
                ]);
            } finally {
                // Hapus gambar sementara, baik OCR berhasil maupun gagal
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }
        }
    
            
        return $this->response->setJSON([
            'status' => 'success',
            'data'   => $extractedData
        ]);
    }

        public function saveBatch()
    {
        // =========================================
        // 1. CEK LOGIN
        // =========================================

        $userId = session()->get('user_id');

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON([
                'status'  => 'error',
                'message' => 'Sesi login berakhir. Silakan login kembali.'
            ]);
        }

        // =========================================
        // 2. MENERIMA DATA DAN FOTO
        // =========================================

        $rawRows = $this->request->getPost('rows');
        $rows = json_decode($rawRows, true);

        $images = $this->request->getFileMultiple('passport_images');

        if (!is_array($rows) || !is_array($images)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Format data atau foto tidak valid.'
            ]);
        }

        if (count($rows) < 1 || count($rows) > 5) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Jumlah data harus antara 1 sampai 5.'
            ]);
        }

        // Pastikan jumlah foto sama dengan jumlah data
        if (count($rows) !== count($images)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Jumlah data dan foto tidak sesuai.'
            ]);
        }

        // =========================================
        // 3. VALIDASI FOTO
        // =========================================

        foreach ($images as $index => $image) {

            if (
                !$image ||
                !$image->isValid() ||
                $image->hasMoved()
            ) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Foto pada baris ' . ($index + 1) .
                        ' tidak valid.'
                ]);
            }

            // Batas ukuran foto 5 MB per file
            if ($image->getSize() > 5 * 1024 * 1024) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ukuran foto pada baris ' . ($index + 1) .
                        ' melebihi 5 MB.'
                ]);
            }

            // Validasi MIME berdasarkan isi file
            $mime = $image->getMimeType();

            $allowedMime = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (!in_array($mime, $allowedMime, true)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format foto pada baris ' . ($index + 1) .
                        ' tidak diizinkan.'
                ]);
            }
        }

        // =========================================
        // 4. PERSIAPAN MODEL DAN DATABASE
        // =========================================

        $model = new ArsipPasporModel();
        $db = Database::connect();

        $preparedRows = [];

        // Fungsi normalisasi tanggal
        $normalizeDate = static function ($value) {

            $value = trim((string) $value);

            if ($value === '') {
                return false;
            }

            $formats = ['!Y-m-d', '!d/m/Y', '!d-m-Y'];

            foreach ($formats as $format) {

                $date = \DateTime::createFromFormat($format, $value);
                $errors = \DateTime::getLastErrors();

                if (
                    $date !== false &&
                    (
                        $errors === false ||
                        (
                            $errors['warning_count'] === 0 &&
                            $errors['error_count'] === 0
                        )
                    )
                ) {
                    return $date->format('Y-m-d');
                }
            }

            return false;
        };

        // =========================================
        // 5. VALIDASI DATA OCR
        // =========================================

        foreach ($rows as $index => $row) {

            if (!is_array($row)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Format data pada baris ' . ($index + 1) .
                        ' tidak valid.'
                ]);
            }

            $kode = trim((string) ($row['kode_permohonan'] ?? ''));
            $nama = trim((string) ($row['nama_billing'] ?? ''));
            $jenis = trim((string) ($row['jenis_permohonan'] ?? ''));

            if ($kode === '') {
                $kode = 'TIDAK ADA DATA';
            }

            if ($nama === '') {
                $nama = 'TIDAK ADA DATA';
            }

            $tglLahir = $normalizeDate($row['tgl_lahir'] ?? '');

            $rawTglCetak = trim((string) ($row['dicetak_tanggal'] ?? ''));

            $tglCetak = null;

            if ($rawTglCetak !== '') {
                $tglCetak = $normalizeDate($rawTglCetak);
            }

            // Validasi data wajib
            if (
                $jenis === '' ||
                $tglLahir === false ||
                ($rawTglCetak !== '' && $tglCetak === false)
            ) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Data pada baris ' . ($index + 1) .
                        ' belum lengkap atau format tanggal tidak valid.'
                ]);
            }

            // Validasi panjang karakter
            if (
                strlen($kode) > 100 ||
                strlen($nama) > 150 ||
                strlen($jenis) > 50
            ) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'  => 'error',
                    'message' => 'Ada data yang melebihi batas panjang karakter pada baris ' .
                        ($index + 1) . '.'
                ]);
            }

            $preparedRows[] = [
                'kode_permohonan' => $kode,
                'nama_billing' => $nama,
                'tgl_lahir' => $tglLahir,
                'jenis_permohonan' => $jenis,
                'dicetak_tanggal' => $tglCetak,
                'created_by' => $userId,
                'sheets_synced' => 0,
                'sheets_synced_at' => null,
            ];
        }

        // =========================================
        // 6. MENYIAPKAN FOLDER FOTO PERMANEN
        // =========================================

        $uploadPath = WRITEPATH . 'uploads/arsip_foto/';

        if (!is_dir($uploadPath)) {
            if (!mkdir($uploadPath, 0750, true)) {
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Folder penyimpanan foto gagal dibuat.'
                ]);
            }
        }

        if (!is_writable($uploadPath)) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Folder penyimpanan foto tidak dapat ditulis.'
            ]);
        }

        // =========================================
        // 7. MENYIMPAN FOTO DAN DATA KE MYSQL
        // =========================================

        $savedPhotoNames = [];
        $savedRecords = [];

        $db->transBegin();

        try {

            // Simpan foto terlebih dahulu
            foreach ($images as $index => $image) {

                $newName = $image->getRandomName();

                $image->move($uploadPath, $newName);

                $savedPhotoNames[] = $newName;

                // Hubungkan nama foto dengan baris data
                $preparedRows[$index]['foto_resi'] = $newName;
            }

            // Simpan data arsip
            foreach ($preparedRows as $row) {

                $insertId = $model->insert($row, true);

                if (!$insertId) {
                    throw new \RuntimeException(
                        'Gagal menyimpan data arsip ke database.'
                    );
                }

                $savedRecords[] = [
                    'id' => $insertId,
                    'data' => $row
                ];
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException(
                    'Transaksi database gagal.'
                );
            }

            $db->transCommit();

        } catch (\Throwable $e) {

            $db->transRollback();

            // Hapus foto yang terlanjur dipindahkan
            foreach ($savedPhotoNames as $photoName) {

                $photoPath = $uploadPath . $photoName;

                if (is_file($photoPath)) {
                    unlink($photoPath);
                }
            }

            log_message(
                'error',
                'Gagal menyimpan batch arsip: ' . $e->getMessage()
            );

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menyimpan data dan foto ke database.'
            ]);
        }

        // =========================================
        // 8. SINKRONISASI GOOGLE SHEETS
        // =========================================

        $syncedCount = 0;
        $failedCount = 0;

        try {
            $sheetService = new \App\Libraries\GoogleSheetService();
        } catch (\Throwable $e) {

            log_message(
                'error',
                'Gagal menginisialisasi Google Sheets: ' . $e->getMessage()
            );

            return $this->response->setJSON([
                'status' => 'partial',
                'mysql_saved' => count($savedRecords),
                'sheets_synced' => 0,
                'sheets_failed' => count($savedRecords),
                'message' => count($savedRecords) .
                    ' data dan foto berhasil disimpan ke MySQL, tetapi Google Sheets gagal diinisialisasi.'
            ]);
        }

        foreach ($savedRecords as $record) {

            $data = $record['data'];

            $rowArray = [
                $data['kode_permohonan'],
                $data['nama_billing'],
                $data['tgl_lahir'],
                $data['jenis_permohonan'],
                $data['dicetak_tanggal'] ?? '-'
            ];

            try {

                $isSaved = $sheetService->appendRow($rowArray);

                if ($isSaved) {

                    $updated = $model->update($record['id'], [
                        'sheets_synced' => 1,
                        'sheets_synced_at' => date('Y-m-d H:i:s')
                    ]);

                    if ($updated) {
                        $syncedCount++;
                    } else {
                        $failedCount++;
                    }

                } else {
                    $failedCount++;
                }

            } catch (\Throwable $e) {

                $failedCount++;

                log_message(
                    'error',
                    'Sinkronisasi Google Sheets gagal untuk arsip ID ' .
                    $record['id'] . ': ' . $e->getMessage()
                );
            }
        }

        // =========================================
        // 9. HASIL PENYIMPANAN
        // =========================================

        if ($failedCount === 0) {

            return $this->response->setJSON([
                'status' => 'success',
                'mysql_saved' => count($savedRecords),
                'sheets_synced' => $syncedCount,
                'message' => 'Semua data, foto, dan sinkronisasi Google Sheets berhasil.'
            ]);
        }

        return $this->response->setJSON([
            'status' => 'partial',
            'mysql_saved' => count($savedRecords),
            'sheets_synced' => $syncedCount,
            'sheets_failed' => $failedCount,
            'message' => count($savedRecords) .
                ' data dan foto berhasil disimpan ke MySQL. Namun, ' .
                $failedCount .
                ' data belum berhasil disinkronkan ke Google Sheets.'
        ]);
    }

}