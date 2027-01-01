<?php

namespace ByTIC\Notifications;

use ByTIC\Notifications\Channels\AbstractChannel;
use ByTIC\Notifications\Channels\ChannelInterface;
use ByTIC\Notifications\Channels\EmailDbChannel;
use ByTIC\Notifications\Dispatcher\Dispatcher;
use ByTIC\Notifier\Symfony\SymfonyChannel;
use ByTIC\Notifier\Utility\Services;
use InvalidArgumentException;
use Nip\Collection;
use Nip\Container\Container;
use Nip\Utility\Traits\SingletonTrait;

/**
 * Class ChannelManager
 * @package ByTIC\Notifications
 */
class ChannelManager
{
    use SingletonTrait {
        instance as private sharedInstance;
    }

    /**
     * The array of created "drivers".
     *
     * @var AbstractChannel[]
     */
    protected $channels = null;

    /**
     * @var array<string, callable|string|ChannelInterface>
     */
    private $extensions = [];

    /**
     * The managers of containers that have none registered.
     *
     * @var \WeakMap<Container, array<class-string, static>>|null
     */
    private static $fallbacks = null;

    /**
     * The manager of the application, so that its channels are known everywhere.
     *
     * @return static
     */
    public static function instance()
    {
        $manager = Services::find(ChannelInterface::class);

        if ($manager instanceof static) {
            return $manager;
        }
        $container = Container::getInstance();
        if ($container === null) {
            return static::sharedInstance();
        }

        // One for each container, because the channels come from its configuration
        self::$fallbacks ??= new \WeakMap();
        $managers = self::$fallbacks[$container] ?? [];
        $managers[static::class] ??= new static();
        self::$fallbacks[$container] = $managers;

        return $managers[static::class];
    }

    public function __construct()
    {
        $this->channels = new Collection();
    }

    /**
     * @param Collection $notifiables
     * @param Notification $notification
     */
    public function send($notifiables, $notification)
    {
        return (new Dispatcher($this))->send($notifiables, $notification);
    }

    /**
     * Adds a channel, or replaces one. The key "channels" in config/notifier.php does the same.
     *
     * @param string $name The name that notifications return from via()
     * @param callable|string|ChannelInterface $channel A channel, its class, or a function that creates it
     *
     * @return $this
     */
    public function extend(string $name, $channel)
    {
        $this->extensions[$name] = $channel;
        $this->channels->unset($name);

        return $this;
    }

    /**
     * Get a driver instance.
     *
     * @param  string $channel
     *
     * @return AbstractChannel
     */
    public function channel($channel = null)
    {
        // If the given driver has not been created before, we will create the instances
        // here and cache it so we can return it next time very quickly. If there is
        // already a driver created by this name, we'll just return that instance.
        if (!$this->hasChannel($channel)) {
            $custom = $this->createCustomChannel((string) $channel);
            if ($custom !== null) {
                $this->channels->set($channel, $custom);
            } else {
                $this->addChannel($channel, $this->createChannel($channel));
            }
        }

        return $this->getChannel($channel);
    }

    /**
     * @param $channel
     * @return bool
     */
    public function hasChannel($channel)
    {
        return $this->channels->has($channel);
    }

    /**
     * @param $name
     * @param AbstractChannel $driver
     * @return $this
     */
    protected function addChannel($name, AbstractChannel $driver)
    {
        $this->channels->set($name, $driver);
        return $this;
    }

    /**
     * @param $channel
     * @return mixed
     */
    protected function getChannel($channel)
    {
        return $this->channels->get($channel);
    }

    private function createCustomChannel(string $name): ?ChannelInterface
    {
        $channel = $this->extensions[$name] ?? Services::config('notifier.channels')[$name] ?? null;
        if ($channel === null) {
            return null;
        }
        if (is_string($channel) && class_exists($channel)) {
            $channel = Services::find($channel) ?? new $channel();
        } elseif (!$channel instanceof ChannelInterface && is_callable($channel)) {
            $channel = $channel();
        }
        if (!$channel instanceof ChannelInterface) {
            throw new InvalidArgumentException(sprintf(
                'The notification channel "%s" must be a %s, its class, or a function that creates it.',
                $name,
                ChannelInterface::class
            ));
        }

        return $channel;
    }

    /**
     * Create a new driver instance.
     *
     * @param  string $channel
     *
     * @return AbstractChannel
     */
    protected function createChannel($channel)
    {
        $method = 'create' . ucfirst($channel) . 'Channel';
        if (!method_exists($this, $method) && !method_exists($this, '__call')) {
            return new SymfonyChannel((string) $channel);
        }

        return $this->$method();
    }

    /**
     * Create an instance of the mail driver.
     *
     * @return EmailDbChannel
     */
    protected function createEmailDbChannel()
    {
        return new EmailDbChannel();
    }
}
