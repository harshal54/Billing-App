<?php

$prefix = (env('DB_PREFIX', '') != '') ? env('DB_PREFIX', '') . '_' : '';
return [
    'users' => $prefix . 'users',
    'roles' => $prefix . 'roles',
    'verifications' => $prefix . 'verifications',

    // OTHERS
    'email_templates' => $prefix . 'email_tem' . 'plates',
    'otp_templates' => $prefix . 'otp_tem' . 'plates',

    'ai_assessments' => $prefix . 'ai_assessments',
    'ai_assessment_files' => $prefix . 'ai_assessment_files',
    'case_journals' => $prefix . 'case_journals',
    'case_journal_files' => $prefix . 'case_journal_files',
    'faq' => $prefix.'faq',
    'patient_details' => $prefix.'patients',
    'designations' => $prefix.'designations',

    //MBS Billing
    'service_categories' => $prefix.'service_categories',
    'services' => $prefix.'services',
    'service_category_map' => $prefix.'service_cat_relations',
    'carts' => $prefix.'carts',
    'favourites' => $prefix.'favourites',
    'billing' => $prefix.'billing',

    //Transaction Table
    'transaction_history' => $prefix.'transaction_history',

    //Payment Table
    'payment_log' => $prefix.'payment_log',
    'subscription_package' => $prefix.'subscription_package',
    'user_subscription' => $prefix.'user_subscription',
    'subscribed_org_transaction' => $prefix.'subscribed_org_transaction',
    'subscription_webhook' => $prefix.'subscription_webhook',
    'gemini_logs' => $prefix.'gemini_logs',
    'invoice_counters' =>  $prefix.'invoice_counters',

];
