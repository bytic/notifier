<?php

namespace ByTIC\Notifier\Tests\Legacy\Notifications;

use ByTIC\Notifications\ChannelManager;
use ByTIC\Notifications\Channels\ChannelInterface;
use ByTIC\Notifications\Channels\EmailDbChannel;
use ByTIC\Notifications\Notification;
use ByTIC\Notifications\NotificationServiceProvider;
use ByTIC\Notifier\Recipients\OnDemandNotifiable;
use ByTIC\Notifier\Tests\AbstractTest;
use ByTIC\Notifier\Tests\Fixtures\Channels\RecordingChannel;
use Nip\Config\Config;
use Nip\Container\Container;

/**
 * Class ChannelManagerTest
 * @package ByTIC\Notifications\Tests
 */
class ChannelManagerTest extends AbstractTest
{
    private $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Container::getInstance();
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
        parent::tearDown();
    }

    public function testDriverMailDb()
    {
        $manager = new ChannelManager();

        $channel = $manager->channel('emailDb');
        $this->assertInstanceOf(EmailDbChannel::class, $channel);
    }

    public function testExtend()
    {
        $manager = new ChannelManager();
        $manager->channel('emailDb');
        $channel = new RecordingChannel();

        $manager->extend('class', RecordingChannel::class)
            ->extend('function', function () use ($channel) {
                return $channel;
            })
            ->extend('emailDb', $channel);

        self::assertInstanceOf(RecordingChannel::class, $manager->channel('class'));
        self::assertSame($manager->channel('class'), $manager->channel('class'));
        self::assertSame($channel, $manager->channel('function'));
        self::assertSame($channel, $manager->channel('emailDb'));
    }

    public function testExtendNeedsAChannel()
    {
        $manager = (new ChannelManager())->extend('wrong', \stdClass::class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"wrong"');
        $manager->channel('wrong');
    }

    public function testChannelsFromConfig()
    {
        $this->container()->set('config', new Config(['notifier' => ['channels' => ['log' => RecordingChannel::class]]]));

        self::assertInstanceOf(RecordingChannel::class, (new ChannelManager())->channel('log'));
    }

    public function testInstanceIsTheOneOfTheApplication()
    {
        $container = $this->container();
        $shared = ChannelManager::instance();
        self::assertSame($shared, ChannelManager::instance());

        $container->addServiceProvider(new NotificationServiceProvider());
        $manager = $container->get(ChannelInterface::class);
        self::assertNotSame($shared, $manager);
        self::assertSame($manager, ChannelManager::instance());
        self::assertSame($manager, $container->get(ChannelManager::class));
    }

    public function testFallbackInstanceBelongsToTheContainer()
    {
        $channels = [];
        foreach (['first', 'second'] as $name) {
            $channel = $channels[$name] = new RecordingChannel();
            $config = new Config(['notifier' => ['channels' => ['log' => function () use ($channel) {
                return $channel;
            }]]]);
            $this->container()->set('config', $config);

            self::assertSame($channels[$name], ChannelManager::instance()->channel('log'));
        }
    }

    public function testNotifyWithoutProvider()
    {
        $this->container();
        $channel = new RecordingChannel();
        ChannelManager::instance()->extend('recording', $channel);
        $notification = new class () extends Notification {
            public function via($notifiable)
            {
                return ['recording'];
            }
        };

        $office = new OnDemandNotifiable('office@example.com');
        $office->notify($notification);

        self::assertSame([$office], $channel->sent);
        self::assertSame('office@example.com', $office->routeNotificationFor('mail'));
    }

    public function testNotificationWithoutEmailBuilderIsExplained()
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('generateMailBuilderClass()');
        (new Notification())->generateMessageBuilder();
    }

    private function container(): Container
    {
        $container = new Container();
        Container::setInstance($container);

        return $container;
    }
}
