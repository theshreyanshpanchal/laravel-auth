<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Enums;

enum OtpPurpose: string
{
    case EMAIL_VERIFICATION = 'email_verification';
    case PASSWORD_RESET = 'password_reset';
}
