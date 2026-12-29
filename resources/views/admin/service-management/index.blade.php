@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Service Management')

<div class="container-fluid pt-4 pb-4">
    <div class="page-content-wrapper">

        <!-- Header Section -->
        <div class="page-title-row justify-content-between">
            <div>
                <h4 class="mb-1 ms-0">Service Management</h4>
            </div>
            <button class="btn mb-2" data-bs-toggle="modal" id="add-service-btn"
                data-add-service-url="{{ route('admin.serviceManagement.add') }}" data-bs-target="#ServiceModal">
                Add New Service
            </button>
        </div>

        <!-- Main Content Card -->
        <div class="cardtypebox white-body-card">
            <div class="togglebtnsgroup">
                <!-- View Toggle Buttons -->
                <div class="view-toggle-group">
                    <button type="button" class="view-toggle-btn active" id="tree-view-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20px" height="20px" viewBox="0 0 24 24"
                            fill="none">
                            <path d="M3 10H8L12 4H21M3 14H21M8 14L12 20H21" stroke="#000" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg> Tree View
                    </button>
                    <button type="button" class="view-toggle-btn" id="table-view-btn">
                        <i class="fa-solid fa-list"></i> Table View
                    </button>
                </div>
            </div>

            <!-- Card Body -->
            <div class="card-body py-4">

                <!-- Tree View Container -->
                <div id="tree-view-container" class="tree-container-parent">
                    <!-- Search for Tree View -->
                    <div class="d-flex flex-row gap-3 flex-wrap w-100 mb-4">
                        <div class="position-relative search-wrapper">
                            <input type="text" id="tree-search" class="form-control ps-5"
                                placeholder="Search categories and services...">
                            <i class="fa-solid fa-magnifying-glass position-absolute search-iconinput"></i>
                        </div>
                        <button id="tree-reset-btn" class="btn btn-secondary">
                            Reset
                        </button>
                    </div>
                    <div id="category-tree" class="tree-container"></div>
                </div>

                <!-- Table View Container (Hidden by default) -->
                <div id="table-view-container" style="display: none;">

                    <!-- Table Filters -->
                    <div class="d-flex flex-row gap-3 flex-wrap w-100 mb-4">
                        <div class="position-relative search-wrapper">
                            <input type="text" id="search-keyword" class="form-control ps-5"
                                placeholder="Search with service name or code">
                            <i class="fa-solid fa-magnifying-glass position-absolute search-iconinput"></i>
                        </div>

                        <select id="category" name="category" class="form-control form-select w-auto">
                            <option value="">Select Category</option>
                            @foreach ($category as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>

                        <select id="status" class="form-control form-select w-auto">
                            <option value="">Select Service Status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>

                        <!-- Buttons -->
                        <div class="btns-group">
                            <button id="search-btn" class="btn me-3">
                                Search
                            </button>
                            <button id="reset-btn" class="btn btn-secondary">
                                Reset
                            </button>
                        </div>
                    </div>

                    <!-- DataTable -->
                    <div class="table-responsive">
                        <table class="table table-hover datatable-ajax price-align"
                            data-ajax-url="{{ route('admin.serviceManagement.datatable') }}" style="width:100%">
                            <thead>
                                <tr>
                                    <th>S. No.</th>
                                    <th>Service Name</th>
                                    <th>Item No.</th>
                                    <th>Category</th>
                                    <th>MBS Price ($)</th>
                                    {{-- <th>AMA Price (AU$)</th> --}}
                                    <th>Service Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Container -->
<div class="modal fade" id="ServiceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">
            <!-- Content loaded via AJAX -->
        </div>
    </div>
</div>

@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jstree/3.3.12/themes/default/style.min.css" />
<style>
    /* View Toggle Buttons */
    .view-toggle-group {
        padding: 2px;
        border-radius: 8px;
        background-color: #eee;
        width: 100%;
        display: flex;
        gap: 4px;
    }

    .view-toggle-btn {
        padding: 8px 28px;
        border: solid 1px #ddd;
        background: transparent;
        color: #333;
        font-weight: 400;
        font-size: 14px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        white-space: nowrap;
        gap: 5px;
        display: inline-flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.4);
    }

    .view-toggle-btn:hover {
        color: #334155;
        background: rgba(255, 255, 255, 0.8);
    }

    .view-toggle-btn.active {
        background: #232650;
        color: #fff;
        border-color: #232650;
    }

    .view-toggle-btn.active svg path {
        stroke: #fff !important;
    }

    .view-toggle-btn i {
        font-size: 16px;
    }

    .tree-container-parent {
        min-height: 600px;
        position: relative;
    }

    /* jsTree Customization */
    .jstree-default .jstree-node {
        margin: 0px 0;
        min-height: 10px;
        line-height: normal;
        position: relative;
        padding: 10px 0;
    }

    .jstree-default .jstree-node.jstree-closed>.jstree-children,
    .jstree-default .jstree-node.jstree-open>.jstree-children {
        border-left: 2px solid #cbd5e1;
        margin-left: 12px;
        padding-left: 20px;
    }

    .jstree-default .jstree-children>.jstree-node::before {
        content: '';
        position: absolute;
        left: -20px;
        top: 22px;
        width: 20px;
        height: 2px;
        background: #cbd5e1;
    }

    .jstree-default .jstree-children>.jstree-node:last-child::after {
        content: '';
        position: absolute;
        left: -22px;
        top: 0;
        bottom: 22px;
        width: 2px;
        background: white;
    }

    .jstree-default .jstree-node.jstree-open>.jstree-children {
        border-left: 0;
    }

    .jstree-default .jstree-node.jstree-open>.jstree-children:before {
        content: '';
        width: 2px;
        top: 28px;
        bottom: 32px;
        background: #cbd5e1;
        position: absolute;
        left: 10px;
    }

    .jstree .jstree-open>.jstree-children {
        padding-top: 10px;
        padding-bottom: 0;
    }

    .jstree-default>.jstree-no-dots .jstree-open>.jstree-ocl,
    .jstree-default>.jstree-no-dots .jstree-closed>.jstree-ocl {
        background-color: #eee;
        border-radius: 4px;
        z-index: 2;
        position: relative;
    }

    .jstree-container-ul {
        padding-left: 18px;
        border-left: solid 2px #cbd5e1
    }

    .jstree-default .jstree-children>.jstree-node::before {
        top: 22px;
        width: 44px;
    }

    .jstree-default .jstree-node.jstree-closed>.jstree-children,
    .jstree-default .jstree-node.jstree-open>.jstree-children {
        padding-left: 18px;
    }

    .jstree-default .jstree-anchor {
        padding: 4px 6px 4px 10px !important;
        font-size: 14px !important;
        font-weight: 500;
        color: #334155;
        border-radius: 10px;
        transition: all 0.3s ease;
        background: transparent;
        height: auto !important;
        margin-top: -4px;
        margin-bottom: -4px;
        margin-left: 4px;
    }

    .jstree-default .jstree-node.jstree-open>.jstree-children.issinglechild:before {
        height: 38px;
        bottom: auto;
    }

    .jstree-default .jstree-clicked,
    .jstree-default .jstree-hovered {
        background: #f0ecca !important;
        color: #232650 !important;
        border-radius: 6px;
        box-shadow: none;
    }

    /* Action Buttons */
    .tree-actions {
        display: inline-flex;
        gap: 8px;
        margin-left: 15px;
        opacity: 0;
        transition: opacity 0.3s ease;
        align-items: center;
    }

    .jstree-node:hover .tree-actions {
        opacity: 1;
    }

    .tree-action-btn {
        padding: 4px 8px;
        border: none;
        line-height: normal;
        border-radius: 8px;
        cursor: pointer;
        font-size: 10px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        border: solid 1px #ddd;
    }

    .tree-action-btn:hover {
        background: #d5868d;
        color: #fff;
    }

    .tree-action-btn i {
        font-size: 12px;
    }

    /* Loading Overlay */
    #tree-loading-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.9);
        z-index: 1000;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
    }

    /* Scrollbar */
    .tree-container::-webkit-scrollbar {
        width: 8px;
    }

    .tree-container::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 10px;
    }

    .tree-container::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }

    .tree-container::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    /* Card Shadow */
    .card {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }

    /* Spinner */
    .spinner-border {
        border-color: #4f46e5;
        border-right-color: transparent;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jstree/3.3.12/jstree.min.js"></script>

<script>
    if (typeof csrf === 'undefined') {
        var csrf = '{{ csrf_token() }}';
    }

    $(document).ready(function() {

        // Initialize DataTable
        var serviceTable = null;
        if ($('.datatable-ajax').length > 0) {
            serviceTable = $('.datatable-ajax').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ordering: false,
                ajax: {
                    url: '{{ route('admin.serviceManagement.datatable') }}',
                    data: function(d) {
                        d.keyword = $('#search-keyword').val();
                        d.status = $('#status').val();
                        d.category_id = $('#category').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'service_name'
                    },
                    {
                        data: 'service_code'
                    },
                    {
                        data: 'category'
                    },
                    {
                        data: 'mbs_price'
                    },
                    /*{
                        data: 'ama_price'
                    },*/
                    {
                        data: 'service_status'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            $("#search-btn").click(() => serviceTable.draw());
            $("#reset-btn").click(() => {
                $('#search-keyword').val('');
                $('#status').val('');
                $('#category').val('');
                serviceTable.draw();
            });
        }

        // View Toggle Handlers
        // FIXED: View Toggle Handlers with proper DataTable column adjustment
        $('#tree-view-btn').on('click', function() {
            $(this).addClass('active').siblings().removeClass('active');
            $('#tree-view-container').fadeIn(300);
            $('#table-view-container').fadeOut(300);
        });

        $('#table-view-btn').on('click', function() {
            $(this).addClass('active').siblings().removeClass('active');

            // Show table first, THEN adjust columns
            $('#tree-view-container').fadeOut(300);
            $('#table-view-container').fadeIn(300, function() {
                // ⭐ KEY FIX: Recalculate columns after fadeIn completes
                if (serviceTable) {
                    serviceTable.columns.adjust().draw(false);
                }
            });
        });

        // Load and Initialize Tree
        loadTreeWithServices();

        // Show "No record found" when the tree search has no matches
        function toggleTreeNoRecord(searchText) {
            if (!$('#tree-no-record').length) {
                $('#category-tree').after(
                    '<div id="tree-no-record" class="text-center text-muted py-5" style="display:none;">No record found</div>'
                );
            }
            const hasMatches = $('#category-tree').find('.jstree-search').length > 0;
            const noRecord = $.trim(searchText) !== '' && !hasMatches;
            $('#category-tree').toggle(!noRecord);
            $('#tree-no-record').toggle(noRecord);
        }

        // Tree search functionality
        let searchTimeout = null;
        $('#tree-search').on('keyup', function() {
            if (searchTimeout) clearTimeout(searchTimeout);
            const searchText = $(this).val();
            searchTimeout = setTimeout(function() {
                $('#category-tree').jstree('search', searchText);
                toggleTreeNoRecord(searchText);
            }, 250);
        });

        // Tree reset button
        $('#tree-reset-btn').on('click', function() {
            $('#tree-search').val('');
            $('#category-tree').jstree('clear_search');
            toggleTreeNoRecord('');
        });

        // Handle Add Service Button Click in Tree (ONLY ON LEAF NODES)
        $(document).on('click', '.tree-action-add', function(e) {
            e.stopPropagation();
            const categoryId = $(this).data('category-id');
            const categoryName = $(this).data('category-name');

            const modal = $('#ServiceModal');
            modal.modal('show');

            const modalContent = modal.find('.modal-content');
            modalContent.html(
                '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-3 text-muted">Loading...</p></div>'
            );

            const addUrl = '{{ route('admin.serviceManagement.add') }}';

            modalContent.load(addUrl, function(response, status) {
                if (status === "error") {
                    modalContent.html(
                        '<div class="alert alert-danger m-4">Failed to load content.</div>');
                    return;
                }

                // Set category_id in the form
                setTimeout(function() {
                    $('#category_id').val(categoryId).trigger('change');
                    modal.find('.modal-title').html(
                        '<i class="bi bi-folder-plus me-2"></i> Add Service under "' +
                        categoryName + '"'
                    );
                }, 100);

                initFormValidation(modalContent);
            });
        });

        // Handle Edit Service Button Click in Tree
        $(document).on('click', '.tree-action-edit', function(e) {
            e.stopPropagation();
            const editUrl = $(this).data('edit-url');
            openEditModal(editUrl);
        });

        // Handle Service Modal
        const modal = $('#ServiceModal');
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        modal.on('show.bs.modal', function(e) {
            const trigger = $(e.relatedTarget);
            const url = trigger.data('add-service-url') || trigger.data('edit-url');

            if (!url) return;

            const modalContent = modal.find('.modal-content');
            modalContent.html(
                '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-3 text-muted">Loading...</p></div>'
            );

            modalContent.load(url, function(response, status) {
                if (status === "error") {
                    modalContent.html(
                        '<div class="alert alert-danger m-4">Failed to load content.</div>');
                    return;
                }
                initFormValidation(modalContent);
            });
        });

        // Clear modal on close
        modal.on('hidden.bs.modal', function() {
            $(this).find('.modal-content').html('');

            // Reload tree and table if changes were made
            if (window.shouldReload) {
                loadTreeWithServices();
                if (serviceTable) {
                    serviceTable.ajax.reload(null, false);
                }
                window.shouldReload = false;
            }
        });

        // Status toggle from table view
        // Replace your existing updateStatus function in service management index.blade.php

        // Status toggle from table view
        window.updateStatus = function(id, url, element) {
            $.ajax({
                url: url,
                type: "POST",
                data: {
                    id: id,
                    _token: csrf
                },
                success: function(res) {
                    toastr.clear();
                    toastr.success(res.message ?? "Status updated successfully");

                    //  Update tooltip text
                    const $label = $(element).closest('label.switch');
                    const isChecked = $(element).is(':checked');

                    if (isChecked) {
                        $label.attr('title', 'Active - Click to Deactivate');
                    } else {
                        $label.attr('title', 'Inactive - Click to Activate');
                    }

                    // Update status badge
                    const $badge = $('.status-badge-' + id);
                    if (isChecked) {
                        $badge.removeClass('bg-danger').addClass('bg-success').text('Active');
                    } else {
                        $badge.removeClass('bg-success').addClass('bg-danger').text('Inactive');
                    }

                    // Reload tree view if active
                    if ($('#tree-view-btn').hasClass('active')) {
                        loadTreeWithServices();
                    }
                },
                error: function() {
                    toastr.error("Something went wrong!");
                    $(element).prop("checked", !$(element).prop("checked"));
                }
            });
        };
    });

    // Function to load tree with categories AND services
    function loadTreeWithServices() {
        // Show loading overlay
        if (!$('#tree-loading-overlay').length) {
            $('#category-tree').prepend(
                '<div id="tree-loading-overlay"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'
            );
        }

        // Load both categories and services
        Promise.all([
            $.ajax({
                url: '{{ route('admin.serviceCategory.getTreeData') }}',
                method: 'GET'
            }),
            $.ajax({
                url: '{{ route('admin.serviceManagement.getTreeData') }}',
                method: 'GET'
            })
        ]).then(function([categories, services]) {
            initializeTree(categories, services);
            setTimeout(function() {
                $('#tree-loading-overlay').fadeOut(300, function() {
                    $(this).remove();
                });
            }, 300);
        }).catch(function(error) {
            console.error('Failed to load tree data:', error);
            toastr.error('Failed to load tree');
            $('#tree-loading-overlay').remove();
        });
    }

    // Function to initialize tree with categories AND services
    function initializeTree(categories, services) {
        var treeData = [];
        var categoryLevels = {};

        function calculateLevel(catId, cats) {
            if (categoryLevels[catId] !== undefined) {
                return categoryLevels[catId];
            }

            var cat = cats.find(c => c.id === catId);
            if (!cat || !cat.parent_id) {
                categoryLevels[catId] = 0;
                return 0;
            }

            var level = calculateLevel(cat.parent_id, cats) + 1;
            categoryLevels[catId] = level;
            return level;
        }

        categories.forEach(function(cat) {
            calculateLevel(cat.id, categories);
        });

        // Identify leaf nodes (categories without children)
        var leafCategories = {};
        categories.forEach(function(cat) {
            var hasChildren = categories.some(c => c.parent_id === cat.id);
            leafCategories[cat.id] = !hasChildren;
        });

        // Add category nodes
        // Replace the initializeTree function in your service management index.blade.php
        // Only showing the relevant part that needs to be changed:

        // Add category nodes
        categories.forEach(function(cat) {
            var statusClass = cat.category_status ? 'bg-success' : 'bg-danger';
            var statusText = cat.category_status ? 'Active' : 'Inactive';

            var level = categoryLevels[cat.id] || 0;
            var fontSize = level === 0 ? '14px' : '14px';
            var fontWeight = level === 0 ? '600' : '500';

            var icon = level === 0 ? '📁 ' : '📄 ';

            var nodeText = '<span style="font-size: ' + fontSize + '; font-weight: ' +
                fontWeight + '; display: inline-block;">' +
                icon + cat.category_name + '</span>' +
                ' <span class="badge rounded-pill ' + statusClass + '">' + statusText + '</span>';

            // ONLY ADD "Add Service" BUTTON IF:
            // 1. This is a LEAF category (no children)
            // 2. Category HAS a parent (parent_id is NOT null)
            if (leafCategories[cat.id] && cat.parent_id !== null) {
                nodeText += '<span class="tree-actions" data-id="' + cat.id + '">' +
                    '<button class="tree-action-btn tree-action-add" data-category-id="' + cat.id +
                    '" data-category-name="' + cat.category_name + '" title="Add Service">' +
                    '<i class="fa-solid fa-plus"></i> Add</button>' +
                    '</span>';
            }

            var node = {
                id: 'cat_' + cat.id,
                text: nodeText,
                type: 'category',
                parent: cat.parent_id ? 'cat_' + cat.parent_id : '#',
                data: cat,
                state: {
                    opened: true
                }
            };

            treeData.push(node);
        });

        // Add service nodes under their categories
        services.forEach(function(service) {
            if (!service.category) return; // Skip services without category

            var statusClass = service.service_status ? 'bg-success' : 'bg-danger';
            var statusText = service.service_status ? 'Active' : 'Inactive';
            var editUrl = '{{ url('admin/service-management/edit') }}/' + service.id;

            var serviceText = '<span style="font-size: 13px; font-weight: 400;">' +
                '⚕️ ' + service.service_name +
                '</span>' +
                ' <span class="badge rounded-pill ' + statusClass + ' ms-2">' + statusText + '</span>' +
                '<span class="tree-actions" data-id="' + service.id + '">' +
                '<button class="tree-action-btn tree-action-edit" data-id="' + service.id +
                '" data-edit-url="' + editUrl + '" title="Edit Service">' +
                '<i class="fa-solid fa-pen-to-square"></i> Edit</button>' +
                '</span>';

            var serviceNode = {
                id: 'service_' + service.id,
                text: serviceText,
                type: 'service',
                parent: 'cat_' + service.category.id,
                data: service
            };

            treeData.push(serviceNode);
        });

        // Use refresh instead of destroy for smooth update
        var existingTree = $.jstree.reference('#category-tree');
        if (existingTree) {
            existingTree.settings.core.data = treeData;
            existingTree.refresh(true, true);

            setTimeout(function() {
                $('.jstree-children').each(function() {
                    var directChildrenCount = $(this).children('.jstree-node').length;
                    if (directChildrenCount === 1) {
                        $(this).addClass('issinglechild');
                    } else {
                        $(this).removeClass('issinglechild');
                    }
                });
            }, 300);

            return;
        }

        // Only create if doesn't exist
        $('#category-tree').jstree({
            'core': {
                'data': treeData,
                'themes': {
                    'responsive': true,
                    'dots': false,
                    'icons': false
                }
            },
            'plugins': ['search'],
            'search': {
                'case_insensitive': true,
                'show_only_matches': true
            }
        }).on('ready.jstree', function() {
            $('#category-tree').jstree('open_all');

            setTimeout(function() {
                $('.jstree-children').each(function() {
                    var directChildrenCount = $(this).children('.jstree-node').length;
                    if (directChildrenCount === 1) {
                        $(this).addClass('issinglechild');
                    } else {
                        $(this).removeClass('issinglechild');
                    }
                });
            }, 100);
        });
    }

    // Function to open edit modal
    function openEditModal(editUrl) {
        const modal = $('#ServiceModal');
        modal.modal('show');

        const modalContent = modal.find('.modal-content');
        modalContent.html(
            '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-3 text-muted">Loading...</p></div>'
        );

        modalContent.load(editUrl, function(response, status) {
            if (status === "error") {
                modalContent.html('<div class="alert alert-danger m-4">Failed to load content.</div>');
                return;
            }
            initFormValidation(modalContent);
        });
    }

    // Function to initialize form validation
    // Add this code inside your initFormValidation function
    // Replace the entire validation setup with this:

    function initFormValidation(modalContent) {
        const form = modalContent.find('form');
        if (!form.length) return;

        $.validator.addMethod("validPrice", function(value, element) {
            if (value.trim() === "") {
                $(element).removeData("priceError");
                return true;
            }

            if (value.endsWith(".")) {
                $(element).removeData("priceError");
                return true;
            }

            if (!/^(?:0|[1-9]\d*)?(?:\.\d+)?$/.test(value)) {
                $(element).data("priceError", "Enter a valid price");
                return false;
            }

            const parts = value.split('.');
            if (parts.length === 2 && parts[1].length > 2) {
                $(element).data("priceError", "Enter a valid price with up to 2 decimal places");
                return false;
            }

            const numValue = parseFloat(value);
            if (numValue <= 0) {
                $(element).data("priceError", "Price must be greater than 0");
                return false;
            }

            $(element).removeData("priceError");
            return true;
        }, function(params, element) {
            return $(element).data("priceError") || "Enter a valid price";
        });

       $.validator.addMethod("validServiceCode", function (value, element) {
                return /^[A-Za-z0-9,\s]+$/.test(value);
            }, "Only letters, numbers, commas and spaces are allowed.");

        // Function to update disabled options based on selections
        function updateDisabledOptions() {
            const excludedItems = $('#excluded_items').val() || [];
            const suggestedItems = $('#suggested_items').val() || [];

            // Reset all options to enabled first
            $('#excluded_items option').prop('disabled', false);
            $('#suggested_items option').prop('disabled', false);

            // Disable excluded items in suggested dropdown
            excludedItems.forEach(function(itemId) {
                $('#suggested_items option[value="' + itemId + '"]').prop('disabled', true);
            });

            // Disable suggested items in excluded dropdown
            suggestedItems.forEach(function(itemId) {
                $('#excluded_items option[value="' + itemId + '"]').prop('disabled', true);
            });

            // Refresh Select2 if you're using it
            if (typeof $.fn.select2 !== 'undefined') {
                $('#excluded_items, #suggested_items').trigger('change.select2');
            }
        }

        form.validate({
            rules: {
                category_id: {
                    required: true
                },
                service_code: {
                    required: true,
                    validServiceCode: true
                },
                service_name: {
                    required: true,
                    minlength: 1,
                    maxlength: 200,
                },
                mbs_price: {
                    required: true,
                    number: true,
                    min: 0.01,
                    maxlength: 10,
                    validPrice: true
                },
                /*ama_price: {
                    required: false,
                    number: true,
                    min: 0.01,
                    maxlength: 10,
                    validPrice: true
                },*/
                description: {
                    required: true,
                    minlength: 2,
                    maxlength: 5000
                }
            },
            messages: {
                category_id: {
                    required: "Please select category"
                },
                service_name: {
                    required: "Please enter service name",
                    minlength: "Service name must be at least 1 character.",
                    maxlength: "Service name must not exceed 200 characters.",
                },
                service_code: {
                    required: "Please enter service code"
                },
                mbs_price: {
                    required: "Please enter MBS price",
                    number: "Only numbers allowed",
                    maxlength: "Price must be under 10 digits",
                    min: "Price must be greater than 0"
                },
                /*ama_price: {
                    required: "Please enter AMA price",
                    number: "Only numbers allowed",
                    maxlength: "Price must be under 10 digits",
                    min: "Price must be greater than 0"
                },*/
                description: {
                    required: "Please enter description",
                    minlength: "Minimum 2 characters required",
                    maxlength: "Maximum 5000 characters allowed"
                }
            },
            errorElement: 'div',
            errorClass: 'invalid-feedback',
            highlight: elm => $(elm).addClass('is-invalid'),
            unhighlight: elm => $(elm).removeClass('is-invalid'),
            submitHandler: function(form) {
                const $form = $(form);

                $.ajax({
                    url: $form.attr('action'),
                    method: $form.attr('method') || 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        toastr.success(res.message || 'Saved!');
                        $('#ServiceModal').modal('hide');
                        window.shouldReload = true;
                    },
                    error: function(xhr) {
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            toastr.error(xhr.responseJSON.message);
                        } else {
                            toastr.error('Something went wrong!');
                        }
                    }
                });
                return false;
            }
        });

        // Initialize disabled options on load (for edit mode)
        setTimeout(function() {
            updateDisabledOptions();
        }, 100);

        // Prevent dropdown from scrolling to top when selecting items
        $('#excluded_items, #suggested_items').on('mousedown', function(e) {
            e.preventDefault();
            var select = this;
            var scroll = select.scrollTop;

            var option = e.target;
            if (option.nodeName === 'OPTION') {
                // Don't allow selection if disabled
                if (option.disabled) {
                    return false;
                }

                option.selected = !option.selected;

                // Trigger change event
                $(select).trigger('change');

                // Restore scroll position
                setTimeout(function() {
                    select.scrollTop = scroll;
                }, 0);

                return false;
            }
        });

        // Update disabled options when selection changes
        $('#excluded_items, #suggested_items').on('change', function() {
            updateDisabledOptions();
        });
    }


    // Replace your existing delete handler with this corrected version:

    $(document).on('click', '.delete-service-btn', function(e) {
        e.preventDefault();

        const serviceId = $(this).data('id');
        const serviceName = $(this).data('name');
        const deleteUrl = $(this).data('delete-url');

        Swal.fire({
            title: 'Are you sure?',
            html: `Do you want to delete the service<br><strong>"${serviceName}"</strong>?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'No, cancel',
            reverseButtons: true,
            customClass: {
                confirmButton: 'btn btn-danger me-2',
                cancelButton: 'btn btn-secondary'
            },
            buttonsStyling: true
        }).then((result) => {

            if (!result.isConfirmed) return;

            // show loader
            Swal.fire({
                title: 'Deleting...',
                text: 'Please wait',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            $.ajax({
                url: deleteUrl,
                type: 'DELETE',
                data: {
                    _token: csrf
                },

                success: function(response) {

                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: response?.message ||
                            'Service has been deleted successfully.',
                        timer: 1200,
                        showConfirmButton: false
                    });

                    // reload after swal closes
                    setTimeout(() => {

                        // reload tree view if active
                        if ($('#tree-view-btn').hasClass('active') &&
                            typeof loadTreeWithServices === 'function') {
                            loadTreeWithServices();
                        }

                        // FIXED: Use correct DataTable selector
                        if ($.fn.DataTable.isDataTable('.datatable-ajax')) {
                            $('.datatable-ajax')
                                .DataTable()
                                .ajax
                                .reload(null, false); // keep current page
                        }

                    }, 500);
                },

                error: function(xhr) {

                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: xhr?.responseJSON?.message ||
                            'Failed to delete service. Please try again.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                }
            });
        });
    });
</script>
@endpush
