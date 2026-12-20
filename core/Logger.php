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
        $date = new DateTime('now', new DateTimeZone('Asia/Gaza'));
        $time = $date->format('Y-m-d H:i');

        $line = "$time | $action | ticket=$ticketId | user=$userId" . PHP_EOL;

        $result = file_put_contents($this->filePath, $line, FILE_APPEND | LOCK_EX);

        if ($result !== strlen($line)) {
            throw new RuntimeException('Failed to write to log file.');
        }
    }
}