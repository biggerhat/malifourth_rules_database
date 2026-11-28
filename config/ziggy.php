<?php

return [
    'groups' => [
        // Routes guests (public readers) can reach. Keeps the admin / API / docs
        // route table out of every public page payload. "!" entries are rejections.
        'public' => ['!admin.*', '!api.*', '!scramble.*', '!telescope.*', '!storage.*', '!profile.*', '!appearance', '!verification.*'],
    ],
];
