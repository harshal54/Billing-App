<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class CustomResetPasswordNotification extends Notification
{
    use Queueable;

    protected $url;
    protected $user;

    public function __construct($url,$user)
    {
        $this->url = $url;
        $this->user = $user;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Reset Your Password')
            ->view('emails.forgot-password-api', [
                'resetUrl'  => $this->url,
                'name'  => $this->user->first_name,
            ]);
    }
}
