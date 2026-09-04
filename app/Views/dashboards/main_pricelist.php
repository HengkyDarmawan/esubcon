<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Main Pricelist Management</h2>
                <h5 class="text-white op-7 mb-2">Manage system main Pricelist</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php $bulkModule = 'main_pricelists'; $bulkTable = '#productsTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
            </div>
            <?php if (user_permission('mainpricelist.import') || user_permission('mainpricelist.create')) { ?>
                <div class="py-2 py-md-0 ml-2">
                    <?php if (user_permission('mainpricelist.import')) { ?>
                        <button type="button" class="btn btn-info btn-border btn-round mr-2" data-toggle="modal" data-target="#importPricelistModal">
                            <i class="fa fa-upload"></i> Import Pricelist
                        </button>
                        <button type="button" class="btn btn-info btn-border btn-round mr-2" data-toggle="modal" data-target="#importPricelistDetailModal">
                            <i class="fa fa-upload"></i> Import Pricelist Detail
                        </button>
                    <?php } ?>
                    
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
                    <h4 class="card-title">Main Pricelist List</h4>
                    <form action="" class="row mt-2 ml-0">
                        <div class="form-group col-sm-3">
                            <select class="form-control selectpicker" data-live-search="true" id="category" name="subcon_id">
                                <option value="All">Filter Subcon</option>
                                <?php foreach ($subcons as $value): ?>
                                    <option <?= service('request')->getGet('subcon_id') == $value['id'] ? 'selected' : '' ?> value="<?= $value['id'] ?>"><?= $value['name'] ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                        </div>
                        <div class="col-sm-1 d-flex align-items-center">
                            <a href="<?= base_url('dashboard/main_pricelist') ?>" class="btn btn-secondary ml-3">Reset</a>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="productsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Number</th>
                                    <th>Subcon</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $counter = 1; ?>
                                <?php foreach ($main_pricelists as $product): ?>
                                <tr class="product-row" data-level="1">
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $product['id'] ?>"></td>
                                    <td class="text-center"><?= $counter++ ?></td>
                                    <td><?= esc($product['number']) ?></td>
                                    <td><?= esc($product['subcon_name']) ?></td>
                                    <td><?= esc($product['start_date']) ?></td>
                                    <td><?= esc($product['end_date']) ?></td>
                                    <td>
                                        <?php if ($product['status'] == 1): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('mainpricelist.manage')) { ?>
                                                <a href="<?= base_url('dashboard/main_pricelist_detail').'/'.$product['id'] ?>" class="btn btn-primary btn-sm m-auto" data-original-title="Detail Pricelist" title="Detail Pricelist">
                                                    Detail
                                                </a>
                                            <?php } ?>
                                            <?php if (user_permission('mainpricelist.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editProduct(
                                                            <?= $product['id'] ?>,
                                                            '<?= $product['number'] ?>',
                                                            '<?= $product['subcon_id'] ?>',
                                                            '<?= $product['start_date'] ?>',
                                                            '<?= $product['end_date'] ?>',
                                                            '<?= $product['status'] ?>'
                                                        )" 
                                                        data-original-title="Edit Pricelist"
                                                        title="Edit Pricelist">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('mainpricelist.delete') && $product['status'] == 1) { ?>
                                                <button type="button" class="btn btn-link btn-warning"
                                                        onclick="deleteProduct(<?= $product['id'] ?>, '<?= esc($product['number']) ?>')"
                                                        title="Nonaktifkan">
                                                    <i class="fa fa-eye-slash"></i>
                                                </button>
                                            <?php } ?>
                                            <?php if (user_permission('mainpricelist.restore') && $product['status'] == 0) { ?>
                                                <a href="<?= base_url('main_pricelist/restore/' . $product['id']) ?>"
                                                   class="btn btn-link btn-success"
                                                   onclick="return confirm('Pulihkan pricelist ini?')"
                                                   title="Pulihkan">
                                                    <i class="fa fa-undo"></i>
                                                </a>
                                            <?php } ?>
                                            <?php if (user_permission('mainpricelist.force_delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger"
                                                        onclick="destroyProduct(<?= $product['id'] ?>, '<?= esc($product['number']) ?>')"
                                                        title="Hapus Permanen">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('products.process')) { ?>
                                                <button type="button" class="btn btn-link btn-success" 
                                                        onclick="addData('<?= route('dashboard.product.pricelists', $product['id']) ?>')" 
                                                        data-original-title="Pricelist"
                                                        title="Pricelist">
                                                    <i class="fa fa-plus"></i> Pricelist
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
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add New Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= base_url('main_pricelist') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group col-sm-6">
                                <label for="subcon_id">Subcon</label>
                                <select class="form-control selectpicker" id="subcon_id" name="subcon_id" required data-live-search="true" >
                                    <option value="">Select Subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="start_date">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date">
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="status">Status</label>
                                <select class="form-control selectpicker" id="status" name="status" required data-live-search="true" >
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                            <div class="form-group col-sm-6">
                                <label for="end_date">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date">
                            </div>
                        </div>
                            <hr style="border:1px solid black">
                        <div class="form-group d-flex justify-content-end p-0">
                            <button class="btn btn-primary btn-add-row" type="button">
                                <i class="fa fa-plus"></i>
                            </button>
                        </div>
                        <table class="table table-detail-pricelist">
                            <tr>
                                <td>FG/Material</td>
                                <?php
                                    /*
                                     * §12: harga selalu punya satuan.
                                     *
                                     * Form ini satu-satunya jalur tulis yang dulu tidak
                                     * menanyakannya, sehingga barisnya tersimpan dengan
                                     * `pricing_unit_id` kosong dan tidak dapat dipakai
                                     * menghitung PO. Ketiga jalur lain (Detail -> Add,
                                     * Import Excel, Pricelist material) sudah mewajibkannya.
                                     */
                                ?>
                                <td>Satuan Harga</td>
                                <td>Total Price</td>
                                <td>Opsi</td>
                            </tr>
                            <tr class="html-pricelist-detail d-none">
                                <td>
                                    <select class="form-control main_product_id" data-live-search="true" name="main_product_id[]" >
                                        <option value="">Select FG/Material</option>
                                        <?php foreach ($main_products as $p): ?>
                                            <?php /* `data-unit-id`: satuan stok produk, dipakai MENGUSULKAN satuan harga. */ ?>
                                            <option value="<?= $p['id'] ?>" data-unit-id="<?= $p['unit_id'] ?? '' ?>"><?= esc($p['code']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-control pricing_unit_id" name="pricing_unit_id[]">
                                        <option value="">Pilih satuan</option>
                                        <?php foreach ($units as $u): ?>
                                            <option value="<?= $u['id'] ?>"><?= esc($u['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" class="form-control" name="total_price[]" >
                                </td>
                                <td>
                                    <button class="btn btn-danger btn-delete-row" type="button">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr class="">
                                <td>
                                    <select class="form-control main_product_id" data-live-search="true" name="main_product_id[]" >
                                        <option value="">Select FG/Material</option>
                                        <?php foreach ($main_products as $p): ?>
                                            <?php /* `data-unit-id`: satuan stok produk, dipakai MENGUSULKAN satuan harga. */ ?>
                                            <option value="<?= $p['id'] ?>" data-unit-id="<?= $p['unit_id'] ?? '' ?>"><?= esc($p['code']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-control pricing_unit_id" name="pricing_unit_id[]">
                                        <option value="">Pilih satuan</option>
                                        <?php foreach ($units as $u): ?>
                                            <option value="<?= $u['id'] ?>"><?= esc($u['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" class="form-control" name="total_price[]" >
                                </td>
                                <td>
                                    <button class="btn btn-danger btn-delete-row" type="button">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Pricelist</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainpricelist.edit')) { ?>
    <div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Edit Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editProductForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_subcon_id">Subcon</label>
                            <select class="form-control selectpicker" id="edit_subcon_id" name="subcon_id" required data-live-search="true" >
                                <option value="">Select Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_start_date">Start Date</label>
                            <input type="date" class="form-control" id="edit_start_date" name="start_date">
                        </div>
                        <div class="form-group">
                            <label for="edit_end_date">End Date</label>
                            <input type="date" class="form-control" id="edit_end_date" name="end_date" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_status">Status</label>
                            <select class="form-control selectpicker" id="edit_status" name="status" required data-live-search="true" >
                                <option value="1" selected>Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Pricelist</button>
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
                    <h5 class="modal-title" id="deleteProductModalLabel">Nonaktifkan Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Nonaktifkan Pricelist <strong id="deleteProductName"></strong>?</p>
                    <p class="text-muted">Data tidak dihapus permanen — bisa dipulihkan kembali (status menjadi Inactive).</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-warning">Nonaktifkan</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainpricelist.force_delete')) { ?>
    <div class="modal fade" id="destroyProductModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Hapus Permanen Pricelist</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Hapus permanen Pricelist <strong id="destroyProductName"></strong>?</p>
                    <div class="alert alert-danger mb-0">
                        <i class="fa fa-exclamation-triangle"></i>
                        <strong>PERINGATAN:</strong> Data akan dihapus selamanya dan TIDAK BISA dipulihkan!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <a href="#" id="confirmDestroyProductBtn" class="btn btn-danger">Hapus Permanen</a>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainpricelist.import')) { ?>
    <div class="modal fade" id="importPricelistModal" tabindex="-1" role="dialog" aria-labelledby="importPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importPricelistModalLabel">Import Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('main_pricelist.import') ?>" method="post" enctype="multipart/form-data" id="importForm">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <a href="<?= route('main_pricelist.template') ?>" class="btn btn-success btn-border btn-round mr-2 w-100">
                                <i class="fa fa-download"></i> Download Template Pricelist
                            </a>
                        </div>
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the Pricelist data according to the format</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <input type="file" class="form-control" name="import_file" accept=".xlsx,.xls" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="" >
                            <i class="fa fa-upload"></i> Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('mainpricelist.import')) { ?>
    <div class="modal fade" id="importPricelistDetailModal" tabindex="-1" role="dialog" aria-labelledby="importPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importPricelistModalLabel">Import Pricelist Detail</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('main_pricelist_detail.import') ?>" method="post" enctype="multipart/form-data" id="importForm">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="text-center mb-3">
                            <a href="<?= route('main_pricelist_detail.template') ?>" class="btn btn-success btn-border btn-round mr-2 w-100">
                                <i class="fa fa-download"></i> Download Template Pricelist Detail
                            </a>
                        </div>
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the Pricelist data according to the format</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <input type="file" class="form-control" name="import_file" accept=".xlsx,.xls" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="" >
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
        .modal-lg {
            max-width: 1600px !important;
        }
        .bootstrap-select .dropdown-toggle{
            padding:1rem 1.4rem;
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

    function editProduct(id, number, subcon_id, start_date, end_date, status) {
        $('#edit_number').val(number);
        $('#edit_subcon_id').val(subcon_id);
        $('#edit_subcon_id').selectpicker('refresh');
        $('#edit_start_date').val(start_date);
        $('#edit_end_date').val(end_date);
        $('#edit_status').val(status);
        $('#edit_status').selectpicker('refresh');
        $('#editProductForm').attr('action', '<?= base_url('main_pricelist/update') ?>/' + id);
        $('#editProductModal').modal('show');
    }

    function deleteProduct(id, name) {
        $('#deleteProductName').text(name);
        $('#confirmDeleteBtn').attr('href', '<?= base_url('main_pricelist/delete') ?>/' + id);
        $('#deleteProductModal').modal('show');
    }

    function destroyProduct(id, name) {
        $('#destroyProductName').text(name);
        $('#confirmDestroyProductBtn').attr('href', '<?= base_url('main_pricelist/destroy') ?>/' + id);
        $('#destroyProductModal').modal('show');
    }

    function addData(url) {
        window.location.href = url;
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

/*
 * Saat produk dipilih, usulkan satuan harga = satuan stok produk itu.
 *
 * Tiga hal yang menentukan bentuknya, dan ketiganya berbeda dari layar Detail
 * yang menjadi contohnya (`main_pricelist_detail.php:525`):
 *
 *  - didelegasikan ke `document`, karena barisnya digandakan setelah halaman
 *    dimuat oleh `.btn-add-row`;
 *  - satuannya dicari DI DALAM BARIS YANG SAMA (`closest('tr')`), bukan lewat
 *    id global — id yang sama pada banyak baris baru terlihat salah setelah
 *    baris kedua ditambahkan;
 *  - hanya mengisi yang MASIH KOSONG, supaya pilihan yang sudah dibuat operator
 *    tidak ditimpa diam-diam ketika ia mengganti produknya.
 */
$(document).on('change', '.main_product_id', function () {
    var unitId = $(this).find(':selected').data('unit-id');
    var target = $(this).closest('tr').find('.pricing_unit_id');

    if (unitId && target.length && !target.val()) {
        target.val(String(unitId));

        if (target.hasClass('selectpicker')) {
            target.selectpicker('refresh');
        }
    }
});

$(document).on('click', '.btn-add-row', function () {
    let html_detail = $('.html-pricelist-detail').first().clone();

    html_detail.removeClass('d-none');

    $('.table-detail-pricelist tbody').append(html_detail);

    html_detail.find('.main_material_id').addClass('selectpicker').selectpicker();
    html_detail.find('.unit_id').addClass('selectpicker').selectpicker();
});


$(document).on('click','.btn-delete-row', function() {
    $(this).parent().parent().remove()
});

</script>
<?= $this->include('partials/_bulk_scripts') ?>
<?= $this->endSection() ?>












