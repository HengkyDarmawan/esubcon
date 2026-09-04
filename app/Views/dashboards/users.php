<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Users Management</h2>
                <h5 class="text-white op-7 mb-2">Manage system users</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php if (! $showDeleted): ?>
                <?php $bulkModule = 'users'; $bulkTable = '#usersTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
                <?php endif; ?>
            </div>
            <div class="py-2 py-md-0 ml-2 d-flex gap-2">
                <?php if (!$showDeleted): ?>
                    <?php if (user_permission('users.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addUserModal">
                            <i class="fa fa-plus"></i> Add User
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
                            Users List
                            <?php if ($showDeleted): ?>
                                <span class="badge badge-warning ml-2">Menampilkan Data Nonaktif</span>
                            <?php endif; ?>
                        </h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="usersTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Phone</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $user['id'] ?>"></td>
                                    <td></td>
                                    <td><?= esc($user['username']) ?></td>
                                    <td><?= esc($user['email']) ?></td>
                                    <td>
                                        <span class="badge badge-primary"><?= esc($user['role_name'] ?? 'No Role') ?></span>
                                    </td>
                                    <td><?= esc($user['telp'] ?? '-') ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (!$showDeleted): ?>
                                                <?php if (user_permission('users.edit')) { ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg"
                                                            onclick="editUser(<?= $user['id'] ?>, '<?= esc($user['username']) ?>', '<?= esc($user['email']) ?>', <?= $user['role_id'] ?>, '<?= esc($user['telp']) ?>')"
                                                            data-original-title="Edit User">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('users.delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-warning"
                                                            onclick="deleteUser(<?= $user['id'] ?>, '<?= esc($user['username']) ?>')"
                                                            title="Nonaktifkan">
                                                        <i class="fa fa-eye-slash"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('users.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyUser(<?= $user['id'] ?>, '<?= esc($user['username']) ?>')"
                                                            title="Hapus Permanen">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php } ?>
                                            <?php else: ?>
                                                <?php if (user_permission('users.restore')) { ?>
                                                    <a href="<?= base_url('user/restore/' . $user['id']) ?>"
                                                       class="btn btn-link btn-success"
                                                       onclick="return confirm('Pulihkan user ini?')"
                                                       title="Pulihkan">
                                                        <i class="fa fa-undo"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if (user_permission('users.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroyUser(<?= $user['id'] ?>, '<?= esc($user['username']) ?>')"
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


<?php if (user_permission('users.create')) { ?>
    <div class="modal fade" id="addUserModal" tabindex="-1" role="dialog" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">Add New User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('users.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        <div class="form-group">
                            <label for="role_id">Role</label>
                            <select class="form-control" id="role_id" name="role_id" required>
                                <option value="">Select Role</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= $role['id'] ?>"><?= esc($role['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="telp">Phone Number</label>
                            <input type="text" class="form-control" id="telp" name="telp" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('users.edit')) { ?>
    <div class="modal fade" id="editUserModal" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editUserForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_username">Username</label>
                            <input type="text" class="form-control" id="edit_username" name="username" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_email">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_password">Password (leave empty to keep current)</label>
                            <input type="password" class="form-control" id="edit_password" name="password">
                        </div>
                        <div class="form-group">
                            <label for="password">Confirm Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                        </div>
                        <div class="form-group">
                            <label for="edit_role_id">Role</label>
                            <select class="form-control" id="edit_role_id" name="role_id" required>
                                <option value="">Select Role</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= $role['id'] ?>"><?= esc($role['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_telp">Phone Number</label>
                            <input type="text" class="form-control" id="edit_telp" name="telp" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('users.delete')) { ?>
    <div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">Nonaktifkan User</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan user <strong id="deleteUserName"></strong>?</p>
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

<?php if (user_permission('users.force_delete')) { ?>
    <div class="modal fade" id="destroyUserModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen User</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen user <strong id="destroyUserName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroyUserBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#usersTable').DataTable({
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

function editUser(id, username, email, roleId, telp) {
    $('#edit_username').val(username);
    $('#edit_email').val(email);
    $('#edit_role_id').val(roleId);
    $('#edit_telp').val(telp);
    $('#editUserForm').attr('action', '<?= route('users.update', 0) ?>/' + id);
    $('#editUserModal').modal('show');
}

function deleteUser(id, username) {
    $('#deleteUserName').text(username);
    $('#confirmDeleteBtn').attr('href', '<?= route('users.delete', 0) ?>/' + id);
    $('#deleteUserModal').modal('show');
}

function destroyUser(id, username) {
    $('#destroyUserName').text(username);
    $('#confirmDestroyUserBtn').attr('href', '<?= route('users.destroy', 0) ?>/' + id);
    $('#destroyUserModal').modal('show');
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