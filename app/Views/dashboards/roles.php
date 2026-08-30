<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Roles Management</h2>
                <h5 class="text-white op-7 mb-2">Manage user roles</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex gap-2">
                <?php if (!$showDeleted): ?>
                    <?php if (user_permission('roles.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addRoleModal">
                            <i class="fa fa-plus"></i> Add Role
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
                        <h4 class="card-title">Roles List</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="rolesTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Role Name</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($roles as $role): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($role['name']) ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (!$showDeleted): ?>
                                                <?php if (user_permission('roles.edit')) { ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg"
                                                            onclick="editRole(<?= $role['id'] ?>, '<?= esc($role['name']) ?>')"
                                                            data-original-title="Edit Role">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('roles.delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-warning"
                                                            onclick="deleteRole(<?= $role['id'] ?>, '<?= esc($role['name']) ?>')"
                                                            title="Nonaktifkan">
                                                        <i class="fa fa-eye-slash"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('roles.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyRole(<?= $role['id'] ?>, '<?= esc($role['name']) ?>')"
                                                            title="Hapus Permanen">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php } ?>
                                            <?php else: ?>
                                                <?php if (user_permission('roles.restore')) { ?>
                                                    <a href="<?= base_url('role/restore/' . $role['id']) ?>"
                                                       class="btn btn-link btn-success"
                                                       onclick="return confirm('Pulihkan role ini?')"
                                                       title="Pulihkan">
                                                        <i class="fa fa-undo"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if (user_permission('roles.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyRole(<?= $role['id'] ?>, '<?= esc($role['name']) ?>')"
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

<?php if (user_permission('roles.create')) { ?>
    <div class="modal fade" id="addRoleModal" tabindex="-1" role="dialog" aria-labelledby="addRoleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addRoleModalLabel">Add New Role</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('roles.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="name">Role Name</label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="Enter role name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('roles.edit')) { ?>
    <div class="modal fade" id="editRoleModal" tabindex="-1" role="dialog" aria-labelledby="editRoleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editRoleModalLabel">Edit Role</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editRoleForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_name">Role Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" placeholder="Enter role name" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Role</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('roles.delete')) { ?>
    <div class="modal fade" id="deleteRoleModal" tabindex="-1" role="dialog" aria-labelledby="deleteRoleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteRoleModalLabel">Nonaktifkan Role</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan role <strong id="deleteRoleName"></strong>?</p>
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

<?php if (user_permission('roles.force_delete')) { ?>
    <div class="modal fade" id="destroyRoleModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Role</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen role <strong id="destroyRoleName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroyRoleBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#rolesTable').DataTable({
        order: [],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ]
    });

    table.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        table.column(0, {search:'applied', order:'applied', page:'current'})
             .nodes()
             .each(function(cell) {
                 cell.innerHTML = i++;
             });
    }).draw();
});

function editRole(id, name) {
    $('#edit_name').val(name);
    $('#editRoleForm').attr('action', '<?= route('roles.update', 0) ?>/' + id);
    $('#editRoleModal').modal('show');
}

function deleteRole(id, name) {
    $('#deleteRoleName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('roles.delete', 0) ?>/' + id);
    $('#deleteRoleModal').modal('show');
}

function destroyRole(id, name) {
    $('#destroyRoleName').text(name);
    $('#confirmDestroyRoleBtn').attr('href', '<?= route('roles.destroy', 0) ?>/' + id);
    $('#destroyRoleModal').modal('show');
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
<?= $this->endSection() ?>