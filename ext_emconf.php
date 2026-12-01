<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Matomo deferred tracking',
    'description' => 'Sends the server-side Matomo tracking requests of pagemachine/matomo-tracking after the response has been delivered',
    'category' => 'fe',
    'author' => 'Maik Schneider',
    'author_email' => 'maik.schneider@xima.de',
    'author_company' => 'XIMA MEDIA GmbH',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '12.4.0-14.99.99',
        ],
    ],
];
