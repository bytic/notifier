# Changelog

## 2.1.1 - Unreleased

### Fixed

- With FrameworkBundle and `bytic/application` 2.4, e-mails use the settings of `config/mail.php` when
  `framework.mailer` is not configured. They failed without a sender before.

## 2.1.0 - 2026-12-31

### Added

- Notifications can use the channels of Symfony Notifier, such as `sms` and `chat/slack`. See the README.
- `notify()` accepts notifications written for Symfony.
