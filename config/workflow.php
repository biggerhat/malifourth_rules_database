<?php

return [
    /*
    | Also email review notifications (in-app notifications are always on).
    | Off by default so a misconfigured mailer can never block a review.
    */
    'mail_notifications' => (bool) env('WORKFLOW_MAIL_NOTIFICATIONS', false),
];
