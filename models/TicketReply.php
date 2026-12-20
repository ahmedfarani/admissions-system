<?php

require_once __DIR__ . '/Ticket.php';

class TicketReply
{
    private mysqli $conn;
    private Ticket $ticket;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->ticket = new Ticket($conn);
    }

    public function getByTicketId($ticketId)
    {
        $sql = "SELECT r.id, r.author_id, r.message, r.created_at,
                   u.first_name, u.last_name, u.role
            FROM ticket_replies r
            INNER JOIN users u ON r.author_id = u.id
            WHERE r.ticket_id = ?
            ORDER BY r.created_at ASC, r.id ASC";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param("i", $ticketId);

        $stmt->execute();

        $result = $stmt->get_result();

        $replies = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $replies;
    }

    public function addReply($ticketId, $authorId, $message, $role, $close = false)
    {
        if ($close && $role !== 'admin') {
            return false;
        }
        $this->conn->begin_transaction();

        try {
            $ticket = $this->ticket->getById(
                $ticketId, $authorId, $role, true
            );

            if (!$ticket || $ticket['status'] === 'closed') {
                $this->conn->rollback();
                return false;
            }

            $sql = "INSERT INTO ticket_replies (ticket_id, author_id, message)
                VALUES (?, ?, ?)";

            $stmt = $this->conn->prepare($sql);

            $stmt->bind_param("iis", $ticketId, $authorId, $message);

            $stmt->execute();

            $stmt->close();

            if ($close) {

                if (!$this->ticket->close($ticketId)) {
                    $this->conn->rollback();
                    return false;
                }

            } elseif ($role === 'admin' && $ticket['status'] === 'open') {

                $this->ticket->markInProgress($ticketId);
            }

            $this->conn->commit();

            return true;

        } catch (mysqli_sql_exception $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}