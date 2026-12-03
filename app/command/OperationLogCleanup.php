<?php
declare(strict_types=1);

namespace app\command;

use app\service\SystemSettingsService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;
use Throwable;

class OperationLogCleanup extends Command
{
    protected function configure(): void
    {
        $this->setName('log:cleanup')->setDescription('清理超过保留天数的操作日志');
    }

    protected function execute(Input $input, Output $output): int
    {
        $days = 180;
        try {
            $maintenance = SystemSettingsService::all()[SystemSettingsService::KEY_MAINTENANCE];
            if ((int) ($maintenance['log_retention_days'] ?? 0) > 0) {
                $days = (int) $maintenance['log_retention_days'];
            }
        } catch (Throwable $e) {
            $days = 180;
        }

        $count = Db::name('operation_logs')
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - $days * 86400))
            ->delete();

        $output->writeln('cleaned operation logs: ' . $count);

        return self::SUCCESS;
    }
}
