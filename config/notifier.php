<?php

// The transports for the channels "chat" and "sms" of Symfony Notifier, by name. Each one needs its own package,
// such as symfony/slack-notifier. Not used when an application configures framework.notifier.
return [
    'chatter_transports' => [
        // 'slack' => env('SLACK_DSN'),
    ],
    'texter_transports' => [
        // 'twilio' => env('TWILIO_DSN'),
    ],
];
