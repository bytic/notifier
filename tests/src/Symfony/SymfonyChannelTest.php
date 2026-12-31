<?php

namespace ByTIC\Notifier\Tests\Symfony;

use ByTIC\Notifications\ChannelManager;
use ByTIC\Notifications\Channels\EmailDbChannel;
use ByTIC\Notifications\Dispatcher\Dispatcher;
use ByTIC\Notifications\Notifiable;
use ByTIC\Notifications\Notification;
use ByTIC\Notifier\Symfony\NotifierFactory;
use ByTIC\Notifier\Symfony\SymfonyChannel;
use ByTIC\Notifier\Tests\AbstractTest;
use LogicException;
use Nip\Config\Config;
use Nip\Container\Container;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\Notifier\Notification\Notification as SymfonyNotification;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Recipient\NoRecipient;
use Symfony\Component\Notifier\Recipient\Recipient;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class SymfonyChannelTest extends AbstractTest
{
    private $previous;

    private $notifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Container::getInstance();
        Container::setInstance(new Container());
        $this->notifier = new class () implements NotifierInterface {
            public $sent = [];

            public function send(SymfonyNotification $notification, RecipientInterface ...$recipients): void
            {
                $this->sent[] = [$notification, $recipients[0]];
            }
        };
        Container::getInstance()->set('notifier', $this->notifier);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
        parent::tearDown();
    }

    public function testManagerKeepsItsOwnChannels()
    {
        $manager = new ChannelManager();

        self::assertInstanceOf(EmailDbChannel::class, $manager->channel('emailDb'));
        self::assertInstanceOf(SymfonyChannel::class, $manager->channel('chat/slack'));
    }

    public function testNotificationGoesToEachSymfonyChannel()
    {
        $this->dispatcher()->send($this->user('ana@example.com', '+40700000000'), $this->notification(['sms', 'chat/slack', 'email']));

        self::assertCount(3, $this->notifier->sent);
        [$sms, $chat, $email] = $this->notifier->sent;
        self::assertSame(['sms'], $sms[0]->getChannels($sms[1]));
        self::assertSame('Hello', $sms[0]->getSubject());
        self::assertSame('+40700000000', $sms[1]->getPhone());
        self::assertSame(['chat/slack'], $chat[0]->getChannels($chat[1]));
        self::assertInstanceOf(NoRecipient::class, $chat[1]);
        self::assertSame('ana@example.com', $email[1]->getEmail());
    }

    public function testNotificationWithoutToSymfonyIsAnError()
    {
        $notification = new class () extends Notification {
            public function via($notifiable)
            {
                return ['sms'];
            }
        };

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('toSymfony');
        $this->dispatcher()->send($this->user('ana@example.com', '1'), $notification);
    }

    public function testRecipientWithoutPhoneIsAnError()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('phone number');
        $this->dispatcher()->send($this->user('ana@example.com', null), $this->notification(['sms']));
    }

    public function testSymfonyNotificationIsSentAsItIs()
    {
        $notification = new SymfonyNotification('Hi', ['chat']);
        $this->dispatcher()->send($this->user('ana@example.com', null), $notification);
        $this->dispatcher()->send(new Recipient('ion@example.com'), $notification);

        self::assertSame($notification, $this->notifier->sent[0][0]);
        self::assertSame('ana@example.com', $this->notifier->sent[0][1]->getEmail());
        self::assertSame('ion@example.com', $this->notifier->sent[1][1]->getEmail());
    }

    public function testNotificationThatChoosesItsChannelsIsNotSentTwice()
    {
        $notification = new class ('Hi') extends SymfonyNotification {
            public function getChannels(RecipientInterface $recipient): array
            {
                return ['email', 'chat'];
            }
        };
        $user = $this->user('ana@example.com', null);
        (new SymfonyChannel())->sendSymfony($user, $notification);
        self::assertCount(1, $this->notifier->sent);

        $this->expectException(LogicException::class);
        (new SymfonyChannel('chat'))->sendSymfony($user, $notification);
    }

    public function testWithoutFrameworkBundleEmailUsesTheMailer()
    {
        $mailer = $this->withoutNotifier();
        (new SymfonyChannel('email'))->sendSymfony($this->user('ana@example.com', null), (new SymfonyNotification('Hello'))->content('Text'));

        $email = $mailer->sent[0];
        self::assertSame('Hello', $email->getSubject());
        self::assertSame('Text', $email->getTextBody());
        self::assertSame('ana@example.com', $email->getTo()[0]->getAddress());
        self::assertSame('"Shop" <shop@example.com>', $email->getFrom()[0]->toString());
    }

    public function testWithoutFrameworkBundleTransportsComeFromConfig()
    {
        $this->withoutNotifier();
        NotifierFactory::create()->send(new SymfonyNotification('Hi', ['chat/slack']));

        // Its DSN is empty, so there is no such channel
        $this->expectException(\Symfony\Component\Notifier\Exception\LogicException::class);
        NotifierFactory::create()->send(new SymfonyNotification('Hi', ['sms']), new Recipient('', '1'));
    }

    private function withoutNotifier(): MailerInterface
    {
        $mailer = new class () implements MailerInterface {
            public $sent = [];

            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                $this->sent[] = $message;
            }
        };
        $container = new Container();
        $container->set('mailer', $mailer);
        $container->set('config', new Config([
            'mail' => ['from' => ['address' => 'shop@example.com', 'name' => 'Shop']],
            'notifier' => [
                'chatter_transports' => ['slack' => 'null://null'],
                'texter_transports' => ['twilio' => null],
            ],
        ]));
        Container::setInstance($container);

        return $mailer;
    }

    private function dispatcher(): Dispatcher
    {
        return new Dispatcher(new ChannelManager());
    }

    private function notification(array $channels): Notification
    {
        $notification = new class () extends Notification {
            public $channels;

            public function via($notifiable)
            {
                return $this->channels;
            }

            public function toSymfony($notifiable)
            {
                return new SymfonyNotification('Hello');
            }
        };
        $notification->channels = $channels;

        return $notification;
    }

    private function user(?string $email, ?string $phone)
    {
        $user = new class () {
            use Notifiable;

            public $email;

            public $phone_number;
        };
        $user->email = $email;
        if ($phone !== null) {
            $user->phone_number = $phone;
        }

        return $user;
    }

    public function testEmailChannelForFrameworkBundle()
    {
        $mailer = $this->withoutNotifier();
        NotifierFactory::createEmailChannel()->notify(
            (new SymfonyNotification('Hello'))->content('Text'),
            new \Symfony\Component\Notifier\Recipient\Recipient('ana@example.com')
        );
        self::assertSame('shop@example.com', $mailer->sent[0]->getFrom()[0]->getAddress());

        Container::setInstance(new Container());
        $this->expectException(\LogicException::class);
        NotifierFactory::createEmailChannel();
    }
}
