<?php
declare(strict_types=1);

namespace app\command;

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
        $days = 90;
        try {
            $configured = Db::name('settings')->where('setting_key', 'operation_log_retention_days')->value('setting_value');
            if ($configured !== null && (int) $configured > 0) {
                $days = (int) $configured;
            }
        } catch (Throwable $e) {
            $days = 90;
        }

        $count = Db::name('operation_logs')
            ->where('created_at', '<', date('Y-m-d H:i:s', time() - $days * 86400))
            ->delete();

        $output->writeln('cleaned operation logs: ' . $count);

        return self::SUCCESS;
    }
}
