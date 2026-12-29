@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Categories Management')

<div class="container-fluid pt-4 pb-4">
    <div class="page-content-wrapper">

        <!-- Header Section -->
        <div class="page-title-row justify-content-between">
            <div>
                <h4 class="mb-1 ms-0">Category Management</h4>
                {{-- <p class="text-muted mb-0">Manage your service categories in tree or table view</p> --}}
            </div>
            <button class="btn  mb-2" data-bs-toggle="modal" id="add-category-btn"
                data-add-category-url="{{ route('admin.serviceCategory.add') }}" data-bs-target="#CategoryModal">
                Add New Category
            </button>
        </div>

        <!-- Main Content Card -->
        <div class="cardtypebox white-body-card ">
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
                                placeholder="Search with category name">
                            <i class="fa-solid fa-magnifying-glass position-absolute search-iconinput"></i>
                        </div>

                        <select id="status" class="form-select w-auto ">
                            <option value="">Select Category Status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>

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
                        <table class="table table-hover datatable-ajax"
                            data-ajax-url="{{ route('admin.serviceCategory.datatable') }}" style="width:100%">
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
    </div>
</div>

<!-- Modal Container -->
<div class="modal fade" id="CategoryModal" tabindex="-1">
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

    var categoryTable = null;
    $(document).ready(function() {

        // Initialize DataTable
        if ($('.datatable-ajax').length > 0) {
            categoryTable = $('.datatable-ajax').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ordering: false,
                ajax: {
                    url: '{{ route('admin.serviceCategory.datatable') }}',
                    data: function(d) {
                        d.keyword = $('#search-keyword').val();
                        d.status = $('#status').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'category_name'
                    },
                    {
                        data: 'parent_name'
                    },
                    {
                        data: 'status'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            $("#search-btn").click(() => categoryTable.draw());
            $("#reset-btn").click(() => {
                $('#search-keyword').val('');
                $('#status').val('');
                categoryTable.draw();
            });
        }

        // View Toggle Handlers
        // FIXED View Toggle Handlers
        $('#tree-view-btn').on('click', function() {
            $(this).addClass('active').siblings().removeClass('active');
            $('#tree-view-container').fadeIn(300);
            $('#table-view-container').fadeOut(300);
        });

        $('#table-view-btn').on('click', function() {
            $(this).addClass('active').siblings().removeClass('active');
            $('#tree-view-container').fadeOut(300);
            $('#table-view-container').fadeIn(300, function() {
                // ⭐ CRITICAL FIX: Adjust columns after fadeIn completes
                if (categoryTable) {
                    categoryTable.columns.adjust().draw(false);
                }
            });
        });
        // Load and Initialize Tree
        loadCategoryTree();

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

        // Handle Add Button Click in Tree
        $(document).on('click', '.tree-action-add', function(e) {
            e.stopPropagation();
            const parentId = $(this).data('parent-id');
            const parentName = $(this).data('parent-name');

            const modal = $('#CategoryModal');
            modal.modal('show');

            const modalContent = modal.find('.modal-content');
            modalContent.html(
                '<div class="p-5 text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-3 text-muted">Loading...</p></div>'
            );

            const addUrl = '{{ route('admin.serviceCategory.add') }}';

            modalContent.load(addUrl, function(response, status) {
                if (status === "error") {
                    modalContent.html(
                        '<div class="alert alert-danger m-4">Failed to load content.</div>');
                    return;
                }

                setTimeout(function() {
                    $('#parent_id').val(parentId).trigger('change');
                    modal.find('.modal-title').html(
                        '<i class="bi bi-folder-plus me-2"></i> Add category under "' +
                        parentName + '"'
                    );
                }, 100);

                initFormValidation(modalContent);
            });
        });

        // Handle Edit Button Click in Tree
        $(document).on('click', '.tree-action-edit', function(e) {
            e.stopPropagation();
            const editUrl = $(this).data('edit-url');
            openEditModal(editUrl);
        });

        // Handle Add Category Modal
        const modal = $('#CategoryModal');
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        modal.on('show.bs.modal', function(e) {
            const trigger = $(e.relatedTarget);
            const url = trigger.data('add-category-url') || trigger.data('edit-url');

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
        });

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

                    // Update tooltip text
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
                        loadCategoryTree();
                    }
                },
                error: function() {
                    toastr.error("Something went wrong!");
                    $(element).prop("checked", !$(element).prop("checked"));
                }
            });
        };
    });

    // Function to load category tree
    function loadCategoryTree() {
        console.log('loadCategoryTree called'); // Debug

        // Show loading overlay
        if (!$('#tree-loading-overlay').length) {
            $('#category-tree').prepend(
                '<div id="tree-loading-overlay"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'
            );
        }

        $.ajax({
            url: '{{ route('admin.serviceCategory.getTreeData') }}',
            method: 'GET',
            cache: false,
            data: {
                _t: new Date().getTime() // Cache buster
            },
            success: function(data) {
                console.log('Tree data received:', data); //  Debug
                console.log('Total categories:', data.length); // Debug

                initializeTree(data);

                // Remove overlay
                setTimeout(function() {
                    $('#tree-loading-overlay').fadeOut(300, function() {
                        $(this).remove();
                    });
                }, 300);
            },
            error: function(xhr, status, error) {
                console.error('Failed to load tree data:', error);
                console.error('Response:', xhr.responseText);
                toastr.error('Failed to load category tree');
                $('#tree-loading-overlay').remove();
            }
        });
    }

    // Function to initialize tree
    // Function to initialize tree
    // Replace your initializeTree function with this improved version:
    function initializeTree(categories) {
        console.log('initializeTree called with', categories.length, 'categories'); //Debug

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

        categories.forEach(function(cat) {
            var statusClass = cat.category_status ? 'bg-success' : 'bg-danger';
            var statusText = cat.category_status ? 'Active' : 'Inactive';
            var editUrl = '{{ url('admin/service-category/edit') }}/' + cat.id;

            var level = categoryLevels[cat.id] || 0;
            var fontSize = level === 0 ? '14px' : '14px';
            var fontWeight = level === 0 ? '600' : '500';

            var icon = '';
            if (level === 0) {
                icon = '📁 ';
            } else if (level === 1) {
                icon = '📄 ';
            } else {
                icon = '📄 ';
            }

            var nodeText = '<span style="font-size: ' + fontSize + '; font-weight: ' +
                fontWeight + '; display: inline-block;">' +
                icon + cat.category_name + '</span>' +
                ' <span class="badge rounded-pill ' + statusClass + '">' + statusText + '</span>' +
                '<span class="tree-actions" data-id="' + cat.id + '">';

            //  ONLY show "Add" button if category does NOT have services
            if (!cat.has_services) {
                nodeText += '<button class="tree-action-btn tree-action-add" data-parent-id="' + cat.id +
                    '" data-parent-name="' + cat.category_name + '" title="Add Subcategory">' +
                    '<i class="fa-solid fa-plus"></i> Add</button>';
            }

            // Always show Edit button
            nodeText += '<button class="tree-action-btn tree-action-edit" data-id="' + cat.id +
                '" data-edit-url="' + editUrl + '" title="Edit Category">' +
                '<i class="fa-solid fa-pen-to-square"></i> Edit</button>' +
                '</span>';

            var node = {
                id: 'cat_' + cat.id,
                text: nodeText,
                type: cat.parent_id ? 'child' : 'parent',
                parent: cat.parent_id ? 'cat_' + cat.parent_id : '#',
                data: cat,
                state: {
                    opened: true
                }
            };

            treeData.push(node);
        });

        console.log('TreeData prepared:', treeData.length, 'nodes'); // Debug

        // Check if tree exists
        var existingTree = $.jstree.reference('#category-tree');

        if (existingTree) {
            console.log('🗑️ Destroying existing tree'); //  Debug
            existingTree.destroy(true);

            setTimeout(function() {
                console.log('Creating new tree after destroy'); //  Debug
                createTree(treeData);
            }, 50);
        } else {
            console.log('Creating fresh tree'); //  Debug
            createTree(treeData);
        }
    }

    // Separate function to create the tree
    function createTree(treeData) {
        console.log('createTree called'); // Debug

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
            console.log('Tree ready'); //  Debug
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
        const modal = $('#CategoryModal');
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
    // Replace your initFormValidation function in the category index with this:

    function initFormValidation(modalContent) {
        const form = modalContent.find('form');
        if (!form.length) return;

        form.find('#icon').off('change').on('change', function(e) {
            const file = e.target.files[0];
            const previewContainer = form.find('#iconPreview');
            const previewImg = form.find('#previewImage');
            $(this).next("label.invalid-feedback").remove();

            if (!file) {
                previewContainer.hide();
                previewImg.attr('src', '');
                return;
            }

            const allowedTypes = ['image/jpeg', 'image/png', 'image/svg+xml', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                $('<label class="invalid-feedback d-block mt-1">Please upload valid image file</label>')
                    .insertAfter('#icon');
                e.target.value = "";
                previewContainer.hide();
                previewImg.attr('src', '');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(event) {
                previewImg.attr('src', event.target.result);
                previewContainer.show();
            };
            reader.readAsDataURL(file);
        });

        // Handle parent category change - show/hide icon field and update validation
        form.find('#parent_id').on('change', function() {
            const selectedParentId = $(this).val();
            const iconField = form.find('#icon');
            const iconWrapper = form.find('.icon-wrapper');

            if (selectedParentId) {
                // Parent selected - hide icon field and remove required validation
                iconWrapper.hide();
                iconField.rules('remove', 'required');
                iconField.removeClass('is-invalid');
                iconField.next('.invalid-feedback').remove();
            } else {
                // No parent - show icon field and add required validation
                iconWrapper.show();

                // For edit form, only require icon if no existing icon
                const isEditForm = form.attr('id') === 'editCategoryForm';
                const hasExistingIcon = form.find('#previewImage').attr('src') &&
                    !form.find('#previewImage').attr('src').includes('logo.png');

                if (!isEditForm || !hasExistingIcon) {
                    iconField.rules('add', {
                        required: false,
                        messages: {
                            required: "Please upload category icon"
                        }
                    });
                }
            }
        });

        form.find("#category_name").on("input blur", function() {
            let val = $(this).val();
            let regex = /^[A-Za-z0-9\s\-\_]+$/;

            if (val && !regex.test(val)) {
                $(".error-name").text("Please enter a valid name (letters, numbers, spaces allowed).");
                return;
            } else {
                $(".error-name").text("");
            }

            val = val.replace(/\s+/g, " ");
            val = val.toLowerCase().replace(/(^\w|\s\w)/g, m => m.toUpperCase());
            $(this).val(val);
        });

        // Determine if icon is required based on form type and existing icon
        const isEditForm = form.attr('id') === 'editCategoryForm';
        const hasExistingIcon = form.find('#previewImage').attr('src') &&
            !form.find('#previewImage').attr('src').includes('logo.png');
        const parentSelected = form.find('#parent_id').val();

        // Icon is required if: (Add form OR Edit form without existing icon) AND no parent selected
        const iconRequired = (!isEditForm || !hasExistingIcon) && !parentSelected;

        form.validate({
            rules: {
                category_name: {
                    required: true,
                    minlength: 2,
                    maxlength: 50,
                },
                icon: {
                    required: iconRequired
                }
            },
            messages: {
                category_name: {
                    required: "Please enter category name",
                    minlength: "Category name must be at least 2 characters.",
                    maxlength: "Category name must not exceed 50 characters.",
                },
                icon: {
                    required: "Please upload category icon"
                }
            },
            errorElement: 'div',
            errorClass: 'invalid-feedback',
            highlight: elm => $(elm).addClass('is-invalid'),
            unhighlight: elm => $(elm).removeClass('is-invalid'),
            // Replace the submitHandler in your initFormValidation function with this:

            submitHandler: function(form) {
                const $form = $(form);
                const modal = $('#CategoryModal');

                // Show loading on submit button
                const submitBtn = $form.find('button[type="submit"]');
                const originalBtnHtml = submitBtn.html();
                submitBtn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-2"></span>Saving...'
                );

                $.ajax({
                    url: $form.attr('action'),
                    method: $form.attr('method') || 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        // Reset button
                        submitBtn.prop('disabled', false).html(originalBtnHtml);

                        // Show success
                        toastr.success(res.message || 'Saved!');

                        // Close modal
                        modal.modal('hide');

                        // **IMMEDIATE TABLE RELOAD**
                        setTimeout(function() {
                            // Reload based on current view
                            if ($('#table-view-btn').hasClass('active')) {
                                console.log('🔄 Force reloading DataTable...');

                                // Clear any cached data
                                if (categoryTable) {
                                    // Clear DataTable cache and reload
                                    categoryTable.clear().draw();
                                    categoryTable.ajax.reload(null, false);
                                }
                            } else {
                                // Reload tree view
                                loadCategoryTree();
                            }
                        }, 500); // Small delay to ensure modal is closed
                    },
                    error: function(xhr) {
                        submitBtn.prop('disabled', false).html(originalBtnHtml);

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

        // Trigger initial check for icon field visibility and validation
        form.find('#parent_id').trigger('change');
    }


    $(document).on('click', '.delete-service-btn', function(e) {
        e.preventDefault();

        const categoryId = $(this).data('id');
        const deleteUrl = '{{ url('admin/service-category/delete') }}/' + categoryId;

        Swal.fire({
            title: 'Are you sure?',
            html: 'Do you want to delete this category?<br><small class="text-muted">Note: Categories with subcategories or services cannot be deleted.</small>',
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

            // Show loader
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
                            'Category has been deleted successfully.',
                        timer: 1500,
                        showConfirmButton: false
                    });

                    // Reload after swal closes
                    setTimeout(() => {

                        // Reload tree view if active
                        if ($('#tree-view-btn').hasClass('active')) {
                            console.log('Reloading tree view...');
                            loadCategoryTree();
                        }

                        // Reload datatable if in table view
                        if ($('#table-view-btn').hasClass('active') &&
                            categoryTable) {
                            console.log('Reloading DataTable...');
                            categoryTable.ajax.reload(null, false);
                        }

                    }, 500);
                },

                error: function(xhr) {
                    let errorMessage = 'Failed to delete category. Please try again.';

                    // Check for validation errors (422)
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON
                        .message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Cannot Delete!',
                        html: errorMessage,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#3085d6'
                    });
                }
            });
        });
    });
</script>
@endpush
