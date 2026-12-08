<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use Illuminate\Mail\Mailer;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Mail\Transport\LogTransport;

/**
 * Laravel's mail manager with the two things the shop adds: the `smtp` mailer takes the panel account at run time, and a
 * failed delivery on a real transport is written to the message log. The in-memory and log transports cannot fail.
 */
class ShopMailManager extends MailManager
{
    private const string PANEL_MAILER = 'smtp';

    /**
     * @param  array<string, mixed>  $config
     */
    public function build($config): Mailer
    {
        /** @var Mailer $mailer */
        $mailer = parent::build($config);
        $transport = $mailer->getSymfonyTransport();

        if (! $transport instanceof ArrayTransport && ! $transport instanceof LogTransport) {
            $mailer->setSymfonyTransport(new RecordingTransport($transport));
        }

        return $mailer;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getConfig(string $name)
    {
        /** @var array<string, mixed>|null $config */
        $config = parent::getConfig($name);

        return $name === self::PANEL_MAILER && $config !== null ? $this->app->make(SmtpSettings::class)->apply($config) : $config;
    }
}
