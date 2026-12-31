# notifier
notifications component for bytic library

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/notifier.svg?style=flat-square)](https://packagist.org/packages/bytic/notifier)
[![Latest Stable Version](https://poser.pugx.org/bytic/notifier/v/stable)](https://packagist.org/packages/bytic/notifier)
[![Latest Unstable Version](https://poser.pugx.org/bytic/notifier/v/unstable)](https://packagist.org/packages/bytic/notifier)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/bytic/notifier/master.svg?style=flat-square)](https://travis-ci.org/bytic/framework)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/notifier.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/notifier)
[![StyleCI](https://styleci.io/repos/137596419/shield?branch=master)](https://styleci.io/repos/137596419)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/notifier.svg?style=flat-square)](https://packagist.org/packages/bytic/notifier)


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
