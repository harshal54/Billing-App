@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Service Categories')

<div class="container-fluid pt-3 bg">
    <div class="page-content-wrapper">

        <div class="page-title-row justify-content-between">
            <h4 class="mb-3 ms-0">Manage Categories</h4>

            <!-- Correct button to open popup -->
            <a href="javascript:void(0)" class="btn  mb-2" data-bs-toggle="modal" id="add-category-btn"
                data-add-category-url="{{ route('admin.serviceCategory.add') }}" data-bs-target="#addCategoryModal">
                Add Category
            </a>

        </div>

        <div class="white-body-card">
            <div class="align-items-center mb-3 row">
                <!-- Keyword -->
                <div class="col-md-2 mb-2">
                    <input type="text" id="search-keyword" class="form-control"
                        placeholder="Search Category / Subcategory">
                </div>

                <div class="col-md-1 mb-2">
                    <label class="form-label">Status</label>
                    <select id="status" class="form-control">
                        <option value="">All</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="col-md-3 mb-2">
                    <button id="search-btn" class="btn me-3">Search</button>
                    <button id="reset-btn" class="btn btn-secondary">Reset</button>
                </div>
            </div>

            <!-- ⭐ ADD: Wrapper div to ensure proper width calculation -->
            <div class="table-responsive">
                <table class="table align-middle datatable-ajax" style="width: 100%;"
                    data-list-url="{{ route('admin.serviceCategory.datatable') }}">
                    <thead>
                        <tr>
                            <th>S. No.</th>
                            <th>Category Name</th>
                            <th>Parent Category</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>




@endsection
@push('scripts')
<script>
    $(document).ready(function() {
        
        // ⭐ CRITICAL: Wait for DOM to be fully ready and visible
        let table;
        
        // Initialize table after a small delay to ensure container is ready
        setTimeout(function() {
            table = $('.datatable-ajax').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ordering: false,
                autoWidth: false, // ⭐ CHANGED: Set to false
                responsive: true, // ⭐ ADD: Enable responsive
                ajax: {
                    url: "{{ route('admin.serviceCategory.datatable') }}",
                    data: function(d) {
                        d.keyword = $('#search-keyword').val();
                        d.status = $('#status').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        width: '10%' // ⭐ ADD: Fixed width percentages
                    },
                    {
                        data: 'category_name',
                        width: '30%' // ⭐ ADD
                    },
                    {
                        data: 'parent_name',
                        width: '25%' // ⭐ ADD
                    },
                    {
                        data: 'status',
                        width: '15%' // ⭐ ADD
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false,
                        width: '20%' // ⭐ ADD
                    },
                ],
                initComplete: function() {
                    // ⭐ ADD: Adjust after initialization
                    this.api().columns.adjust().draw();
                },
                drawCallback: function() {
                    // ⭐ Adjust columns after each draw
                    this.api().columns.adjust();
                }
            });

            // Bind search and reset after table is initialized
            $("#search-btn").click(() => table.draw());
            $("#reset-btn").click(() => {
                $('#search-keyword').val('');
                $('#status').val('');
                table.draw();
            });

            // ⭐ Force reload when modal is completely closed
            $('#addCategoryModal').on('hidden.bs.modal', function() {
                if (window.shouldReloadTable && table) {
                    table.ajax.reload(function() {
                        table.columns.adjust().draw(false);
                    }, false);
                    window.shouldReloadTable = false;
                }
            });

            // ⭐ Adjust on window resize
            let resizeTimeout;
            $(window).on('resize', function() {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(function() {
                    if (table) {
                        table.columns.adjust();
                    }
                }, 250);
            });

            // ⭐ Adjust when tab becomes visible
            $(document).on('visibilitychange', function() {
                if (!document.hidden && table) {
                    setTimeout(function() {
                        table.columns.adjust();
                    }, 100);
                }
            });

        }, 100); // Small delay to ensure DOM is ready

        let categoryId = null; // track current category for editing

        // Toggle Status
        window.updateStatus = function(id, url, element) {
            $.ajax({
                url: url,
                type: "POST",
                data: {
                    id: id,
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    toastr.success(res.message ?? "Status updated");
                },
                error: function() {
                    toastr.error("Something went wrong!");
                    $(element).prop("checked", !$(element).prop("checked"));
                }
            });
        }

    });
</script>

<script type="text/javascript" src="{{ asset('assets/js/category.js') }}"></script>
@endpush