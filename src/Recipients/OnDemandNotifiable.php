<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Recipients;

use ByTIC\Notifications\Notifiable;

/**
 * Someone who gets a notification without being a record of the application:
 *
 *     (new OnDemandNotifiable('office@example.com'))->notify(new OrderPaidNotification($order));
 */
class OnDemandNotifiable
{
    use Notifiable;

    public function __construct(public string $email = '', public string $phone_number = '')
    {
    }
}
