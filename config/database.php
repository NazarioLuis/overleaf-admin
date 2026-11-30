<?php

return [
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_DATABASE', storage_path('database.sqlite')),
            'prefix' => '', 'foreign_key_constraints' => true,
            'busy_timeout' => 10000, 'journal_mode' => 'WAL', 'synchronous' => 'NORMAL',
        ],
        'overleaf' => [
            'driver' => 'mongodb',
            'dsn' => env('OVERLEAF_MONGODB_URI', 'mongodb://mongo:27017/sharelatex?replicaSet=overleaf'),
            'database' => env('OVERLEAF_MONGODB_DATABASE', 'sharelatex'),
            'options' => ['serverSelectionTimeoutMS' => 5000, 'connectTimeoutMS' => 5000],
        ],
    ],
    'migrations' => ['table' => 'migrations', 'update_date_on_publish' => true],
];
