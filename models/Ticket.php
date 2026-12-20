<?php

class Ticket
{
    private mysqli $conn;

    public const CATEGORIES = [
        'registration',
        'documents',
        'general'
    ];

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function create($studentId, $subject, $category, $question)
    {
        $sql = "INSERT INTO tickets (student_id, subject, category, question)
            VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("isss", $studentId, $subject, $category, $question);

        $stmt->execute();

        $ticketId = $stmt->insert_id;

        $stmt->close();

        return $ticketId;
    }

    public function getByStudentId($studentId)
    {
        $sql = "SELECT id, subject, category, status, created_at
            FROM tickets
            WHERE student_id = ?
            ORDER BY created_at DESC, id DESC";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("i", $studentId);

        $stmt->execute();

        $result = $stmt->get_result();

        $tickets = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $tickets;
    }

    public function getAll($category = '')
    {
        $sql = "SELECT t.id, t.subject, t.category, t.status, t.created_at,
                   u.first_name, u.last_name
            FROM tickets t
            INNER JOIN users u ON t.student_id = u.id";

        if ($category !== '') {
            $sql .= " WHERE t.category = ?";
        }

        $sql .= " ORDER BY t.created_at DESC, t.id DESC";

        $stmt = $this->conn->prepare($sql);

        if ($category !== '') {
            $stmt->bind_param("s", $category);
        }

        $stmt->execute();

        $result = $stmt->get_result();

        $tickets = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $tickets;
    }

    public function getById($ticketId, $userId, $role, $lock = false)
    {
        $sql = "SELECT id, subject, category, question, status, created_at
            FROM tickets
            WHERE id = ?";

        if ($role !== 'admin') {
            $sql .= " AND student_id = ?";
        }

        if ($lock) {
            $sql .= " FOR UPDATE";
        }

        $stmt = $this->conn->prepare($sql);

        if ($role === 'admin') {
            $stmt->bind_param("i", $ticketId);
        } else {
            $stmt->bind_param("ii", $ticketId, $userId);
        }

        $stmt->execute();

        $result = $stmt->get_result();

        $ticket = $result->fetch_assoc();

        $stmt->close();

        return $ticket;
    }

    public function markInProgress($ticketId)
    {
        $sql = "UPDATE tickets
            SET status = 'in_progress'
            WHERE id = ? AND status = 'open'";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("i", $ticketId);

        $stmt->execute();

        $updated = $stmt->affected_rows;

        $stmt->close();

        return $updated === 1;
    }

    public function close($ticketId)
    {
        $sql = "UPDATE tickets
            SET status = 'closed', closed_at = CURRENT_TIMESTAMP
            WHERE id = ? AND status IN ('open', 'in_progress')";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("i", $ticketId);

        $stmt->execute();

        $updated = $stmt->affected_rows;

        $stmt->close();

        return $updated === 1;
    }
}