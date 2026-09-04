<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Machine Management</h2>
                <h5 class="text-white op-7 mb-2">Manage Machine</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php if (! $showDeleted): ?>
                <?php $bulkModule = 'machines'; $bulkTable = '#machineTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
                <?php endif; ?>
            </div>
            <div class="py-2 py-md-0 ml-2 d-flex gap-2">
                <?php if (!$showDeleted): ?>
                    <?php if (user_permission('machines.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addSubconModal">
                            <i class="fa fa-plus"></i> Add Machine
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
                            Machine List
                            <?php if ($showDeleted): ?>
                                <span class="badge badge-warning ml-2">Menampilkan Data Nonaktif</span>
                            <?php endif; ?>
                        </h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="machineTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Capacity</th>
                                    <th>Notes</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($machine as $subcon): ?>
                                <tr>
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $subcon['id'] ?>"></td>
                                    <td></td>
                                    <td><span class="badge badge-info"><?= esc($subcon['code']) ?></span></td>
                                    <td><?= esc($subcon['name']) ?></td>
                                    <td><?= esc($subcon['capacity']) ?></td>
                                    <td><?= esc(substr($subcon['notes'], 0, 50)) ?><?= strlen($subcon['notes']) > 50 ? '...' : '' ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (!$showDeleted): ?>
                                                <?php if (user_permission('machines.edit')) { ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg"
                                                            onclick="editSubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['code']) ?>', '<?= esc($subcon['name']) ?>', '<?= esc($subcon['capacity']) ?>', '<?= esc($subcon['notes']) ?>')"
                                                            data-original-title="Edit Machine">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('machines.delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-warning"
                                                            onclick="deleteSubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['name']) ?>')"
                                                            title="Nonaktifkan">
                                                        <i class="fa fa-eye-slash"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('machines.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyMachine(<?= $subcon['id'] ?>, '<?= esc($subcon['name']) ?>')"
                                                            title="Hapus Permanen">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php } ?>
                                            <?php else: ?>
                                                <?php if (user_permission('machines.restore')) { ?>
                                                    <a href="<?= base_url('machine/restore/' . $subcon['id']) ?>"
                                                       class="btn btn-link btn-success"
                                                       onclick="return confirm('Pulihkan machine ini?')"
                                                       title="Pulihkan">
                                                        <i class="fa fa-undo"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if (user_permission('machines.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyMachine(<?= $subcon['id'] ?>, '<?= esc($subcon['name']) ?>')"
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

<?php if (user_permission('machines.create')) { ?>
    <div class="modal fade" id="addSubconModal" tabindex="-1" role="dialog" aria-labelledby="addSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addSubconModalLabel">Add New Machine</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('machines.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="capacity">Capacity</label>
                            <input type="number" class="form-control" id="capacity" name="capacity" required>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Machine</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('machines.edit')) { ?>
    <div class="modal fade" id="editSubconModal" tabindex="-1" role="dialog" aria-labelledby="editSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSubconModalLabel">Edit Machine</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editSubconForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="edit_code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="capacity">Capacity</label>
                            <input type="number" class="form-control" id="edit_capacity" name="capacity" required>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea class="form-control" id="edit_notes" name="notes" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Machine</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('machines.delete')) { ?>
    <div class="modal fade" id="deleteSubconModal" tabindex="-1" role="dialog" aria-labelledby="deleteSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteSubconModalLabel">Nonaktifkan Machine</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan Machine <strong id="deleteEmployeeName"></strong>?</p>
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

<?php if (user_permission('machines.force_delete')) { ?>
    <div class="modal fade" id="destroyMachineModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Machine</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen Machine <strong id="destroyMachineName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroyBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#machineTable').DataTable({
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

function editSubcon(id, code, name, capacity, notes) {
    $('#edit_code').val(code);
    $('#edit_name').val(name);
    $('#edit_capacity').val(capacity);
    $('#edit_notes').val(notes);

    $('#editSubconForm').attr('action', '<?= route('machines.update', 0) ?>/' + id);
    $('#editSubconModal').modal('show');
}

function deleteSubcon(id, name) {
    $('#deleteEmployeeName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('machines.delete', 0) ?>/' + id);
    $('#deleteSubconModal').modal('show');
}

function destroyMachine(id, name) {
    $('#destroyMachineName').text(name);
    $('#confirmDestroyBtn').attr('href', '<?= route('machines.destroy', 0) ?>/' + id);
    $('#destroyMachineModal').modal('show');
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