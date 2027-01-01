# notifier
notifications component for bytic library

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/notifier.svg?style=flat-square)](https://packagist.org/packages/bytic/notifier)
[![Latest Stable Version](https://poser.pugx.org/bytic/notifier/v/stable)](https://packagist.org/packages/bytic/notifier)
[![Latest Unstable Version](https://poser.pugx.org/bytic/notifier/v/unstable)](https://packagist.org/packages/bytic/notifier)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Tests](https://github.com/bytic/notifier/actions/workflows/tests.yml/badge.svg)](https://github.com/bytic/notifier/actions/workflows/tests.yml)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/notifier.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/notifier)
[![StyleCI](https://styleci.io/repos/137596419/shield?branch=master)](https://styleci.io/repos/137596419)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/notifier.svg?style=flat-square)](https://packagist.org/packages/bytic/notifier)


## Installation

```bash
composer require bytic/notifier
```

PHP 8.1 or newer is needed. There is nothing to register: `config/notifier.php` is optional, and
`ByTIC\Notifications\NotificationServiceProvider` is only needed to get the services from the container.

## Usage

Add `ByTIC\Notifications\Notifiable` to the record that gets notifications, such as the user, and write a class for each
notification:

```php
use ByTIC\Notifications\Notification;
use Symfony\Component\Notifier\Notification\Notification as SymfonyNotification;

class OrderPaidNotification extends Notification
{
    public function __construct(private readonly Order $order)
    {
    }

    public function via($notifiable)
    {
        return ['email'];
    }

    public function toSymfony($notifiable)
    {
        return new SymfonyNotification('Order ' . $this->order->number . ' is paid');
    }
}

$user->notify(new OrderPaidNotification($order));
```

Someone without a record gets it too:

```php
use ByTIC\Notifier\Recipients\OnDemandNotifiable;

(new OnDemandNotifiable('office@example.com', '+40700000000'))->notify(new OrderPaidNotification($order));
```

To edit the texts and the recipients in the administration instead, use
[bytic/notifier-builder](https://github.com/bytic/notifier-builder).

### Channels

| Channel | Sends |
|---|---|
| `emailDb` | An e-mail to the table of `bytic/mail-module`, which sends it later. The default. It needs `generateMailBuilderClass()` in the notification. |
| `email`, `sms`, `chat/...`, `push`, `browser` | Through Symfony Notifier, see below. They need `toSymfony()`. |

Add a channel of your own in `config/notifier.php`:

```php
return [
    'channels' => ['telegram' => App\Notifications\TelegramChannel::class],
];
```

The class implements `ByTIC\Notifications\Channels\ChannelInterface`, and may be a service of the container. In code, use
`ChannelManager::instance()->extend('telegram', $channel)`.

## Symfony Notifier

A notification can use the channels of [Symfony Notifier](https://symfony.com/doc/current/notifier.html): `sms`,
`chat`, `email`, `push` and `browser`. Return their names from `via()`, and add a method `toSymfony()`:

```php
use Symfony\Component\Notifier\Notification\Notification as SymfonyNotification;

class OrderPaidNotification extends \ByTIC\Notifications\Notification
{
    public function via($notifiable)
    {
        return ['emailDb', 'sms', 'chat/slack'];
    }

    public function toSymfony($notifiable)
    {
        return new SymfonyNotification('Your order is paid');
    }
}
```

- `chat/slack` is the channel `chat` with the transport `slack`.
- `symfony` as a channel leaves the choice to the Symfony notification.
- `sms` uses the `phone_number` of the notifiable, and `email` its `email`, as `routeNotificationFor()` returns them.
- `$user->notify()` also accepts a Symfony notification, without a class of your own.

### Transports

With FrameworkBundle, configure `framework.notifier`. This needs `bytic/application` 2.2.

Without it, list the transports in `config/notifier.php`, and install their packages, such as `symfony/slack-notifier`:

```php
return [
    'chatter_transports' => ['slack' => env('SLACK_DSN')],
    'texter_transports' => ['twilio' => env('TWILIO_DSN')],
];
```

The channel `browser` needs FrameworkBundle.

E-mails go through `bytic/mail`, with the sender from `config/mail.php`. With FrameworkBundle, this needs
`bytic/application` 2.4, and Symfony's own mailer is used instead once `framework.mailer` has a DSN. Set the sender for
it under `framework.mailer.envelope.sender`.

### Inspiration
* https://github.com/fazland/Notifire
