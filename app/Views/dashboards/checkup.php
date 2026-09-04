<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex justify-content-between">
            <div>
                <h2 class="text-white pb-2 fw-bold">Checkup Management</h2>
                <h5 class="text-white op-7 mb-2">Manage Checkup</h5>
            </div>
            <?php if (user_permission('checkups.create')) { ?>
                <div class="d-flex align-items-end">
                    <div class="ml-md-auto py-2 py-md-0">
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addCheckupModal">
                            <i class="fa fa-plus"></i> Add Checkup Product
                        </button>
                    </div>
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
                        <h4 class="card-title">Checkup</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="pricelistsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Tgl Shift</th>
                                    <th>Transaction</th>
                                    <th>Employee</th>
                                    <th>Machine</th>
                                    <th>Product</th>
                                    <th>Total Production</th>
                                    <th>Tahap</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($checkup as $no => $value): ?>
                                <tr>
                                    <td><?= $no+1 ?></td>
                                    <td><?= date('d/m/Y', strtotime($value['date_use'])) ?></td>
                                    <td><?= $value['transaction_name'] ?></td>
                                    <td><?= $value['employee_name'] ?></td>
                                    <td><?= $value['machine_name'] ?></td>
                                    <td><?= $value['product_name'] ?></td>
                                    <td><?= number_format($value['total_production'], 0) ?></td>
                                    <td>
                                        <?php
                                            /*
                                             * Posisi lot, diturunkan dari catatan tahap.
                                             *
                                             * Kolom ini dulu membaca `checkups.status` dan hanya
                                             * mengenal Check 1/2/3 — angka yang berhenti di 3
                                             * sementara alur boleh punya tahap keempat, sehingga
                                             * lot yang belum selesai tampak sama dengan yang sudah
                                             * (§70, §71).
                                             *
                                             * Sekaligus menjawab kenapa sebuah lot tidak dapat
                                             * diproses — menyembunyikan tombol tanpa mengatakan
                                             * sebabnya membuat orang menyangka aplikasinya rusak.
                                             */
                                            $st = $value['stage_state'] ?? null;
                                        ?>
                                        <?php if ($st === null || $st['reason'] === 'no_flow'): ?>
                                            <span class="badge badge-danger">alur QC belum ada</span>
                                        <?php elseif ($st['reason'] === 'done'): ?>
                                            <span class="badge badge-success">selesai <?= (int) $st['total'] ?>/<?= (int) $st['total'] ?></span>
                                        <?php else: ?>
                                            <span class="badge badge-info">
                                                <?= (int) $st['sequence'] ?>/<?= (int) $st['total'] ?> &middot; <?= esc($st['stage_name']) ?>
                                            </span>
                                            <?php if ($st['reason'] === 'unassigned'): ?>
                                                <br><small class="text-danger">berhenti: tahap ini belum ada petugasnya</small>
                                            <?php elseif ($st['reason'] === 'not_yours'): ?>
                                                <br><small class="text-muted">menunggu petugas tahap ini</small>
                                            <?php endif ?>
                                        <?php endif ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn m-1 btn-info btn-sm" 
                                                    onclick="detailCheckup(
                                                    '<?= $value['id'] ?>',
                                                    '<?= $value['date_fix'] ?>',
                                                    '<?= $value['date_use'] ?>',
                                                    '<?= $value['employee_id'] ?>',
                                                    '<?= $value['employee_id2'] ?>',
                                                    '<?= $value['employee_id3'] ?>',
                                                    '<?= $value['machine_id'] ?>',
                                                    '<?= $value['transaction_id'] ?>',
                                                    '<?= $value['product_id'] ?>',
                                                    '<?= $value['total_production'] ?>',
                                                    '<?= $value['total_ok1'] ?>',
                                                    '<?= $value['total_ok2'] ?>',
                                                    '<?= $value['total_ok3'] ?>',
                                                    '<?= $value['total_ng1'] ?>',
                                                    '<?= $value['total_ng2'] ?>',
                                                    '<?= $value['total_ng3'] ?>',
                                                    '<?= $value['note1'] ?>',
                                                    '<?= $value['note2'] ?>',
                                                    '<?= $value['note3'] ?>',
                                                    '<?= $value['username1'] ?>',
                                                    '<?= $value['username2'] ?>',
                                                    '<?= $value['username3'] ?>',
                                                    '<?= $value['confirm1_at'] ?>',
                                                    '<?= $value['confirm2_at'] ?>',
                                                    '<?= $value['confirm3_at'] ?>',
                                                    '<?= $value['created_at'] ?>',
                                                    '<?= $value['updated_at'] ?>',
                                                    '<?= $value['status'] ?>',
                                                    '<?= $value['lot_produksi'] ?>',
                                                    '<?= $value['lot_compound'] ?>'
                                                    )" 
                                                    data-original-title="Detail checkup">
                                                Detail
                                            </button>
                                            <?php if ($value['status'] < 3): ?>
                                                <?php if (user_permission('checkups.edit')) { ?>
                                                <button type="button" class="btn m-1 btn-primary btn-sm" 
                                                        onclick="editCheckup(
                                                        '<?= $value['id'] ?>',
                                                        '<?= $value['date_fix'] ?>',
                                                        '<?= $value['date_use'] ?>',
                                                        '<?= $value['employee_id'] ?>',
                                                        '<?= $value['employee_id2'] ?>',
                                                        '<?= $value['employee_id3'] ?>',
                                                        '<?= $value['machine_id'] ?>',
                                                        '<?= $value['transaction_id'] ?>',
                                                        '<?= $value['product_id'] ?>',
                                                        '<?= $value['total_production'] ?>',
                                                        '<?= $value['total_ok1'] ?>',
                                                        '<?= $value['total_ok2'] ?>',
                                                        '<?= $value['total_ok3'] ?>',
                                                        '<?= $value['total_ng1'] ?>',
                                                        '<?= $value['total_ng2'] ?>',
                                                        '<?= $value['total_ng3'] ?>',
                                                        '<?= $value['note1'] ?>',
                                                        '<?= $value['note2'] ?>',
                                                        '<?= $value['note3'] ?>',
                                                        '<?= $value['confirm1_by'] ?>',
                                                        '<?= $value['confirm2_by'] ?>',
                                                        '<?= $value['confirm3_by'] ?>',
                                                        '<?= $value['confirm1_at'] ?>',
                                                        '<?= $value['confirm2_at'] ?>',
                                                        '<?= $value['confirm3_at'] ?>',
                                                        '<?= $value['created_at'] ?>',
                                                        '<?= $value['created_at'] ?>',
                                                        '<?= $value['status'] ?>',
                                                        '<?= $value['lot_produksi'] ?>',
                                                        '<?= $value['lot_compound'] ?>'
                                                        )" 
                                                        data-original-title="Edit Data">
                                                    Edit
                                                </button> 
                                                <?php } ?>
                                                <?php if (user_permission('checkups.delete')) { ?>
                                                <button type="button" class="btn m-1 btn-danger" 
                                                        onclick="deleteCheckup(<?= $value['id'] ?>)" 
                                                        data-original-title="Remove">
                                                    Delete
                                                </button>
                                                <?php } ?>
                                            <?php endif ?>

                                            <?php
                                                /*
                                                 * Tombol Process berdiri DI LUAR `status < 3`.
                                                 *
                                                 * §45, §70. `checkups.status` adalah kolom lama
                                                 * yang berhenti di 3, sedangkan alur boleh punya
                                                 * tahap keempat dan seterusnya. Selama tombol ini
                                                 * ikut di dalam pembungkus itu, ia menghilang
                                                 * justru sebelum pemeriksaan TERAKHIR — kegagalan
                                                 * yang sama persis dengan yang dulu ditimbulkan
                                                 * dua tombol `status == 1` dan `status == 2`.
                                                 *
                                                 * Dua gerbang menggantikannya, dan keduanya
                                                 * diturunkan dari kejadian, bukan dari angka yang
                                                 * dapat tertinggal (§4):
                                                 *
                                                 *   `checkups.process`   orang ini bertugas QC;
                                                 *   `can_process_next`   dan tahap berikutnya
                                                 *                        memang tugasnya —
                                                 *                        `CheckupStageService::
                                                 *                        processableBy()`, yang
                                                 *                        juga bernilai false bila
                                                 *                        alurnya sudah selesai.
                                                 *
                                                 * Sebelumnya syaratnya `checkups.process` ATAU
                                                 * `checkups.process2`, sehingga QC tahap akhir
                                                 * melihat tombol pada lot yang baru menunggu tahap
                                                 * kedua — dan menekannya berhasil, karena di sisi
                                                 * server pun tidak ada yang memeriksa. Kini
                                                 * `confirm()` menolak, dan baris ini hanya
                                                 * menyampaikannya lebih awal.
                                                 */
                                            ?>
                                            <?php if (user_permission('checkups.process') && ! empty($value['can_process_next'])): ?>
                                                <button type="button" class="btn m-1 btn-primary btn-sm"
                                                        onclick="processCheckup('<?= $value['id'] ?>')"
                                                        data-original-title="Process Data">
                                                    Process
                                                </button>
                                            <?php endif ?>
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

