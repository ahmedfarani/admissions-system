<?php

class Logger
{
    private $filePath;

    public function __construct()
    {
        $this->filePath = __DIR__ . '/../storage/ticket_activity.log';
    }

    public function logOpened($ticketId, $userId)
    {
        $this->append('OPENED', $ticketId, $userId);
    }

    public function logClosed($ticketId, $userId)
    {
        $this->append('CLOSED', $ticketId, $userId);
    }

    private function append($action, $ticketId, $userId)
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Gaza'));

        $line = sprintf(
            '%s | %s | ticket=%d | user=%d%s',
            $now->format('Y-m-d H:i'),
            $action,
            $ticketId,
            $userId,
            PHP_EOL
        );

        error_clear_last();
        $written = @file_put_contents($this->filePath, $line, FILE_APPEND | LOCK_EX);

        if ($written === false) {
            $error = error_get_last();
            $detail = $error['message'] ?? 'Unknown file write error.';

            throw new RuntimeException($detail);
        }

        if ($written !== strlen($line)) {
            throw new RuntimeException('Only part of the activity entry was written.');
        }
    }
}