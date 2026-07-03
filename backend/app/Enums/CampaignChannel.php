<?php

namespace App\Enums;

enum CampaignChannel: string
{
    case EMAIL = 'email';
    case SMS   = 'sms';
    case ZALO  = 'zalo';
    case PUSH  = 'push';
}
