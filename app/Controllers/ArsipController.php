<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ArsipPasporModel;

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

        // Ambil kata kunci pencarian
        $keyword = $this->request->getGet('q');

        if (! is_string($keyword)) {
            $keyword = '';
        }

        $keyword = trim($keyword);

        // Pencarian berdasarkan kode permohonan atau nama billing
        if ($keyword !== '') {
            $model->groupStart()
                ->like('kode_permohonan', $keyword)
                ->orLike('nama_billing', $keyword)
                ->groupEnd();
        }

        // Ambil data terbaru terlebih dahulu
        $dataArsip = $model
            ->orderBy('created_at', 'DESC')
            ->paginate(10, 'arsip');

        return view('arsip/index', [
            'dataArsip' => $dataArsip,
            'pager'     => $model->pager,
            'keyword'   => $keyword,
        ]);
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
