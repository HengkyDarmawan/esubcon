<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Schedule Management</h2>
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

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Schedule List</h4>

                    </div>
                        <form action="" class="row mt-2 ml-0">
                            <input class="form-control col-sm-2" name="month_year" type="month" value="<?= service('request')->getGet('month_year') ? service('request')->getGet('month_year') : date("Y-m") ?>">
                            <?php if (session()->get('main') == 1): ?>
                            <select class="form-control col-sm-3 mx-3 selectpicker" data-live-search="true"  name="subcon_id">
                                <option value="">Semua Subcon</option>
                                <?php foreach ($subcons as $subcon): ?>
                                    <option <?= $subcon['id'] == service('request')->getGet('subcon_id') ? 'selected' : '' ?> value="<?= $subcon['id'] ?>"><?= esc($subcon['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php endif ?>
                            <button type="submit" class="btn btn-dark col-sm-2">Filter</button>
                        </form>
                </div>
                <?php $nono = 0 ?>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="previewTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Subcon</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th>Qty</th>
                                    <th>1</th>
                                    <th>2</th>
                                    <th>3</th>
                                    <th>4</th>
                                    <th>5</th>
                                    <th>6</th>
                                    <th>7</th>
                                    <th>8</th>
                                    <th>9</th>
                                    <th>10</th>
                                    <th>11</th>
                                    <th>12</th>
                                    <th>13</th>
                                    <th>14</th>
                                    <th>15</th>
                                    <th>16</th>
                                    <th>17</th>
                                    <th>18</th>
                                    <th>19</th>
                                    <th>20</th>
                                    <th>21</th>
                                    <th>22</th>
                                    <th>23</th>
                                    <th>24</th>
                                    <th>25</th>
                                    <th>26</th>
                                    <th>27</th>
                                    <th>28</th>
                                    <th>29</th>
                                    <th>30</th>
                                    <th>31</th>
                                    <th>Total</th>
                                    <th>Total Diterima</th>
                                    <th>Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedule_rows as $row): ?>
                                    <?php if ($row['qty'] == 0){ continue; } ?>
                                    <tr>
                                        <td><?= ++$nono ?></td>
                                        <td><?= esc($row['subcon_name']) ?></td>
                                        <td><strong><?= esc($row['product_code']) ?></strong></td>
                                        <td><strong><?= esc($row['product_name']) ?></strong></td>
                                        <td><strong><?= number_format($row['qty'], 0) ?></strong></td>
                                        <?php for ($i = 0; $i <= 30; $i++): ?>
                                            <td><?= number_format($row['days'][$i], 0) ?></td>
                                        <?php endfor; ?>
                                        <td><strong><?= number_format($row['total'], 0) ?></strong></td>
                                        <td><strong class="text-success"><?= number_format($received[($row['subcon_id'] ?? 0) . '_' . ($row['main_product_id'] ?? 0)] ?? 0, 0) ?></strong></td>
                                        <?php $balance = $row['total'] - ($received[($row['subcon_id'] ?? 0) . '_' . ($row['main_product_id'] ?? 0)] ?? 0); ?>
                                        <td><strong><?= number_format($balance, 0) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?= $this->endSection() ?>

<?= $this->section('styles') ?>
    <style>
        .modal-xl{
            max-width:1140px
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-*.min.js"></script>
<script>
$(document).ready(function() {
    $('#previewTable').DataTable({
        order: [],
        columnDefs: [
            {
                targets: 0,
                orderable: false
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]]
    });
});

function updateStatus(id, status) {
    // var statusTexts = {
    //     'check_stock': 'Check Stock',
    //     'pending': 'Pending',
    //     'delivery_item_to_subcon': 'Delivery Item to Subcon',
    //     'item_accepted_subcon': 'Item Accepted by Subcon',
    //     'process_production': 'Process Production',
    //     'delivery': 'Ready for Delivery',
    //     'accept_delivery': 'Accept Delivery',
    //     'completed': 'Completed',
    //     'rejected': 'Rejected'
    // };
    
    // var statusText = statusTexts[status] || status.charAt(0).toUpperCase() + status.slice(1);
    
    if (confirm('Are you sure you want to update the status to ' + status + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transactions.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}
</script>
<?= $this->endSection() ?>