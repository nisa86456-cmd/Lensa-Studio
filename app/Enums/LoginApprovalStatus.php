<?php

namespace App\Enums;

enum LoginApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Expired = 'expired';
}
