<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex justify-content-between">
            <div>
                <h2 class="text-white pb-2 fw-bold">Pricelist Management</h2>
                <h5 class="text-white op-7 mb-2">Manage Pricelists</h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0 d-flex align-items-center">
                <?php $bulkModule = 'pricelists'; $bulkTable = '#pricelistsTable'; ?>
                <?= $this->include('partials/_bulk_toolbar') ?>
            </div>
            <?php if (user_permission('pricelists.import') || user_permission('pricelists.create')) { ?>
                <div class="py-2 py-md-0 ml-2">
                    <?php if (user_permission('pricelists.import')) { ?>
                        <a href="<?= route('pricelists.template') ?>" class="btn btn-success btn-border btn-round mr-2">
                            <i class="fa fa-download"></i> Download Template
                        </a>
                        <button type="button" class="btn btn-info btn-border btn-round mr-2" data-toggle="modal" data-target="#importPricelistModal">
                            <i class="fa fa-upload"></i> Import Pricelist Product
                        </button>
                    <?php } ?>
                    
                    <?php if (user_permission('pricelists.create')) { ?>
                        <button type="button" class="btn btn-white btn-border btn-round mr-2" data-toggle="modal" data-target="#addPricelistModal">
                            <i class="fa fa-plus"></i> Add Pricelist Product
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

    <div class="row mt--2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <h4 class="card-title">Pricelist</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="pricelistsTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th class="bulk-col" style="width: 34px;"><input type="checkbox" id="bulkSelectAll" title="Pilih semua"></th>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Subcon</th>
                                    <th>Price</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Status</th>
                                    <th style="width: 10%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pricelists as $no => $pricelist): ?>
                                <tr>
                                    <td><input type="checkbox" class="bulk-check" value="<?= (int) $pricelist['id'] ?>"></td>
                                    <td><?= $no+1 ?></td>
                                    <td><?= $pricelist['code'] ?></td>
                                    <td><?= esc($pricelist['subcon_name'] ?? 'No Subcon') ?></td>
                                    <td>Rp <?= number_format($pricelist['grand_total_price_per_pcs'], 0) ?></td>
                                    <td><?= date('d/m/Y', strtotime($pricelist['start_date'])) ?></td>
                                    <td><?= date('d/m/Y', strtotime($pricelist['end_date'])) ?></td>
                                    <td>
                                        <?php
                                        $today = date('Y-m-d');
                                        $status = 'Expired';
                                        $badgeClass = 'badge-danger';
                                        
                                        if ($today >= $pricelist['start_date'] && $today <= $pricelist['end_date']) {
                                            $status = 'Active';
                                            $badgeClass = 'badge-success';
                                        } elseif ($today < $pricelist['start_date']) {
                                            $status = 'Upcoming';
                                            $badgeClass = 'badge-warning';
                                        }
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= $status ?></span>
                                    </td>
                                    <td>
                                        <div class="form-button-action">
                                            <button type="button" class="btn btn-link btn-info btn-lg" 
                                                    onclick="detailPricelist('<?= number_format($pricelist['price'], 0, ',', '.') ?>','<?= $pricelist['start_date'] ?>','<?= $pricelist['end_date'] ?>','<?= $pricelist['code'] ?>','<?= $pricelist['subcon_id'] ?>','<?= $pricelist['code_compd'] ?>','<?= number_format($pricelist['berat_bahan_pcs'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_material_pcs_incld_waste_5'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_proses_pcs'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_check'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_pack'], 0, ',', '.') ?>','<?= number_format($pricelist['harga_reject'], 0, ',', '.') ?>','<?= number_format($pricelist['oh_cost'], 0, ',', '.') ?>','<?= number_format($pricelist['total_price_per_pcs'], 0, ',', '.') ?>','<?= number_format($pricelist['grand_total_price_per_pcs'], 0, ',', '.') ?>','<?= $pricelist['product_id'] ?>','<?= $pricelist['material_id'] ?>','<?= $pricelist['service_id'] ?>','<?= $pricelist['pricing_unit_id'] ?>','<?= $pricelist['berat_unit_id'] ?>','<?= $pricelist['compound_unit_id'] ?>')" 
                                                    data-original-title="Detail Pricelist">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                            <?php if (user_permission('pricelists.edit')) { ?>
                                                <button type="button" class="btn btn-link btn-primary btn-lg" 
                                                        onclick="editPricelist('<?= $pricelist['id'] ?>', '<?= explode('.00',$pricelist['price'])[0] ?>','<?= $pricelist['start_date'] ?>','<?= $pricelist['end_date'] ?>','<?= $pricelist['code'] ?>','<?= $pricelist['subcon_id'] ?>','<?= $pricelist['code_compd'] ?>','<?= explode('.00',$pricelist['berat_bahan_pcs'])[0] ?>','<?= explode('.00',$pricelist['harga_material_pcs_incld_waste_5'])[0] ?>','<?= explode('.00',$pricelist['harga_proses_pcs'])[0] ?>','<?= explode('.00',$pricelist['harga_check'])[0] ?>','<?= explode('.00',$pricelist['harga_pack'])[0] ?>','<?= explode('.00',$pricelist['harga_reject'])[0] ?>','<?= explode('.00',$pricelist['oh_cost'])[0] ?>','<?= explode('.00',$pricelist['total_price_per_pcs'])[0] ?>','<?= explode('.00',$pricelist['grand_total_price_per_pcs'])[0] ?>','<?= $pricelist['product_id'] ?>','<?= $pricelist['material_id'] ?>','<?= $pricelist['service_id'] ?>','<?= $pricelist['pricing_unit_id'] ?>','<?= $pricelist['berat_unit_id'] ?>','<?= $pricelist['compound_unit_id'] ?>')" 
                                                        data-original-title="Edit Pricelist">
                                                    <i class="fa fa-edit"></i>
                                                </button>
                                            <?php } ?>

                                            <?php if (user_permission('pricelists.delete')) { ?>
                                                <button type="button" class="btn btn-link btn-danger" 
                                                        onclick="deletePricelist(<?= $pricelist['id'] ?>)" 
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

<?php if (user_permission('pricelists.create')) { ?>
    <div class="modal fade" id="addPricelistModal" role="dialog" aria-labelledby="addPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPricelistModalLabel">Add Pricelist Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('pricelists.create') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="code">Code</label>
                                <input type="text" class="form-control" id="code" name="code" required>
                            </div>
                            <div class="form-group">
                                <label for="subcon_id">Subcon</label>
                                <select class="form-control selectpicker" data-live-search="true"  id="subcon_id" name="subcon_id" required>
                                    <option value="">Select Subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="product_id">Product/Service/Material</label>
                                <select class="form-control selectpicker" data-live-search="true"  id="product_id" name="product_id">
                                    <option value="">Select Data</option>

                                    <?php foreach ($products as $product): ?>
                                        <option value="product-<?= $product['id'] ?>"><?= "$product[code] - $product[name]" ?></option>
                                    <?php endforeach; ?>

                                    <?php foreach ($services as $service): ?>
                                        <option value="service-<?= $service['id'] ?>"><?= "$service[code] - $service[name]" ?></option>
                                    <?php endforeach; ?>

                                    <?php foreach ($materials as $material): ?>
                                        <option value="material-<?= $material['id'] ?>"><?= "$material[code] - $material[name]" ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="price">Harga Compd</label>
                                <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label for="compound_unit_id">Satuan Harga Compd</label>
                                <select class="form-control" id="compound_unit_id" name="compound_unit_id" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Satuan dari Harga Compd di atas. Dipakai untuk menyusun biaya material per pcs.</small>
                            </div>
                            <div class="form-group">
                                <label for="berat_bahan_pcs">Berat Bahan/pcs</label>
                                <input type="number" step="0.01" class="form-control" id="berat_bahan_pcs" name="berat_bahan_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="berat_unit_id">Satuan Berat</label>
                                <select class="form-control" id="berat_unit_id" name="berat_unit_id" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Satuan dari berat di atas. Dulu diasumsikan gram di dalam rumus.</small>
                            </div>
                            <div class="form-group">
                                <label for="harga_material_pcs_incld_waste_5">Harga Material/Pcs Incld Waste (5%)</label>
                                <input type="number" step="0.01" class="form-control" id="harga_material_pcs_incld_waste_5" name="harga_material_pcs_incld_waste_5" readonly>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="harga_proses_pcs">Harga Proses/Pcs</label>
                                <input type="number" step="0.01" class="form-control" id="harga_proses_pcs" name="harga_proses_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_check">Harga Check</label>
                                <input type="number" step="0.01" class="form-control" id="harga_check" name="harga_check" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_pack">Harga Pack</label>
                                <input type="number" step="0.01" class="form-control" id="harga_pack" name="harga_pack" required>
                            </div>
                            <div class="form-group">
                                <label for="harga_reject">Harga Reject</label>
                                <input type="number" step="0.01" class="form-control" id="harga_reject" name="harga_reject" required>
                            </div>
                            <div class="form-group">
                                <label for="oh_cost">OH Cost</label>
                                <input type="number" step="0.01" class="form-control" id="oh_cost" name="oh_cost" required>
                            </div>
                            <div class="form-group">
                                <label for="total_price_per_pcs">Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="total_price_per_pcs" name="total_price_per_pcs" readonly>
                            </div>
                            <div class="form-group">
                                <label for="grand_total_price_per_pcs">Grand Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="grand_total_price_per_pcs" name="grand_total_price_per_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="pricing_unit_id">Satuan Grand Total Price</label>
                                <select class="form-control" id="pricing_unit_id" name="pricing_unit_id" required>
                                    <option value="">-- Pilih Satuan --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Satuan dari harga yang disepakati ini. Nilai PO material dihitung setelah kuantitas dikonversi ke satuan ini (&sect;12) &mdash; tanpa satuan, subtotalnya hanya dapat ditebak.</small>
                            </div>
                            <div class="form-group">
                                <label for="start_date">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" required>
                            </div>
                            <div class="form-group">
                                <label for="end_date">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" required>
                            </div>
                        </div>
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

<?php if (user_permission('pricelists.edit')) { ?>
    <div class="modal fade" id="editPricelistModal" role="dialog" aria-labelledby="editPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPricelistModalLabel">Edit Pricelist Product</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="editPricelistForm" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-body row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_code">Code</label>
                                <input type="text" class="form-control" id="edit_code" name="code" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_subcon_id">Subcon</label>
                                <select class="form-control selectpicker" data-live-search="true"  id="edit_subcon_id" name="subcon_id" required>
                                    <option value="">Select Subcon</option>
                                    <?php foreach ($subcons as $subcon): ?>
                                        <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="product_id">Product/Service/Material</label>
                                <select class="form-control selectpicker" data-live-search="true"  id="edit_product_id" name="product_id">
                                    <option value="">Select Data</option>

                                    <?php foreach ($products as $product): ?>
                                        <option value="product-<?= $product['id'] ?>"><?= "$product[code] - $product[name]" ?></option>
                                    <?php endforeach; ?>

                                    <?php foreach ($services as $service): ?>
                                        <option value="service-<?= $service['id'] ?>"><?= "$service[code] - $service[name]" ?></option>
                                    <?php endforeach; ?>

                                    <?php foreach ($materials as $material): ?>
                                        <option value="material-<?= $material['id'] ?>"><?= "$material[code] - $material[name]" ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <!-- <div class="form-group">
                                <label for="edit_price">Code Compd </label>
                                <input type="text" class="form-control" id="edit_code_compd" name="code_compd" readonly>
                            </div> -->
                            <div class="form-group">
                                <label for="edit_price">Harga Compd</label>
                                <input type="number" step="0.01" class="form-control" id="edit_price" name="price" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_compound_unit_id">Satuan Harga Compd</label>
                                <select class="form-control" id="edit_compound_unit_id" name="compound_unit_id">
                                    <option value="">-- Pilih Satuan --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Satuan dari Harga Compd di atas. Dipakai untuk menyusun biaya material per pcs.</small>
                            </div>
                            <div class="form-group">
                                <label for="edit_berat_bahan_pcs">Berat Bahan/pcs</label>
                                <input type="number" step="0.01" class="form-control" id="edit_berat_bahan_pcs" name="berat_bahan_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_berat_unit_id">Satuan Berat</label>
                                <select class="form-control" id="edit_berat_unit_id" name="berat_unit_id">
                                    <option value="">-- Pilih Satuan --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Satuan dari berat di atas. Dulu diasumsikan gram di dalam rumus.</small>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_material_pcs_incld_waste_5">Harga Material/Pcs Incld Waste (5%)</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_material_pcs_incld_waste_5" readonly>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="edit_harga_proses_pcs">Harga Proses/Pcs</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_proses_pcs" name="harga_proses_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_check">Harga Check</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_check" name="harga_check" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_pack">Harga Pack</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_pack" name="harga_pack" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_harga_reject">Harga Reject</label>
                                <input type="number" step="0.01" class="form-control" id="edit_harga_reject" name="harga_reject" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_oh_cost">OH Cost</label>
                                <input type="number" step="0.01" class="form-control" id="edit_oh_cost" name="oh_cost" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_total_price_per_pcs">Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="edit_total_price_per_pcs" name="total_price_per_pcs" readonly>
                            </div>
                            <div class="form-group">
                                <label for="edit_grand_total_price_per_pcs">Grand Total Price Per-pcs </label>
                                <input type="number" step="0.01" class="form-control" id="edit_grand_total_price_per_pcs" name="grand_total_price_per_pcs" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_pricing_unit_id">Satuan Grand Total Price</label>
                                <select class="form-control" id="edit_pricing_unit_id" name="pricing_unit_id">
                                    <option value="">-- Pilih Satuan --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>"><?= esc($unit['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Satuan dari harga yang disepakati ini. Nilai PO material dihitung setelah kuantitas dikonversi ke satuan ini (&sect;12) &mdash; tanpa satuan, subtotalnya hanya dapat ditebak.</small>
                            </div>
                            <div class="form-group">
                                <label for="edit_start_date">Start Date</label>
                                <input type="date" class="form-control" id="edit_start_date" name="start_date" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_end_date">End Date</label>
                                <input type="date" class="form-control" id="edit_end_date" name="end_date" required>
                            </div>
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

<div class="modal fade" id="detailPricelistModal" role="dialog" aria-labelledby="detailPricelistModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailPricelistModalLabel">Detail Pricelist Product</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="detail_code">Code</label>
                        <input type="text" class="form-control" id="detail_code" name="code" readonly>
                    </div>
                    <div class="form-group">
                        <label for="detail_subcon_id">Subcon</label>
                        <select class="form-control selectpicker" data-live-search="true"  id="detail_subcon_id" name="subcon_id" readonly>
                            <?php foreach ($subcons as $subcon): ?>
                                <option value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="product_id">Product/Service/Material</label>
                        <select class="form-control selectpicker" data-live-search="true"  id="detail_product_id" name="product_id" readonly>
                            <option value="">Select Data</option>

                            <?php foreach ($products as $product): ?>
                                <option value="product-<?= $product['id'] ?>"><?= "$product[code] - $product[name]" ?></option>
                            <?php endforeach; ?>

                            <?php foreach ($services as $service): ?>
                                <option value="service-<?= $service['id'] ?>"><?= "$service[code] - $service[name]" ?></option>
                            <?php endforeach; ?>

                            <?php foreach ($materials as $material): ?>
                                <option value="material-<?= $material['id'] ?>"><?= "$material[code] - $material[name]" ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-- <div class="form-group">
                        <label>Code Compd</label>
                        <input type="text" class="form-control" id="detail_code_compd" readonly>
                    </div> -->
                    <div class="form-group">
                        <label>Harga Compd</label>
                        <input type="number" class="form-control" id="detail_price" name="price" readonly>
                    </div>
                    <div class="form-group">
                        <label>Satuan Harga Compd</label>
                        <input type="text" class="form-control" id="detail_compound_unit" readonly>
                    </div>
                    <div class="form-group">
                        <label>Berat Bahan/pcs</label>
                        <input type="number" class="form-control" id="detail_berat_bahan_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Satuan Berat</label>
                        <input type="text" class="form-control" id="detail_berat_unit" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Material/Pcs Incld Waste (5%)</label>
                        <input type="number" class="form-control" id="detail_harga_material_pcs_incld_waste_5" readonly>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label>Harga Proses/Pcs</label>
                        <input type="number" class="form-control" id="detail_harga_proses_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Check</label>
                        <input type="number" class="form-control" id="detail_harga_check" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Pack</label>
                        <input type="number" class="form-control" id="detail_harga_pack" readonly>
                    </div>
                    <div class="form-group">
                        <label>Harga Reject</label>
                        <input type="number" class="form-control" id="detail_harga_reject" readonly>
                    </div>
                    <div class="form-group">
                        <label>OH Cost</label>
                        <input type="number" class="form-control" id="detail_oh_cost" readonly>
                    </div>
                    <div class="form-group">
                        <label>Total Price Per-pcs </label>
                        <input type="number" class="form-control" id="detail_total_price_per_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Grand Total Price Per-pcs </label>
                        <input type="number" class="form-control" id="detail_grand_total_price_per_pcs" readonly>
                    </div>
                    <div class="form-group">
                        <label>Satuan Grand Total Price</label>
                        <input type="text" class="form-control" id="detail_pricing_unit" readonly>
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" class="form-control" id="detail_start_date" readonly>
                    </div>
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" class="form-control" id="detail_end_date" readonly>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php if (user_permission('pricelists.delete')) { ?>
    <div class="modal fade" id="deletePricelistModal" role="dialog" aria-labelledby="deletePricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deletePricelistModalLabel">Delete Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete pricelist?</p>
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



<?php if (user_permission('pricelists.import')) { ?>
    <div class="modal fade" id="importPricelistModal" tabindex="-1" role="dialog" aria-labelledby="importPricelistModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importPricelistModalLabel">Import Pricelist</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="<?= route('pricelists.import') ?>" method="post" enctype="multipart/form-data" id="importForm">
                    <?= csrf_field() ?>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <strong>Instructions:</strong>
                            <ol class="mb-0 pl-3">
                                <li>Download the template file first</li>
                                <li>Fill in the product data according to the format</li>
                                <li>Code must be unique per subcon</li>
                                <li>Price is optional (default: 0)</li>
                                <li>Upload the completed file below</li>
                            </ol>
                        </div>

                        <div class="form-group">
                            <label for="import_file">Excel File <span class="text-danger">*</span></label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="import_file" name="import_file" accept=".xlsx,.xls" required>
                                <label class="custom-file-label" for="import_file">Choose file...</label>
                            </div>
                            <small class="form-text text-muted">Supported formats: .xlsx, .xls</small>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="confirm_import" required>
                                <label class="custom-control-label" for="confirm_import">
                                    I have reviewed the data
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="btnImport" disabled>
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

    var table = $('#pricelistsTable').DataTable({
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

function detailPricelist(price, start_date, end_date, code, subcon_id, code_compd, berat_bahan_pcs, harga_material_pcs_incld_waste_5, harga_proses_pcs, harga_check, harga_pack, harga_reject, oh_cost, total_price_per_pcs, grand_total_price_per_pcs, product_id, material_id, service_id, pricing_unit_id, berat_unit_id, compound_unit_id) {

    $('#detail_price').val(price);
    $('#detail_start_date').val(start_date);
    $('#detail_end_date').val(end_date);
    $('#detail_code').val(code);
    $('#detail_subcon_id').val(subcon_id);
    $('#detail_subcon_id').selectpicker('refresh');
    $('#detail_code_compd').val(code_compd);
    $('#detail_berat_bahan_pcs').val(berat_bahan_pcs);
    $('#detail_harga_material_pcs_incld_waste_5').val(harga_material_pcs_incld_waste_5);
    $('#detail_harga_proses_pcs').val(harga_proses_pcs);
    $('#detail_harga_check').val(harga_check);
    $('#detail_harga_pack').val(harga_pack);
    $('#detail_harga_reject').val(harga_reject);
    $('#detail_oh_cost').val(oh_cost);
    $('#detail_total_price_per_pcs').val(total_price_per_pcs);
    $('#detail_grand_total_price_per_pcs').val(grand_total_price_per_pcs);
    $('#detail_pricing_unit').val(unitName(pricing_unit_id));
    $('#detail_berat_unit').val(unitName(berat_unit_id));
    $('#detail_compound_unit').val(unitName(compound_unit_id));

    detail_product_id = ""
    if (product_id != "") {
        detail_product_id = "product-"+product_id
    }else if(material_id != ""){
        detail_product_id = "material-"+material_id
    }else if(service_id != ""){
        detail_product_id = "service-"+service_id
    }
    
    $('#detail_product_id').val(detail_product_id);
    $('#detail_product_id').selectpicker('refresh');
    
    $('#detailPricelistModal').modal('show');
}

function editPricelist(id, price, start_date, end_date, code, subcon_id, code_compd, berat_bahan_pcs, harga_material_pcs_incld_waste_5, harga_proses_pcs, harga_check, harga_pack, harga_reject, oh_cost, total_price_per_pcs, grand_total_price_per_pcs, product_id, material_id, service_id, pricing_unit_id, berat_unit_id, compound_unit_id) {


    $('#edit_price').val(price);
    $('#edit_start_date').val(start_date);
    $('#edit_end_date').val(end_date);
    $('#edit_code').val(code);
    $('#edit_subcon_id').val(subcon_id);
    $('#edit_subcon_id').selectpicker('refresh');
    $('#edit_berat_bahan_pcs').val(berat_bahan_pcs);
    $('#edit_harga_material_pcs_incld_waste_5').val(harga_material_pcs_incld_waste_5);
    $('#edit_harga_proses_pcs').val(harga_proses_pcs);
    $('#edit_harga_check').val(harga_check);
    $('#edit_harga_pack').val(harga_pack);
    $('#edit_harga_reject').val(harga_reject);
    $('#edit_oh_cost').val(oh_cost);
    $('#edit_total_price_per_pcs').val(total_price_per_pcs);
    $('#edit_grand_total_price_per_pcs').val(grand_total_price_per_pcs);
    $('#edit_pricing_unit_id').val(pricing_unit_id || '');
    $('#edit_berat_unit_id').val(berat_unit_id || '');
    $('#edit_compound_unit_id').val(compound_unit_id || '');

    edit_product_id = ""
    if (product_id != "") {
        edit_product_id = "product-"+product_id
    }else if(material_id != ""){
        edit_product_id = "material-"+material_id
    }else if(service_id != ""){
        edit_product_id = "service-"+service_id
    }
    
    $('#edit_product_id').val(edit_product_id);
    $('#edit_product_id').selectpicker('refresh');

    $('#editPricelistForm').attr('action', '<?= route('pricelists.update', 0) ?>/' + id);
    
    $('#editPricelistModal').modal('show');
}

function deletePricelist(id) {
    $('#confirmDeleteBtn').attr('href', '<?= route('pricelists.delete', 0) ?>/' + id);
    $('#deletePricelistModal').modal('show');
}

function checkAction() {
    setInterval(() => {
        const button = $('.form-button-action').find('button');
        if (button.length <= 0) {
            $('.form-button-action').html('~');
        }
    }, 1000);
}


// ---------------------------------------------------------------------------
// Pratinjau biaya (AUDIT_AND_REFACTOR.md §7, §108, §137)
//
// Sebelum ini ada enam salinan rumus yang sama di berkas ini:
//
//     (price * berat_bahan_pcs) / 1000 * 1.05
//
// Pembagian 1000 itu adalah konversi GRAM -> KG yang di-hardcode. Ia
// mengasumsikan berat selalu gram DAN harga selalu per kilogram — begitu salah
// satunya tidak benar, biaya material meleset seribu kali (§137).
//
// Sekarang faktornya DIBACA dari peta yang dihitung UnitConversionService di
// server (§7: satu sumber kebenaran), dan angka yang benar-benar disimpan tetap
// dihitung ulang di server saat submit (§108). Yang di bawah ini murni
// pratinjau.
const UNIT_FACTORS = <?= json_encode($unitFactors, JSON_UNESCAPED_UNICODE) ?>;
const UNIT_NAMES   = <?= json_encode(array_column($units, 'name', 'id'), JSON_UNESCAPED_UNICODE) ?>;

const WASTE_MULTIPLIER = 1.05;

function unitName(id) {
    return UNIT_NAMES[id] || '';
}

/** Faktor konversi satu satuan ke satuan lain, atau null bila tidak sah. */
function conversionFactor(fromUnitId, toUnitId) {
    if (!fromUnitId || !toUnitId) {
        return null;
    }
    if (String(fromUnitId) === String(toUnitId)) {
        return 1;
    }

    const factor = UNIT_FACTORS[fromUnitId + '-' + toUnitId];

    return factor === undefined ? null : parseFloat(factor);
}

/**
 * Hitung ulang pratinjau satu modal.
 *
 * @param prefix '' untuk modal create, 'edit_' / 'detail_' untuk lainnya
 */
function refreshPricePreview(prefix) {
    const val  = (name) => parseFloat($('#' + prefix + name).val()) || 0;
    const unit = (name) => $('#' + prefix + name).val();

    const price       = val('price');
    const beratPerPcs = val('berat_bahan_pcs');

    // Biaya material disusun dari Harga Compd, jadi yang dipakai di sini adalah
    // satuan Harga Compd — bukan satuan Grand Total Price (§11: keduanya beda).
    const beratUnitId    = prefix === 'detail_' ? null : unit('berat_unit_id');
    const compoundUnitId = prefix === 'detail_' ? null : unit('compound_unit_id');

    const $material = $('#' + prefix + 'harga_material_pcs_incld_waste_5');
    const $total    = $('#' + prefix + 'total_price_per_pcs');

    const factor = conversionFactor(beratUnitId, compoundUnitId);

    if (factor === null) {
        // Satuan belum dipilih atau pasangannya tidak dapat dikonversi.
        // Menebak faktornya berarti menampilkan angka yang belum tentu benar (§149).
        $material.val('');
        $total.val('');

        return;
    }

    const hargaMaterial = price * beratPerPcs * factor * WASTE_MULTIPLIER;

    $material.val(hargaMaterial.toFixed(4));
    $total.val((
        hargaMaterial
        + val('harga_proses_pcs')
        + val('harga_check')
        + val('harga_pack')
        + val('harga_reject')
        + val('oh_cost')
    ).toFixed(4));
}

$('#price, #berat_bahan_pcs, #harga_proses_pcs, #harga_check, #harga_pack, #harga_reject, #oh_cost')
    .on('keyup', () => refreshPricePreview(''));
$('#compound_unit_id, #berat_unit_id').on('change', () => refreshPricePreview(''));

$('#edit_price, #edit_berat_bahan_pcs, #edit_harga_proses_pcs, #edit_harga_check, #edit_harga_pack, #edit_harga_reject, #edit_oh_cost')
    .on('keyup', () => refreshPricePreview('edit_'));
$('#edit_compound_unit_id, #edit_berat_unit_id').on('change', () => refreshPricePreview('edit_'));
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


checkAction();
</script>
<?= $this->include('partials/_bulk_scripts') ?>
<?= $this->endSection() ?>