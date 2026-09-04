<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Employee Management</h2>
                <h5 class="text-white op-7 mb-2">Manage Employee</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php $bulkModule = 'employees'; $bulkTable = '#employeeTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
            </div>
            <?php if (user_permission('employees.create')) { ?>
                <div class="py-2 py-md-0 ml-2">
                    <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addSubconModal">
                        <i class="fa fa-plus"></i> Add Employee
                    </button>
                </div>
            <?php } ?>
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

    <?php
        /*
         * Keberhasilan sebagian punya pesannya sendiri: karyawan tersimpan
         * tetapi akunnya belum terbit, atau akun dicabut tetapi sebuah tahap
         * jadi tanpa petugas. Tanpa blok ini pesan itu hilang tanpa jejak, dan
         * orang mengira semuanya beres.
         */
    ?>
    <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Perhatian!</strong> <?= session()->getFlashdata('warning') ?>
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
                        <h4 class="card-title">Employee List</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="employeeTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Perusahaan</th>
                                    <th>Position</th>
                                    <th>Akun login</th>
                                    <th style="width: 14%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employee as $subcon): ?>
                                <tr>
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $subcon['id'] ?>"></td>
                                    <td></td>
                                    <td><span class="badge badge-info"><?= esc($subcon['code']) ?></span></td>
                                    <td><?= esc($subcon['name']) ?></td>
                                    <td>
                                        <?php if (($subcon['company_name'] ?? null) !== null): ?>
                                            <?= esc($subcon['company_name']) ?>
                                        <?php else: ?>
                                            <?php
                                                /*
                                                 * Karyawan warisan: perusahaannya TIDAK ditebak
                                                 * (§144). Kelima karyawan lama dipakai lot milik
                                                 * dua perusahaan sekaligus, jadi tidak ada jawaban
                                                 * tunggal — yang menentukan harus orang, lewat
                                                 * tombol Edit di baris ini.
                                                 */
                                            ?>
                                            <span class="badge badge-warning">belum ditentukan</span>
                                        <?php endif ?>
                                    </td>
                                    <td><?= esc($subcon['position']) ?></td>
                                    <td>
                                        <?php if (($subcon['account_username'] ?? null) !== null): ?>
                                            <span class="badge badge-success"><?= esc($subcon['account_username']) ?></span>
                                            <?php if (user_permission('employees.manage')): ?>
                                                <button type="button" class="btn btn-link btn-danger btn-sm p-0 ml-1"
                                                        onclick="revokeLogin(<?= (int) $subcon['id'] ?>, '<?= esc($subcon['name'], 'js') ?>')"
                                                        title="Cabut akun">cabut</button>
                                            <?php endif ?>
                                        <?php elseif (user_permission('employees.manage')): ?>
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                    onclick="grantLogin(<?= (int) $subcon['id'] ?>, '<?= esc($subcon['name'], 'js') ?>')">
                                                <i class="fa fa-key"></i> Beri akun
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">&mdash;</span>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('employees.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg"
                                                        onclick="editSubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['code'], 'js') ?>', '<?= esc($subcon['name'], 'js') ?>', '<?= esc($subcon['position'], 'js') ?>', '<?= esc((string) $subcon['notes'], 'js') ?>', '<?= (int) ($subcon['subcon_id'] ?? 0) ?>')"
                                                        data-original-title="Edit Employee">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('employees.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger"
                                                        onclick="deleteSubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['name'], 'js') ?>')"
                                                        data-original-title="Remove">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php } ?>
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

