<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin : @yield('admin-title')</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">    
    <link href="{{ asset('assets/css/responsive.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    {{-- TOASTR --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">


    <link href="{{ asset('assets/css/custom.css') }}" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/favicon.ico') }}">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    @stack('styles')

</head>

<body class="innerbody">

    @if (session('flash-error'))
        <span class="admin-toastr" onclick="toastr_alert('Error','{{ session()->get('flash-error') }}','error')"></span>
    @endif
    @if (session('flash-success'))
        <span class="admin-toastr"
            onclick="toastr_alert('Success','{{ session()->get('flash-success') }}','success')"></span>
    @endif
    <aside class="sidebar">
        <div class="closemenu-btn"><img src="{{ asset('assets/images/Close_round_fill.png') }}" class="img-fluid"></div>
        <div class="sildebarlogo">
            <a href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('assets/images/logo.svg') }}" class="img-fluid logo-full" style="height:66px;">
            </a>            
        </div>
        <div class="menubar-holder">
            <ul class="menubar">
                <li class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('admin.dashboard') }}"><img
                            src="{{ asset('assets/images/dashboard-icon.svg') }}">
                        <span>Dashboard</span></a>
                </li>
                <li class="mt-2 {{ request()->routeIs('admin.userIndex') ? 'active' : '' }}">
                    <a href="{{ route('admin.userIndex') }}"><img
                            src="{{ asset('assets/images/total-users-dashboard.svg') }}">
                        <span>Manage Users</span></a>
                </li>
                <li class="mt-2 {{ request()->routeIs('admin.serviceCategoryIndex') ? 'active' : '' }}">
                    <a href="{{ route('admin.serviceCategoryIndex') }}"><img
                            src="{{ asset('assets/images/category-management.svg') }}">
                        <span>Category Management</span></a>
                </li>
                <li class="mt-2 {{ request()->routeIs('admin.serviceManagementIndex') ? 'active' : '' }}">
                    <a href="{{ route('admin.serviceManagementIndex') }}"><img
                            src="{{ asset('assets/images/services-icon.svg') }}">
                        <span>Service Management</span></a>
                </li>
                <li class="mt-2 {{ request()->routeIs('admin.transaction.index') ? 'active' : '' }}">
                    <a href="{{ route('admin.transaction.index') }}"><img
                            src="{{ asset('assets/images/tranHistory.svg') }}">
                        <span>Subscriptions History</span></a>
                </li>
            </ul>   
        </div>
    </aside>
    <!--header part-->
    <div class="header">
        <a href="javascript:void(0)" class="slidetoggle"><img src="{{ asset('assets/images/menu (2).svg') }}"> </a>
        <div class="user-set-menu dropdown">
            <a class="dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                <img src="{{ $currentUserInfo->profile_photo ? asset($currentUserInfo->profile_photo) : asset('assets/images/user-lg-pic.svg') }}"
                    class="me-2 rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">
                <div style="line-height: 1;" class="pe-2">
                    <h6>{{ ucfirst($currentUserInfo->first_name) }}</h6>
                </div>
            </a>
            <ul class="dropdown-menu">
                <li class="d-flex px-2"><img src="{{ asset('assets/images/profile.svg') }}" alt="">
                    <a class="dropdown-item ps-2" href="{{ route('admin.getProfile') }}">Profile</a>
                </li>
                <li class="d-flex px-2"><img src="{{ asset('assets/images/lock.svg') }}" alt="">
                    <a class="dropdown-item ps-2" href="{{ route('admin.changePassword') }}">Change Password</a>
                </li>
                <li class="d-flex px-2"><img src="{{ asset('assets/images/logout.svg') }}" alt="">
                    <a class="dropdown-item ps-2" href="{{ route('admin.logout') }}">Logout</a>
                </li>
            </ul>
        </div>
    </div>
    <!--header part-->

    
    <div class="modal fade" id="CategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">
            </div>
        </div>
    </div>

    <div class="modal fade" id="ServiceModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content shadow-lg border-0" style="border-radius: 15px;">
            </div>
        </div>
    </div>

    <!--PAGE CONTENT-->
    @yield('content')
    <!--PAGE CONTENT-->
    <script>
        var csrf = "{{ csrf_token() }}";
        var baseUrl = "{{ url('/') }}";
    </script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/additional-methods.min.js"></script>
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jstree/3.3.12/jstree.min.js"></script>
    {{-- <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script> --}}

    {{-- TOASTR --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Datatables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="{{ asset('assets/js/custom.js') }}"></script>
    @stack('scripts')
</body>

</html>
