
<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/arsip-print.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="print-wrapper">

    <!-- TOOLBAR -->
    <div class="print-toolbar no-print">
        <a href="<?= base_url('arsip') ?>" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali ke Arsip
        </a>

        <button type="button" class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- DOKUMEN LAPORAN -->
    <div class="print-paper">

        <!-- KOP INSTANSI -->
        <div class="report-header">
            <div class="report-header-text">
                <h2>KANTOR IMIGRASI KELAS I TPI GORONTALO</h2>
                <h3>SISTEM INFORMASI ARSIP PASPOR</h3>
                <p>SIPASKANIM</p>
            </div>
        </div>

        <!-- JUDUL -->
        <div class="report-title">
            <h3><?= esc($judul) ?></h3>
            <p>LAPORAN DATA ARSIP PASPOR</p>
        </div>

        <!-- INFORMASI LAPORAN -->
        <div class="report-info">
            <div class="info-item">
                <span class="info-label">Tanggal Cetak</span>
                <span class="info-separator">:</span>
                <strong><?= esc($tanggal) ?></strong>
            </div>

            <div class="info-item">
                <span class="info-label">Jumlah Data</span>
                <span class="info-separator">:</span>
                <strong><?= count($dataArsip) ?> Data</strong>
            </div>
        </div>

        <!-- TABEL -->
        <div class="table-wrapper">
            <table class="report-table">
                <colgroup>
                    <col class="col-no">
                    <col class="col-kode">
                    <col class="col-nama">
                    <col class="col-lahir">
                    <col class="col-jenis">
                    <col class="col-cetak">
                    <col class="col-input">
                </colgroup>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Permohonan</th>
                        <th>Nama Billing</th>
                        <th>Tanggal Lahir</th>
                        <th>Jenis Permohonan</th>
                        <th>Tanggal Cetak</th>
                        <th>Tanggal Input</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (! empty($dataArsip)): ?>
                        <?php foreach ($dataArsip as $index => $arsip): ?>
                            <tr>
                                <td class="text-center">
                                    <?= $index + 1 ?>
                                </td>

                                <td class="kode-cell">
                                    <?= esc($arsip['kode_permohonan'] ?? 'TIDAK ADA DATA') ?>
                                </td>

                                <td class="nama-cell">
                                    <?= esc($arsip['nama_billing'] ?? 'TIDAK ADA DATA') ?>
                                </td>

                                <td class="text-center">
                                    <?= ! empty($arsip['tgl_lahir'])
                                        ? date('d-m-Y', strtotime($arsip['tgl_lahir']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= esc($arsip['jenis_permohonan'] ?? '-') ?>
                                </td>

                                <td class="text-center">
                                    <?= ! empty($arsip['dicetak_tanggal'])
                                        ? date('d-m-Y', strtotime($arsip['dicetak_tanggal']))
                                        : '-' ?>
                                </td>

                                <td class="text-center">
                                    <?= ! empty($arsip['created_at'])
                                        ? date('d-m-Y H:i', strtotime($arsip['created_at']))
                                        : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-data">
                                Tidak ada data arsip paspor.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- TANDA TANGAN -->
        <div class="report-footer">
            <div class="signature">
                <p>Gorontalo, <?= date('d-m-Y') ?></p>
                <p class="signature-title">Petugas Pengelola Arsip,</p>

                <div class="signature-space"></div>

                <p class="signature-name">
                    <strong>(........................................)</strong>
                </p>
            </div>
        </div>

    </div>
</div>

<?= $this->endSection() ?>
