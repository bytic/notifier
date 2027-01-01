<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Exceptions;

/**
 * The application has no class with the name that NotificationFactory expects.
 */
class NotificationClassNotFoundException extends \LogicException
{
}
