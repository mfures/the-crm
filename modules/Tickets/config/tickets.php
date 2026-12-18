<?php

return [

    'fiscalization' => [
        'url' => env('FISCALIZATION_URL', 'http://fiscalization-mock'),

        // Seconds. "timeout" covers the whole request, connecting included.
        // It must stay below the job timeout in ReportOrder.
        'connect_timeout' => 2,
        'timeout' => 5,
    ],

];
