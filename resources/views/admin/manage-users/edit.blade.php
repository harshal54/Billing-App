@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Users')

<div class="container-fluid pt-3 bg">
    <div class="page-content-wrapper">
        <div class="page-title-row justify-content-between">
            <h4 class="mb-3 ms-0">Edit User</h4>
        </div>
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="whiteBg">
                    <form action="{{ route('admin.userUpdate', $singleUser->id) }}" method="post"
                        enctype="multipart/form-data" id="editUserForm">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3">
                                <label for="first-name" class="form-label">First name</label>
                                <input type="text" class="form-control" name="first_name"
                                    value="{{ $singleUser->first_name }}" placeholder="Enter first name"
                                    id="first-name" maxlength="50"  pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed">
                                @error('first_name')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="last-name" class="form-label">Last name</label>
                                <input type="text" class="form-control" name="last_name"
                                    value="{{ $singleUser->last_name }}" placeholder="Enter last name" id="last-name">
                                @error('last_name')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="phone-number" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="phone_no"
                                    value="{{ $singleUser->phone_no }}" placeholder="Enter phone number" id="phone-number" maxlength="10"
                                    oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                                @error('phone_no')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="text" class="form-control" name="email"
                                    value="{{ $singleUser->email }}" placeholder="Enter email address" id="email" maxlength="64">
                                @error('email')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" name="password" placeholder="Enter password"
                                        id="password">
                                        <span class="toggle-password">
                                            <i class="fa fa-eye"></i>
                                        </span>
                                </div>
                                @error('password')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="profile_photo" class="form-label">Profile photo</label>
                                <input type="file" class="form-control" name="profile_photo" id="profile_photo">
                                @error('profile_photo')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="1" {{ $singleUser->status == '1' ? 'selected' : '' }}>Active
                                    </option>
                                    <option value="0" {{ $singleUser->status == '0' ? 'selected' : '' }}>Inactive
                                    </option>
                                </select>
                                @error('status')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn admin-btn">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/additional-methods.min.js"></script>
<script>
$(function () {

    // Custom regex methods
    $.validator.addMethod("lettersOnly", function (value, element) {
        return this.optional(element) || /^[A-Za-z]+$/.test(value);
    }, "Please enter letters only.");

    $.validator.addMethod("noSpace", function (value, element) {
        return this.optional(element) || $.trim(value) === value;
    }, "No leading or trailing spaces allowed.");

    $.validator.addMethod("strongPassword", function (value, element) {
        return this.optional(element) ||
            /[A-Z]/.test(value) &&
            /[a-z]/.test(value) &&
            /[0-9]/.test(value) &&
            /[!@#$%^&*(),.?":{}|<>]/.test(value) &&
            !/\s/.test(value);
    }, "Password must include uppercase, lowercase, number, special char and no spaces.");

    $.validator.addMethod("validEmail", function (value, element) {
        return this.optional(element) || /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/.test(value);
    }, "Please enter a valid email address.");

    $.validator.addMethod("validPhone", function (value, element) {
        return this.optional(element) || /^[0-9]{9,10}$/.test(value);
    }, "Please enter a valid phone number (9-10 digits, digits only)");

    // Init validation
    $("#editUserForm").validate({
        rules: {
            first_name: {
                required: true,
                lettersOnly: true,
                minlength: 2,
                maxlength: 50,
                noSpace: true
            },
            last_name: {
                required: true,
                lettersOnly: true,
                minlength: 2,
                maxlength: 50,
                noSpace: true
            },
            email: {
                required: true,
                validEmail: true,
                maxlength: 100,
                noSpace: true,
                remote: {
                    url: "{{ route('admin.checkEmail') }}",
                    type: "post",
                    data: {
                        _token: "{{ csrf_token() }}",
                        email: function () {
                            return $("#email").val();
                        },
                        user_id: "{{ $singleUser->id }}"
                    }
                }
            },
            password: {
                minlength: 8,
                maxlength: 15,
                strongPassword: true
            },
            profile_photo: {
                extension: "jpg|jpeg|png|gif|bmp|webp"
            },
            phone_no: {
                required: true,
                validPhone: true,
                remote: {
                    url: "{{ route('admin.checkPhone') }}",
                    type: "post",
                    data: {
                        _token: "{{ csrf_token() }}",
                        phone_no: function () {
                            return $("#phone-number").val();
                        },
                        user_id: "{{ $singleUser->id }}"
                    }
                }
            },
            status: {
                required: true
            }
        },
        messages: {
            first_name: {
                required: "Please enter first name",
                lettersOnly: "Only letters allowed",
                minlength: "Minimum 2 characters",
                maxlength: "Maximum 50 characters",
                noSpace: "No leading or trailing spaces"
            },
            last_name: {
                required: "Please enter last name",
                lettersOnly: "Only letters allowed",
                minlength: "Minimum 2 characters",
                maxlength: "Maximum 50 characters",
                noSpace: "No leading or trailing spaces"
            },
            email: {
                required: "Please enter email",
                validEmail: "Enter valid email (example@gmail.com)",
                maxlength: "Maximum 100 characters",
                noSpace: "No spaces allowed",
                remote: "Email already exists"
            },
            password: {
                minlength: "Minimum 8 characters",
                maxlength: "Maximum 15 characters",
                strongPassword: "Password must have uppercase, lowercase, digit, special char and no spaces"
            },
            profile_photo: {
                extension: "Only image files allowed (jpg, jpeg, png, gif, bmp, webp)"
            },
            phone_no: {
                required: "Please enter phone number",
                validPhone: "Phone number must be 9-10 digits only",
                remote: "Phone number already exists"
            },
            status: {
                required: "Please select status"
            }
        },
        errorElement: 'div',
        errorClass: 'text-danger',
        highlight: function (element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function (element) {
            $(element).removeClass('is-invalid');
        },

        // 🔹 Final submit handler
        submitHandler: function (form) {
            let formData = new FormData(form);

            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                data: formData,
                contentType: false,
                processData: false,
                success: function (response) {
                    toastr.success("User updated successfully!");
                    // Optional: redirect or reload after success
                    // location.reload();
                },
                error: function (xhr) {
                    toastr.error("Something went wrong. Please try again.");
                }
            });

            return false; // ✅ prevent normal form submit
        }
    });

    // 🔹 Toggle password visibility
    $(".toggle-password").click(function () {
        let input = $(this).siblings("input");
        let icon = $(this).find("i");
        if (input.attr("type") === "password") {
            input.attr("type", "text");
            icon.removeClass("fa-eye").addClass("fa-eye-slash");
        } else {
            input.attr("type", "password");
            icon.removeClass("fa-eye-slash").addClass("fa-eye");
        }
    });

    // 🔹 Prevent multiple spaces in input fields
    $("input").on('input', function () {
        $(this).val($(this).val().replace(/\s\s+/g, ' '));
    });

});

</script>
@endpush