<?php
/**
 * Reusable Logger
 * Writes to file with timestamp and level.
 */
class Logger {
    private $filePath;

    public function __construct(string $filePath = 'logs/app.log') {
        $this->filePath = $filePath;
        $dir = dirname($this->filePath);
        if (!is_dir($dir) && $dir !== '.') {
            mkdir($dir, 0755, true);
        }
    }

    public function info(string $message): void {
        $this->write('INFO', $message);
    }

    public function error(string $message): void {
        $this->write('ERROR', $message);
    }

    public function debug(string $message): void {
        $this->write('DEBUG', $message);
    }

    private function write(string $level, string $message): void {
        $line = '[' . date('Y-m-d H:i:s') . '] [' . $level . '] ' . $message . PHP_EOL;
        file_put_contents($this->filePath, $line, FILE_APPEND | LOCK_EX);
    }
}
