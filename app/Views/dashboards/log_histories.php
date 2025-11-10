<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-2 text-gray-800"><?= esc($title) ?></h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Dashboard</a></li>
                    <li class="breadcrumb-item active">Log History</li>
                </ol>
            </nav>
        </div>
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

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-filter"></i> Filter Data
            </h6>
        </div>
        <div class="card-body">
            <form method="GET" action="<?= route_to('dashboard.loghistory') ?>" id="filterForm">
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
                            <label for="action">Action</label>
                            <select class="form-control" id="action" name="action">
                                <option value="">-- Semua Action --</option>
                                <option value="CREATE" <?= (isset($filters['action']) && $filters['action'] == 'CREATE') ? 'selected' : '' ?>>Create</option>
                                <option value="UPDATE" <?= (isset($filters['action']) && $filters['action'] == 'UPDATE') ? 'selected' : '' ?>>Update</option>
                                <option value="DELETE" <?= (isset($filters['action']) && $filters['action'] == 'DELETE') ? 'selected' : '' ?>>Delete</option>
                                <option value="LOGIN" <?= (isset($filters['action']) && $filters['action'] == 'LOGIN') ? 'selected' : '' ?>>Login</option>
                                <option value="LOGOUT" <?= (isset($filters['action']) && $filters['action'] == 'LOGOUT') ? 'selected' : '' ?>>Logout</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="table">Table</label>
                            <select class="form-control" id="table" name="table">
                                <option value="">-- Semua Table --</option>
                                <?php foreach ($tables as $table_name): ?>
                                    <option value="<?= esc($table_name) ?>" 
                                        <?= (isset($filters['table']) && $filters['table'] == $table_name) ? 'selected' : '' ?>>
                                        <?= esc($table_name) ?>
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
                        <a href="<?= route_to('dashboard.loghistory') ?>" class="btn btn-secondary">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Data Log History</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal & Waktu</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Table</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="text-center">Tidak ada data</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $index => $log): ?>
                                <tr>
                                    <td></td>
                                    <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                                    <td>
                                        <strong><?= esc($log['username'] ?? 'System') ?></strong><br>
                                        <small class="text-muted"><?= esc($log['full_name'] ?? '-') ?></small>
                                    </td>
                                    <td>
                                        <?php if ($log['action'] == 'create'): ?>
                                            <span class="badge badge-success"><i class="fas fa-plus-circle"></i> Create</span>
                                        <?php elseif ($log['action'] == 'update'): ?>
                                            <span class="badge badge-info"><i class="fas fa-edit"></i> Update</span>
                                        <?php elseif ($log['action'] == 'delete'): ?>
                                            <span class="badge badge-danger"><i class="fas fa-trash"></i> Delete</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?= esc($log['action']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary"><?= esc($log['table']) ?></span>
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
$(document).ready(function() {
    var table = $('#dataTable').DataTable({
        ordering: false,
        searching: true,
        pageLength: 25,
        columnDefs: [
            {
                targets: 0,
                searchable: false,
                className: 'text-center',
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            }
        ]
    });
});
</script>
<?= $this->endSection() ?>