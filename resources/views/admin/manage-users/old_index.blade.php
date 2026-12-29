@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Users')
@if (session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

<div class="container-fluid pt-3 bg">
    <div class="page-content-wrapper">       
        <div class="white-body-card ">
            <div class="align-items-center mb-3 row">
                <!-- Keyword Search -->
                <div class="col-md-2 mb-2">
                    <label for="search-keyword" class="form-label">Keyword</label>
                    <input type="text" id="search-keyword" class="form-control" placeholder="Search Name/Email"
                        maxlength="50">
                </div>

                {{-- <!-- Start Date -->
                <div class="col-md-2 mb-2">
                    <label for="start-date" class="form-label">Start Date</label>
                    <input type="date" id="start-date" class="form-control datepicker" placeholder="Start Date">
                </div>

                <!-- End Date -->
                <div class="col-md-2 mb-2">
                    <label for="end-date" class="form-label">End Date</label>
                    <input type="date" id="end-date" class="form-control datepicker" placeholder="End Date">
                </div> --}}

                <!-- Status -->
                <div class="col-md-2 mb-2">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" class="form-control">
                        <option value="">All</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <!-- Search Button -->
                <div class="col-md-2 mb-2">
                    <label for="status" class="form-label" style="display: block">Action</label>
                    <button id="search-btn" class="btn flex-fill me-2">Search</button>
                    <button id="reset-btn" class="btn btn-secondary flex-fill">Reset</button>
                </div>
            </div>
            
                <table class="table align-middle datatable-ajax">
                    <thead>
                        <tr>
                            <th>S. No.</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subscription Status</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            
        </div>
    </div>
</div>

@endsection

@push('scripts')

<script>
    $(document).ready(function() {
        var table = $('.datatable-ajax').DataTable({
            processing: true,
            serverSide: true,
            searching: false, // disable default search
            ordering: false,
            ajax: {
                url: "{{ route('admin.datatable') }}",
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
                    data: 'subscription_status'
                },
                {
                    data: 'status',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'created_at'
                },
                {
                    data: 'action',
                    orderable: false,
                    searchable: false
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
                toastr_alert('error', 'Please fill End Date!', 'error');
                return;
            }

            // Validation: If only end date is filled
            if (!startDate && endDate) {
                toastr_alert('error', 'Please fill Start Date!', 'error');
                return;
            }

            if (startDate && endDate) {
                if (new Date(startDate) > new Date(endDate)) {
                    toastr_alert('error', 'Start date cannot be greater than end date!', 'error');
                    return; // Stop table reload
                }
            }
            table.draw();
        });

        $('#reset-btn').on('click', function(e) {
            e.preventDefault();
            $('#search-keyword').val('');
            $('#start-date').val('');
            $('#end-date').val('');
            $('#status').val('');
            table.draw(); // Reload table after reset
        });

        $('#start-date, #end-date').on('keydown', function(e) {
            e.preventDefault(); // keyboard input block
        });

    });
</script>
@endpush

