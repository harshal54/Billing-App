var Service = function () {

    return {

        init: function () {
            Service.initDataTable();
            Service.handleAddServiceModal();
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

        handleAddServiceModal: function () {

      
            const modal = $('#ServiceModal');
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
                            if (this.width !== 150 || this.height !== 150) {
                                
                                $('<label class="invalid-feedback d-block mt-1">Image must be exactly 150 x 150 px!</label>')
                                            .insertAfter('#icon');
                                e.target.value = ""; // Reset file input
                                previewContainer.hide();
                                previewImg.attr('src', '');
                                return;
                            }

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

               $.validator.addMethod("validPrice", function (value, element) {
                    if (value.endsWith(".")) {
                        return true;
                    }                    
                    return /^\d+(\.\d+)?$/.test(value);
                    
                }, "Enter a valid price");


                    // Reinitialize jQuery Validation after loading
                    form.validate({
                          rules: {
                                category_id: {
                                    required: true
                                },
                                service_code: {
                                    required: true,                                    
                                },
                                service_name: {
                                    required: true,
                                    minlength: 1,
                                    maxlength: 50,
                                    remote: {
                                        url: $("#addServiceForm").data("check-name"),
                                        type: 'POST',
                                        data: {
                                            _token: csrf
                                        }
                                    }
                                },
                               mbs_price: {                                     
                                    required: true,
                                    number: true,
                                    min: 0.01,
                                    maxlength: 6,
                                    validPrice: true                                
                                },
                                ama_price: {
                                    required: true,
                                    number: true,
                                    min: 0.01,
                                    maxlength: 6,
                                    validPrice: true  
                                },
                                description: {
                                    required: true,
                                    minlength: 2,
                                    maxlength: 255
                                },
                                // excluded_items: {
                                //     required: true
                                // },
                                // suggested_items: {
                                //     required: true
                                // }
                            },
                            messages: {
                                category_id: {
                                    required: "Please select category"
                                },
                                service_name: {
                                    required: "Please enter service name",
                                    minlength: "Service name must be at least 1 character.",
                                    maxlength: "Service name must not exceed 50 characters.",
                                    remote: "Service name already exists."
                                },
                                service_code: {
                                    required: "Please enter service code",                                    
                                },
                                mbs_price: {
                                    required: "Please enter MBS price",
                                    number: "Only numbers allowed",
                                    maxlength: "Price must be under 6 digits",
                                    min: "Price must be greater than 0"

                                },
                                ama_price: {
                                    required: "Please enter AMA price",
                                    number: "Only numbers allowed",
                                    maxlength: "Price must be under 6 digits",
                                    min: "Price must be greater than 0"
                                },
                                description: {
                                    required: "Please enter description",
                                    minlength: "Minimum 2 characters required",
                                    maxlength: "Maximum 255 characters allowed"
                                },
                                // excluded_items: {
                                //     required: "Please select excluded items"
                                // },
                                // suggested_items: {
                                //     required: "Please select suggested items"
                                // }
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
                                    setTimeout(() => location.reload(), 400);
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

Service.init();