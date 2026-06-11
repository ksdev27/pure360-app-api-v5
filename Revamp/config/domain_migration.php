<?php

/**
 * Domain migration tracker — add routes to legacy_migrated_routes.php per sprint.
 */
return [
    'auth-init' => ['status' => 'migrated', 'ops' => 9],
    'profile' => ['status' => 'v5_phase2', 'ops' => 12],
    'catalog' => ['status' => 'v3_view_migrated', 'ops' => 27, 'note' => 'view APIs except view_schedule'],
    'booking' => ['status' => 'v5_phase2', 'ops' => 7],
    'v5-auth' => ['status' => 'phase2_complete', 'ops' => 8],
    'notification' => ['status' => 'pending', 'ops' => 14],
    'admin' => ['status' => 'pending', 'ops' => 81],
    'client-lifecycle' => ['status' => 'pending', 'ops' => 13],
    'integrations' => ['status' => 'bridges_ready', 'ops' => 20],
    'misc' => ['status' => 'proxy', 'ops' => 130],
];
