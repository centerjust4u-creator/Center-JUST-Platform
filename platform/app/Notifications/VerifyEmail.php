<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Sent in the background, so a slow or failing mail server never breaks registration. */
class VerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    use Queueable;
}
