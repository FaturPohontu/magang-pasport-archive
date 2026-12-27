<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('css/arsip.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('js/scan.js') ?>"></script>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- NOTIFIKASI -->
<?php if (session()->getFlashdata('error')) : ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- DOWNLOAD EXCEL -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="mb-1">Download Data Arsip</h5>
                <small class="text-muted">
                    Unduh data arsip paspor dalam format Excel.
                </small>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <!-- Download data hari ini -->
                <a href="<?= base_url('arsip/export?scope=today') ?>"
                   class="btn btn-success">
                    <i class="bi bi-calendar-day"></i>
                    Data Hari Ini
                </a>

                <!-- Download seluruh data -->
                <a href="<?= base_url('arsip/export?scope=all') ?>"
                   class="btn btn-primary">
                    <i class="bi bi-database-down"></i>
                    Seluruh Data
                </a>

                <!-- Download berdasarkan tahun -->
                <form action="<?= base_url('arsip/export') ?>"
                      method="get"
                      class="d-flex gap-2">

                    <input type="hidden" name="scope" value="year">

                    <select name="year"
                            class="form-select"
                            required>
                        <option value="">Pilih Tahun</option>

                        <?php foreach ($tahunTersedia as $tahun) : ?>
                            <option value="<?= esc($tahun) ?>">
                                <?= esc($tahun) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" class="btn btn-dark">
                        <i class="bi bi-download"></i>
                        Download
                    </button>
                </form>
                <!-- Tombol Cetak Data Arsip -->
                <a href="<?= base_url('arsip/print?scope=all') ?>"
                class="btn btn-outline-dark">
                    <i class="bi bi-printer me-1"></i>
                    Cetak Seluruh Data
                </a>
                <!-- cetak data hari ini -->
                <a href="<?= base_url('arsip/print?scope=today') ?>"
                class="btn btn-outline-primary">
                    <i class="bi bi-calendar-day me-1"></i>
                    Cetak Data Hari Ini
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-0">

    <!-- HEADER HALAMAN -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">

        <div>
            <h4 class="arsip-title mb-1">Arsip Data Paspor</h4>
            <p class="arsip-description mb-0">
                Daftar seluruh data arsip paspor yang tersimpan
                dalam database SIPASKANIM.
            </p>
        </div>

        <a href="<?= base_url('scan') ?>" class="btn btn-brand">
            <i class="bi bi-camera me-2"></i>
            Scan Paspor
        </a>

    </div>

    <!-- KARTU ARSIP -->
    <div class="card arsip-card border-0">
        <div class="card-body p-3 p-md-4">

            <!-- PENCARIAN DAN FILTER TANGGAL -->
            <form action="<?= base_url('arsip') ?>" method="get" class="row g-2 mb-4" data-print-url="<?= base_url('arsip/print') ?>">
                <!-- Pencarian -->
                <div class="col-12 col-lg-4">
                    <input
                        type="text"
                        name="q"
                        class="form-control arsip-search"
                        placeholder="Cari kode permohonan atau nama billing..."
                        value="<?= esc($keyword) ?>"
                    >
                </div>

                <!-- Tanggal awal -->
                <div class="col-6 col-lg-2">
                    <input
                        type="date"
                        name="tanggal_awal"
                        class="form-control"
                        value="<?= esc($tanggalAwal) ?>"
                        title="Tanggal awal"
                    >
                </div>

                <!-- Tanggal akhir -->
                <div class="col-6 col-lg-2">
                    <input
                        type="date"
                        name="tanggal_akhir"
                        class="form-control"
                        value="<?= esc($tanggalAkhir) ?>"
                        title="Tanggal akhir"
                    >
                </div>

                <!-- Pengurutan data -->
                <div class="col-12 col-lg-2">
                    <select name="sort" class="form-select">
                        <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>
                            Terbaru diinput
                        </option>

                        <option value="terlama" <?= $sort === 'terlama' ? 'selected' : '' ?>>
                            Terlama diinput
                        </option>

                        <option value="cetak_terbaru" <?= $sort === 'cetak_terbaru' ? 'selected' : '' ?>>
                            Cetak terbaru
                        </option>

                        <option value="cetak_terlama" <?= $sort === 'cetak_terlama' ? 'selected' : '' ?>>
                            Cetak terlama
                        </option>
                    </select>
                </div>

                <!-- Tombol filter -->
                <div class="col-6 col-lg-auto">
                    <button type="submit" class="btn btn-brand w-100">
                        <i class="bi bi-funnel me-1"></i>
                        Filter
                    </button>
                </div>

                <!-- Tombol reset -->
                <?php if (
                    $keyword !== '' ||
                    $tanggalAwal !== '' ||
                    $tanggalAkhir !== '' ||
                    $sort !== 'terbaru'
                ): ?>
                    <div class="col-6 col-lg-auto">
                        <a href="<?= base_url('arsip') ?>" class="btn btn-reset w-100">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                            Reset
                        </a>
                    </div>
                <?php endif; ?>
                <!-- Tombol cetak hasil filter -->
                <div class="col-12 col-lg-auto">
                    <button
                        type="button"
                        class="btn btn-outline-dark w-100"
                        onclick="cetakHasilFilter()">
                        <i class="bi bi-printer me-1"></i>
                        Cetak Hasil Filter
                    </button>
                </div>
            </form>

            <!-- TABEL ARSIP -->
            <div class="table-responsive">
                <table class="table table-hover align-middle table-arsip mb-0">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Permohonan</th>
                            <th>Nama Billing</th>
                            <th>Tanggal Lahir</th>
                            <th>Jenis Permohonan</th>
                            <th>Tanggal Cetak</th>
                            <th>Tanggal Input</th>
                            <th>Foto Resi</th>
                            <th>Google Sheets</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (! empty($dataArsip)): ?>

                            <?php
                            $nomor = 1 + (($pager->getCurrentPage('arsip') - 1) * 10);
                            ?>

                            <?php foreach ($dataArsip as $arsip): ?>
                                <tr>

                                    <td><?= $nomor++ ?></td>

                                    <td>
                                        <?php if ($arsip['kode_permohonan'] === 'TIDAK ADA DATA'): ?>
                                            <span class="badge bg-danger">
                                                TIDAK ADA DATA
                                            </span>
                                        <?php else: ?>
                                            <strong class="text-dark">
                                                <?= esc($arsip['kode_permohonan']) ?>
                                            </strong>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ($arsip['nama_billing'] === 'TIDAK ADA DATA'): ?>
                                            <span class="badge bg-danger">
                                                TIDAK ADA DATA
                                            </span>
                                        <?php else: ?>
                                            <?= esc($arsip['nama_billing']) ?>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= ! empty($arsip['tgl_lahir'])
                                            ? date('d-m-Y', strtotime($arsip['tgl_lahir']))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <?= esc($arsip['jenis_permohonan']) ?>
                                    </td>

                                    <td>
                                        <?= ! empty($arsip['dicetak_tanggal'])
                                            ? date('d-m-Y', strtotime($arsip['dicetak_tanggal']))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <?= ! empty($arsip['created_at'])
                                            ? date('d-m-Y H:i', strtotime($arsip['created_at']))
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <?php if (! empty($arsip['foto_resi'])): ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalFoto<?= (int) $arsip['id'] ?>"
                                            >
                                                <i class="bi bi-image me-1"></i>
                                                Lihat Foto
                                            </button>
                                        <?php else: ?>
                                            <span class="text-secondary">Tidak tersedia</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if ((int) ($arsip['sheets_synced'] ?? 0) === 1): ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle me-1"></i>
                                                Tersinkron
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-clock me-1"></i>
                                                Belum tersinkron
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-secondary">
                                    <i class="bi bi-folder2-open fs-2 d-block mb-2"></i>
                                    <?php if ($keyword !== '' || $tanggalAwal !== '' || $tanggalAkhir !== '' || $sort  !== 'terbaru'): ?>
                                        Data arsip tidak ditemukan dengan kriteria pencarian atau rentang tanggal tersebut.
                                    <?php else: ?>
                                        Belum ada data arsip paspor.
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>
            </div>

            <!-- MODAL PREVIEW FOTO RESI -->
            <?php foreach ($dataArsip as $arsip): ?>
                <?php if (! empty($arsip['foto_resi'])): ?>
                    <div
                        class="modal fade"
                        id="modalFoto<?= (int) $arsip['id'] ?>"
                        tabindex="-1"
                        aria-hidden="true"
                    >
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content">

                                <div class="modal-header">
                                    <h5 class="modal-title">
                                        <i class="bi bi-image me-2"></i>
                                        Foto Resi Paspor
                                    </h5>

                                    <button
                                        type="button"
                                        class="btn-close"
                                        data-bs-dismiss="modal"
                                        aria-label="Tutup"
                                    ></button>
                                </div>

                                <div class="modal-body text-center">
                                    <img
                                        src="<?= base_url('arsip/foto/' . rawurlencode($arsip['foto_resi'])) ?>"
                                        alt="Foto resi paspor"
                                        class="img-fluid rounded"
                                        style="width: auto;
                                               height: auto;
                                               max-width: 65vh;
                                               max-height: 90vw;
                                               object-fit: contain;
                                               transform: rotate(-90deg);"
                                    >
                                </div>

                                <div class="modal-footer">
                                    <button
                                        type="button"
                                        class="btn btn-secondary"
                                        data-bs-dismiss="modal"
                                    >
                                        Tutup
                                    </button>
                                </div>

                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- PAGINATION -->
            <?php if ($pager->getPageCount('arsip') > 1): ?>
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-4">

                    <small class="text-secondary">
                        Halaman <?= $pager->getCurrentPage('arsip') ?>
                        dari <?= $pager->getPageCount('arsip') ?>
                    </small>

                    <div class="arsip-pagination">
                        <?= $pager->links('arsip', 'default_full') ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
