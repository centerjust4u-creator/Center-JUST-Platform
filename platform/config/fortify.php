<?php

use Laravel\Fortify\Features;

// Only the settings that differ from the package's own defaults.
return [
    'home' => '/account',
    'lowercase_usernames' => true,
    'middleware' => ['web', 'throttle:accounts'],
    'limiters' => ['login' => 'login', 'two-factor' => 'two-factor'],
    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::updateProfileInformation(),
        Features::updatePasswords(),
        // For staff, on the page /account/two-step.
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
    ],
];
