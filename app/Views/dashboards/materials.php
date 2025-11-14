<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Materials Management</h2>
                <h5 class="text-white op-7 mb-2">Manage material inventory</h5>
            </div>
            <?php if (user_permission('materials.create') || user_permission('materials.import')) { ?>
                <div class="ml-md-auto py-2 py-md-0">
                    <?php if (user_permission('materials.import')) { ?>
                        <a href="<?= route('materials.template') ?>" class="btn btn-success btn-border btn-round mr-2">
                            <i class="fa fa-download"></i> Download Template
                        </a>
                        <button type="button" class="btn btn-info btn-border btn-round mr-2" data-toggle="modal" data-target="#importMaterialModal">
                            <i class="fa fa-upload"></i> Import Materials
                        </button>
                    <?php } ?>
                    <?php if (user_permission('materials.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addMaterialModal">
                            <i class="fa fa-plus"></i> Add Material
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
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Materials List</h4>
                    </div>
                    <?php if (session()->get('role') == 'admin'): ?>
                        <form action="" class="row mt-2 ml-0">
                            <select class="form-control col-sm-3 selectpicker" data-live-search="true"  name="subcon_id">
                                <option value="">Pilih Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option <?= $subcon['id'] == service('request')->getGet('subcon_id') ? 'selected' : '' ?> value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-dark ml-3">Filter</button>
                        </form>
                    <?php endif ?>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="materialsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Name</th>
                                    <th>Quantity</th>
                                    <th>Unit</th>
                                    <th>Subcon</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materials as $material): ?>
                                <tr>
                                    <td></td>
                                    <td><?= esc($material['code']) ?></td>
                                    <td><?= esc($material['name']) ?></td>
                                    <td>
                                        <span class="badge badge-primary rounded-pill"><?= number_format($material['quantity'], 2, ',', '.') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary"><?= esc($material['unit_name'] ?? 'N/A') ?></span>
                                    </td>
                                    <td><?= esc($material['subcon_name'] ?? 'No Subcon') ?></td>
                                    <td>
                                        <div class="form-button-action">
                                            <?php if (user_permission('materials.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editMaterial(<?= $material['id'] ?>, '<?= esc($material['code']) ?>', '<?= esc($material['name']) ?>', <?= $material['unit_id'] ?>, <?= $material['subcon_id'] ?>)" 
                                                        data-original-title="Edit Material">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('materials.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deleteMaterial(<?= $material['id'] ?>, '<?= esc($material['name']) ?>')" 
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

<?php if (user_permission('materials.create')) { ?>
    <div class="modal fade" id="addMaterialModal" tabindex="-1" role="dialog" aria-labelledby="addMaterialModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addMaterialModalLabel">Add New Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('materials.create') ?>" method="post">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" class="form-control" id="code" name="code" placeholder="Enter Code" required>
                        </div>
                        <div class="form-group">
                            <label for="name">Name</label>
                            <input type="text" class="form-control" id="name" name="name" placeholder="Enter material name" required>
                        </div>
                        <div class="form-group">
                            <label for="unit_id">Unit</label>
                            <select class="form-control selectpicker" data-live-search="true"  id="unit_id" name="unit_id" required>
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (session()->get('main') == 1): ?>
                            <div class="form-group">
                                <label for="subcon_id">Subcon</label>
                                <select class="form-control selectpicker" data-live-search="true"  id="subcon_id" name="subcon_id" required>
                                    <option value="">Select Subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add Material</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('materials.edit')) { ?>
    <div class="modal fade" id="editMaterialModal" tabindex="-1" role="dialog" aria-labelledby="editMaterialModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editMaterialModalLabel">Edit Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editMaterialForm" method="post">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_code">Code</label>
                            <input type="text" class="form-control" id="edit_code" name="code" placeholder="Enter Code" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_name">Name</label>
                            <input type="text" class="form-control" id="edit_name" name="name" placeholder="Enter material name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_unit_id">Unit</label>
                            <select class="form-control selectpicker" data-live-search="true"  id="edit_unit_id" name="unit_id" required>
                                <option value="">Select Unit</option>
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (session()->get('main') == 1): ?>
                        <div class="form-group">
                            <label for="edit_subcon_id">Subcon</label>
                            <select class="form-control selectpicker" data-live-search="true"  id="edit_subcon_id" name="subcon_id" required>
                                <option value="">Select Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Material</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if (user_permission('materials.delete')) { ?>
    <div class="modal fade" id="deleteMaterialModal" tabindex="-1" role="dialog" aria-labelledby="deleteMaterialModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteMaterialModalLabel">Delete Material</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete material <strong id="deleteMaterialName"></strong>?</p>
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

<?php if (user_permission('materials.import')) { ?>
    <div class="modal fade" id="importMaterialModal" tabindex="-1" role="dialog" aria-labelledby="importMaterialModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importMaterialModalLabel">Import Materials</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('materials.import') ?>" method="post" enctype="multipart/form-data" id="importMaterialForm">
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the material data according to the format</li>
                                <li>Code is optional (auto-generated if empty: MT000001, MT000002, etc.)</li>
                                <li>Name must be unique per subcon</li>
                                <li>Unit ID must be selected from dropdown</li>
                                <li>Quantity is optional (default: 0)</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <?php if (session()->get('main') == 1): ?>
                            <div class="form-group">
                                <label for="import_subcon_id">Subcon <span class="text-danger">*</span></label>
                                <select class="form-control selectpicker" id="import_subcon_id" name="subcon_id" required data-live-search="true">
                                    <option value="">Select Subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">All imported materials will be assigned to this subcon</small>
                            </div>
                        <?php endif ?>

                        <div class="form-group">
                            <label for="import_material_file">Excel File <span class="text-danger">*</span></label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="import_material_file" name="import_file" accept=".xlsx,.xls" required>
                                <label class="custom-file-label" for="import_material_file">Choose file...</label>
                            </div>
                            <small class="form-text text-muted">Supported formats: .xlsx, .xls</small>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="confirm_material_import" required>
                                <label class="custom-control-label" for="confirm_material_import">
                                    I have reviewed the data
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="btnImportMaterial" disabled>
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>
    <script>
        $(document).ready(function() {
            var table = $('#materialsTable').DataTable({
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

        function editMaterial(id, code, name, unitId, subconId) {
            $('#edit_code').val(code);
            $('#edit_name').val(name);
            $('#edit_unit_id').val(unitId);
            $('#edit_subcon_id').val(subconId);
            $('#edit_unit_id').selectpicker('refresh');
            $('#edit_subcon_id').selectpicker('refresh');
            $('#editMaterialForm').attr('action', '<?= route('materials.update', 0) ?>/' + id);
            $('#editMaterialModal').modal('show');
        }

        function deleteMaterial(id, name) {
            $('#deleteMaterialName').text(name);
            $('#confirmDeleteBtn').attr('href', '<?= route('materials.delete', 0) ?>/' + id);
            $('#deleteMaterialModal').modal('show');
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
        $('#import_material_file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
            
            var ext = fileName.split('.').pop().toLowerCase();
            if ($.inArray(ext, ['xlsx', 'xls']) == -1) {
                alert('Please upload Excel file (.xlsx or .xls)');
                $(this).val('');
                $(this).next('.custom-file-label').html('Choose file...');
            }
        });

        $('#confirm_material_import').on('change', function() {
            if ($(this).is(':checked') && $('#import_material_file').val() !== '') {
                $('#btnImportMaterial').prop('disabled', false);
            } else {
                $('#btnImportMaterial').prop('disabled', true);
            }
        });

        $('#import_material_file').on('change', function() {
            if ($(this).val() !== '' && $('#confirm_material_import').is(':checked')) {
                $('#btnImportMaterial').prop('disabled', false);
            } else {
                $('#btnImportMaterial').prop('disabled', true);
            }
        });

        $('#importMaterialForm').on('submit', function() {
            $('#btnImportMaterial').html('<i class="fa fa-spinner fa-spin"></i> Importing...').prop('disabled', true);
        });

        $('#importMaterialModal').on('hidden.bs.modal', function () {
            $('#importMaterialForm')[0].reset();
            $('#import_material_file').next('.custom-file-label').html('Choose file...');
            $('#confirm_material_import').prop('checked', false);
            $('#btnImportMaterial').prop('disabled', true).html('<i class="fa fa-upload"></i> Import');
            $('.selectpicker').selectpicker('refresh');
        });
    </script>
<?= $this->endSection() ?>