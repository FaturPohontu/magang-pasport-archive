<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ArsipPasporModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ArsipController extends BaseController
{
    public function index()
    {
        // Pastikan pengguna sudah login
        if (! session()->get('isLoggedIn')) {
            return redirect()->to('/login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $model = new ArsipPasporModel();
        // Mengambil daftar tahun yang tersedia pada data arsip
        
        $tahunTersedia = $model->builder()
            ->select('YEAR(created_at) AS tahun', false)
            ->distinct()
            ->where('created_at IS NOT NULL', null, false)
            ->orderBy('tahun', 'DESC')
            ->get()
            ->getResultArray();

        $tahunTersedia = array_column($tahunTersedia, 'tahun');

        // Ambil kata kunci pencarian
        $keyword = $this->request->getGet('q');

        if (! is_string($keyword)) {
            $keyword = '';
        }

        $keyword = trim($keyword);

        // Ambil filter tanggal
        $tanggalAwal = $this->request->getGet('tanggal_awal');
        $tanggalAkhir = $this->request->getGet('tanggal_akhir');

        // Pastikan nilai tanggal berupa string
        $tanggalAwal = is_string($tanggalAwal) ? trim($tanggalAwal) : '';
        $tanggalAkhir = is_string($tanggalAkhir) ? trim($tanggalAkhir) : '';

        // Validasi format tanggal
        $validTanggal = static function ($tanggal) {
            if ($tanggal === '') {
                return true;
            }

            $date = \DateTime::createFromFormat('!Y-m-d', $tanggal);

            return $date && $date->format('Y-m-d') === $tanggal;
        };

        if (! $validTanggal($tanggalAwal) || ! $validTanggal($tanggalAkhir)) {
            return redirect()->to('/arsip')
                ->with('error', 'Format tanggal tidak valid.');
        }

        // Pastikan tanggal awal tidak melewati tanggal akhir
        if (
            $tanggalAwal !== '' &&
            $tanggalAkhir !== '' &&
            $tanggalAwal > $tanggalAkhir
        ) {
            return redirect()->to('/arsip')
                ->with('error', 'Tanggal awal tidak boleh melebihi tanggal akhir.');
        }

        // Ambil pilihan pengurutan
        $sort = $this->request->getGet('sort');

        $allowedSort = [
            'terbaru',
            'terlama',
            'cetak_terbaru',
            'cetak_terlama',
        ];

        // Validasi pilihan pengurutan
        if (! is_string($sort) || ! in_array($sort, $allowedSort, true)) {
            $sort = 'terbaru';
        }

        // Pencarian berdasarkan kode permohonan atau nama billing
        if ($keyword !== '') {
            $model->groupStart()
                ->like('kode_permohonan', $keyword)
                ->orLike('nama_billing', $keyword)
                ->groupEnd();
        }

        // Filter berdasarkan tanggal cetak paspor
        if ($tanggalAwal !== '') {
            $model->where('dicetak_tanggal >=', $tanggalAwal);
        }

        if ($tanggalAkhir !== '') {
            $model->where('dicetak_tanggal <=', $tanggalAkhir);
        }

        // Pengurutan data arsip
        switch ($sort) {
            case 'terlama':
                $model->orderBy('created_at', 'ASC');
                break;

            case 'cetak_terbaru':
                $model->orderBy('dicetak_tanggal', 'DESC');
                break;

            case 'cetak_terlama':
                $model->orderBy('dicetak_tanggal', 'ASC');
                break;

            default:
                $model->orderBy('created_at', 'DESC');
                break;
        }
        // Tambahan pengurutan agar urutan data konsisten jika nilainya sama
        $model->orderBy('id', 'DESC');
        $dataArsip = $model->paginate(10, 'arsip');

        return view('arsip/index', [
            'dataArsip'     => $dataArsip,
            'pager'         => $model->pager,
            'keyword'       => $keyword,
            'tahunTersedia' => $tahunTersedia,
            'tanggalAwal'   => $tanggalAwal,
            'tanggalAkhir'  => $tanggalAkhir,
            'sort'          => $sort,
        ]);
    }

    public function export()
    {
        $model = new ArsipPasporModel();
        // Jenis ekspor yang diminta
        $scope = $this->request->getGet('scope');

        // Mengambil data berdasarkan pilihan
        $builder = $model->builder();

        if ($scope === 'today') {
            $today = date('Y-m-d');

            $builder->where('created_at >=', $today . ' 00:00:00');
            $builder->where('created_at <', date('Y-m-d', strtotime($today . ' +1 day')) . ' 00:00:00');

            $fileName = 'Data_Arsip_Paspor_Hari_Ini.xlsx';

        } elseif ($scope === 'all') {

            $fileName = 'Seluruh_Data_Arsip_Paspor.xlsx';

        } elseif ($scope === 'year') {

            $year = $this->request->getGet('year');

            if (!preg_match('/^\d{4}$/', (string) $year)) {
                return redirect()->to('/arsip')
                    ->with('error', 'Tahun ekspor tidak valid.');
            }

            $builder->where('created_at >=', $year . '-01-01 00:00:00');
            $builder->where('created_at <', ((int) $year + 1) . '-01-01 00:00:00');

            $fileName = 'Data_Arsip_Paspor_' . $year . '.xlsx';

        } else {
            return redirect()->to('/arsip')
                ->with('error', 'Jenis ekspor tidak valid.');
        }

        // Mengurutkan data terbaru terlebih dahulu
        $dataArsip = $builder
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        if (empty($dataArsip)) {
            return redirect()->to('/arsip')
                ->with('error', 'Tidak ada data arsip untuk diekspor.');
        }

        // Membuat file Excel
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Data Arsip Paspor');

        // Header kolom
        $headers = [
            'No.',
            'Kode Permohonan',
            'Nama Billing',
            'Tanggal Lahir',
            'Jenis Permohonan',
            'Tanggal Cetak',
            'Tanggal Input',
            'Status Google Sheets',
        ];

        $sheet->fromArray($headers, null, 'A1');

        // Memasukkan data arsip
        $no = 1;
        $row = 2;

        foreach ($dataArsip as $arsip) {
            $statusSheets = !empty($arsip['sheets_synced'])
                ? 'Tersinkron'
                : 'Belum Tersinkron';

            $sheet->fromArray([
                $no++,
                $arsip['kode_permohonan'] ?? 'TIDAK ADA DATA',
                $arsip['nama_billing'] ?? 'TIDAK ADA DATA',
                $arsip['tgl_lahir'] ?? 'TIDAK ADA DATA',
                $arsip['jenis_permohonan'] ?? 'TIDAK ADA DATA',
                $arsip['dicetak_tanggal'] ?? 'TIDAK ADA DATA',
                $arsip['created_at'] ?? '',
                $statusSheets,
            ], null, 'A' . $row);

            $row++;
        }

        // Mengatur lebar kolom otomatis
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // Membuat file XLSX sementara
        $tempFile = tempnam(WRITEPATH . 'cache', 'arsip_');

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempFile);

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        // Menghapus file sementara setelah proses download selesai
        register_shutdown_function(static function () use ($tempFile) {
            if (is_file($tempFile)) {
                unlink($tempFile);
            }
        });

        return $this->response
            ->download($tempFile, null)
            ->setFileName($fileName);
    }

    public function foto($filename)
    {
    // Pastikan pengguna sudah login
    if (! session()->get('isLoggedIn')) {
        return redirect()->to('/login')
            ->with('error', 'Silakan login terlebih dahulu.');
    }

    // Validasi nama file agar tidak bisa mengakses file sembarangan
    if (
        ! is_string($filename) ||
        ! preg_match('/\A[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)\z/i', $filename)
    ) {
        return $this->response->setStatusCode(404);
    }

    $model = new ArsipPasporModel();

    // Pastikan nama file terdaftar pada data arsip
    $arsip = $model
        ->where('foto_resi', $filename)
        ->first();

    if (! $arsip) {
        return $this->response->setStatusCode(404);
    }

    // Lokasi penyimpanan foto yang bersifat private
    $filePath = WRITEPATH . 'uploads/arsip_foto/' . $filename;

    if (! is_file($filePath) || ! is_readable($filePath)) {
        return $this->response->setStatusCode(404);
    }

    // Pastikan file benar-benar berupa gambar yang diizinkan
    $mimeType = mime_content_type($filePath);

    $allowedMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    if (! in_array($mimeType, $allowedMimeTypes, true)) {
        return $this->response->setStatusCode(404);
    }

    // Tampilkan gambar melalui response aplikasi
    return $this->response
        ->setHeader('Content-Type', $mimeType)
        ->setHeader('X-Content-Type-Options', 'nosniff')
        ->setHeader('Cache-Control', 'private, no-store')
        ->setBody(file_get_contents($filePath));
    }
}
