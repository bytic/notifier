<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Tests\Fixtures\Channels;

use ByTIC\Notifications\Channels\ChannelInterface;
use ByTIC\Notifications\Notification;

class RecordingChannel implements ChannelInterface
{
    public array $sent = [];

    public function send($notifiable, Notification $notification)
    {
        $this->sent[] = $notifiable;

        return 1;
    }
}
