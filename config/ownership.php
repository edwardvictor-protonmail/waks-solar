<?php

return [
    'approvals_required' => max(1, (int) env('OWNERSHIP_APPROVALS_REQUIRED', 1)),
];
