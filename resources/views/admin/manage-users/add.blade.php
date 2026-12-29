@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Users')

<div class="container-fluid pt-3 bg">
    <div class="page-content-wrapper">
        <div class="page-title-row justify-content-between">
            <h4 class="mb-3 ms-0">Add User</h4>
        </div>
        <div class="row mb-3">
            <div class="col-md-12">
                <div class="whiteBg">
                    <form action="{{ route('admin.userSave') }}" method="post" enctype="multipart/form-data" id="addUserForm">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3">
                                <label for="first-name" class="form-label">First name</label>
                                <input type="text" class="form-control" name="first_name"
                                    value="{{ old('first_name') }}" placeholder="Enter first name" id="first-name" maxlength="50">
                                @error('first_name')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="last-name" class="form-label">Last name</label>
                                <input type="text" class="form-control" name="last_name"
                                    value="{{ old('last_name') }}" placeholder="Enter last name" id="last-name" maxlength="50">
                                @error('last_name')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="phone-number" class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="phone_no"
                                    value="{{ old('phone_no') }}" placeholder="Enter phone number" id="phone-number" maxlength="15" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                                @error('phone_no')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="text" class="form-control" name="email" value="{{ old('email') }}"
                                    placeholder="Enter email address" id="email" maxlength="64">
                                @error('email')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" name="password" placeholder="Enter password"
                                        id="password" style="padding-right: 40px;">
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
                                <input type="file" class="form-control" name="profile_photo" id="profile_photo" accept=".jpg,.jpeg,.png">
                                @error('profile_photo')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="status" class="form-label">Status</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="1" {{ old('status') == '1' ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>Inactive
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
                                 <button type="button" id="resetForm" class="btn admin-btn">Reset</button>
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
$(function() {

    // Custom regex methods
    $.validator.addMethod("lettersOnly", function(value, element) {
        return this.optional(element) || /^[A-Za-z]+$/.test(value);
    }, "Please enter letters only.");

    $.validator.addMethod("noSpace", function(value, element) {
        return this.optional(element) || $.trim(value) === value;
    }, "No leading or trailing spaces allowed.");

    $.validator.addMethod("strongPassword", function(value, element) {
        return this.optional(element) ||
            /[A-Z]/.test(value) &&    // has uppercase
            /[a-z]/.test(value) &&    // has lowercase
            /[0-9]/.test(value) &&    // has number
            /[!@#$%^&*(),.?":{}|<>]/.test(value) && // has special char
            !/\s/.test(value);        // no spaces
    }, "Password must include uppercase, lowercase, number, special char and no spaces.");

    $.validator.addMethod("validEmail", function(value, element) {
        return this.optional(element) || /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,6}$/.test(value);
    }, "Please enter a valid email address.");

    // Add phone number validation method
    $.validator.addMethod("validPhone", function(value, element) {
        // Only digits, 9-10 digits exactly
        return this.optional(element) || /^[0-9]{9,10}$/.test(value);
    }, "Please enter a valid phone number (9-10 digits, digits only)");


    $("#addUserForm").validate({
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
                        email: function() {
                            return $("#email").val();
                        }
                    }
                }
            },
            password: {
                required: true,
                minlength: 8,
                maxlength: 15,
                strongPassword: true
            },
            profile_photo: {
                required: true,
                extension: "jpg|jpeg|png",
                 fileSize: 5242880 // 5MB in bytes
            },
            phone_no: {
                required: true,
                validPhone: true,
                remote: {
                    url: "{{ route('admin.checkPhone') }}",
                    type: "post",
                    data: {
                        _token: "{{ csrf_token() }}",
                        phone_no: function() {
                            return $("#phone-number").val();
                        }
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
                required: "Please enter password",
                minlength: "Minimum 8 characters",
                maxlength: "Maximum 15 characters",
                strongPassword: "Password must have uppercase, lowercase, digit, special char and no spaces"
            },
            profile_photo: {
                required: "Please upload a profile photo",
                extension: "Only image files allowed (jpg, jpeg, png)",
                fileSize: "File must be less than 5MB"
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
        highlight: function(element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function(element) {
            $(element).removeClass('is-invalid');
        }
    });

    // Toggle password visibility
    $(".toggle-password").click(function() {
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

    // Remove multiple spaces in input fields
    $("input").on('input', function() {
        $(this).val($(this).val().replace(/\s\s+/g, ' '));
    });

    $("#resetForm").click(function() {
        // Reset form fields
        $("#addUserForm")[0].reset();

        // Remove validation errors
        $("#addUserForm").validate().resetForm();
        $("#addUserForm .is-invalid").removeClass("is-invalid");
    });

});
</script>
@endpush
