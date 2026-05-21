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
                                    <th>Status</th>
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
                                        <?php if ($value['status'] == 1): ?>
                                            <div class="badge badge-info">Check 1</div>
                                        <?php elseif ($value['status'] == 2): ?>
                                            <div class="badge badge-info">Check 2</div>
                                        <?php elseif ($value['status'] == 3): ?>
                                            <div class="badge badge-info">Check 3</div>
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
                                                <!-- <button type="button" class="btn m-1 btn-primary btn-sm" 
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
                                                </button> -->
                                                <?php } ?>
                                                <?php if ($value['status'] == 1 && user_permission('checkups.process')): ?>
                                                    <button type="button" class="btn m-1 btn-primary btn-sm" 
                                                            onclick="processCheckup(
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
                                                            '<?= $value['updated_at'] ?>',
                                                            '<?= $value['status'] ?>',
                                                            '<?= $value['lot_produksi'] ?>',
                                                            '<?= $value['lot_compound'] ?>'
                                                            )" 
                                                            data-original-title="Process Data">
                                                        Process
                                                    </button>
                                                <?php endif ?>
                                                <?php if ($value['status'] == 2 && user_permission('checkups.process')): ?>
                                                    <button type="button" class="btn m-1 btn-primary btn-sm" 
                                                            onclick="processCheckup(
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
                                                            '<?= $value['updated_at'] ?>',
                                                            '<?= $value['status'] ?>',
                                                            '<?= $value['lot_produksi'] ?>',
                                                            '<?= $value['lot_compound'] ?>'
                                                            )" 
                                                            data-original-title="Process Data">
                                                        Process
                                                    </button>
                                                <?php endif ?>
                                                <?php if (user_permission('checkups.delete')) { ?>
                                                <button type="button" class="btn m-1 btn-danger" 
                                                        onclick="deleteCheckup(<?= $value['id'] ?>)" 
                                                        data-original-title="Remove">
                                                    Delete
                                                </button>
                                                <?php } ?>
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
                <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                    <div class="form-group">
                        <label for="total_ok1">Total OK 1</label>
                        <input type="number" class="form-control" id="total_ok1" name="total_ok1"readonly>
                    </div>
                    <div class="form-group">
                        <label for="total_ng1">Total NG 1</label>
                        <input type="number" class="form-control" id="total_ng1" name="total_ng1"readonly>
                    </div>
                    <div class="form-group">
                        <label for="note1">Catatan 1</label>
                        <textarea class="form-control" id="note1" name="note1"readonly></textarea>
                    </div>
                    <div class="form-group">
                        <label for="total_ok1">Confirm 1 By</label>
                        <input type="text" class="form-control" id="confirm1_by" name="confirm1_by" readonly>
                    </div>
                    <div class="form-group">
                        <label for="confirm1_at">Confirm 1 At</label>
                        <input type="text" class="form-control" id="confirm1_at" name="confirm1_at"readonly>
                    </div>
                </div>
                <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                    <div class="form-group">
                        <label for="employee_id2">Employee 2</label>
                        <select class="form-control selectpicker" id="employee_id2" name="employee_id2" readonly data-live-search="true" >
                            <option value="">Choose Employee</option>
                            <?php foreach($employee as $value): ?>
                                <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="total_ok2">Total OK 2</label>
                        <input type="number" class="form-control" id="total_ok2" name="total_ok2"readonly>
                    </div>
                    <div class="form-group">
                        <label for="total_ng2">Total NG 2</label>
                        <input type="number" class="form-control" id="total_ng2" name="total_ng2"readonly>
                    </div>
                    <div class="form-group">
                        <label for="note2">Catatan 2</label>
                        <textarea class="form-control" id="note2" name="note2"readonly></textarea>
                    </div>
                    <div class="form-group">
                        <label for="total_ok2">Confirm 2 By</label>
                        <input type="text" class="form-control" id="confirm2_by" name="confirm2_by" readonly>
                    </div>
                    <div class="form-group">
                        <label for="confirm2_at">Confirm 2 At</label>
                        <input type="text" class="form-control" id="confirm2_at" name="confirm2_at"readonly>
                    </div>
                </div>
                <div class="col-sm-6 pb-1" style="border-bottom: 2px solid black;">
                    <div class="form-group">
                        <label for="employee_id3">Employee 3</label>
                        <select class="form-control selectpicker" id="employee_id3" name="employee_id3" readonly data-live-search="true" >
                            <option value="">Choose Employee</option>
                            <?php foreach($employee as $value): ?>
                                <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="total_ok3">Total OK 3</label>
                        <input type="number" class="form-control" id="total_ok3" name="total_ok3"readonly>
                    </div>
                    <div class="form-group">
                        <label for="total_ng3">Total NG 3</label>
                        <input type="number" class="form-control" id="total_ng3" name="total_ng3"readonly>
                    </div>
                    <div class="form-group">
                        <label for="note3">Catatan 3</label>
                        <textarea class="form-control" id="note3" name="note3"readonly></textarea>
                    </div>
                    <div class="form-group">
                        <label for="total_ok3">Confirm 3 By</label>
                        <input type="text" class="form-control" id="confirm3_by" name="confirm3_by" readonly>
                    </div>
                    <div class="form-group">
                        <label for="confirm3_at">Confirm 3 At</label>
                        <input type="text" class="form-control" id="confirm3_at" name="confirm3_at"readonly>
                    </div>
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
                            <select class="form-control selectpicker" id="employee_id" name="employee_id" data-live-search="true"  readonly>
                                <option value="">Choose Employee</option>
                                <?php foreach($employee as $value): ?>
                                    <option value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-6 pb-1 group_status1" style="border-bottom: 2px solid black;">
                        <div class="form-group">
                            <label for="total_ok1">Total OK 1</label>
                            <input type="number" class="form-control" id="total_ok1" name="total_ok1">
                        </div>
                        <div class="form-group">
                            <label for="total_ng1">Total NG 1</label>
                            <input type="number" class="form-control" id="total_ng1" name="total_ng1">
                        </div>
                        <div class="form-group">
                            <label for="note1">Catatan 1</label>
                            <textarea class="form-control" id="note1" name="note1"></textarea>
                        </div>
                        <div class="form-group d-none">
                            <label for="total_ok1">Confirm 1 By</label>
                            <input type="text" class="form-control" id="confirm1_by" name="confirm1_by" value="<?= session()->get('user_id') ?>">
                        </div>
                        <div class="form-group d-none">
                            <label for="confirm1_at">Confirm 1 At</label>
                            <input type="date" class="form-control" id="confirm1_at" name="confirm1_at" value="<?= date("Y-m-d") ?>">
                        </div>
                    </div>
                    <div class="col-sm-6 pb-1 group_status2" style="border-bottom: 2px solid black;">
                        <div class="form-group">
                            <label for="total_ok2">Total OK 2</label>
                            <input type="number" class="form-control" id="total_ok2" name="total_ok2">
                        </div>
                        <div class="form-group">
                            <label for="total_ng2">Total NG 2</label>
                            <input type="number" class="form-control" id="total_ng2" name="total_ng2" readonly>
                        </div>
                        <div class="form-group">
                            <label for="note2">Catatan 2</label>
                            <textarea class="form-control" id="note2" name="note2"></textarea>
                        </div>
                        <div class="form-group d-none">
                            <label for="confirm2_by">Confirm 2 By</label>
                            <input type="number" class="form-control" id="confirm2_by" name="confirm2_by"value="<?= session()->get('user_id') ?>">
                        </div>
                        <div class="form-group d-none">
                            <label for="confirm2_at">Confirm 2 At</label>
                            <input type="date" class="form-control" id="confirm2_at" name="confirm2_at"value="<?= date("Y-m-d") ?>">
                        </div>
                    </div>
                    <div class="col-sm-6 pb-1 group_status3" style="border-bottom: 2px solid black;">
                        <div class="form-group">
                            <label for="total_ok3">Total OK 3</label>
                            <input type="number" class="form-control" id="total_ok3" name="total_ok3">
                        </div>
                        <div class="form-group">
                            <label for="total_ng3">Total NG 3</label>
                            <input type="number" class="form-control" id="total_ng3" name="total_ng3" readonly>
                        </div>
                        <div class="form-group">
                            <label for="note3">Catatan 3</label>
                            <textarea class="form-control" id="note3" name="note3"></textarea>
                        </div>
                        <div class="form-group d-none">
                            <label for="confirm3_by">Confirm 3 By</label>
                            <input type="number" class="form-control" id="confirm3_by" name="confirm3_by"value="<?= session()->get('user_id') ?>">
                        </div>
                        <div class="form-group d-none">
                            <label for="confirm3_at">Confirm 3 At</label>
                            <input type="date" class="form-control" id="confirm3_at" name="confirm3_at"value="<?= date("Y-m-d") ?>">
                        </div>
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

