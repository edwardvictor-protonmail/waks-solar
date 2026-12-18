<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ShareholderEmailNotification;
use App\Notifications\ShareholderInAppNotification;
use Illuminate\Support\Facades\Notification;
use LogicException;

class ShareholderNotificationDelivery
{
    public function notify(
        User $recipient,
        string $title,
        string $message,
        ?array $action = null,
    ): void {
        $recipient->notify(new ShareholderInAppNotification($title, $message, $action));

        if ($recipient->hasVerifiedEmail() && $this->mailConfigured()) {
            Notification::send($recipient, new ShareholderEmailNotification);
        }
    }

    public function mailConfigured(): bool
    {
        $explicitlyEnabled = config('communications.email_enabled');
        if ($explicitlyEnabled === false) {
            return false;
        }

        $mailer = (string) config('mail.default');
        $mailerConfig = config('mail.mailers.'.$mailer, []);
        $transport = $mailerConfig['transport'] ?? $mailer;
        $fromAddress = (string) config('mail.from.address', '');

        $configured = ! in_array($transport, ['log', 'array', 'failover'], true)
            && $fromAddress !== ''
            && ! str_ends_with(strtolower($fromAddress), '@example.com')
            && ! ($transport === 'smtp'
                && in_array(strtolower((string) ($mailerConfig['host'] ?? '')), ['localhost', '127.0.0.1', ''], true));

        if (! $configured) {
            if ($explicitlyEnabled === true) {
                throw new LogicException('Shareholder email notifications are enabled but no usable mail provider is configured.');
            }

            return false;
        }

        return true;
    }
}
