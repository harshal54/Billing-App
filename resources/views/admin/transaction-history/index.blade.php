@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Subscriptions History')

@if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

<div class="container-fluid pt-3 bg">
    <div class="page-content-wrapper">

        <div class="page-title-row justify-content-between">
            <h4 class="mb-3 ms-0">Subscriptions History</h4>
        </div>

        <div class="white-body-card ">
            <div class="align-items-end mb-3 row">
                <!-- Keyword Search -->
                <div class="d-flex flex-row gap-3 flex-wrap w-100 mb-1 align-items-center">
                    <div class="position-relative search-wrapper">
                        <input type="text" id="search-keyword" class="form-control ps-5"
                            placeholder="Search with name/email" maxlength="50">
                        <i class="fa-solid fa-magnifying-glass position-absolute search-iconinput"></i>
                    </div>

                    <!-- Start Date -->
                    <div class="d-flex gap-2 align-items-center">
                        <label for="start-date" class="form-label mb-0 text-nowrap">Start</label>
                        <input type="date" id="start-date" class="form-control" placeholder="Start Date">
                    </div>

                    <!-- End Date -->
                    <div class="d-flex gap-2 align-items-center">
                        <label for="end-date" class="form-label mb-0 text-nowrap">End</label>
                        <input type="date" id="end-date" class="form-control" placeholder="End Date">
                    </div>

                    <!-- Subscription Status -->
                    <div>
                        <select id="status" class="form-select">
                            <option value="">Select Subscription Status</option>
                            <option value="active">Active</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>

                    <!-- Search Button -->
                    <div class="d-flex gap-3">
                        <button id="search-btn" class="btn">Search</button>
                        <button id="reset-btn" class="btn btn-secondary">Reset</button>
                    </div>
                </div>
            </div>

            <table class="table align-middle transactionhistory datatable-ajax"
                data-ajax-url="{{ route('admin.transaction.datatable') }}">
                <thead>
                    <tr>
                        <th>S. No.</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Payment Date & Time</th>
                        <th>Amount ($)</th>
                        <th>Renew On</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>

        </div>
    </div>
</div>

<!-- View Transaction Modal -->
<div class="modal fade" id="viewTransactionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Transaction Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-6"><strong>Transaction ID:</strong></div>
                    <div class="col-6" id="modal-transaction-id">-</div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6"><strong>Customer Name:</strong></div>
                    <div class="col-6" id="modal-name">-</div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6"><strong>Email:</strong></div>
                    <div class="col-6" id="modal-email">-</div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6"><strong>Amount:</strong></div>
                    <div class="col-6" id="modal-amount">-</div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6"><strong>Payment Date:</strong></div>
                    <div class="col-6" id="modal-payment-date">-</div>
                </div>
                <hr>
                <div class="row">
                    <div class="col-6"><strong>Renew At:</strong></div>
                    <div class="col-6" id="modal-renew-at">-</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Configure toastr
    toastr.options = {
        "closeButton": true,
        "newestOnTop": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "preventDuplicates": true,
        "timeOut": "3000",
        "extendedTimeOut": "1000"
    };

    $(document).ready(function() {
        var table = $('.datatable-ajax').DataTable({
            processing: true,
            serverSide: true,
            searching: false,
            ordering: false,
            ajax: {
                url: $('.datatable-ajax').data('ajax-url'),
                data: function(d) {
                    d.keyword = $('#search-keyword').val();
                    d.start_date = $('#start-date').val();
                    d.end_date = $('#end-date').val();
                    d.status = $('#status').val();
                }
            },
            columns: [{
                    data: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'full_name'
                },
                {
                    data: 'email'
                },
                {
                    data: 'payment_date_time'
                },
                {
                    data: 'amount'
                },
                {
                    data: 'subscription_status'
                },
                {
                    data: 'plan_status'
                },
            ]
        });

        // Search Button Click
        $('#search-btn').on('click', function(e) {
            e.preventDefault();
            var startDate = $('#start-date').val();
            var endDate = $('#end-date').val();

            // Validation: If only start date is filled
            if (startDate && !endDate) {
                toastr.error('Please fill End Date!');
                return;
            }

            // Validation: If only end date is filled
            if (!startDate && endDate) {
                toastr.error('Please fill Start Date!');
                return;
            }

            if (startDate && endDate) {
                if (new Date(startDate) > new Date(endDate)) {
                    toastr.error('Start date cannot be greater than end date!');
                    return;
                }
            }
            table.draw();
        });

        // Reset Button Click
        $('#reset-btn').on('click', function(e) {
            e.preventDefault();
            $('#search-keyword').val('');
            $('#start-date').val('');
            $('#end-date').val('');
            $('#status').val('');
            table.draw();
        });

        // Prevent keyboard input on date fields
        $('#start-date, #end-date').on('keydown', function(e) {
            e.preventDefault();
        });

        // View Transaction Details
        window.viewTransaction = function(id) {
            $.ajax({
                url: '/admin/transaction-history/view/' + id,
                type: 'GET',
                success: function(res) {
                    if (res.status) {
                        $('#modal-transaction-id').text(res.data.transaction_id);
                        $('#modal-name').text(res.data.user.name);
                        $('#modal-email').text(res.data.user.email);
                        $('#modal-amount').text('$' + res.data.amount);
                        $('#modal-payment-date').text(res.data.payment_date);
                        $('#modal-renew-at').text(res.data.renew_at);
                        $('#viewTransactionModal').modal('show');
                    }
                },
                error: function() {
                    toastr.error('Failed to fetch transaction details!');
                }
            });
        }
    });
</script>
@endpush