<?php foreach ($checkup as $no => $value): ?>
    <template class="checkup_process_details-<?= $value['id'] ?> d-none">
        <?php if (!empty($value['details'])): ?>
            <?php foreach ($value['details'] as $value2): ?>
                <tr>
                    <td>
                        <select class="form-control selectpicker master_checkup_id" data-live-search="true" name="master_checkup_id[]" >
                            <option value="">Select Master</option>
                            <?php foreach ($master_checkup as $value): ?>
                                <option <?= $value2['master_checkup_id'] == $value['id'] ? 'selected' : '' ?> value="<?= $value['id'] ?>"><?= esc($value['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <textarea class="form-control" name="note_ng[]"><?= $value2['note'] ?></textarea>
                    </td>
                    <td>
                        <button class="btn btn-danger btn-delete-row" type="button">
                            <i class="fa fa-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach ?>
        <?php else: ?>
            <tr>
                <td>
                    <select class="form-control selectpicker master_checkup_id" data-live-search="true" name="master_checkup_id[]" >
                        <option value="">Select Master</option>
                        <?php foreach ($master_checkup as $value): ?>
                            <option value="<?= $value['id'] ?>"><?= esc($value['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <textarea class="form-control" name="note_ng[]"></textarea>
                </td>
                <td>
                    <button class="btn btn-danger btn-delete-row" type="button">
                        <i class="fa fa-trash"></i>
                    </button>
                </td>
            </tr>
        <?php endif ?>
    </template>
<?php endforeach ?>

<?php foreach ($checkup as $value): ?>
    <template class="checkup_detail_details-<?= $value['id'] ?>">
        <?php if (!empty($value['details'])): ?>
            <?php foreach ($value['details'] as $value2): ?>
                <tr>
                    <td>
                        <input type="text" class="form-control" readonly value="<?= $value2['name'] ?>">
                    </td>
                    <td>
                        <textarea class="form-control" readonly><?= $value2['note'] ?></textarea>
                    </td>
                </tr>
            <?php endforeach ?>
        <?php else: ?>
            <tr>
                <td colspan="2" align="center">
                    Tidak ada NG
                </td>
            </tr>
        <?php endif ?>
    </template>
<?php endforeach ?>

<div class="modal fade" id="addCheckupModal" role="dialog" aria-labelledby="addCheckupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCheckupModalLabel">Proses Curing</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="<?= route('checkups.create') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body row">
                    <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                        <div class="form-group">
                            <label for="date_use">Date</label>
                            <input type="date" class="form-control" id="date_use" name="date_use" min="<?= date("Y-m-d",strtotime('-1 days')) ?>" max="<?= date("Y-m-d",strtotime('+1 days')) ?>">
                        </div>
                        <div class="form-group">
                            <label for="employee_id">Employee</label>
                            <select class="form-control selectpicker" id="employee_id" data-live-search="true"  name="employee_id">
                                <option value="">Choose Employee</option>
                                <?php foreach($employee as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="machine_id">Machine</label>
                            <select class="form-control selectpicker" id="machine_id" data-live-search="true"  name="machine_id">
                                <option value="">Choose Machine</option>
                                <?php foreach($machine as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="transaction_id">Transaction</label>
                            <select class="form-control selectpicker" data-live-search="true" id="transaction_id" name="transaction_id">
                                <option value="">Choose Transaction</option>
                                <?php foreach($transaction as $value): ?>
                                    <option 
                                    value="<?= $value['id'] ?>"
                                    data-product="<?= $value['product'] ?>"
                                    ><?= $value['code'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="product_id">Product</label>
                            <select class="form-control selectpicker" data-live-search="true" id="product_id" name="product_id">
                                <option value="">Choose Product</option>
                                <?php foreach($product as $value): ?>
                                    <option class="d-none" value="<?= $value['id'] ?>"><?= $value['code'] ?> - <?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                        <div class="form-group">
                            <label for="total_production">Total Production</label>
                            <input type="number" class="form-control" id="total_production" name="total_production">
                        </div>
                        <div class="form-group">
                            <label for="total_ok1">Total OK</label>
                            <input type="number" class="form-control" id="total_ok1" name="total_ok1">
                        </div>
                        <div class="form-group">
                            <label for="total_ng1">Total NG</label>
                            <input type="number" class="form-control" id="total_ng1" name="total_ng1" readonly>
                        </div>
                        <div class="form-group">
                            <label for="note1">Catatan 1</label>
                            <textarea class="form-control" id="note1" name="note1"></textarea>
                        </div>
                        <div class="form-group d-none">
                            <input type="text" class="form-control" id="confirm1_by" name="confirm1_by" value="<?= session()->get('user_id') ?>">
                        </div>
                        <div class="form-group d-none">
                            <input type="text" class="form-control" id="confirm1_at" name="confirm1_at" value="<?= date("Y-m-d") ?>">
                        </div>
                    </div>
                    <div class="col-sm-12" style="border-bottom: 2px solid black;">
                        <div class="form-group d-flex justify-content-end p-0 mt-2">
                            <button class="btn btn-primary btn-add-row-ng" type="button">
                                <i class="fa fa-plus"></i>
                            </button>
                        </div>
                        <table class="table table-add-ng">
                            <tr>
                                <td>Master NG</td>
                                <td>Note</td>
                                <td>Opsi</td>
                            </tr>
                            <tr class="html-ng-add d-none">
                                <td>
                                    <select class="form-control master_checkup_id" data-live-search="true" name="master_checkup_id[]" >
                                        <option value="">Select Master</option>
                                        <?php foreach ($master_checkup as $value): ?>
                                            <option value="<?= $value['id'] ?>"><?= esc($value['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <textarea class="form-control" name="note_ng[]" ></textarea>
                                </td>
                                <td>
                                    <button class="btn btn-danger btn-delete-row" type="button">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <select class="form-control selectpicker master_checkup_id" data-live-search="true" name="master_checkup_id[]" >
                                        <option value="">Select Master</option>
                                        <?php foreach ($master_checkup as $value): ?>
                                            <option value="<?= $value['id'] ?>"><?= esc($value['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <textarea class="form-control" name="note_ng[]" ></textarea>
                                </td>
                                <td>
                                    <button class="btn btn-danger btn-delete-row" type="button">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Checkup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editCheckupModal" role="dialog" aria-labelledby="editCheckupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCheckupModalLabel">Edit Checkup &nbsp;<span class="status_edit"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="editCheckupForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                        <div class="form-group">
                            <label for="date_use">Date</label>
                            <input type="hidden" class="form-control" id="date_fix" name="date_fix">
                            <input type="date" class="form-control" id="date_use" name="date_use">
                        </div>
                        <div class="form-group">
                            <label for="employee_id">Employee</label>
                            <select class="form-control selectpicker" id="employee_id" name="employee_id"data-live-search="true" >
                                <option value="">Choose Employee</option>
                                <?php foreach($employee as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="machine_id">Machine</label>
                            <select class="form-control selectpicker" id="machine_id" name="machine_id"data-live-search="true" >
                                <option value="">Choose Machine</option>
                                <?php foreach($machine as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="transaction_id">Transaction</label>
                            <select class="form-control" id="transaction_id" name="transaction_id"data-live-search="true" >
                                <option value="">Choose Transaction</option>
                                <?php foreach($transaction as $value): ?>
                                    <option 
                                    value="<?= $value['id'] ?>"
                                    data-product="<?= $value['product'] ?>"
                                    ><?= $value['code'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="product_id">Product</label>
                            <select class="form-control selectpicker" id="product_id" name="product_id"data-live-search="true" >
                                <option value="">Choose Product</option>
                                <?php foreach($product as $value): ?>
                                    <option class="d-none" value="<?= $value['id'] ?>"><?= $value['code'] ?> - <?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="total_production" class="mb-0">Total Production</label><br>
                            <!-- <small class="text-danger">Changes total production also affect total ng</small> -->
                            <input type="number" class="form-control" id="total_production" name="total_production" readonly>
                        </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="detailCheckupModal" role="dialog" aria-labelledby="detailCheckupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailCheckupModalLabel">Detail Checkup Product &nbsp;<span class="status_detail"></span></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body row">
                <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                    <div class="form-group">
                        <label for="date_use">Date</label>
                        <input type="date" class="form-control" id="date_use" name="date_use"readonly>
                    </div>
                    <div class="form-group">
                        <label for="date_use">Lot Produksi</label>
                        <input type="text" class="form-control" id="lot_produksi" name="lot_produksi"readonly>
                    </div>
                    <div class="form-group">
                        <label for="date_use">Lot Compound</label>
                        <input type="text" class="form-control" id="lot_compound" name="lot_compound"readonly>
                    </div>
                    <div class="form-group">
                        <label for="employee_id">Employee 1</label>
                        <select class="form-control selectpicker" id="employee_id" name="employee_id" readonly data-live-search="true" >
                            <option value="">Choose Employee</option>
                            <?php foreach($employee as $value): ?>
                                <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="machine_id">Machine</label>
                        <select class="form-control selectpicker" id="machine_id" name="machine_id" readonly data-live-search="true" >
                            <option value="">Choose Machine</option>
                            <?php foreach($machine as $value): ?>
                                <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="transaction_id">Transaction</label>
                        <select class="form-control" id="transaction_id" name="transaction_id" readonly>
                            <option value="">Choose Transaction</option>
                            <?php foreach($transaction as $value): ?>
                                <option value="<?= $value['id'] ?>"><?= $value['code'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="product_id">Product</label>
                        <select class="form-control selectpicker" id="product_id" name="product_id" readonly data-live-search="true" >
                            <option value="">Choose Product</option>
                            <?php foreach($product as $value): ?>
                                <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="total_production">Total Production</label>
                        <input type="number" class="form-control" id="total_production" name="total_production"readonly>
                    </div>
                </div>
                <div class="col-sm-12 pb-2" style="border-bottom: 2px solid black;">
                    <?php
                        /*
                         * Rincian per tahap, dibaca dari `checkup_stages`.
                         *
                         * Sebelumnya bagian ini tiga blok tetap yang membaca
                         * `total_ok1..3` beserta `confirm1..3_by` — mentok tiga
                         * tahap, sehingga alur empat tahap kehilangan
                         * pemeriksaan terakhirnya justru di layar yang dipakai
                         * untuk memeriksanya (§45). Ia juga tidak pernah
                         * menyebut siapa yang memeriksa, hanya akun yang
                         * mencatat.
                         *
                         * Sumbernya kini sama dengan modal Process —
                         * `checkups.stage-info` — jadi kedua layar tidak dapat
                         * menunjukkan angka yang berbeda.
                         */
                    ?>
                    <label class="mb-1"><strong>Rincian per Tahap</strong></label>
                    <div class="table-responsive">
                        <table class="table table-sm" id="detailStageSummary">
                            <thead>
                                <tr>
                                    <th style="width:36px;">#</th>
                                    <th>Tahap</th>
                                    <th>Pemeriksa</th>
                                    <th>Tanggal</th>
                                    <th class="text-right">Masuk</th>
                                    <th class="text-right">OK</th>
                                    <th class="text-right">NG</th>
                                    <th style="width:50px;">Rev</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <small class="text-muted">
                        Baris pertama "Masuk" adalah jumlah yang diproduksi; tiap tahap berikutnya
                        menerima OK tahap sebelumnya (&sect;48).
                    </small>
                </div>
                <div class="col-sm-12" style="border-bottom: 2px solid black;">
                    <table class="table table-detail-ng">
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="processCheckupModal" role="dialog" aria-labelledby="processCheckupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title status_process m-0" id="processCheckupModalLabel"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="processCheckupForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-body row">
                    <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                        <div class="form-group">
                            <label for="date_use">Date</label>
                            <input type="date" class="form-control" id="date_use" name="date_use" readonly>
                            <input type="hidden" class="form-control" id="status" name="status">
                        </div>
                        <div class="form-group">
                            <label for="total_production">Total Production</label>
                            <input type="text" class="form-control" id="total_production" name="total_production" readonly>
                            <input type="number" class="d-none" id="note_ok1">
                            <input type="number" class="d-none" id="note_ok2">
                        </div>
                        <div class="form-group">
                            <label for="employee_id">Employee</label>
                            <select class="form-control selectpicker" id="employee_id" name="employee_id" data-live-search="true">
                                <option value="">Choose Employee</option>
                                <?php foreach($employee as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                    <!--
                        Satu blok untuk SEMUA tahap (§45).

                        Sebelumnya ada tiga blok tetap — `group_status1..3` —
                        masing-masing dengan nama kolom sendiri. Alur dengan
                        tahap keempat karena itu tidak punya jalan masuk sama
                        sekali: §45 baru berlaku selama alurnya tetap muat di
                        tiga kolom.

                        Isinya sekarang datang dari server lewat
                        `checkup/stage-info`, sehingga layar mengikuti alur milik
                        subcon itu, berapa pun jumlah tahapnya.
                    -->
                    <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                        <input type="hidden" id="stage_sequence" name="sequence">

                        <div class="form-group">
                            <label>Tahap</label>
                            <input type="text" class="form-control" id="stage_name" readonly>
                        </div>
                        <div class="form-group">
                            <!-- §48: input tahap ini adalah good tahap sebelumnya,
                                 bukan angka yang diketik ulang — kalau tidak,
                                 rantainya dapat diputus tanpa ketahuan. -->
                            <label>Masuk ke tahap ini</label>
                            <input type="number" class="form-control" id="stage_input" readonly>
                        </div>
                        <div class="form-group">
                            <label for="good">Total OK</label>
                            <input type="number" class="form-control" id="good" name="good">
                        </div>
                        <div class="form-group">
                            <label for="ng">Total NG</label>
                            <input type="number" class="form-control" id="ng" name="ng" readonly>
                        </div>
                        <div class="form-group">
                            <label for="note">Catatan</label>
                            <textarea class="form-control" id="note" name="note"></textarea>
                        </div>

                        <!-- §49: koreksi wajib beralasan. Baris ini hanya muncul
                             ketika tahapnya memang sudah pernah dicatat — tanpa
                             alasan, koreksi tidak dapat dibedakan dari salah
                             ketik yang kedua. -->
                        <div class="form-group d-none" id="revision_group">
                            <label for="revision_reason" class="text-danger">
                                Alasan koreksi <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="revision_reason" name="revision_reason">
                            <small class="form-text text-muted">
                                Tahap ini sudah pernah dicatat. Nilai lamanya tidak ditimpa &mdash;
                                ia tersimpan sebagai revisi sebelumnya dan tetap dapat diaudit.
                            </small>
                        </div>
                    </div>

                    <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                        <label>Riwayat Tahap</label>
                        <table class="table table-sm table-bordered" id="stageSummary">
                            <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Tahap</th>
                                    <th class="text-right">Masuk</th>
                                    <th class="text-right">OK</th>
                                    <th class="text-right">NG</th>
                                    <th>Rev</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div class="col-sm-12" style="border-bottom: 2px solid black;">
                        <div class="form-group d-flex justify-content-end p-0 mt-2">
                            <button class="btn btn-primary btn-add-row" type="button">
                                <i class="fa fa-plus"></i>
                            </button>
                        </div>
                        <table class="table table-process-ng">
                            <tr>
                                <td>Master NG</td>
                                <td>Note</td>
                                <td>Opsi</td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Proses Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (user_permission('checkups.delete')) { ?>
    <div class="modal fade" id="deleteCheckupModal" role="dialog" aria-labelledby="deleteCheckupModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteCheckupModalLabel">Delete Checkup</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete Checkup?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>
<script>
$(document).ready(function() {
    var table = $('#pricelistsTable').DataTable({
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
    
    // var today = new Date().toISOString().split('T')[0];
    // $('#start_date, #edit_start_date').attr('min', today);
    
    // $('#start_date').on('change', function() {
    //     var startDate = $(this).val();
    //     if (startDate) {
    //         $('#end_date').attr('min', startDate);
    //     }
    // });
    
    // $('#edit_start_date').on('change', function() {
    //     var startDate = $(this).val();
    //     if (startDate) {
    //         $('#edit_end_date').attr('min', startDate);
    //     }
    // });
});

$('#addCheckupModal #transaction_id').on('change', function() {
    var selected = $(this).find(':selected');
    var productIds = selected.data('product');

    $('#addCheckupModal #product_id option').addClass('d-none');

    if (productIds) {
        var ids = productIds.toString().split(',').map(id => id.trim());

        ids.forEach(function(id) {
            $('#addCheckupModal #product_id option[value="' + id + '"]').removeClass('d-none');
        });
    }
    $('#addCheckupModal #product_id').val('');
    $('#addCheckupModal #product_id').selectpicker('refresh');
});

$('#editCheckupModal #transaction_id').on('change', function() {
    var selected = $(this).find(':selected');
    var productIds = selected.data('product');

    $('#editCheckupModal #product_id option').addClass('d-none');

    if (productIds) {
        var ids = productIds.toString().split(',').map(id => id.trim());

        ids.forEach(function(id) {
            $('#editCheckupModal #product_id option[value="' + id + '"]').removeClass('d-none');
        });
    }
    $('#editCheckupModal #product_id').val('');
    $('#editCheckupModal #product_id').selectpicker('refresh');
});

$('#addCheckupModal #total_production, #addCheckupModal #total_ok1').keyup(function(){
    val_ng = $('#addCheckupModal #total_production').val() - $('#addCheckupModal #total_ok1').val()
    $('#addCheckupModal #total_ng1').val(val_ng)
});

// NG diturunkan dari input tahapnya (§48): apa yang masuk dikurangi yang lolos.
// Sebelumnya angka ini diambil dari kolom slot sebelumnya, sehingga tahap
// keempat — yang tidak punya slot — selalu menghitung dari nol.
$('#processCheckupModal #good').on('keyup change', function () {
    var input = parseFloat($('#processCheckupModal #stage_input').val() || 0);
    var good  = parseFloat($(this).val() || 0);

    $('#processCheckupModal #ng').val(isNaN(input - good) ? '' : (input - good));
});

function detailCheckup(id, date_fix, date_use, employee_id, employee_id2, employee_id3, machine_id, transaction_id, product_id, total_production, total_ok1, total_ok2, total_ok3, total_ng1, total_ng2, total_ng3, note1, note2, note3, confirm1_by, confirm2_by, confirm3_by, confirm1_at, confirm2_at, confirm3_at, created_at, updated_at, status, lot_produksi, lot_compound) {

    $('#detailCheckupModal #date_use').val(date_use);
    $('#detailCheckupModal #employee_id').val(employee_id).selectpicker('refresh');
    $('#detailCheckupModal #employee_id2').val(employee_id2).selectpicker('refresh');
    $('#detailCheckupModal #employee_id3').val(employee_id3).selectpicker('refresh');
    $('#detailCheckupModal #machine_id').val(machine_id).selectpicker('refresh');
    $('#detailCheckupModal #product_id').val(product_id).selectpicker('refresh');
    $('#detailCheckupModal #transaction_id').val(transaction_id).selectpicker('refresh');

    $('#detailCheckupModal #lot_produksi').val(lot_produksi);
    $('#detailCheckupModal #lot_compound').val(lot_compound);
    $('#detailCheckupModal #total_production').val(total_production);
    $('#detailCheckupModal #created_at').val(created_at);

    /*
     * Rincian per tahap diambil dari server, bukan dari argumen fungsi ini.
     *
     * Argumennya membawa `total_ok1..3` — tiga tahap, dari kolom lama. Alur
     * empat tahap tidak muat di sana, dan angka yang tampil akan berbeda dari
     * yang dilihat modal Process pada lot yang sama. Sumbernya kini satu:
     * `checkup_stages`, lewat endpoint yang juga dipakai modal Process.
     */
    var stageBody = $('#detailStageSummary tbody').empty();
    stageBody.append('<tr><td colspan="8" class="text-muted">Memuat rincian tahap...</td></tr>');

    $.get('<?= base_url('checkup/stage-info') ?>/' + id, function (res) {
        stageBody.empty();

        if (!res.success || !(res.summary || []).length) {
            stageBody.append('<tr><td colspan="8" class="text-muted">Belum ada tahap yang tercatat.</td></tr>');
            return;
        }

        res.summary.forEach(function (row) {
            var esc = function (t) { return $('<div>').text(t == null ? '' : t).html(); };

            stageBody.append(
                '<tr' + (row.recorded ? '' : ' class="text-muted"') + '>' +
                '<td>' + row.sequence + '</td>' +
                '<td>' + esc(row.stage_name) + (row.is_final ? ' <b>(akhir)</b>' : '') + '</td>' +
                // Pemeriksa lebih dulu, pencatat sebagai keterangan kecil:
                // yang ditanyakan orang pertama kali adalah siapa yang
                // memeriksa, bukan akun mana yang menekan tombolnya.
                '<td>' + (row.employee ? esc(row.employee) : '-') +
                    (row.confirmed_by ? ' <small class="text-muted">(' + esc(row.confirmed_by) + ')</small>' : '') +
                '</td>' +
                '<td>' + (row.confirmed_at ? esc(String(row.confirmed_at).substring(0, 16)) : '-') + '</td>' +
                '<td class="text-right">' + (row.input === null ? '-' : row.input) + '</td>' +
                '<td class="text-right">' + (row.good === null ? '-' : row.good) + '</td>' +
                '<td class="text-right">' + (row.ng === null ? '-' : row.ng) + '</td>' +
                '<td>' + (row.revision === null ? '-' : row.revision) + '</td>' +
                '</tr>'
            );
        });
    });
    $('#detailCheckupModal #updated_at').val(updated_at);

    $('.table-detail-ng').html(`
        <tr>
            <td>Master NG</td>
            <td>Note</td>
        </tr>
    `)
    $('.table-detail-ng').append($(".checkup_detail_details-"+id).html())

    if (status == 1) {
        $('.status_detail').html(`<div class="badge badge-info">Check 1</div>`);
    }else if (status == 2) {
        $('.status_detail').html(`<div class="badge badge-info">Check 2</div>`);
    }else if (status == 3) {
        $('.status_detail').html(`<div class="badge badge-info">Check 3</div>`);
    }
    
    $('#detailCheckupModal').modal('show');
}

function editCheckup(id, date_fix, date_use, employee_id, employee_id2, employee_id3, machine_id, transaction_id, product_id, total_production, total_ok1, total_ok2, total_ok3, total_ng1, total_ng2, total_ng3, note1, note2, note3, confirm1_by, confirm2_by, confirm3_by, confirm1_at, confirm2_at, confirm3_at, created_at, updated_at, status, lot_produksi, lot_compound) {

    $('#editCheckupModal #date_fix').val(date_fix);
    $('#editCheckupModal #date_use').val(date_use);
    let dateObj = new Date(date_fix);

    let minDate = new Date(dateObj);
    minDate.setDate(minDate.getDate() - 1);

    let maxDate = new Date(dateObj);
    maxDate.setDate(maxDate.getDate() + 1);

    let minStr = minDate.toISOString().split('T')[0];
    let maxStr = maxDate.toISOString().split('T')[0];

    $('#editCheckupModal #date_use').attr('min', minStr);
    $('#editCheckupModal #date_use').attr('max', maxStr);

    $('#editCheckupModal #machine_id').val(machine_id).selectpicker('refresh');
    $('#editCheckupModal #product_id').val(product_id).selectpicker('refresh');
    $('#editCheckupModal #transaction_id').val(transaction_id).selectpicker('refresh');
    $('#editCheckupModal #employee_id').val(employee_id).selectpicker('refresh');
    $('#editCheckupModal #employee_id2').val(employee_id2).selectpicker('refresh');
    $('#editCheckupModal #employee_id3').val(employee_id3).selectpicker('refresh');

    $('#editCheckupModal #total_production').val(total_production);
    $('#editCheckupModal #lot_produksi').val(lot_produksi);
    $('#editCheckupModal #lot_compound').val(lot_compound);
    $('#editCheckupModal #total_ok1').val(total_ok1);
    $('#editCheckupModal #total_ok2').val(total_ok2);
    $('#editCheckupModal #total_ok3').val(total_ok3);
    $('#editCheckupModal #total_ng1').val(total_ng1);
    $('#editCheckupModal #total_ng2').val(total_ng2);
    $('#editCheckupModal #total_ng3').val(total_ng3);
    $('#editCheckupModal #note1').val(note1);
    $('#editCheckupModal #note2').val(note2);
    $('#editCheckupModal #note3').val(note3);
    $('#editCheckupModal #confirm1_by').val(confirm1_by);
    $('#editCheckupModal #confirm2_by').val(confirm2_by);
    $('#editCheckupModal #confirm3_by').val(confirm3_by);
    $('#editCheckupModal #confirm1_at').val(confirm1_at);
    $('#editCheckupModal #confirm2_at').val(confirm2_at);
    $('#editCheckupModal #confirm3_at').val(confirm3_at);
    $('#editCheckupModal #created_at').val(created_at);
    $('#editCheckupModal #updated_at').val(updated_at);
    $('#editCheckupModal #status').val(0);
    
    if (status == 1) {
        $('.status_edit').html(`<div class="badge badge-info">Check 1</div>`);
    }else if (status == 2) {
        $('.status_edit').html(`<div class="badge badge-info">Check 2</div>`);
    }else if (status == 3) {
        $('.status_edit').html(`<div class="badge badge-info">Check 3</div>`);
    }

    $('#editCheckupForm').attr('action', '<?= route('checkups.update', 0) ?>/' + id);
    
    $('#editCheckupModal').modal('show');
}

// Layar proses diisi dari server, bukan dari deretan argumen per kolom.
//
// Bentuk lamanya menerima tiga puluh argumen — total_ok1..3, note1..3,
// confirm1..3 — dan memilih blok mana yang ditampilkan dari `status`. Alur
// dengan tahap keempat tidak dapat dinyatakan sama sekali dengan cara itu.
function processCheckup(id) {
    var body = $('#stageSummary tbody').empty();

    $('#processCheckupForm').attr('action', '<?= base_url('checkup/confirm-stage') ?>/' + id);
    $('#processCheckupModal #good, #processCheckupModal #ng, #processCheckupModal #note').val('');
    $('#processCheckupModal #revision_reason').val('');
    $('#processCheckupModal #revision_group').addClass('d-none');
    $('#processCheckupModal #employee_id').val('').selectpicker('refresh');

    $.get('<?= base_url('checkup/stage-info') ?>/' + id, function (res) {
        if (!res.success) {
            $('.status_process').html('<div class="alert alert-danger m-0">' + res.message + '</div>');
            $('#processCheckupModal').modal('show');
            return;
        }

        (res.summary || []).forEach(function (row) {
            body.append(
                '<tr>' +
                '<td>' + row.sequence + '</td>' +
                '<td>' + $('<div>').text(row.stage_name).html() + (row.is_final ? ' <b>(akhir)</b>' : '') + '</td>' +
                '<td class="text-right">' + (row.input === null ? '-' : row.input) + '</td>' +
                '<td class="text-right">' + (row.good === null ? '-' : row.good) + '</td>' +
                '<td class="text-right">' + (row.ng === null ? '-' : row.ng) + '</td>' +
                // §49: revisi ke berapa yang sedang berlaku. Nilai lamanya tidak
                // hilang — ia tetap tersimpan dan tetap dapat diaudit.
                '<td>' + (row.revision === null ? '-' : row.revision) + '</td>' +
                '</tr>'
            );
        });

        if (res.next === null) {
            $('.status_process').html('<div class="alert alert-success m-0">Seluruh tahap QC sudah dicatat.</div>');
            $('#processCheckupModal #stage_sequence').val('');
            $('#processCheckupModal #stage_name').val('-');
            $('#processCheckupModal #stage_input').val('');
        } else {
            $('.status_process').html(
                '<div class="alert alert-info m-0">' +
                $('<div>').text(res.next.stage_name).html() +
                (res.next.is_final ? ' &mdash; tahap akhir, hasilnya masuk persediaan FG' : '') +
                '</div>'
            );
            $('#processCheckupModal #stage_sequence').val(res.next.sequence);
            $('#processCheckupModal #stage_name').val(res.next.stage_name);
            $('#processCheckupModal #stage_input').val(res.next.input);
        }

        $('.table-process-ng tbody').html(
            '<tr><td>Master NG</td><td>Note</td><td>Opsi</td></tr>'
        );
        $('.table-process-ng tbody').append($('.checkup_process_details-' + id).html());
        $('.table-process-ng').find('.master_checkup_id').addClass('selectpicker').selectpicker();

        $('#processCheckupModal').modal('show');
    });
}

/**
 * Mencatat ulang tahap yang sudah ada adalah KOREKSI, dan §49 menuntut
 * alasannya. Kolomnya dibuka begitu operator memilih tahap yang sudah tercatat.
 */
function reviseStage(id, sequence) {
    processCheckup(id);

    window.setTimeout(function () {
        $('#processCheckupModal #stage_sequence').val(sequence);
        $('#processCheckupModal #revision_group').removeClass('d-none');
        $('#processCheckupModal #revision_reason').attr('required', 'required');

        $.get('<?= base_url('checkup/stage-info') ?>/' + id, function (res) {
            if (!res.success) {
                return;
            }

            var row = (res.summary || []).filter(function (r) {
                return r.sequence === sequence;
            })[0];

            if (row) {
                $('#processCheckupModal #stage_name').val(row.stage_name);
                $('#processCheckupModal #stage_input').val(row.input);
                $('#processCheckupModal #good').val(row.good);
                $('#processCheckupModal #ng').val(row.ng);
            }
        });
    }, 300);
}

function deleteCheckup(id) {
    $('#confirmDeleteBtn').attr('href', '<?= route('checkups.delete', 0) ?>/' + id);
    $('#deleteCheckupModal').modal('show');
}

$(document).on('click', '.btn-add-row', function () {
    let html_detail = $('.html-ng-add').first().clone();

    html_detail.removeClass('d-none');

    $('.table-process-ng tbody').append(html_detail);

    html_detail.find('.master_checkup_id').addClass('selectpicker').selectpicker();
});

$(document).on('click', '.btn-add-row-ng', function () {
    let html_detail = $('.html-ng-add').first().clone();

    html_detail.removeClass('d-none');

    $('.table-add-ng tbody').append(html_detail);

    html_detail.find('.master_checkup_id').addClass('selectpicker').selectpicker();
});

$(document).on('click','.btn-delete-row', function() {
    $(this).parent().parent().remove()
});

</script>
<?= $this->endSection() ?>