<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Schdule Details</h2>
                <h5 class="text-white op-7 mb-2"><?= esc($transaction['code']) ?></h5>
            </div>
            <div class="ml-md-auto py-2 py-md-0">
                <a href="<?= route('dashboard.transactions') ?>" class="btn btn-white btn-border btn-round mr-2">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
                <?php if (user_permission('transactions.view')): ?>
                <!-- <a href="<?= route('transactions.edit', $transaction['id']) ?>" class="btn btn-white btn-border btn-round">
                    <i class="fa fa-edit"></i> Edit
                </a> -->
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


    <?php if (!empty($materialOrders) && $transaction['status'] !== 'draft'): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <h5><i class="fa fa-info-circle"></i> Material Orders Created</h5>
            <p><strong><?= count($materialOrders) ?> material order(s) have been created for this Schdule.</strong></p>
            <p class="mb-0">Material orders are automatically created when there is insufficient material stock to fulfill the production requirements.</p>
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
                        <h4 class="card-title">Schedule Information</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Code:</strong></td>
                                    <td><?= esc($transaction['code'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?= esc($transaction['date'] ?? 'Not specified') ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td><?= esc($transaction['vendor'] ?? 'Not specified') ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Schedule Details</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="previewTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product_code</th>
                                    <th>Product_name</th>
                                    <th>Description</th>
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
                                    <th>Balance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transaction['details'] as $index => $detail): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= esc($detail['product_code']) ?></strong></td>
                                    <td><strong><?= esc($detail['product_name']) ?></strong></td>
                                    <td><strong><?= esc($detail['description']) ?></strong></td>
                                    <td><strong><?= number_format($detail['qty'], 0) ?></strong></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[0], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[1], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[2], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[3], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[4], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[5], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[6], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[7], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[8], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[9], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[10], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[11], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[12], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[13], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[14], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[15], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[16], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[17], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[18], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[19], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[20], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[21], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[22], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[23], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[24], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[25], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[26], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[27], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[28], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[29], 0) ?></td>
                                    <td><?= number_format(explode('--',$detail['detail'])[30], 0) ?></td>
                                    <td><strong><?= number_format($detail['total'], 0) ?></strong></td>
                                    <td><strong><?= number_format($detail['balance'], 0) ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <?php if (!empty($materialOrders) && $transaction['status'] !== 'draft'): ?>
    <!-- <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h4 class="card-title">Related Material Orders</h4>
                        <div>
                            <span class="badge badge-info"><?= count($materialOrders) ?> orders</span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="15%">Order Number</th>
                                    <th>Supplier</th>
                                    <th width="12%">Order Date</th>
                                    <th width="12%">Expected Delivery</th>
                                    <th width="12%">Total Amount</th>
                                    <th width="10%">Status</th>
                                    <th width="8%">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materialOrders as $index => $materialOrder): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= esc($materialOrder['order_number']) ?></strong></td>
                                    <td><?= esc($materialOrder['supplier_name'] ?? 'Not assigned') ?></td>
                                    <td><?= date('d/m/Y', strtotime($materialOrder['order_date'])) ?></td>
                                    <td><?= $materialOrder['expected_delivery'] ? date('d/m/Y', strtotime($materialOrder['expected_delivery'])) : 'Not specified' ?></td>
                                    <td><?= number_format($materialOrder['total_amount'] ?? 0, 0) ?></td>
                                    <td>
                                        <?php if ($materialOrder['status'] === 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php elseif ($materialOrder['status'] === 'ordered'): ?>
                                            <span class="badge badge-info">Ordered</span>
                                        <?php elseif ($materialOrder['status'] === 'delivered'): ?>
                                            <span class="badge badge-success">Delivered</span>
                                        <?php elseif ($materialOrder['status'] === 'cancelled'): ?>
                                            <span class="badge badge-danger">Cancelled</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary"><?= ucfirst($materialOrder['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= route('dashboard.material_orders.view', $materialOrder['id']) ?>" 
                                           class="btn btn-sm btn-primary" title="View Details">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a href="#" 
                                           class="btn btn-sm btn-primary" title="View Details">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div> -->
    <?php endif; ?>
</div>

<form id="updateStatusForm" method="post" style="display: none;">
    <input type="hidden" id="statusInput" name="status">
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#detailsTable').DataTable({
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
    var statusTexts = {
        'check_stock': 'Check Stock',
        'pending': 'Pending',
        'delivery_item_to_subcon': 'Delivery Item to Subcon',
        'item_accepted_subcon': 'Item Accepted by Subcon',
        'process_production': 'Process Production',
        'delivery': 'Ready for Delivery',
        'accept_delivery': 'Accept Delivery',
        'completed': 'Completed',
        'rejected': 'Rejected'
    };
    
    var statusText = statusTexts[status] || status.charAt(0).toUpperCase() + status.slice(1);
    
    if (confirm('Are you sure you want to update the status to ' + statusText + '?')) {
        $('#updateStatusForm').attr('action', '<?= route_to('transactions.updateStatus', 0) ?>'.replace('0', id));
        $('#statusInput').val(status);
        $('#updateStatusForm').submit();
    }
}
</script>
<?= $this->endSection() ?>