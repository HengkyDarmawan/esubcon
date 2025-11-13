<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-2 text-gray-800"><?= esc($title) ?></h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Report NG3</li>
                </ol>
            </nav>
        </div>
        <!-- <div>
            <button type="button" class="btn btn-primary" onclick="printReport()">
                <i class="fas fa-print"></i> Print
            </button>
            <button type="button" class="btn btn-success" onclick="exportReport()">
                <i class="fas fa-file-excel"></i> Export
            </button>
        </div> -->
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Total Records NG3
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_records'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total NG3
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_ng3'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total Production
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['total_production'] ?? 0) ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-industry fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                NG3 Percentage
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?= number_format($stats['ng3_percentage'] ?? 0, 2) ?>%
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percentage fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-filter"></i> Filter Data
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" action="<?= route_to('reports.index') ?>" id="filterForm">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="date_from">Tanggal Dari</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?= $filters['date_from'] ?? '' ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="date_to">Tanggal Sampai</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?= $filters['date_to'] ?? '' ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="employee_id">Karyawan</label>
                            <select class="form-control" id="employee_id" name="employee_id">
                                <option value="">-- Semua Karyawan --</option>
                                <?php foreach ($employees as $employee): ?>
                                    <option value="<?= $employee['id'] ?>" 
                                        <?= (isset($filters['employee_id']) && $filters['employee_id'] == $employee['id']) ? 'selected' : '' ?>>
                                        <?= esc($employee['code']) ?> - <?= esc($employee['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="product_id">Produk</label>
                            <select class="form-control" id="product_id" name="product_id">
                                <option value="">-- Semua Produk --</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?= $product['id'] ?>" 
                                        <?= (isset($filters['product_id']) && $filters['product_id'] == $product['id']) ? 'selected' : '' ?>>
                                        <?= esc($product['code']) ?> - <?= esc($product['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                        <a href="<?= route_to('reports.index') ?>" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Data Report NG3</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Fix</th>
                            <th>Tanggal Pakai</th>
                            <th>Kode Transaksi</th>
                            <th>Karyawan</th>
                            <th>Mesin</th>
                            <th>Produk</th>
                            <th>Total Produksi</th>
                            <th>Total NG3</th>
                            <th>% NG3</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="12" class="text-center">Tidak ada data</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $index => $report): ?>
                                <?php 
                                    $ng3_percentage = $report['total_production'] > 0 
                                        ? round(($report['total_ng3'] / $report['total_production']) * 100, 2) 
                                        : 0;
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= date('d/m/Y', strtotime($report['date_fix'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($report['date_use'])) ?></td>
                                    <td><?= esc($report['transaction_code'] ?? '-') ?></td>
                                    <td>
                                        <strong><?= esc($report['employee_code']) ?></strong><br>
                                        <small><?= esc($report['employee_name']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= esc($report['machine_code']) ?></strong><br>
                                        <small><?= esc($report['machine_name']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= esc($report['product_code']) ?></strong><br>
                                        <small><?= esc($report['product_name']) ?></small>
                                    </td>
                                    <td class="text-right"><?= number_format($report['total_production']) ?></td>
                                    <td class="text-right">
                                        <span class="badge badge-danger"><?= number_format($report['total_ng3']) ?></span>
                                    </td>
                                    <td class="text-right">
                                        <span class="badge badge-warning"><?= number_format($ng3_percentage, 2) ?>%</span>
                                    </td>
                                    <!-- <td>
                                        <?php if ($report['status'] == 'approved'): ?>
                                            <span class="badge badge-success">Approved</span>
                                        <?php elseif ($report['status'] == 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?= esc($report['status'] ?? 'Draft') ?></span>
                                        <?php endif; ?>
                                    </td> -->
                                    <td>
                                        <a href="<?= route_to('reports.detail', $report['id']) ?>" 
                                           class="btn btn-sm btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <!-- <a href="<?= route_to('reports.print.detail', $report['id']) ?>" 
                                           class="btn btn-sm btn-primary" title="Print" target="_blank">
                                            <i class="fas fa-print"></i>
                                        </a> -->
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function printReport() {
    const params = new URLSearchParams(window.location.search);
    window.open('<?= route_to('reports.print') ?>?' + params.toString(), '_blank');
}

function exportReport() {
    const params = new URLSearchParams(window.location.search);
    window.location.href = '<?= route_to('reports.export') ?>?' + params.toString();
}

$(document).ready(function() {
    var table = $('#dataTable').DataTable({
        order: [],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ]
    });
});
</script>
<?= $this->endSection() ?>
