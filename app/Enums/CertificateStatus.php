<?php

namespace App\Enums;

enum CertificateStatus: string
{
    case PENDING = 'pending';
    case ISSUED = 'issued';
    case REVOKED = 'revoked';
    case REPLACED = 'replaced';
    case EXPIRED = 'expired';
}