<?php if (user_permission('checkups.process')) { ?>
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

$('#processCheckupModal #total_ok2').keyup(function(){
    val_ng = $('#processCheckupModal #note_ok1').val() - $('#processCheckupModal #total_ok2').val()
    $('#processCheckupModal #total_ng2').val(val_ng)
});

$('#processCheckupModal #total_ok3').keyup(function(){
    val_ng = $('#processCheckupModal #note_ok2').val() - $('#processCheckupModal #total_ok3').val()
    $('#processCheckupModal #total_ng3').val(val_ng)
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
    $('#detailCheckupModal #total_ok1').val(total_ok1);
    $('#detailCheckupModal #total_ok2').val(total_ok2);
    $('#detailCheckupModal #total_ok3').val(total_ok3);
    $('#detailCheckupModal #total_ng1').val(total_ng1);
    $('#detailCheckupModal #total_ng2').val(total_ng2);
    $('#detailCheckupModal #total_ng3').val(total_ng3);
    $('#detailCheckupModal #note1').val(note1);
    $('#detailCheckupModal #note2').val(note2);
    $('#detailCheckupModal #note3').val(note3);
    $('#detailCheckupModal #confirm1_by').val(confirm1_by);
    $('#detailCheckupModal #confirm2_by').val(confirm2_by);
    $('#detailCheckupModal #confirm3_by').val(confirm3_by);
    $('#detailCheckupModal #confirm1_at').val(confirm1_at);
    $('#detailCheckupModal #confirm2_at').val(confirm2_at);
    $('#detailCheckupModal #confirm3_at').val(confirm3_at);
    $('#detailCheckupModal #created_at').val(created_at);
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

function processCheckup(id, date_fix, date_use, employee_id, employee_id2, employee_id3, machine_id, transaction_id, product_id, total_production, total_ok1, total_ok2, total_ok3, total_ng1, total_ng2, total_ng3, note1, note2, note3, confirm1_by, confirm2_by, confirm3_by, confirm1_at, confirm2_at, confirm3_at, created_at, updated_at, status, lot_produksi, lot_compound) {

    $('#processCheckupModal #date_fix').val(date_fix);
    $('#processCheckupModal #date_use').val(date_use);
    $('#processCheckupModal #lot_produksi').val(lot_produksi);
    $('#processCheckupModal #lot_compound').val(lot_compound);
    $('#processCheckupModal #machine_id').val(machine_id).selectpicker('refresh');
    $('#processCheckupModal #product_id').val(product_id).selectpicker('refresh');
    $('#processCheckupModal #transaction_id').val(transaction_id).selectpicker('refresh');
    $('#processCheckupModal #total_production').val(total_production);
    $('#processCheckupModal #note_ok1').val(total_ok1);
    $('#processCheckupModal #note_ok2').val(total_ok2);
    $('#processCheckupModal #created_at').val(created_at);
    $('#processCheckupModal #updated_at').val(updated_at);
    $('#processCheckupModal #status').val(status);

    $(".group_status1").addClass('d-none')
    $(".group_status2").addClass('d-none')
    $(".group_status3").addClass('d-none')

    if (status == 1) {
        $('.status_process').html(`<div class="alert alert-info m-0">Proses Finishing</div>`);
        $(".group_status2").removeClass('d-none')
    }else if (status == 2) {
        $(".group_status3").removeClass('d-none')
        $('.status_process').html(`<div class="alert alert-info m-0">Proses Checking</div>`);
    }else if (status == 3) {
        $('.status_process').html(`<div class="alert alert-info m-0">Save Data</div>`);
    }

    $('.table-process-ng tbody').html(`
        <tr>
            <td>Master NG</td>
            <td>Note</td>
            <td>Opsi</td>
        </tr>
    `)
    $('.table-process-ng tbody').append($(".checkup_process_details-"+id).html())

    $('.table-process-ng').find('.master_checkup_id').addClass('selectpicker').selectpicker();
    $('#processCheckupForm').attr('action', '<?= route('checkups.update', 0) ?>/' + id);
    
    $('#processCheckupModal').modal('show');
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