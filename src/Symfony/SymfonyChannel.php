<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Symfony;

use ByTIC\Notifications\Channels\AbstractChannel;
use ByTIC\Notifications\Notification;
use LogicException;
use Symfony\Component\Notifier\Notification\Notification as SymfonyNotification;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Recipient\NoRecipient;
use Symfony\Component\Notifier\Recipient\Recipient;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

/**
 * Sends a bytic notification through a channel of Symfony Notifier, such as "chat/slack" or "sms".
 *
 * The notification needs a method toSymfony($notifiable) that returns a Symfony notification.
 */
class SymfonyChannel extends AbstractChannel
{
    /**
     * The name of the channel that leaves the choice to the Symfony notification.
     */
    public const ANY = 'symfony';

    private $name;

    private $notifier;

    /**
     * @param string $name A channel of Symfony, with or without a transport, or self::ANY
     * @param NotifierInterface|null $notifier Null for the one of the application
     */
    public function __construct(string $name = self::ANY, ?NotifierInterface $notifier = null)
    {
        $this->name = $name;
        $this->notifier = $notifier;
    }

    /**
     * @param Notification $notification
     */
    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toSymfony')) {
            throw new LogicException(sprintf(
                'To send "%s" through the channel "%s" of Symfony, add a method toSymfony($notifiable) to it.',
                get_class($notification),
                $this->name
            ));
        }

        return $this->sendSymfony($notifiable, $notification->toSymfony($notifiable));
    }

    /**
     * @return int The number of notifications sent, as in the other channels
     */
    public function sendSymfony($notifiable, SymfonyNotification $notification): int
    {
        $recipient = $this->recipient($notifiable);
        if ($this->name !== self::ANY) {
            $notification = (clone $notification)->channels([$this->name]);
            if ($notification->getChannels($recipient) !== [$this->name]) {
                throw new LogicException(sprintf(
                    '"%s" chooses its channels itself. Use the channel "%s" for it, not "%s".',
                    get_class($notification),
                    self::ANY,
                    $this->name
                ));
            }
        }

        if ($this->notifier === null) {
            $this->notifier = NotifierFactory::create();
        }
        $this->notifier->send($notification, $recipient);

        return 1;
    }

    private function recipient($notifiable): RecipientInterface
    {
        if ($notifiable instanceof RecipientInterface) {
            return $notifiable;
        }

        $type = explode('/', $this->name)[0];
        $email = in_array($type, ['email', self::ANY], true) ? $this->route($notifiable, 'mail') : '';
        $phone = in_array($type, ['sms', self::ANY], true) ? $this->route($notifiable, 'nexmo') : '';
        if ($email !== '' || $phone !== '') {
            return new Recipient($email, $phone);
        }
        if ($type === 'email' || $type === 'sms') {
            throw new LogicException(sprintf(
                'The recipient has no %s for the channel "%s".',
                $type === 'sms' ? 'phone number' : 'e-mail address',
                $this->name
            ));
        }

        return new NoRecipient();
    }

    private function route($notifiable, string $driver): string
    {
        if (!is_object($notifiable) || !method_exists($notifiable, 'routeNotificationFor')) {
            return '';
        }

        // Not every notifiable has both an e-mail address and a phone number
        return (string) @$notifiable->routeNotificationFor($driver);
    }
}
