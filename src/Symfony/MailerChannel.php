<?php

declare(strict_types=1);

namespace ByTIC\Notifier\Symfony;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Notifier\Channel\ChannelInterface;
use Symfony\Component\Notifier\Notification\EmailNotificationInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

/**
 * The channel "email" on the mailer of bytic/mail. Unlike Symfony's, it does not need Twig.
 */
final class MailerChannel implements ChannelInterface
{
    /**
     * @param array{address?: string, name?: string} $from The sender of e-mails that have none
     */
    public function __construct(private readonly MailerInterface $mailer, private readonly array $from = [])
    {
    }

    public function notify(
        Notification $notification,
        RecipientInterface $recipient,
        ?string $transportName = null
    ): void {
        $message = $notification instanceof EmailNotificationInterface
            ? $notification->asEmailMessage($recipient, $transportName)
            : null;
        $email = $message !== null ? $message->getMessage() : (new Email())
            ->subject($notification->getSubject())
            ->text($notification->getContent() ?: $notification->getSubject());

        if ($email instanceof Email) {
            if (!$email->getFrom() && !empty($this->from['address'])) {
                $email->from(new Address($this->from['address'], $this->from['name'] ?? ''));
            }
            if (!$email->getTo()) {
                $email->to($recipient->getEmail());
            }
        }

        $this->mailer->send($email, $message?->getEnvelope());
    }

    public function supports(Notification $notification, RecipientInterface $recipient): bool
    {
        return $recipient instanceof EmailRecipientInterface && $recipient->getEmail() !== '';
    }
}
