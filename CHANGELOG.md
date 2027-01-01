# Changelog

## 2.2.0 - Unreleased

### Added

- Channels of the application: the key `channels` in `config/notifier.php`, or `ChannelManager::extend()`.
- `OnDemandNotifiable`, to notify someone who has no record.
- `notify()` works when the application does not register `NotificationServiceProvider`.
- `ChannelManager::instance()` returns the manager of the application when there is one.
- Clear exceptions for a notification without a class or without an e-mail builder.

### Changed

- PHP 8.1 and Symfony 6.4 are the lowest versions. Older ones keep 2.1.
- composer.json names all the packages that the code uses directly.

## 2.1.1 - 2026-12-31

### Fixed

- With FrameworkBundle and `bytic/application` 2.4, e-mails use the settings of `config/mail.php` when
  `framework.mailer` is not configured. They failed without a sender before.

## 2.1.0 - 2026-12-31

### Added

- Notifications can use the channels of Symfony Notifier, such as `sms` and `chat/slack`. See the README.
- `notify()` accepts notifications written for Symfony.
