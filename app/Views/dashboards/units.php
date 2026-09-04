<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Units Management</h2>
                <h5 class="text-white op-7 mb-2">Manage user units</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php if (! $showDeleted): ?>
                <?php $bulkModule = 'units'; $bulkTable = '#unitsTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
                <?php endif; ?>
            </div>
            <div class="py-2 py-md-0 ml-2 d-flex gap-2">
                <?php if (!$showDeleted): ?>
                    <?php if (user_permission('units.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addUnitModal">
                            <i class="fa fa-plus"></i> Add Unit
                        </button>
                    <?php } ?>
                    <a href="?show_deleted=1" class="btn btn-outline-secondary btn-round mr-2">
                        <i class="fa fa-eye-slash"></i> Lihat Nonaktif
                    </a>
                <?php else: ?>
                    <a href="?" class="btn btn-white btn-border btn-round mr-2">
                        <i class="fa fa-list"></i> Lihat Aktif
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="page-inner mt--5">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>Success!</strong> <?= session()->getFlashdata('success') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> <?= session()->getFlashdata('error') ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Validation Errors:</strong>
            <ul class="mb-0">
                <?php foreach (session()->getFlashdata('errors') as $error): ?>
                    <li><?= esc($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    <?php endif; ?>

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">
                            Units List
                            <?php if ($showDeleted): ?>
                                <span class="badge badge-warning ml-2">Menampilkan Data Nonaktif</span>
                            <?php endif; ?>
                        </h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="unitsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Unit Name</th>
                                    <th style="width: 15%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($units as $unit): ?>
                                <tr>
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $unit['id'] ?>"></td>
                                    <td></td>
                                    <td><?= esc($unit['name']) ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (!$showDeleted): ?>
                                                <?php if (user_permission('units.process')) { ?>
                                                    <a href="<?= route('dashboard.unit.conversions', $unit['id']) ?>"
                                                       class="btn btn-link btn-info btn-lg"
                                                       data-original-title="Unit Conversions">
                                                        <i class="fa fa-exchange-alt"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if (user_permission('units.edit')) { ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg"
                                                            onclick="editUnit(<?= $unit['id'] ?>, '<?= esc($unit['name']) ?>')"
                                                            data-original-title="Edit Unit">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('units.delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-warning"
                                                            onclick="deleteUnit(<?= $unit['id'] ?>, '<?= esc($unit['name']) ?>')"
                                                            title="Nonaktifkan">
                                                        <i class="fa fa-eye-slash"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('units.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyUnit(<?= $unit['id'] ?>, '<?= esc($unit['name']) ?>')"
                                                            title="Hapus Permanen">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php } ?>
                                            <?php else: ?>
                                                <?php if (user_permission('units.restore')) { ?>
                                                    <a href="<?= base_url('unit/restore/' . $unit['id']) ?>"
                                                       class="btn btn-link btn-success"
                                                       onclick="return confirm('Pulihkan unit ini?')"
                                                       title="Pulihkan">
                                                        <i class="fa fa-undo"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if (user_permission('units.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyUnit(<?= $unit['id'] ?>, '<?= esc($unit['name']) ?>')"
                                                            title="Hapus Permanen">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php } ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('units.create')) { ?>
    <div class="modal fade" id="addUnitModal" tabindex="-1" role="dialog" aria-labelledby="addUnitModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUnitModalLabel">Add New Unit</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('units.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">Unit Name</label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="Enter unit name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Unit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('units.edit')) { ?>
    <div class="modal fade" id="editUnitModal" tabindex="-1" role="dialog" aria-labelledby="editUnitModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUnitModalLabel">Edit Unit</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editUnitForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_name">Unit Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" placeholder="Enter unit name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Unit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('units.delete')) { ?>
    <div class="modal fade" id="deleteUnitModal" tabindex="-1" role="dialog" aria-labelledby="deleteUnitModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUnitModalLabel">Nonaktifkan Unit</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan unit <strong id="deleteUnitName"></strong>?</p>
                    <p class="text-muted">Data tidak dihapus permanen — bisa dipulihkan kembali.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-warning">Nonaktifkan</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('units.force_delete')) { ?>
    <div class="modal fade" id="destroyUnitModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Unit</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen unit <strong id="destroyUnitName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroyUnitBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#unitsTable').DataTable({
        order: [],
        columnDefs: [
            {
                // Kolom 0 kini kotak centang aksi massal, kolom 1 nomor urut.
                targets: [0, 1],
                orderable: false
            }
        ]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(1, {search:'applied', order:'applied', page:'current'})
             .nodes()
             .each(function(cell) {
                 cell.innerHTML = i++;
             });
    }).draw();
});

function editUnit(id, name) {
    $('#edit_name').val(name);
    $('#editUnitForm').attr('action', '<?= route('units.update', 0) ?>/' + id);
    $('#editUnitModal').modal('show');
}

function deleteUnit(id, name) {
    $('#deleteUnitName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('units.delete', 0) ?>/' + id);
    $('#deleteUnitModal').modal('show');
}

function destroyUnit(id, name) {
    $('#destroyUnitName').text(name);
    $('#confirmDestroyUnitBtn').attr('href', '<?= route('units.destroy', 0) ?>/' + id);
    $('#destroyUnitModal').modal('show');
}

function checkAction() {
    setInterval(() => {
        const button = $('.form-button-action').find('button');
        if (button.length <= 0) {
            $('.form-button-action').html('~');
        }
    }, 1000);
}
checkAction();
</script>
<?= $this->include('partials/_bulk_scripts') ?>
<?= $this->endSection() ?>
