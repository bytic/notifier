<?php

namespace ByTIC\Notifier\Notifications;

use ByTIC\Notifications\Notification;
use ByTIC\Notifier\Exceptions\NotificationClassNotFoundException;
use Nip\Container\Container;

/**
 * Class NotificationFactory
 * @package ByTIC\Notifier\Notifications
 */
class NotificationFactory
{

    /**
     * @param $target
     * @param $trigger
     * @param $recipient
     * @param array $params
     * @return Notification
     */
    public static function create($target, $trigger, $recipient, $params = [])
    {
        $class = static::generateNotificationName($target, $trigger, $recipient);
        if (!class_exists($class)) {
            throw new NotificationClassNotFoundException(sprintf(
                'Create the class "%s" for the notification "%s" of "%s" to "%s".',
                $class,
                $trigger,
                $target,
                $recipient
            ));
        }

        return new $class(...$params);
    }

    /**
     * @param $recipient
     * @param $target
     * @param $trigger
     * @return string
     */
    public static function generateNotificationName($target, $trigger, $recipient)
    {
        $name = trim(self::getRootNamespace(), '\\');
        $name .= '\Notifications\\';
        $name .= inflector()->pluralize(inflector()->classify($target)) . '\\';
        $name .= ucfirst($trigger) . '\\';
        $name .= inflector()->pluralize(inflector()->classify($recipient));
        $name .= 'Notification';
        return $name;
    }

    /**
     * @return string
     */
    public static function getRootNamespace()
    {
        if (function_exists('app') && app() instanceof Container && app()->has('app')) {
            return app('app')->getRootNamespace();
        }
        return 'App\\';
    }
}
