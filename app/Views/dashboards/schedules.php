<?= $this->extend('layouts/dashboard') ?>

<?= $this->section('content') ?>
<div class="panel-header bg-primary-gradient">
    <div class="page-inner py-5">
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row">
            <div>
                <h2 class="text-white pb-2 fw-bold">Schdule Management</h2>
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
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="previewTable" class="display table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product_code</th>
                                    <th>Product_name</th>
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
                                <?php foreach ($products as $index => $value): ?>
                                    <?php  
                                        $qty = 0;
                                        $val0 = 0;
                                        $val1 = 0;
                                        $val2 = 0;
                                        $val3 = 0;
                                        $val4 = 0;
                                        $val5 = 0;
                                        $val6 = 0;
                                        $val7 = 0;
                                        $val8 = 0;
                                        $val9 = 0;
                                        $val10 = 0;
                                        $val11 = 0;
                                        $val12 = 0;
                                        $val13 = 0;
                                        $val14 = 0;
                                        $val15 = 0;
                                        $val16 = 0;
                                        $val17 = 0;
                                        $val18 = 0;
                                        $val19 = 0;
                                        $val20 = 0;
                                        $val21 = 0;
                                        $val22 = 0;
                                        $val23 = 0;
                                        $val24 = 0;
                                        $val25 = 0;
                                        $val26 = 0;
                                        $val27 = 0;
                                        $val28 = 0;
                                        $val29 = 0;
                                        $val30 = 0;
                                        $total = 0;
                                        $balance = 0;
                                    ?>
                                    <?php foreach ($transaction_details as $index2 => $value2): ?>
                                        <?php if ($value['id'] == $value2['transaction_details_product_id']): ?>
                                            <?php  
                                                $qty += $value2['qty'];
                                                $val0 += explode('--',$value2['detail'])[0];
                                                $val1 += explode('--',$value2['detail'])[1];
                                                $val2 += explode('--',$value2['detail'])[2];
                                                $val3 += explode('--',$value2['detail'])[3];
                                                $val4 += explode('--',$value2['detail'])[4];
                                                $val5 += explode('--',$value2['detail'])[5];
                                                $val6 += explode('--',$value2['detail'])[6];
                                                $val7 += explode('--',$value2['detail'])[7];
                                                $val8 += explode('--',$value2['detail'])[8];
                                                $val9 += explode('--',$value2['detail'])[9];
                                                $val10 += explode('--',$value2['detail'])[10];
                                                $val11 += explode('--',$value2['detail'])[11];
                                                $val12 += explode('--',$value2['detail'])[12];
                                                $val13 += explode('--',$value2['detail'])[13];
                                                $val14 += explode('--',$value2['detail'])[14];
                                                $val15 += explode('--',$value2['detail'])[15];
                                                $val16 += explode('--',$value2['detail'])[16];
                                                $val17 += explode('--',$value2['detail'])[17];
                                                $val18 += explode('--',$value2['detail'])[18];
                                                $val19 += explode('--',$value2['detail'])[19];
                                                $val20 += explode('--',$value2['detail'])[20];
                                                $val21 += explode('--',$value2['detail'])[21];
                                                $val22 += explode('--',$value2['detail'])[22];
                                                $val23 += explode('--',$value2['detail'])[23];
                                                $val24 += explode('--',$value2['detail'])[24];
                                                $val25 += explode('--',$value2['detail'])[25];
                                                $val26 += explode('--',$value2['detail'])[26];
                                                $val27 += explode('--',$value2['detail'])[27];
                                                $val28 += explode('--',$value2['detail'])[28];
                                                $val29 += explode('--',$value2['detail'])[29];
                                                $val30 += explode('--',$value2['detail'])[30];
                                                $total += $value2['total'];
                                                $balance += $value2['balance'];
                                            ?>
                                        <?php endif ?>
                                    <?php endforeach; ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><strong><?= esc($value['code']) ?></strong></td>
                                        <td><strong><?= esc($value['name']) ?></strong></td>
                                        <td><strong><?= number_format($qty, 0) ?></strong></td>
                                        <td><?= number_format($val0, 0) ?></td>
                                        <td><?= number_format($val1, 0) ?></td>
                                        <td><?= number_format($val2, 0) ?></td>
                                        <td><?= number_format($val3, 0) ?></td>
                                        <td><?= number_format($val4, 0) ?></td>
                                        <td><?= number_format($val5, 0) ?></td>
                                        <td><?= number_format($val6, 0) ?></td>
                                        <td><?= number_format($val7, 0) ?></td>
                                        <td><?= number_format($val8, 0) ?></td>
                                        <td><?= number_format($val9, 0) ?></td>
                                        <td><?= number_format($val10, 0) ?></td>
                                        <td><?= number_format($val11, 0) ?></td>
                                        <td><?= number_format($val12, 0) ?></td>
                                        <td><?= number_format($val13, 0) ?></td>
                                        <td><?= number_format($val14, 0) ?></td>
                                        <td><?= number_format($val15, 0) ?></td>
                                        <td><?= number_format($val16, 0) ?></td>
                                        <td><?= number_format($val17, 0) ?></td>
                                        <td><?= number_format($val18, 0) ?></td>
                                        <td><?= number_format($val19, 0) ?></td>
                                        <td><?= number_format($val20, 0) ?></td>
                                        <td><?= number_format($val21, 0) ?></td>
                                        <td><?= number_format($val22, 0) ?></td>
                                        <td><?= number_format($val23, 0) ?></td>
                                        <td><?= number_format($val24, 0) ?></td>
                                        <td><?= number_format($val25, 0) ?></td>
                                        <td><?= number_format($val26, 0) ?></td>
                                        <td><?= number_format($val27, 0) ?></td>
                                        <td><?= number_format($val28, 0) ?></td>
                                        <td><?= number_format($val29, 0) ?></td>
                                        <td><?= number_format($val30, 0) ?></td>
                                        <td><strong><?= number_format($total, 0) ?></strong></td>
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