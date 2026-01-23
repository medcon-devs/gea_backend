<?php

return [
    // Numeric types on users table
    'types' => [
        'admin'   => 0,
        'patient' => 1,
        'hcp'     => 2,
        'doctor'  => 3,
    ],

    // Who can access each dashboard/API prefix
    // (Edit these arrays later if your rules change)
    'dashboards' => [
        'admin'   => ['admin'],                         // only admin
        'doctor'  => ['admin', 'doctor'],               // admin + doctor
        'hcp'     => ['admin', 'doctor', 'hcp'],        // admin + doctor + hcp
        'patient' => ['admin', 'doctor', 'hcp', 'patient'], // everyone
    ],
];
