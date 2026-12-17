<?php

require_once __DIR__ . '/Ticket.php';

class TicketRepository
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function insert(Ticket $ticket)
    {
        $sql = "INSERT INTO tickets (student_id, subject, category, question, status)
                VALUES (?, ?, ?, ?, ?)";

        $studentId = $ticket->getStudentId();
        $subject = $ticket->getSubject();
        $category = $ticket->getCategory();
        $question = $ticket->getQuestion();
        $status = $ticket->getStatus();

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('issss', $studentId, $subject, $category, $question, $status);

        try {
            $stmt->execute();
            return $stmt->insert_id;
        } finally {
            $stmt->close();
        }
    }

    public function findByStudentId(int $studentId): array
    {
        $sql = "SELECT id, subject, category, status, created_at
            FROM tickets
            WHERE student_id = ?
            ORDER BY created_at DESC, id DESC";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param('i', $studentId);
            $stmt->execute();
            $stmt->bind_result($id, $subject, $category, $status, $createdAt);

            $tickets = [];

            while ($stmt->fetch()) {
                $tickets[] = [
                    'id' => $id,
                    'subject' => $subject,
                    'category' => $category,
                    'status' => $status,
                    'created_at' => $createdAt,
                ];
            }

            return $tickets;
        } finally {
            $stmt->close();
        }
    }

    public function findForStudent(int $ticketId, int $studentId): ?array
    {
        $sql = "SELECT id, subject, category, question, status, created_at
            FROM tickets
            WHERE id = ? AND student_id = ?";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param('ii', $ticketId, $studentId);
            $stmt->execute();
            $stmt->bind_result($id, $subject, $category, $question, $status, $createdAt);

            if (!$stmt->fetch()) {
                return null;
            }

            return [
                'id' => $id,
                'subject' => $subject,
                'category' => $category,
                'question' => $question,
                'status' => $status,
                'created_at' => $createdAt,
            ];
        } finally {
            $stmt->close();
        }
    }

    public function findAllForAdmissions(): array
    {
        $sql = "SELECT t.id, t.subject, t.status, t.created_at,
                   u.first_name, u.last_name
            FROM tickets AS t
            INNER JOIN users AS u ON u.id = t.student_id
            ORDER BY t.created_at DESC, t.id DESC";

        $result = $this->conn->query($sql);

        try {
            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $result->free();
        }
    }

    public function findForAdmissions(int $ticketId): ?array
    {
        $sql = "SELECT id, subject, category, question, status, created_at
            FROM tickets
            WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param('i', $ticketId);
            $stmt->execute();
            $stmt->bind_result($id, $subject, $category, $question, $status, $createdAt);

            if (!$stmt->fetch()) {
                return null;
            }

            return [
                'id' => $id,
                'subject' => $subject,
                'category' => $category,
                'question' => $question,
                'status' => $status,
                'created_at' => $createdAt,
            ];
        } finally {
            $stmt->close();
        }
    }

    public function close(int $ticketId): bool
    {
        $sql = "UPDATE tickets
            SET status = 'closed', closed_at = CURRENT_TIMESTAMP
            WHERE id = ? AND status IN ('open', 'in_progress')";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param('i', $ticketId);
            $stmt->execute();

            return $stmt->affected_rows === 1;
        } finally {
            $stmt->close();
        }
    }
}