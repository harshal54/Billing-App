<?php

return [
    'tables' => [
        'favourites' => [
            'model' => App\Models\Favourite::class,
            'user_scoped' => true,
            'soft_deletes' => false,
            'with_trashed' => false,
        ],

        'cart' => [
            'model' => App\Models\Cart::class,
            'user_scoped' => true,
            'soft_deletes' => false,
            'with_trashed' => false,
            'scope_type'   => 'patient',
        ],

        'billing' => [
            'model' => App\Models\Billing::class,
            'user_scoped' => true,
            'soft_deletes' => true,
            'with_trashed' => true,
        ],

        'services' => [
            'model' => App\Models\Service::class,
            'user_scoped' => false, // global
            'soft_deletes' => true, // send deleted service IDs so the app removes them
            'with_trashed' => false,
        ],

        'service_categories' => [
            'model' => App\Models\ServiceCategories::class,
            'user_scoped' => false,
            'soft_deletes' => true, // send deleted category IDs so the app removes them
            'with_trashed' => false,
        ],

        'patient_details' => [
            'model' => \App\Models\PatientDetails::class,
            'user_scoped' => true,
            'merge_on_create' => false,
            'soft_deletes' => true,
        ],

    ],
];
