@extends('admin.layout.index')
@section('content')
@section('admin-title', 'Dashboard')

<div class="container-fluid">
    <div class="page-content-wrapper">
        <h4 class="my-3">Dashboard</h4>
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="dash-item">
                    <a href="{{ route('admin.userIndex') }}">
                        <div class="dash-item-icon">
                            <img src="{{ asset('assets/images/total-children.svg') }}">
                        </div>
                        <div>
                            <h6>Total Users </h6>
                            <p class="mb-0">{{ $userCount ?? 0 }}</p>
                        </div>
                    </a>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="dash-item">
                    <a href="{{ route('admin.serviceCategoryIndex') }}">
                        <div class="dash-item-icon">
                            <img src="{{ asset('assets/images/category-dashboard.svg') }}">
                        </div>
                        <div>
                            <h6>Total Categories</h6>
                            <p class="mb-0">{{ $categoryCount ?? 0 }}</p>
                        </div>
                    </a>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="dash-item">
                    <a href="{{ route('admin.serviceManagementIndex') }}">
                        <div class="dash-item-icon">
                            <img src="{{ asset('assets/images/total-service-dashboard.svg') }}">
                        </div>
                        <div>
                            <h6>Total Services</h6>
                            <p class="mb-0">{{ $serviceCount ?? 0 }}</p>
                        </div>
                    </a>
                </div>
            </div>
             <div class="col-lg-4 col-md-6 mt-2">
                <div class="dash-item">
                    <a href="{{ route('admin.transaction.index') }}">
                        <div class="dash-item-icon">
                            <img src="{{ asset('assets/images/trasaction-dashboard.svg') }}">
                        </div>
                        <div>
                            <h6>Total Active Subscriptions</h6>
                            <p class="mb-0">{{ $transactionCount ?? 0 }}</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
</div>


@endsection
