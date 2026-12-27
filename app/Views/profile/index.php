
<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="<?= base_url('css/profile.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-fluid py-3">

    <!-- JUDUL HALAMAN -->
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Profil Pengguna</h4>
        <p class="text-secondary mb-0">
            Kelola informasi akun dan keamanan password Anda.
        </p>
    </div>

    <!-- PESAN VALIDASI -->
    <?php $errors = session()->getFlashdata('errors'); ?>

    <?php if (! empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>Periksa kembali data Anda:</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($errors as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- INFORMASI AKUN -->
        <div class="col-lg-4">

            <div class="card profile-card h-100">
                <div class="card-body text-center p-4">

                    <div class="profile-icon">
                        <i class="bi bi-person-fill"></i>
                    </div>

                    <h5 class="fw-bold mb-1">
                        <?= esc($user['nama']) ?>
                    </h5>

                    <p class="text-secondary mb-3">
                        @<?= esc($user['username']) ?>
                    </p>

                    <span class="badge bg-primary px-3 py-2">
                        <?= esc(ucfirst($user['role'])) ?>
                    </span>

                    <hr class="my-4">

                    <div class="text-start">

                        <div class="mb-3">
                            <div class="profile-label">Nama Pengguna</div>
                            <div class="profile-value">
                                <?= esc($user['nama']) ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="profile-label">Username</div>
                            <div class="profile-value">
                                <?= esc($user['username']) ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="profile-label">Hak Akses</div>
                            <div class="profile-value">
                                <?= esc(ucfirst($user['role'])) ?>
                            </div>
                        </div>

                        <div>
                            <div class="profile-label">Status Akun</div>

                            <?php if ((int) $user['is_active'] === 1): ?>
                                <span class="badge bg-success">
                                    Aktif
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger">
                                    Tidak Aktif
                                </span>
                            <?php endif; ?>
                        </div>

                    </div>

                </div>
            </div>

        </div>

        <!-- FORM EDIT PROFIL -->
        <div class="col-lg-8">

            <div class="card profile-card mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-person-gear me-2"></i>
                        Ubah Informasi Profil
                    </h6>
                </div>

                <div class="card-body p-4">

                    <form action="<?= base_url('profile/update') ?>" method="post">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="nama" class="form-label">
                                Nama Lengkap
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="nama"
                                name="nama"
                                value="<?= esc(old('nama', $user['nama'])) ?>"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="username" class="form-label">
                                Username
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="username"
                                name="username"
                                value="<?= esc(old('username', $user['username'])) ?>"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Role Pengguna
                            </label>

                            <input
                                type="text"
                                class="form-control bg-light"
                                value="<?= esc(ucfirst($user['role'])) ?>"
                                readonly
                            >

                            <small class="text-secondary">
                                Role hanya dapat dikelola melalui sistem administrasi.
                            </small>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>
                            Simpan Perubahan
                        </button>

                    </form>

                </div>
            </div>

            <!-- FORM GANTI PASSWORD -->
            <div class="card profile-card">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-shield-lock me-2"></i>
                        Ubah Password
                    </h6>
                </div>

                <div class="card-body p-4">

                    <form
                        action="<?= base_url('profile/change-password') ?>"
                        method="post"
                    >
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="password_lama" class="form-label">
                                Password Lama
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="password_lama"
                                name="password_lama"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label for="password_baru" class="form-label">
                                Password Baru
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="password_baru"
                                name="password_baru"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >

                            <small class="text-secondary">
                                Minimal 8 karakter.
                            </small>
                        </div>

                        <div class="mb-3">
                            <label for="konfirmasi_password" class="form-label">
                                Konfirmasi Password Baru
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="konfirmasi_password"
                                name="konfirmasi_password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >
                        </div>

                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-key me-1"></i>
                            Ganti Password
                        </button>

                    </form>

                </div>
            </div>

        </div>

    </div>

</div>

<?= $this->endSection() ?>
