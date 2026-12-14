# Dispatcher
ByTIC Mail component

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/mail-module.svg?style=flat-square)](https://packagist.org/packages/bytic/mail-module)
[![Latest Stable Version](https://poser.pugx.org/bytic/mail-module/v/stable)](https://packagist.org/packages/bytic/mail-module)
[![Latest Unstable Version](https://poser.pugx.org/bytic/mail-module/v/unstable)](https://packagist.org/packages/bytic/mail-module)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/bytic/mail-module/master.svg?style=flat-square)](https://travis-ci.org/bytic/framework)
[![SensioLabsInsight](https://insight.sensiolabs.com/projects/92329f47-7940-4b14-91e9-45330b887bdd/mini.png)](https://insight.sensiolabs.com/projects/92329f47-7940-4b14-91e9-45330b887bdd)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/mail-module.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/mail-module)
[![StyleCI](https://styleci.io/repos/161640862/shield?branch=master)](https://styleci.io/repos/161640862)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/mail-module.svg?style=flat-square)](https://packagist.org/packages/bytic/mail-module)

## Email event notifications

Add `Nip\MailModule\Controllers\Traits\EmailNotificationTrait` to an API
controller and route an HTTP POST to its `emailNotification` action. Select the
adapter with `?mailer=sendgrid` or `?mailer=ses`. The controller must provide
`sendCode($status, $message)` and implement
`protected function authenticateEmailNotification(string $mailer, string $body): bool`.
The method must verify the provider's signature over the **unmodified** body
and return false for untrusted requests. For SNS, also enforce the expected
topic ARN and use a verifier that validates SNS signing certificate URLs.
The trait deliberately does not accept unauthenticated notifications.

Adapters parse the raw request body into a list of
`Nip\MailModule\Notifications\Notification` DTOs. Each DTO exposes typed
`emailId`, `email`, `event`, `timestamp`, `smtpId`, `category`, `values`,
`url`, `ip`, and `userAgent` properties. IDs are strings, timestamps are UTC,
and optional fields are nullable. Provider-specific metadata stays in `values`;
the processor and activity/link models consume the same DTO for every provider.
Custom adapters implement `NotificationAdapter::parse(string $body): array`
and return `list<Notification>`, not provider-specific arrays.

Configure SendGrid Event Webhook to include the `id_email` custom argument.
Configure SES event publishing to SNS, with an `id_email` message tag containing
the email record ID and, optionally, a `category` tag. The sending transport
must actually add these SES tags: the module's existing custom arguments are
handled by the SendGrid transport but are not automatically converted to SES
tags. Enable the desired SES configuration set and event types. SNS subscription
confirmation must be verified and completed separately; this action accepts
SNS `Notification` envelopes only.

Apply the module migrations before enabling click events. Events for missing
or unknown email IDs are ignored, as in the original SendGrid handler. Other
events are stored as activities; clicks increment the link's count. SES
recipient-specific bounce, complaint, and delivery events use the affected
recipients. Clicks with multiple possible recipients are rejected rather than
attributed incorrectly. Timestamps are stored in UTC.

Webhook processing is not idempotent: a provider retry, including after a
partial batch failure, can create duplicate activities or increment clicks
again. Existing link rows without a hash are not merged into new counts.
