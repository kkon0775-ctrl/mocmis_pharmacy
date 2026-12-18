<?php

namespace App\Notifications;

use App\Mail\PasswordResetMailMessage;
use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;

class ResetPasswordMail extends BaseResetPassword
{
    /**
     * Build the custom reset password email (HTML and plain text versions).
     *
     * @param  mixed  $notifiable
     * @return \App\Mail\PasswordResetMailMessage
     */
    public function toMail($notifiable)
    {
        $url = $this->resetUrl($notifiable);

        $mailable = new PasswordResetMailMessage($url);
        $mailable->to($notifiable->getEmailForPasswordReset());

        return $mailable;
    }
}
