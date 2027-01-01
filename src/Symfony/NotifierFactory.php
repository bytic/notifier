<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Symfony;

use ByTIC\Notifier\Utility\Services;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Notifier\Channel\ChatChannel;
use Symfony\Component\Notifier\Channel\PushChannel;
use Symfony\Component\Notifier\Channel\SmsChannel;
use Symfony\Component\Notifier\Notifier;
use Symfony\Component\Notifier\NotifierInterface;
use Symfony\Component\Notifier\Transport;

/**
 * Finds the notifier of the application, or builds one from config/notifier.php and bytic/mail.
 */
final class NotifierFactory
{
    public static function create(): NotifierInterface
    {
        // bytic/application gives the services of bundles the prefix "bundles."
        foreach (['notifier', 'bundles.notifier'] as $id) {
            $notifier = Services::find($id);
            if ($notifier instanceof NotifierInterface) {
                return $notifier;
            }
        }

        $channels = [];
        $chatters = Services::config('notifier.chatter_transports');
        if ($chatters) {
            $channels['chat'] = new ChatChannel(Transport::fromDsns($chatters));
        }
        $texters = Services::config('notifier.texter_transports');
        if ($texters) {
            $transport = Transport::fromDsns($texters);
            $channels['sms'] = new SmsChannel($transport);
            if (class_exists(PushChannel::class)) {
                $channels['push'] = new PushChannel($transport);
            }
        }
        $email = self::findEmailChannel();
        if ($email !== null) {
            $channels['email'] = $email;
        }

        return new Notifier($channels);
    }

    /**
     * The channel "email" on bytic/mail. bytic/application gives it to the notifier of FrameworkBundle when
     * framework.mailer is not configured.
     */
    public static function createEmailChannel(): MailerChannel
    {
        $channel = self::findEmailChannel();
        if ($channel === null) {
            throw new \LogicException(
                'Notifications by e-mail need a mailer. Configure config/mail.php of bytic/mail, or framework.mailer.'
            );
        }

        return $channel;
    }

    private static function findEmailChannel(): ?MailerChannel
    {
        $mailer = Services::find('mailer');

        return $mailer instanceof MailerInterface ? new MailerChannel($mailer, Services::config('mail.from')) : null;
    }
}
