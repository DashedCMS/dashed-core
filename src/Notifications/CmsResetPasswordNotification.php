<?php

namespace Dashed\DashedCore\Notifications;

use Dashed\DashedCore\Models\Customsetting;
use Filament\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Filaments resetmail voor het CMS-paneel zet geen afzender en valt daardoor
 * terug op mail.from uit de config. Staat die leeg (MAIL_FROM_ADDRESS=null),
 * dan weigert Symfony de mail ("An email must have a From or a Sender
 * header") en komt er geen resetlink aan. Net als de MFA-codemail gebruikt
 * deze het afzenderadres en de sitenaam uit de algemene instellingen.
 */
class CmsResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $mail = parent::toMail($notifiable);

        $fromEmail = Customsetting::get('site_from_email');

        if ($fromEmail) {
            $mail->from($fromEmail, Customsetting::get('site_name'));
        }

        return $mail;
    }
}
