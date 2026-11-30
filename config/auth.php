<?php

return [
    'defaults' => ['guard' => 'web'],
    'guards' => ['web' => ['driver' => 'session', 'provider' => 'overleaf']],
    'providers' => ['overleaf' => ['driver' => 'overleaf']],
];
