<?php

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'home' => '/dashboard',
    'limiters' => [
        'login' => null,
        'two-factor' => null,
    ],
    'paths' => [
        'login' => '/login',
        'logout' => '/logout',
        'register' => '/register',
        'password.request' => '/forgot-password',
        'password.reset' => '/reset-password',
        'password.email' => '/forgot-password',
        'password.update' => '/reset-password',
        'email.verify' => '/email/verify',
        'email.resend' => '/email/verification-notification',
        'two-factor.login' => '/two-factor-challenge',
    ],
    'features' => [
        \Laravel\Fortify\Features::registration(),
        \Laravel\Fortify\Features::resetPasswords(),
        \Laravel\Fortify\Features::emailVerification(),
        \Laravel\Fortify\Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],
];
