<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-2 text-gray-800"><?= esc($title) ?></h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= route_to('reports.index') ?>">Report NG3</a></li>
                    <li class="breadcrumb-item active">Detail</li>
                </ol>
            </nav>
        </div>
        <div>
            <a href="<?= route_to('reports.index') ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <a href="<?= route_to('reports.print.detail', $report['id']) ?>" 
               class="btn btn-primary" target="_blank">
                <i class="fas fa-print"></i> Print
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Umum</h6>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Fix:</label>
                                <p><?= date('d F Y', strtotime($report['date_fix'])) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Tanggal Pakai:</label>
                                <p><?= date('d F Y', strtotime($report['date_use'])) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Kode Transaksi:</label>
                                <p><?= esc($report['transaction_code'] ?? '-') ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Transaksi:</label>
                                <p><?= esc($report['transaction_name'] ?? '-') ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold">Status:</label>
                                <p>
                                    <?php if ($report['status'] == 'approved'): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php elseif ($report['status'] == 'pending'): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary"><?= esc($report['status'] ?? 'Draft') ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Karyawan</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Kode Karyawan:</label>
                                <p><?= esc($report['employee_code']) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Karyawan:</label>
                                <p><?= esc($report['employee_name']) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold">Posisi:</label>
                                <p><?= esc($report['employee_position'] ?? '-') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Mesin</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Kode Mesin:</label>
                                <p><?= esc($report['machine_code']) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Mesin:</label>
                                <p><?= esc($report['machine_name']) ?></p>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($report['machine_type'])): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Tipe:</label>
                                <p><?= esc($report['machine_type']) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Brand:</label>
                                <p><?= esc($report['machine_brand'] ?? '-') ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Produk</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Kode Produk:</label>
                                <p><?= esc($report['product_code']) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Nama Produk:</label>
                                <p><?= esc($report['product_name']) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold">Satuan:</label>
                                <p><?= esc($report['unit_name'] ?? '-') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Ringkasan Produksi</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="font-weight-bold">Total Produksi:</label>
                        <h3 class="text-primary"><?= number_format($report['total_production']) ?></h3>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="font-weight-bold text-success">Total OK1:</label>
                        <p class="h5"><?= number_format($report['total_ok1']) ?></p>
                    </div>

                    <div class="mb-3">
                        <label class="font-weight-bold text-success">Total OK2:</label>
                        <p class="h5"><?= number_format($report['total_ok2']) ?></p>
                    </div>

                    <div class="mb-3">
                        <label class="font-weight-bold text-success">Total OK3:</label>
                        <p class="h5"><?= number_format($report['total_ok3']) ?></p>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="font-weight-bold text-warning">Total NG1:</label>
                        <p class="h5"><?= number_format($report['total_ng1']) ?></p>
                    </div>

                    <div class="mb-3">
                        <label class="font-weight-bold text-warning">Total NG2:</label>
                        <p class="h5"><?= number_format($report['total_ng2']) ?></p>
                    </div>

                    <div class="mb-3">
                        <label class="font-weight-bold text-danger">Total NG3:</label>
                        <p class="h4">
                            <span class="badge badge-danger"><?= number_format($report['total_ng3']) ?></span>
                        </p>
                    </div>

                    <hr>

                    <?php 
                        $ng3_percentage = $report['total_production'] > 0 
                            ? round(($report['total_ng3'] / $report['total_production']) * 100, 2) 
                            : 0;
                    ?>
                    <div class="mb-3">
                        <label class="font-weight-bold">Persentase NG3:</label>
                        <p class="h4">
                            <span class="badge badge-warning"><?= number_format($ng3_percentage, 2) ?>%</span>
                        </p>
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Konfirmasi</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($report['confirm1_by'])): ?>
                    <div class="mb-3">
                        <label class="font-weight-bold">Konfirmasi 1:</label>
                        <p><?= esc($report['confirm1_username']) ?><br>
                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($report['confirm1_at'])) ?></small></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($report['confirm2_by'])): ?>
                    <div class="mb-3">
                        <label class="font-weight-bold">Konfirmasi 2:</label>
                        <p><?= esc($report['confirm2_username']) ?><br>
                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($report['confirm2_at'])) ?></small></p>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($report['confirm3_by'])): ?>
                    <div class="mb-3">
                        <label class="font-weight-bold">Konfirmasi 3:</label>
                        <p><?= esc($report['confirm3_username']) ?><br>
                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($report['confirm3_at'])) ?></small></p>
                    </div>
                    <?php endif; ?>

                    <?php if (empty($report['confirm1_by']) && empty($report['confirm2_by']) && empty($report['confirm3_by'])): ?>
                    <p class="text-muted">Belum ada konfirmasi</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Informasi Waktu</h6>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <label class="font-weight-bold">Dibuat:</label>
                        <p><small><?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></small></p>
                    </div>
                    <div class="mb-2">
                        <label class="font-weight-bold">Diupdate:</label>
                        <p><small><?= date('d/m/Y H:i', strtotime($report['updated_at'])) ?></small></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>