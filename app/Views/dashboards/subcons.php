<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Company Management</h2>
                <h5 class="text-white op-7 mb-2">Manage Company</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex gap-2">
                <?php if (!$showDeleted): ?>
                    <?php if (user_permission('subcons.process')) { ?>
                        <a href="<?= route_to('bulk_edit.link.form', 'subcon_users') ?>"
                           class="btn btn-white btn-border btn-round mr-2">
                            <i class="fa fa-users"></i> Assign User Massal
                        </a>
                    <?php } ?>
                    <?php if (user_permission('subcons.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addSubconModal">
                            <i class="fa fa-plus"></i> Add Company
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
                            Company List
                            <?php if ($showDeleted): ?>
                                <span class="badge badge-warning ml-2">Menampilkan Data Nonaktif</span>
                            <?php endif; ?>
                        </h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="subconsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subcons as $subcon): ?>
                                <tr>
                                    <td></td>
                                    <td><span class="badge badge-info"><?= esc($subcon['code']) ?></span></td>
                                    <td>
                                        <?= esc($subcon['name']) ?>
                                        <?php
                                            /*
                                             * §3, §4: kedudukan perusahaan, bukan sekadar tanda
                                             * "utama". Dari penanda inilah PRINCIPAL diplot —
                                             * pemberi kerja melihat seluruh subcon, menyetujui
                                             * permintaan material (§114), dan menetapkan standar
                                             * pemeriksaan.
                                             *
                                             * Sebelumnya subcon biasa tidak diberi tanda apa pun,
                                             * sehingga "tidak utama" dan "belum ditentukan" terlihat
                                             * sama persis di layar (§149).
                                             */
                                            $kedudukan = \App\Enums\SubconRole::fromMainFlag($subcon['main'] ?? 0);
                                        ?>
                                        <span class="badge <?= $kedudukan->badgeClass() ?> ml-1"
                                              title="<?= esc($kedudukan->description()) ?>">
                                            <?php if ($kedudukan === \App\Enums\SubconRole::PEMBERI_KERJA): ?>
                                                <i class="fa fa-star"></i>
                                            <?php endif ?>
                                            <?= esc($kedudukan->label()) ?>
                                        </span>
                                    </td>
                                    <td><?= esc($subcon['email']) ?></td>
                                    <td><?= esc($subcon['phone']) ?></td>
                                    <td><?= esc(substr($subcon['address'], 0, 50)) ?><?= strlen($subcon['address']) > 50 ? '...' : '' ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (!$showDeleted): ?>
                                                <?php if (user_permission('subcons.process')) { ?>
                                                    <button type="button" class="btn btn-link btn-success btn-lg"
                                                            onclick="addSubconUsers('<?= $subcon['code'] ?>')"
                                                            data-original-title="Add Users">
                                                        <i class="fa fa-users"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('subcons.edit')) { ?>
                                                    <button type="button" class="btn btn-link btn-primary btn-lg"
                                                            onclick="editSubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['code']) ?>', '<?= esc($subcon['name']) ?>', '<?= esc($subcon['email']) ?>', '<?= esc($subcon['phone']) ?>', '<?= esc($subcon['address']) ?>', <?= (int) ($subcon['main'] ?? 0) ?>, '<?= esc($subcon['npwp'] ?? '') ?>', '<?= esc($subcon['fax'] ?? '') ?>', '<?= esc($subcon['sk_pengukuhan'] ?? '') ?>')"
                                                            data-original-title="Edit Company">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('subcons.delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-warning"
                                                            onclick="deleteSubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['name']) ?>')"
                                                            title="Nonaktifkan">
                                                        <i class="fa fa-eye-slash"></i>
                                                    </button>
                                                <?php } ?>
                                                <?php if (user_permission('subcons.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroySubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['name']) ?>')"
                                                            title="Hapus Permanen">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                <?php } ?>
                                            <?php else: ?>
                                                <?php if (user_permission('subcons.restore')) { ?>
                                                    <a href="<?= base_url('subcon/restore/' . $subcon['id']) ?>"
                                                       class="btn btn-link btn-success"
                                                       onclick="return confirm('Pulihkan company ini?')"
                                                       title="Pulihkan">
                                                        <i class="fa fa-undo"></i>
                                                    </a>
                                                <?php } ?>
                                                <?php if (user_permission('subcons.force_delete')) { ?>
                                                    <button type="button" class="btn btn-link btn-danger"
                                                            onclick="destroySubcon(<?= $subcon['id'] ?>, '<?= esc($subcon['name']) ?>')"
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

<?php if (user_permission('subcons.create')) { ?>
    <div class="modal fade" id="addSubconModal" tabindex="-1" role="dialog" aria-labelledby="addSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addSubconModalLabel">Add New Company</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('subcons.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="code">Code</label>
                                    <input type="text" class="form-control" id="code" name="code" placeholder="Code" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="name">Name</label>
                                    <input type="text" class="form-control" id="name" name="name" placeholder="Subcon Name" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="email@example.com" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="phone">Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone" placeholder="Phone Number" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="address">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3" placeholder="Full Address" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="npwp">NPWP <small class="text-muted">(untuk dokumen PDF)</small></label>
                                    <input type="text" class="form-control" id="npwp" name="npwp" placeholder="NPWP">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="fax">Fax</label>
                                    <input type="text" class="form-control" id="fax" name="fax" placeholder="Fax">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="sk_pengukuhan">S.K. Pengukuhan PKP</label>
                            <input type="text" class="form-control" id="sk_pengukuhan" name="sk_pengukuhan" placeholder="S.K. Pengukuhan">
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="main" name="main" value="1">
                                <label class="custom-control-label" for="main">
                                    <i class="fa fa-star text-warning"></i> Jadikan Subcon Utama &mdash; <b>pemberi kerja</b>
                                </label>
                                <small class="form-text text-muted">
                                    Pemberi kerja melihat seluruh subcon, menyetujui permintaan material,
                                    dan menetapkan alur pemeriksaan. Sisanya adalah penerima kerja.
                                    Hanya satu subcon yang boleh menjadi pemberi kerja.
                                </small>
                            </div>
                            <small class="form-text text-muted">Mengaktifkan ini otomatis menonaktifkan subcon utama yang lain (hanya boleh 1 utama). Data NPWP/Fax/SK terutama dipakai untuk subcon utama di dokumen PDF.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Company</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('subcons.edit')) { ?>
    <div class="modal fade" id="editSubconModal" tabindex="-1" role="dialog" aria-labelledby="editSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editSubconModalLabel">Edit Company</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editSubconForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="edit_code">Code</label>
                                    <input type="text" class="form-control" id="edit_code" name="code" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="edit_name">Name</label>
                                    <input type="text" class="form-control" id="edit_name" name="name" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_email">Email</label>
                                    <input type="email" class="form-control" id="edit_email" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_phone">Phone</label>
                                    <input type="text" class="form-control" id="edit_phone" name="phone" required>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="edit_address">Address</label>
                            <textarea class="form-control" id="edit_address" name="address" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_npwp">NPWP <small class="text-muted">(untuk dokumen PDF)</small></label>
                                    <input type="text" class="form-control" id="edit_npwp" name="npwp" placeholder="NPWP">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="edit_fax">Fax</label>
                                    <input type="text" class="form-control" id="edit_fax" name="fax" placeholder="Fax">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="edit_sk_pengukuhan">S.K. Pengukuhan PKP</label>
                            <input type="text" class="form-control" id="edit_sk_pengukuhan" name="sk_pengukuhan" placeholder="S.K. Pengukuhan">
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="edit_main" name="main" value="1">
                                <label class="custom-control-label" for="edit_main">
                                    <i class="fa fa-star text-warning"></i> Jadikan Subcon Utama &mdash; <b>pemberi kerja</b>
                                </label>
                                <small class="form-text text-muted">
                                    Memindahkannya ke subcon lain memindahkan pula hak menyetujui dan
                                    menetapkan standar. Hanya satu subcon yang boleh menjadi pemberi kerja.
                                </small>
                            </div>
                            <small class="form-text text-muted">Mengaktifkan ini otomatis menonaktifkan subcon utama yang lain. Untuk mengganti utama, centang pada subcon yang dituju.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Company</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('subcons.delete')) { ?>
    <div class="modal fade" id="deleteSubconModal" tabindex="-1" role="dialog" aria-labelledby="deleteSubconModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteSubconModalLabel">Nonaktifkan Company</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan company <strong id="deleteSubconName"></strong>?</p>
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

<?php if (user_permission('subcons.force_delete')) { ?>
    <div class="modal fade" id="destroySubconModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Company</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen company <strong id="destroySubconName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroySubconBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    var table = $('#subconsTable').DataTable({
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

function addSubconUsers(code) {
    window.location.href = '<?= route('dashboard.subcon.users', ':code') ?>'.replace(':code', code);
}

function editSubcon(id, code, name, email, phone, address, main, npwp, fax, sk_pengukuhan) {
    $('#edit_code').val(code);
    $('#edit_name').val(name);
    $('#edit_email').val(email);
    $('#edit_phone').val(phone);
    $('#edit_address').val(address);
    $('#edit_npwp').val(npwp || '');
    $('#edit_fax').val(fax || '');
    $('#edit_sk_pengukuhan').val(sk_pengukuhan || '');
    $('#edit_main').prop('checked', main == 1);
    $('#editSubconForm').attr('action', '<?= route('subcons.update', 0) ?>/' + id);
    $('#editSubconModal').modal('show');
}

function deleteSubcon(id, name) {
    $('#deleteSubconName').text(name);
    $('#confirmDeleteBtn').attr('href', '<?= route('subcons.delete', 0) ?>/' + id);
    $('#deleteSubconModal').modal('show');
}

function destroySubcon(id, name) {
    $('#destroySubconName').text(name);
    $('#confirmDestroySubconBtn').attr('href', '<?= route('subcons.destroy', 0) ?>/' + id);
    $('#destroySubconModal').modal('show');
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
