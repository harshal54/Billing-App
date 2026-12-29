var ServiceManagement = function () {

    return {

        init: function () {
            ServiceManagement.initDataTable();
            ServiceManagement.handleViewToggle();
            ServiceManagement.loadServiceTree();
            ServiceManagement.handleServiceModal();
        },

        initDataTable: function () {
            // Initialize DataTable and store instance
            this.table = $('.datatable-ajax').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ordering: false,
                ajax: {
                    url: $('.datatable-ajax').data('ajax-url'),
                    data: function(d) {
                        d.keyword = $('#search-keyword').val();
                        d.status = $('#status').val();
                        d.category_id = $('#category').val();
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'service_name' },
                    { data: 'service_code' },
                    { data: 'category' },
                    { data: 'mbs_price' },
                    { data: 'ama_price' },
                    { data: 'service_status' },
                    { data: 'action', orderable: false, searchable: false },
                ]
            });

            // Search and reset
            $("#search-btn").click(() => this.table.draw());
            $("#reset-btn").click(() => {
                $('#search-keyword').val('');
                $('#status').val('');
                $('#category').val('');
                this.table.draw();
            });

            // Force reload when modal closes
            $('#ServiceModal').on('hidden.bs.modal', () => {
                if (window.shouldReloadTable) {
                    this.table.ajax.reload(null, false);
                    window.shouldReloadTable = false;
                }
            });

            // Toggle Status
            window.updateStatus = function(id, url, element) {
                toastr.clear();
                $.ajax({
                    url: url,
                    type: "POST",
                    data: {
                        id: id,
                        _token: csrf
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
        },

        handleViewToggle: function() {
            $('#tree-view-btn').on('click', function() {
                $(this).addClass('active').siblings().removeClass('active');
                $('#tree-view-container').fadeIn(300);
                $('#table-view-container').fadeOut(300);
                $('#tree-search-wrapper').fadeIn(300);
            });

            $('#table-view-btn').on('click', function() {
                $(this).addClass('active').siblings().removeClass('active');
                $('#tree-view-container').fadeOut(300);
                $('#table-view-container').fadeIn(300);
                $('#tree-search-wrapper').fadeOut(300);
                if (ServiceManagement.table) {
                    setTimeout(() => ServiceManagement.table.ajax.reload(null, false), 300);
                }
            });

            // Tree search functionality
            let searchTimeout = null;
            $('#tree-search').on('keyup', function() {
                if (searchTimeout) clearTimeout(searchTimeout);
                const searchText = $(this).val();
                searchTimeout = setTimeout(function() {
                    $('#service-tree').jstree('search', searchText);
                }, 250);
            });
        },

        loadServiceTree: function() {
            // Show loading overlay
            if (!$('#tree-loading-overlay').length) {
                $('#service-tree').prepend(
                    '<div id="tree-loading-overlay"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'
                );
            }

            $.ajax({
                url: window.location.origin + '/admin/service-management/get-tree-data',
                method: 'GET',
                success: function(data) {
                    ServiceManagement.initializeTree(data);
                    setTimeout(function() {
                        $('#tree-loading-overlay').fadeOut(300, function() {
                            $(this).remove();
                        });
                    }, 300);
                },
                error: function(xhr, status, error) {
                    console.error('Failed to load tree data:', error);
                    toastr.error('Failed to load service tree');
                    $('#tree-loading-overlay').remove();
                }
            });
        },

        initializeTree: function(services) {
            var treeData = [];
            var servicesByCategory = {};

            // Group services by category
            services.forEach(function(service) {
                var categoryId = service.category ? service.category.id : 0;
                var categoryName = service.category ? service.category.category_name : 'Uncategorized';

                if (!servicesByCategory[categoryId]) {
                    servicesByCategory[categoryId] = {
                        category: service.category,
                        services: []
                    };
                }
                servicesByCategory[categoryId].services.push(service);
            });

            // Build tree structure
            Object.keys(servicesByCategory).forEach(function(categoryId) {
                var group = servicesByCategory[categoryId];
                var category = group.category;

                // Add category node
                var categoryNode = {
                    id: 'cat_' + categoryId,
                    text: '<span style="font-weight: 600; font-size: 14px;">📁 ' +
                          (category ? category.category_name : 'Uncategorized') +
                          '</span>',
                    type: 'category',
                    parent: '#',
                    state: { opened: true }
                };
                treeData.push(categoryNode);

                // Add service nodes under category
                group.services.forEach(function(service) {
                    var statusClass = service.service_status ? 'bg-success' : 'bg-danger';
                    var statusText = service.service_status ? 'Active' : 'Inactive';
                    var editUrl = window.location.origin + '/admin/service-management/edit/' + service.id;

                    var serviceText = '<span style="font-size: 14px; font-weight: 500;">' +
                        '📄 ' + service.service_name +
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
                        parent: 'cat_' + categoryId,
                        data: service
                    };
                    treeData.push(serviceNode);
                });
            });

            // Use refresh instead of destroy for smooth update
            var existingTree = $.jstree.reference('#service-tree');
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
            $('#service-tree').jstree({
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
                $('#service-tree').jstree('open_all');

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

            // Handle Edit Button Click in Tree
            $(document).on('click', '.tree-action-edit', function(e) {
                e.stopPropagation();
                const editUrl = $(this).data('edit-url');
                ServiceManagement.openEditModal(editUrl);
            });
        },

        openEditModal: function(editUrl) {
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
                ServiceManagement.initFormValidation(modalContent);
            });
        },

        handleServiceModal: function () {
            const modal = $('#ServiceModal');
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            modal.on('show.bs.modal', function (e) {
                const trigger = $(e.relatedTarget);
                const url = trigger.data('add-service-url') || trigger.data('edit-url');

                if (!url) return;

                const modalContent = modal.find('.modal-content');
                modalContent.html('<p class="text-muted p-5">Loading...</p>');

                modalContent.load(url, function (response, status) {
                    if (status === "error") {
                        modalContent.html('<p class="text-danger p-5">Failed to load content.</p>');
                        return;
                    }
                    ServiceManagement.initFormValidation(modalContent);
                });
            });

            // Clear modal on close
            modal.on('hidden.bs.modal', function() {
                $(this).find('.modal-content').html('');

                // Reload tree if changes were made
                if (window.shouldReloadTree) {
                    ServiceManagement.loadServiceTree();
                    window.shouldReloadTree = false;
                }
            });
        },

        initFormValidation: function(modalContent) {
            const form = modalContent.find('form');
            if (!form.length) return;

            $.validator.addMethod("validPrice", function (value, element) {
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


            $.validator.addMethod("noDuplicateItems", function(value, element) {
                const excludedItems = $('#excluded_items').val() || [];
                const suggestedItems = $('#suggested_items').val() || [];
                const duplicates = excludedItems.filter(item => suggestedItems.includes(item));
                return duplicates.length === 0;
            }, "A service cannot be both excluded and suggested");

            form.validate({
                rules: {
                    category_id: { required: true },
                    service_code: { required: true, validServiceCode: true },
                    service_name: {
                        required: true,
                        minlength: 1,
                        maxlength: 50,
                        remote: {
                            url: $("#addServiceForm").data("check-name"),
                            type: 'POST',
                            data: { _token: csrf }
                        }
                    },
                    mbs_price: { required: true, number: true, min: 0.01, maxlength: 10, validPrice: true },
                    ama_price: { required: true, number: true, min: 0.01, maxlength: 10, validPrice: true },
                    description: { required: true, minlength: 2, maxlength: 255 },
                    'excluded_items[]': { noDuplicateItems: true },
                    'suggested_items[]': { noDuplicateItems: true }
                },
                messages: {
                    category_id: { required: "Please select category" },
                    service_name: {
                        required: "Please enter service name",
                        minlength: "Service name must be at least 1 character.",
                        maxlength: "Service name must not exceed 50 characters.",
                        remote: "Service name already exists."
                    },
                    service_code: { required: "Please enter service code" },
                    mbs_price: {
                        required: "Please enter MBS price",
                        number: "Only numbers allowed",
                        maxlength: "Price must be under 10 digits",
                        min: "Price must be greater than 0"
                    },
                    ama_price: {
                        required: "Please enter AMA price",
                        number: "Only numbers allowed",
                        maxlength: "Price must be under 10 digits",
                        min: "Price must be greater than 0"
                    },
                    description: {
                        required: "Please enter description",
                        minlength: "Minimum 2 characters required",
                        maxlength: "Maximum 255 characters allowed"
                    },
                    'excluded_items[]': { noDuplicateItems: "A service cannot be both excluded and suggested" },
                    'suggested_items[]': { noDuplicateItems: "A service cannot be both excluded and suggested" }
                },
                errorElement: 'div',
                errorClass: 'invalid-feedback',
                highlight: elm => $(elm).addClass('is-invalid'),
                unhighlight: elm => $(elm).removeClass('is-invalid'),
                submitHandler: function (form) {
                    const $form = $(form);

                    // Manual duplicate check
                    const excludedItems = $('#excluded_items').val() || [];
                    const suggestedItems = $('#suggested_items').val() || [];
                    const duplicates = excludedItems.filter(item => suggestedItems.includes(item));

                    if (duplicates.length > 0) {
                        toastr.error('A service cannot be both excluded and suggested. Please remove duplicates.');
                        $('#excluded_items, #suggested_items').addClass('is-invalid');
                        return false;
                    }

                    $.ajax({
                        url: $form.attr('action'),
                        method: $form.attr('method') || 'POST',
                        data: new FormData(form),
                        processData: false,
                        contentType: false,
                        success: function (res) {
                            toastr.success(res.message || 'Saved!');
                            modal.modal('hide');
                            window.shouldReloadTable = true;
                            window.shouldReloadTree = true;
                        }
                    });
                    return false;
                }
            });

            // Trigger validation on change
            $('#excluded_items, #suggested_items').on('change', function() {
                $(this).removeClass('is-invalid').next('.invalid-feedback').remove();
                $('#excluded_items').valid();
                $('#suggested_items').valid();
            });
        }

    };

}();

$(document).ready(function() {
    ServiceManagement.init();
});
