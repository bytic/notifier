<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Utility;

use Nip\Container\Container;

/**
 * Reads the container of the application, if there is one.
 *
 * @internal
 */
final class Services
{
    public static function find(string $id): ?object
    {
        $container = Container::getInstance();
        $service = $container !== null && $container->has($id) ? $container->get($id) : null;

        return is_object($service) ? $service : null;
    }

    /**
     * @return array<array-key, mixed> The values that are set. A DSN that is not in the environment is left out.
     */
    public static function config(string $key): array
    {
        $config = self::find('config');
        if ($config === null || !method_exists($config, 'get')) {
            return [];
        }
        $value = $config->get($key, []);
        $value = is_object($value) && method_exists($value, 'toArray') ? $value->toArray() : $value;

        return array_filter((array) $value);
    }
}
