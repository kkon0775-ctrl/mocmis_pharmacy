<?php

namespace App\Mail;

use Illuminate\Mail\Mailable as BaseMailable;

class PasswordResetMailMessage extends BaseMailable
{
    /**
     * Absolute URL of the reset password page for the reset token.
     *
     * @var string
     */
    public $actionUrl;

    public function __construct(string $actionUrl)
    {
        $this->actionUrl = $actionUrl;
        $this->subject = 'OMCMIS Pharmacy – Password Reset Request';
        $this->view = 'emails.reset-password-html';
        $this->textView = 'emails.reset-password-plain';
        $this->viewData = ['actionUrl' => $actionUrl];
        $this->from(config('mail.from.address'), config('mail.from.name'));
    }
}
