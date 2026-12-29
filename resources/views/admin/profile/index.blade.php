@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Profile')

<div class="container-fluid pt-3 bg children-detail">
    <div class="page-content-wrapper">
        <div class="bg-white-container ms-2 mt-3">
            <div class="container d-flex justify-content-center mt-4">
                <div class="card shadow-sm" style="border-radius: 10px; width: 700px;">
                    <div class="card-header text-white p-3 text-center" style="border-radius: 10px 10px 0 0;">
                        <h5 class="mb-0">Edit Profile</h5>
                    </div>
                    <div class="card-body">

                        <form id="profileForm" enctype="multipart/form-data">
                            @csrf
                            <div class="row">

                                <div class="col-md-4 user-im text-center position-relative">
                                    @php
                                    @endphp
                                    <div id="profileImageContainer" style="width: 150px; height: 150px; margin: 0 auto; overflow: hidden; border-radius: 50%; border: 2px solid #ddd;">
                                        <img id="previewImage" src="{{ get_avatar($currentUserInfo->profile_photo) }}"
                                            alt="img" style="width: 100%; height: 100%; object-fit: cover;">
                                        <input type="file" name="profile_photo" id="profile_photo" class="d-none"
                                            accept="image/*">
                                        <label for="profile_photo" class="edit-icon">
                                            <i class="fa fa-pencil"></i>
                                        </label>
                                    </div>
                                    <div class="text-danger error-profile_photo mt-2"></div>
                                </div>

                                <div class="col-md-8 user-detail">
                                    <div class="ms-3">

                                        <div class="mb-3">
                                            <label class="form-label" style="font-weight: 600; font-size: 14px;">Email
                                                Address <span class="text-danger">*</span></label>
                                            <input type="email" class="form-control bg-light"
                                                value="{{ $currentUserInfo->email ?? '-' }}" readonly>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" style="font-weight: 600; font-size: 14px;">Full
                                                Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="name"
                                                value="{{ $currentUserInfo->first_name }}" placeholder="Enter full name"
                                                id="first-name" maxlength="50">
                                            <div class="text-danger error-name"></div>
                                        </div>
                                    </div>

                                    <div class="ms-3 mt-3">
                                        <button type="submit" class="btn me-3">Update Profile</button>
                                        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary"><i
                                                class="bi bi-x-circle"></i> Cancel</a>
                                    </div>
                                </div>

                            </div>
                        </form>

                        <div id="responseMessage" class="mt-3"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $(function() {

        // Preview image on file select with size validation
        $("#profile_photo").change(function() {
            let file = this.files[0];

            if (file) {
                let fileType = file.type;
                let validTypes = ["image/jpeg", "image/jpg", "image/png"];
                let maxSize = 2 * 1024 * 1024; // 2MB in bytes

                // Check file type
                if ($.inArray(fileType, validTypes) < 0) {
                    $(".error-profile_photo").text("Only JPG, JPEG, and PNG files are allowed.");
                    $(this).val(""); // reset file input
                    $("#previewImage").attr("src", "{{ get_avatar($currentUserInfo->profile_photo) }}");
                    return false;
                }

                // Check file size
                if (file.size > maxSize) {
                    $(".error-profile_photo").text("Image size must not exceed 2MB.");
                    $(this).val(""); // reset file input
                    $("#previewImage").attr("src", "{{ get_avatar($currentUserInfo->profile_photo) }}");
                    return false;
                }

                // Clear error and show preview
                $(".error-profile_photo").text("");
                let reader = new FileReader();
                reader.onload = (e) => {
                    $("#previewImage").attr("src", e.target.result);
                }
                reader.readAsDataURL(file);
            }
        });

        // Ajax form submit
        $("#profileForm").on("submit", function(e) {
            e.preventDefault();

            let val = cleanSpaces($("#first-name").val());
            let regex = /^[A-Za-z ]*$/;

            $(".error-name").text(""); // clear old error

            if (!regex.test(val) || val.length === 0) {
                $(".error-name").text("Please enter full name.");
                return false;
            }

            let formData = new FormData(this);
            $(".text-danger").text("");
            $("#responseMessage").html("");

            $.ajax({
                url: "{{ route('admin.updateProfile') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    if (response.success) {
                        toastr_alert(response.status, response.message, 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1000);
                    } else {
                        toastr_alert(response.status, response.message, 'error');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            $(".error-" + key).text(value[0]);
                        });
                    } else {
                        toastr_alert(xhr.status, 'Something went wrong', xhr.status);
                    }
                }
            });
        });


        function cleanSpaces(str) {
            return str.replace(/\s+/g, " ").trim(); // multiple spaces → single, trim
        }

        // Real-time input handling for first name
        $("#first-name").on("input", function() {
            let val = $(this).val();
            let cursorPos = this.selectionStart; // Save cursor position

            // Remove multiple consecutive spaces (but allow single spaces)
            let cleaned = val.replace(/\s{2,}/g, " ");

            // Only letters and single spaces allowed
            let regex = /^[A-Za-z ]*$/;

            if (!regex.test(cleaned)) {
                // Remove invalid characters
                cleaned = cleaned.replace(/[^A-Za-z ]/g, "");
            }

            // Capitalize first letter of each word
            cleaned = cleaned.toLowerCase().replace(/(^\w|\s\w)/g, m => m.toUpperCase());

            // Update input
            $(this).val(cleaned);

            // Restore cursor position (adjust if length changed)
            if (cleaned.length < val.length) {
                cursorPos = Math.max(0, cursorPos - (val.length - cleaned.length));
            }
            this.setSelectionRange(cursorPos, cursorPos);

            // Clear error if valid
            if (cleaned.length > 0) {
                $(".error-name").text("");
            }
        });

        // Validation on blur
        $("#first-name").on("blur", function() {
            let val = cleanSpaces($(this).val());

            if (val.length === 0) {
                $(".error-name").text("Please enter full name.");
            } else {
                $(".error-name").text("");
                // Update with cleaned value
                $(this).val(val);
            }
        });

    });
</script>
@endpush