<?php

declare(strict_types=1);

return [

    /*
    | Password of the sample accounts (TDA-04, test-data.md §3.3). Read only by DemoUserSeeder on local and test
    | machines; empty means a random password is generated and printed once to the terminal.
    */
    'user_password' => env('DEMO_USER_PASSWORD'),

    /*
    | Password of accounts built by UserFactory. phpunit.xml sets it for the tests that sign in; anywhere else it is
    | empty and the factory uses a random one, so no built account has a known password.
    */
    'factory_password' => env('FACTORY_USER_PASSWORD'),

];
