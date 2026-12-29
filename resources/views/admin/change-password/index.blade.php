@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Change Password')

@push('styles')
    <style>
      
    </style>
@endpush

<div class="container-fluid pt-3 bg">
    <div class="page-content-wrapper">
            <div class="container d-flex justify-content-center mt-4">
                <div class="card shadow-sm" style="border-radius: 10px; width: 700px;">
                    <div class="card-header text-white p-3 text-center" style="border-radius: 10px 10px 0 0;">
                        <h5 class="mb-0">Change Password</h5>
                    </div>
                <div class="card-body">
                <div class="whiteBg">
                    
                    <form action="{{ route('admin.changePassword') }}" method="post" id="change-password-form">
                        @csrf
                        <div class="row mb-3">
                            <div class="col-md-12 mb-3">
                                <label for="current-password" class="form-label" style="font-weight: 600; font-size: 14px;">Current Password <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" name="current_password"
                                        placeholder="Enter current password" id="current-password">
                                    <span class="toggle-password" style="">
                                        <i class="fa fa-eye"></i>
                                    </span>
                                </div>
                                @error('current_password')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label for="new-password" class="form-label" style="font-weight: 600; font-size: 14px;">New Password <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" name="new_password"
                                        placeholder="Enter new password" id="new-password">
                                    <span class="toggle-password">
                                        <i class="fa fa-eye"></i>
                                    </span>
                                </div>
                                @error('new_password')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-12 mb-3">
                                <label for="confirm-password" class="form-label" style="font-weight: 600; font-size: 14px;">Confirm Password <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" name="new_password_confirmation"
                                        placeholder="Enter confirm password" id="confirm-password">
                                    <span class="toggle-password">
                                        <i class="fa fa-eye"></i>
                                    </span>
                                </div>
                                @error('new_password_confirmation')
                                    <div class="form-valid-error">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>
                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn admin-btn me-3">Submit</button>
                                <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
                </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $(function() {
        // Form validation

        $.validator.addMethod("strongPassword", function(value, element) {
                return this.optional(element) ||
                    /[A-Z]/.test(value) // has uppercase
                    &&
                    /[a-z]/.test(value) // has lowercase
                    &&
                    /[0-9]/.test(value) // has number
                    &&
                    /[^A-Za-z0-9]/.test(value); // has special char
            },
            "Password must include at least one uppercase letter, one lowercase letter, one number, and one special character."
            );


        $("#change-password-form").validate({
            rules: {
                current_password: {
                    required: true,
                    minlength: 3,
                },
                new_password: {
                    required: true,
                    minlength: 6,
                    strongPassword: true
                },
                new_password_confirmation: {
                    required: true,
                    equalTo: "#new-password"
                }
            },
            messages: {
                current_password: {
                    required: "Please enter your current password"
                },
                new_password: {
                    required: "Please enter your new password",
                    minlength: "Password must be at least 6 characters long"
                },
                new_password_confirmation: {
                    required: "Please confirm your new password",
                    equalTo: "Confirm Password does not match"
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
    });
</script>
@endpush
