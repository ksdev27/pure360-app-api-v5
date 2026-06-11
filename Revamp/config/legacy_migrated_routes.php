<?php

/**
 * v3 routes handled natively by Laravel Revamp.
 * view_schedule and admin/view_schedule intentionally excluded — still via CI proxy.
 */
return [
    // auth-init
    'POST /api/v3/login',
    'GET /api/v3/logout',
    'GET /api/v3/init_setting',
    'GET /api/v3/additional_setting',
    'GET /api/v3/get_app_init_message',
    'GET /api/v3/get_allow_purecast_by_username',
    'POST /api/v3/verify_username',
    'POST /api/v3/change_password_by_username',
    'POST /api/v3/change_password',

    // view / catalog (no view_schedule)
    'GET /api/v3/get_filter_list',
    'GET /api/v3/view_teacher',
    'POST /api/v3/view_teacher',
    'GET /api/v3/view_classtype',
    'GET /api/v3/view_class_mood',
    'GET /api/v3/view_class_category',
    'GET /api/v3/view_location',
    'GET /api/v3/view_region',
    'GET /api/v3/view_level',
    'GET /api/v3/view_pillar',
    'GET /api/v3/view_urls',
    'GET /api/v3/view_up_selling_bar',
    'GET /api/v3/view/medical_clearance',
    'GET /api/v3/view/eform_autopay',
    'POST /api/v3/view_booking_history',
    'GET /api/v3/view_my_purchase',
    'POST /api/v3/view_my_purchase',
    'GET /api/v3/view_badge',
    'GET /api/v3/view_badge_detail',
    'GET /api/v3/view_badge_tree',
    'GET /api/v3/view_badge_eligibility',
];
