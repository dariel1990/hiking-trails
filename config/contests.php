<?php

/*
|--------------------------------------------------------------------------
| Christmas contests
|--------------------------------------------------------------------------
|
| The contests that share the lights_contests tables, keyed by their type.
| "route" is the name prefix of the public pages. Everything else is wording,
| read through LightsContest::wording(); :placeholders are filled in there.
|
*/

return [

    'christmas_lights' => [
        'route' => 'christmas-lights',
        'dom_id' => 'lights',
        'has_address' => true,

        'admin_label' => 'Christmas Lights',
        'default_title' => 'Christmas Lights Contest',
        'menu_label' => 'Christmas Lights',
        'menu_icon' => 'fa-holly-berry',

        'noun' => 'house',
        'nouns' => 'houses',
        'entry_label' => 'Entry',
        'running_noun' => 'display',
        'photo_alt' => 'Christmas lights at :label',
        'meta_description' => 'See the brightest Christmas lights in Smithers, drive the lights tour, and vote for your favourite house.',

        'step_browse' => 'Look through every entry and drive by to see them lit up.',
        'closed_browse' => "Thanks for taking a look at this year's displays.",
        'thank_you' => 'Thank you to every house that lit up Smithers this year!',

        'promo_results' => 'The votes are in! See which houses lit up Smithers brightest this year.',
        'promo_open' => 'Take a tour of the brightest houses in town, then vote for your favourite display. Voting closes :date.',
        'promo_upcoming' => 'Get ready to vote for the best Christmas lights in town. Voting opens :date.',
    ],

    'truck_parade' => [
        'route' => 'truck-parade-vote',
        'dom_id' => 'parade',
        'has_address' => false,

        'admin_label' => 'Truck Parade',
        'default_title' => 'Christmas Truck Parade: Best Float',
        'menu_label' => 'Truck Parade Vote',
        'menu_icon' => 'fa-truck',

        'noun' => 'float',
        'nouns' => 'floats',
        'entry_label' => 'Float',
        'running_noun' => 'float',
        'photo_alt' => ':label in the Christmas truck parade',
        'meta_description' => 'See the floats from the Smithers Christmas truck parade and vote for the best one.',

        'step_browse' => 'Look through the photos of every float in the parade.',
        'closed_browse' => "Thanks for taking a look at this year's floats.",
        'thank_you' => 'Thank you to everyone who decorated a truck and brought the parade to town!',

        'promo_results' => 'The votes are in! See which floats won the Christmas truck parade.',
        'promo_open' => 'See the floats from the Christmas truck parade, then vote for the best one. Voting closes :date.',
        'promo_upcoming' => 'Get ready to vote for the best float in the Christmas truck parade. Voting opens :date.',
    ],

];
