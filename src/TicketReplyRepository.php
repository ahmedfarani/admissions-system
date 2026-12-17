<?php

require_once __DIR__ . '/TicketReply.php';

class TicketReplyRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function findByTicketId(int $ticketId): array
    {
        $sql = "SELECT r.id, r.author_id, r.message, r.created_at,
                       u.first_name, u.last_name
                FROM ticket_replies AS r
                INNER JOIN users AS u ON u.id = r.author_id
                WHERE r.ticket_id = ?
                ORDER BY r.created_at ASC, r.id ASC";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param('i', $ticketId);
            $stmt->execute();
            $stmt->bind_result($id, $authorId, $message, $createdAt, $firstName, $lastName);

            $replies = [];

            while ($stmt->fetch()) {
                $replies[] = [
                    'reply' => new TicketReply($id, $ticketId, $authorId, $message, $createdAt),
                    'author_name' => $firstName . ' ' . $lastName,
                ];
            }

            return $replies;
        } finally {
            $stmt->close();
        }
    }

    public function insertStudentReply(int $ticketId, int $studentId, string $message): bool
    {
        return $this->insertReply($ticketId, $studentId, $message, false);
    }

    public function insertAdmissionsReply(int $ticketId, int $adminId, string $message): bool
    {
        return $this->insertReply($ticketId, $adminId, $message, true);
    }

    private function insertReply(
        int $ticketId,
        int $authorId,
        string $message,
        bool $isAdmin
    ): bool {
        $this->conn->begin_transaction();

        try {
            $adminAccess = $isAdmin ? 1 : 0;
            $check = $this->conn->prepare(
                "SELECT status FROM tickets
             WHERE id = ? AND (student_id = ? OR ? = 1)
               AND status IN ('open', 'in_progress')
             FOR UPDATE"
            );

            try {
                $check->bind_param('iii', $ticketId, $authorId, $adminAccess);
                $check->execute();
                $check->bind_result($status);
                $canReply = $check->fetch();
            } finally {
                $check->close();
            }

            if (!$canReply) {
                $this->conn->rollback();
                return false;
            }

            $stmt = $this->conn->prepare(
                'INSERT INTO ticket_replies (ticket_id, author_id, message)
             VALUES (?, ?, ?)'
            );

            try {
                $stmt->bind_param('iis', $ticketId, $authorId, $message);
                $stmt->execute();
            } finally {
                $stmt->close();
            }

            if ($isAdmin && $status === 'open') {
                $update = $this->conn->prepare(
                    "UPDATE tickets SET status = 'in_progress' WHERE id = ?"
                );

                try {
                    $update->bind_param('i', $ticketId);
                    $update->execute();
                } finally {
                    $update->close();
                }
            }

            $this->conn->commit();
            return true;
        } catch (mysqli_sql_exception $exception) {
            $this->conn->rollback();
            throw $exception;
        }
    }
}