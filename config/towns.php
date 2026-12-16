<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Branded "Xplore [Town]" Pages Master Switch
    |--------------------------------------------------------------------------
    |
    | When disabled, /{landing_path} (e.g. /houston) and the matching
    | /api/towns/{town}/xplore endpoint return 404 and every link to them is
    | hidden. Admins can still edit branding and sections, ready for launch.
    |
    */

    'xplore_pages_enabled' => filter_var(env('XPLORE_TOWN_PAGES_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Towns Whose Points Of Interest Open Free From Their Branded Page
    |--------------------------------------------------------------------------
    |
    | Points of interest on the map are a Pro feature. For these landing paths,
    | a facility opened from the town's branded page skips the Pro sign-up.
    | Opening any other point of interest on the map still needs Pro.
    |
    */

    'free_facility_towns' => ['houston'],

];
