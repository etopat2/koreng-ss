<?php

declare(strict_types=1);

return ['retention_days' => (int) env('KSS_BACKUP_RETENTION_DAYS', 30)];
