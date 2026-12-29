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

        <div class="page-title-row justify-content-between">
            <h4 class="mb-3 ms-0">Manage Users</h4>
        </div>

        <div class="white-body-card ">
            <div class="d-flex flex-row gap-3 flex-wrap w-100 mb-4">
                <div class="position-relative search-wrapper">
                    <input type="text" id="search-keyword" class="form-control ps-5"
                        placeholder="Search with name or email" maxlength="50">
                    <i class="fa-solid fa-magnifying-glass position-absolute search-iconinput"></i>
                </div>
                <select id="status" class="form-control form-select w-auto">
                    <option value="">Select Account Status</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>
                <!-- Search Button -->
                <div class="btns-group">
                    <!-- <label class="form-label" style="display:block;">Action</label> -->
                    <button id="search-btn" class="btn me-3">Search</button>
                    <button id="reset-btn" class="btn btn-secondary">Reset</button>
                </div>
            </div>


            <table class="table align-middle datatable-ajax">
                <thead>
                    <tr>
                        <th>S. No.</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subscription Status</th>
                        <th>Account Status</th>
                        <th>Created On</th>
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

        $('.dataTables_processing').show();
        console.log('users');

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


    window.updateStatus = function(id, model, url, element) {
    $.ajax({
        url: url,
        type: "POST",
        data: {
            id: id,
            model: model,
            _token: csrf
        },
        success: function(res) {
            toastr.clear();
            toastr.success(res.message ?? "Status updated successfully");
            
            // ⭐ Update tooltip text
            const $label = $(element).closest('label.switch');
            const isChecked = $(element).is(':checked');
            
            if (isChecked) {
                $label.attr('title', 'Active - Click to Deactivate');
            } else {
                $label.attr('title', 'Inactive - Click to Activate');
            }
            
            // ⭐ Update status badge
            const $badge = $('.status-badge-' + id);
            if (isChecked) {
                $badge.removeClass('bg-danger').addClass('bg-success').text('Active');
            } else {
                $badge.removeClass('bg-success').addClass('bg-danger').text('Inactive');
            }
        },
        error: function() {
            toastr.error("Something went wrong!");
            // Revert checkbox state on error
            $(element).prop("checked", !$(element).prop("checked"));
        }
    });
};
</script>
@endpush
