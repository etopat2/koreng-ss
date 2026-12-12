<?php

declare(strict_types=1);

namespace App\Support\Sync;

enum SyncStrategy: string
{
    case LwwFields = 'lww_fields';
    case AppendOnly = 'append_only';
    case LockedAfterApproval = 'locked_after_approval';
    case ServerAuthoritative = 'server_authoritative';
    case ManualReview = 'manual_review';
}
