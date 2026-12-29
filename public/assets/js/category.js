var Category = function () {

    return {

        init: function () {
            Category.initDataTable();
            Category.handleAddCategoryModal();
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
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false },
                    { data: 'category_name' },
                    { data: 'parent_name' },
                    { data: 'status' },
                    { data: 'action', orderable: false, searchable: false },
                ]
            });

            // Search and reset
            $("#search-btn").click(() => this.table.draw());
            $("#reset-btn").click(() => {
                $('#search-keyword').val('');
                $('#status').val('');
                this.table.draw();
            });

            // Force reload when modal closes
            $('#CategoryModal').on('hidden.bs.modal', () => {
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
                        // No need to reload - toggle already happened in UI
                    },
                    error: function() {
                        toastr.error("Something went wrong!");
                        // Revert toggle on error
                        $(element).prop("checked", !$(element).prop("checked"));
                    }
                });
            }
        },

        handleAddCategoryModal: function () {

      
            const modal = $('#CategoryModal');
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            modal.on('show.bs.modal', function (e) {

                const trigger = $(e.relatedTarget);                


                // Check which button opened the modal
                const url = trigger.data('add-category-url') || trigger.data('edit-url');

                if (!url) {
                    console.error("No URL found for modal load");
                    return;
                }

                const modalContent = modal.find('.modal-content');
                modalContent.html('<p class="text-muted p-5">Loading...</p>');

                modalContent.load(url, function (response, status) {
                    if (status === "error") {
                        modalContent.html('<p class="text-danger p-5">Failed to load content.</p>');
                        return;
                    }

                    const form = modalContent.find('form');
                    const hasIcon = form.find('#previewImage').attr('src') !== "";
                    
                    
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

                        const img = new Image();
                        img.src = URL.createObjectURL(file);

                        img.onload = function () {
                           
                            previewContainer.show();
                            const reader = new FileReader();
                            reader.onload = function(event) {
                                previewImg.attr('src', event.target.result);
                            };
                            reader.readAsDataURL(file);
                        };
                    });


                    form.find('#parent_id').on('change', function() {
                        const selectedParentId = $(this).val();
                         if (selectedParentId) {                            
                            $('.icon-wrapper').hide();                       
                        } else {                            
                            $('.icon-wrapper').show();                       
                        }
                    });

                    
                    modal.find("#categoty_name").on("input blur", function () {
                        let val = $(this).val();
                        

                        // 1. Remove leading/trailing + multiple spaces
                        val = val.replace(/\s+/g, " ").trim();

                        // 2. Only letters + space allowed (change regex if you want letters+numbers)
                        let regex = /^[A-Za-z ]*$/; // only letters and spaces
                        if (!regex.test(val)) {
                            $(".error-name").text("Please enter a valid name.");
                        } else {
                            $(".error-name").text("");
                        }

                        // 3. Capitalization (Sentence case)
                        val = val.toLowerCase().replace(/(^\w|\s\w)/g, m => m.toUpperCase());

                        // 4. Update input value
                        $(this).val(val);
                    });

                    // Reinitialize jQuery Validation after loading
                    form.validate({
                        rules: {
                            category_name: {
                                required: true,
                                minlength: 2,
                                maxlength: 50,
                                remote: {
                                        url: form.data("check-name"),
                                        type: 'POST',
                                        data: {
                                            _token: function () {
                                                return csrf;
                                            }
                                        }
                                    }
                            },                            
                        },
                        messages: {
                           category_name: {
                                    required: "Please enter category name",
                                    minlength: "Category name must be at least 1 character.",
                                    maxlength: "Category name must not exceed 50 characters.",
                                    remote: "Category name is already taken."                        
                            },                                                         
                        },
                        errorElement: 'div',
                        errorClass: 'invalid-feedback',
                        highlight: elm => $(elm).addClass('is-invalid'),
                        unhighlight: elm => $(elm).removeClass('is-invalid'),
                        submitHandler: function (form) {
                            const $form = $(form);

                            $.ajax({
                                url: $form.attr('action'),
                                method: $form.attr('method') || 'POST',
                                data: new FormData(form),
                                processData: false,
                                contentType: false,
                                success: function (res) {
                                    toastr.success(res.message || 'Saved!');
                                    modal.modal('hide');
                                    // setTimeout(() => location.reload(), 400);
                                    window.shouldReloadTable = true;
                                }
                            });
                            return false;
                        }
                    });
                });
            });

        }

    };

}();

Category.init();