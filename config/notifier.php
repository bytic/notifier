<?php

// Every key is optional.
//
// The transports for the channels "chat" and "sms" of Symfony Notifier, by name. Each one needs its own package,
// such as symfony/slack-notifier. Not used when an application configures framework.notifier.
return [
    // Channels of the application, by the name that notifications return from via(): the class of a
    // ByTIC\Notifications\Channels\ChannelInterface, or a function that creates one
    'channels' => [
        // 'telegram' => App\Notifications\TelegramChannel::class,
    ],
    'chatter_transports' => [
        // 'slack' => env('SLACK_DSN'),
    ],
    'texter_transports' => [
        // 'twilio' => env('TWILIO_DSN'),
    ],
];
