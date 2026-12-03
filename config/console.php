<?php
return [
    'commands' => [
        'admin:bootstrap' => app\command\AdminBootstrap::class,
        'migrate' => app\command\Migrate::class,
        'rule:scan' => app\command\RuleScan::class,
        'rule:grant' => app\command\RuleGrant::class,
        'log:cleanup' => app\command\OperationLogCleanup::class,
    ],
];