<?php if (user_permission('employees.create')) { ?>
    <div class="modal fade" id="addSubconModal" tabindex="-1" role="dialog" aria-labelledby="addSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addSubconModalLabel">Add New Employee</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('employees.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <?php if ($canChoose): ?>
                            <div class="form-group">
                                <label for="subcon_id">Perusahaan</label>
                                <select class="form-control" id="subcon_id" name="subcon_id" required>
                                    <option value="">Pilih perusahaan</option>
                                    <?php foreach ($subcons as $s): ?>
                                        <option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option>
                                    <?php endforeach ?>
                                </select>
                                <small class="text-muted">
                                    Akun login dan penugasan QC karyawan ini menempel pada perusahaan ini.
                                </small>
                            </div>
                        <?php endif ?>
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="position">Position</label>
                            <input type="text" class="form-control" id="position" name="position" required>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes"></textarea>
                        </div>

                        <?php if (user_permission('employees.manage')): ?>
                            <hr>
                            <div class="form-check mb-2">
                                <input type="checkbox" class="form-check-input" id="grant_login" name="grant_login" value="1">
                                <label class="form-check-label" for="grant_login">
                                    <strong>Beri akun login sebagai QC</strong>
                                </label>
                                <br>
                                <small class="text-muted">
                                    Akun terbit dengan peran <strong>QC</strong> dan langsung menjadi anggota
                                    perusahaan di atas &mdash; sesudah ini ia dapat ditugaskan pada tahap
                                    tertentu di layar <em>Alur QC</em>.
                                </small>
                            </div>
                            <div id="loginFields" class="d-none">
                                <div class="form-group">
                                    <label for="acc_username">Username</label>
                                    <input type="text" class="form-control" id="acc_username" name="username">
                                </div>
                                <div class="form-group">
                                    <label for="acc_email">Email</label>
                                    <input type="email" class="form-control" id="acc_email" name="email">
                                </div>
                                <div class="form-group">
                                    <label for="acc_password">Kata sandi</label>
                                    <input type="password" class="form-control" id="acc_password" name="password">
                                    <small class="text-muted">Minimal 6 karakter.</small>
                                </div>
                                <div class="form-group">
                                    <label for="acc_telp">Telepon</label>
                                    <input type="text" class="form-control" id="acc_telp" name="telp">
                                </div>
                            </div>
                        <?php endif ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('employees.edit')) { ?>
    <div class="modal fade" id="editSubconModal" tabindex="-1" role="dialog" aria-labelledby="editSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSubconModalLabel">Edit Employee</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editSubconForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <?php if ($canChoose): ?>
                            <div class="form-group">
                                <label for="edit_subcon_id">Perusahaan</label>
                                <select class="form-control" id="edit_subcon_id" name="subcon_id" required>
                                    <option value="">Pilih perusahaan</option>
                                    <?php foreach ($subcons as $s): ?>
                                        <option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                        <?php endif ?>
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="edit_code" name="code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="position">Position</label>
                            <input type="text" class="form-control" id="edit_position" name="position" required>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea class="form-control" id="edit_notes" name="notes"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('employees.delete')) { ?>
    <div class="modal fade" id="deleteSubconModal" tabindex="-1" role="dialog" aria-labelledby="deleteSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteSubconModalLabel">Delete Employee</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete Employee <strong id="deleteEmployeeName"></strong>?</p>
                    <p class="text-danger">This action cannot be undone!</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('employees.manage')): ?>
    <div class="modal fade" id="grantLoginModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Beri Akun Login &mdash; <span id="grantLoginName"></span></h5>
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="grantLoginForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="alert alert-info" style="font-size:12px;">
                            Akun terbit dengan peran <strong>QC</strong> dan langsung menjadi anggota
                            perusahaan karyawan ini. Sesudah ini, ia dapat ditugaskan pada
                            <strong>tahap tertentu</strong> di layar <em>Alur QC</em> &mdash; dan hanya
                            tahap itu yang boleh ia tutup.
                        </div>
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="form-group">
                            <label>Kata sandi</label>
                            <input type="password" class="form-control" name="password" required>
                            <small class="text-muted">Minimal 6 karakter.</small>
                        </div>
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" class="form-control" name="telp">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Terbitkan Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="revokeLoginModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cabut Akun &mdash; <span id="revokeLoginName"></span></h5>
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <form id="revokeLoginForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <p>Akun tidak akan bisa login lagi, dan penugasan tahap QC-nya dilepas.</p>
                        <p class="text-muted" style="font-size:12px;">
                            Catatan pemeriksaan yang sudah terjadi <strong>tetap tersimpan</strong> beserta
                            namanya &mdash; yang dicabut hanya haknya masuk. Bila pencabutan ini membuat
                            sebuah tahap kehilangan seluruh petugasnya, Anda akan diberi tahu tahap mana:
                            lot berikutnya akan berhenti di sana sampai ada penggantinya.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Cabut Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#employeeTable').DataTable({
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

/*
 * Tanda tangannya dulu `(id, name, email, phone, address)` sementara isinya
 * memakai `code`, `position`, dan `notes` — tiga variabel yang tidak pernah ada.
 * Modal Edit karena itu selalu terbuka kosong dan melempar ReferenceError yang
 * hanya terlihat di konsol peramban. Diperbaiki sekalian karena parameternya
 * memang harus bertambah (perusahaan).
 */
function editSubcon(id, code, name, position, notes, subconId) {
    $('#edit_code').val(code);
    $('#edit_name').val(name);
    $('#edit_position').val(position);
    $('#edit_notes').val(notes);
    $('#edit_subcon_id').val(subconId && subconId !== '0' ? subconId : '');

    $('#editSubconForm').attr('action', '<?= route('employees.update', 0) ?>/' + id);
    $('#editSubconModal').modal('show');
}

// Blok isian akun hanya muncul bila "beri akun login" dicentang — dan hanya
// saat itu isiannya wajib, supaya karyawan tanpa akun tetap dapat disimpan.
$(document).on('change', '#grant_login', function () {
    var on = $(this).is(':checked');
    $('#loginFields').toggleClass('d-none', !on);
    $('#acc_username, #acc_email, #acc_password').prop('required', on);
});

// `route()` (app/Helpers/url_helper.php) membuang akhiran `/0`, jadi pola
// `route(nama, 0) . '/' . id` di bawah menghasilkan URL yang benar — sama
// seperti yang sudah dipakai tombol Edit dan Delete di layar ini.
function grantLogin(id, name) {
    $('#grantLoginForm').attr('action', '<?= route('employees.grant_login', 0) ?>/' + id);
    $('#grantLoginName').text(name);
    $('#grantLoginForm')[0].reset();
    $('#grantLoginModal').modal('show');
}

function revokeLogin(id, name) {
    $('#revokeLoginForm').attr('action', '<?= route('employees.revoke_login', 0) ?>/' + id);
    $('#revokeLoginName').text(name);
    $('#revokeLoginModal').modal('show');
}

function deleteSubcon(id, name) {
    $('#deleteEmployeeName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('employees.delete', 0) ?>/' + id);
    $('#deleteSubconModal').modal('show');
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