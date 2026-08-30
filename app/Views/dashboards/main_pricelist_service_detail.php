<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Main Detail Pricelist Service <?= $main_pricelist['number'] ?></h2>
                <h5 class="text-white op-7 mb-2">Manage system main Detail Pricelist</h5>
            </div>
        </div>
        <div class="d-flex align-items-center">
            <div class=" py-2 py-md-0">
                <a href="<?= route('dashboard.main_pricelist_service') ?>" class="btn btn-warning btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to Pricelist
                </a>
            </div>
            <?php if (user_permission('mainpricelist.create')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <?php if (user_permission('mainpricelist.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addProductModal">
                            <i class="fa fa-plus"></i> Add Data
                        </button>
                    <?php } ?>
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

    <?php if (session()->getFlashdata('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Warning!</strong> <?= session()->getFlashdata('warning') ?>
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

    <?php if (session()->getFlashdata('import_errors')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Import Errors:</strong>
            <ul class="mb-0" style="max-height: 300px; overflow-y: auto;">
                <?php foreach (session()->getFlashdata('import_errors') as $error): ?>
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
                    <h4 class="card-title">Main Detail Pricelist Service List</h4>
                    <form action="" class="row mt-2 ml-0">
                        <div class="form-group col-sm-3">
                            <select class="form-control selectpicker" data-live-search="true" id="category" name="main_product_id">
                                <option value="All">Filter Service</option>
                                <?php foreach ($main_products as $value): ?>
                                    <option <?= service('request')->getGet('main_product_id') == $value['id'] ? 'selected' : '' ?> value="<?= $value['id'] ?>"><?= $value['code'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <a href="<?= base_url('dashboard/main_pricelist_service_detail/').current_url(true)->getSegment(3) ?>" class="btn btn-secondary ml-3">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="productsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <td>Service</td>
                                    <td>Cutting</td>
                                    <td>Packing</td>
                                    <td>Finishing</td>
                                    <td>Checking</td>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($main_pricelist_service_details as $product): ?>
                                <tr class="product-row" data-level="1">
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td class="product-name-cell">
                                        <span class="product-code"><?= esc($product['main_product_code']) ?> - <?= esc($product['main_product_name']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['cutting'], 0, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['packing'], 0, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['finishing'], 0, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($product['checking'], 0, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <?php if ($product['status'] == 1): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('mainpricelist.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editProduct(
                                                            <?= $product['id'] ?>, 
                                                            '<?= $product['main_pricelist_id'] ?>',
                                                            '<?= $product['main_product_id'] ?>',
                                                            '<?= $product['cutting'] ?>',
                                                            '<?= $product['packing'] ?>',
                                                            '<?= $product['finishing'] ?>',
                                                            '<?= $product['checking'] ?>',
                                                            '<?= $product['status'] ?>',
                                                        )" 
                                                        data-original-title="Edit Detail Pricelist"
                                                        title="Edit Detail Pricelist">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('mainpricelist.delete') && $product['status'] == 1) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deleteProduct(<?= $product['id'] ?>, '.')" 
                                                        data-original-title="Remove"
                                                        title="Delete Detail Pricelist">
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

<?php if (user_permission('mainpricelist.create')) { ?>
    <div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Detail Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= base_url('main_pricelist_service_detail') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="main_pricelist_id" value="<?= current_url(true)->getSegment(3) ?>">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="main_product_id">Service</label>
                            <select class="form-control selectpicker" data-live-search="true" id="main_product_id" name="main_product_id" required>
                                <option value="">Select Service</option>
                                <?php foreach ($main_products as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="cutting">Cutting</label>
                            <input type="number" class="form-control" id="cutting" name="cutting">
                        </div>
                        <div class="form-group">
                            <label for="packing">Packing</label>
                            <input type="number" class="form-control" id="packing" name="packing">
                        </div>
                        <div class="form-group">
                            <label for="finishing">Finishing</label>
                            <input type="number" class="form-control" id="finishing" name="finishing">
                        </div>
                        <div class="form-group">
                            <label for="checking">Checking</label>
                            <input type="number" class="form-control" id="checking" name="checking">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select class="form-control selectpicker" id="status" name="status" required data-live-search="true" >
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Detail Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainpricelist.edit')) { ?>
    <div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Detail Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editProductForm" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="main_pricelist_id" value="<?= current_url(true)->getSegment(3) ?>">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="main_product_id">Service</label>
                            <select class="form-control selectpicker" data-live-search="true" id="edit_main_product_id" name="main_product_id" required>
                                <option value="">Select Service</option>
                                <?php foreach ($main_products as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_cutting">Cutting</label>
                            <input type="number" class="form-control" id="edit_cutting" name="cutting">
                        </div>
                        <div class="form-group">
                            <label for="edit_packing">Packing</label>
                            <input type="number" class="form-control" id="edit_packing" name="packing">
                        </div>
                        <div class="form-group">
                            <label for="edit_finishing">Finishing</label>
                            <input type="number" class="form-control" id="edit_finishing" name="finishing">
                        </div>
                        <div class="form-group">
                            <label for="edit_checking">Checking</label>
                            <input type="number" class="form-control" id="edit_checking" name="checking">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select class="form-control selectpicker" id="edit_status" name="status" required data-live-search="true" >
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Detail Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainpricelist.delete')) { ?>
    <div class="modal fade" id="deleteProductModal" tabindex="-1" role="dialog" aria-labelledby="deleteProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteProductModalLabel">Delete Detail Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete Detail Pricelist Service <strong id="deleteProductName"></strong>?</p>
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

<?php if (user_permission('mainpricelist.import')) { ?>
    <div class="modal fade" id="importProductModal" tabindex="-1" role="dialog" aria-labelledby="importProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importProductModalLabel">Import Detail Pricelists</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('mainpricelist.import') ?>" method="post" enctype="multipart/form-data" id="importForm">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the Detail Pricelist Service data according to the format</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <input type="file" class="form-control" name="import_file" accept=".xlsx,.xls" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="">
                            <i class="fa fa-upload"></i> Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
    <style>
        .tree-prefix {
            font-family: monospace;
            white-space: pre;
            font-size: 14px;
            color: #6c757d !important;
        }

        .product-name-cell {
            min-width: 250px;
        }

        .product-row[data-level="1"] {
            background-color: rgba(0, 123, 255, 0.05);
        }

        .product-row[data-level="2"] {
            background-color: rgba(0, 123, 255, 0.08);
        }

        .product-row[data-level="3"] {
            background-color: rgba(0, 123, 255, 0.12);
        }
    </style>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>

<script>
    $(document).ready(function() {
        var table = $('#productsTable').DataTable({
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

    function editProduct(id, main_pricelist_id, main_product_id, cutting, packing, finishing, checking, status) {
        $('#edit_main_pricelist_id').val(main_pricelist_id);
        $('#edit_main_product_id').val(main_product_id);
        $('#edit_main_product_id').selectpicker('refresh');
        $('#edit_cutting').val(cutting);
        $('#edit_packing').val(packing);
        $('#edit_finishing').val(finishing);
        $('#edit_checking').val(checking);
        $('#edit_status').val(status);
        $('#edit_status').selectpicker('refresh');
        $('#editProductForm').attr('action', '<?= base_url('main_pricelist_service_detail/update') ?>/' + id);
        $('#editProductModal').modal('show');
    }

    function deleteProduct(id, name) {
        $('#deleteProductName').text(name);
        $('#confirmDeleteBtn').attr('href', '<?= base_url('main_pricelist_service_detail/delete') ?>/' + id);
        $('#deleteProductModal').modal('show');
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
<script>
$('#import_file').on('change', function() {
    var fileName = $(this).val().split('\\').pop();
    $(this).next('.custom-file-label').html(fileName);
    
    var ext = fileName.split('.').pop().toLowerCase();
    if ($.inArray(ext, ['xlsx', 'xls']) == -1) {
        alert('Please upload Excel file (.xlsx or .xls)');
        $(this).val('');
        $(this).next('.custom-file-label').html('Choose file...');
    }
});

$('#confirm_import').on('change', function() {
    if ($(this).is(':checked') && $('#import_file').val() !== '') {
        $('#btnImport').prop('disabled', false);
    } else {
        $('#btnImport').prop('disabled', true);
    }
});

$('#import_file').on('change', function() {
    if ($(this).val() !== '' && $('#confirm_import').is(':checked')) {
        $('#btnImport').prop('disabled', false);
    } else {
        $('#btnImport').prop('disabled', true);
    }
});

$('#importForm').on('submit', function() {
    $('#btnImport').html('<i class="fa fa-spinner fa-spin"></i> Importing...').prop('disabled', true);
});

$('#importProductModal').on('hidden.bs.modal', function () {
    $('#importForm')[0].reset();
    $('#import_file').next('.custom-file-label').html('Choose file...');
    $('#confirm_import').prop('checked', false);
    $('#btnImport').prop('disabled', true).html('<i class="fa fa-upload"></i> Import');
    $('.selectpicker').selectpicker('refresh');
});

// $(document).on('input', '[name="total_price"]', function () {
//     let val = $(this).val();

//     val = val.replace(/,/g, '.');
//     val = val.replace(/[^0-9.]/g, '');

//     const parts = val.split('.');
//     if (parts.length > 2) {
//         val = parts[0] + '.' + parts.slice(1).join('');
//     }

//     $(this).val(val);
// });

</script>
<?= $this->endSection() ?>