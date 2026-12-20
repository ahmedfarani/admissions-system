<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Logger.php';
require_once __DIR__ . '/../models/Ticket.php';
require_once __DIR__ . '/../models/TicketReply.php';

class TicketController
{
    private Ticket $ticket;
    private TicketReply $ticketReply;
    private Logger $logger;

    public function __construct()
    {
        $database = new Database();
        $conn = $database->getConnection();

        $this->ticket = new Ticket($conn);
        $this->ticketReply = new TicketReply($conn);
        $this->logger = new Logger();
    }

    public function create()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit;
        }

        if ($_SESSION['role'] !== 'student') {
            http_response_code(403);
            exit('Access denied.');
        }

        $subject = '';
        $category = '';
        $question = '';
        $error = '';

        $message = $_SESSION['ticket_creation_message'] ?? '';
        unset($_SESSION['ticket_creation_message']);

        if (!isset($_SESSION['create_ticket_token'])) {
            $_SESSION['create_ticket_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $this->input('token');

            if (!hash_equals($_SESSION['create_ticket_token'], $token)) {
                http_response_code(403);
                exit('Invalid form token.');
            }

            $subject = trim($this->input('subject'));
            $category = $this->input('category');
            $question = trim($this->input('question'));

            if ($subject === '' || mb_strlen($subject) > 150) {
                $error = 'Enter a subject of 1 to 150 characters.';

            } elseif (!in_array($category, Ticket::CATEGORIES, true)) {
                $error = 'Select a valid category.';

            } elseif ($question === '' || strlen($question) > 65535) {
                $error = 'Enter a valid question within 65,535 bytes.';

            } else {
                $studentId = $_SESSION['user_id'];

                $ticketId = $this->ticket->create(
                    $studentId,
                    $subject,
                    $category,
                    $question
                );

                $message = "Ticket #$ticketId was created successfully.";

                try {
                    $this->logger->logOpened($ticketId, $studentId);
                } catch (RuntimeException $e) {
                    error_log($e->getMessage());
                    $message = "Ticket #$ticketId was created, but logging failed.";
                }

                $_SESSION['ticket_creation_message'] = $message;
                unset($_SESSION['create_ticket_token']);

                header('Location: create_ticket.php', true, 303);
                exit;
            }
        }

        return [
            'subject' => $subject,
            'category' => $category,
            'question' => $question,
            'error' => $error,
            'message' => $message
        ];
    }

    public function studentDashboard()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit;
        }

        if ($_SESSION['role'] !== 'student') {
            http_response_code(403);
            exit('Access denied.');
        }

        $studentId = $_SESSION['user_id'];

        return $this->ticket->getByStudentId($studentId);
    }

    public function adminDashboard()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            exit('Access denied.');
        }

        $category = $_GET['category'] ?? '';

        if (!in_array($category, Ticket::CATEGORIES, true)) {
            $category = '';
        }

        $tickets = $this->ticket->getAll($category);

        return [
            'tickets' => $tickets,
            'category' => $category
        ];
    }

    public function show()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit;
        }

        $userId = $_SESSION['user_id'];
        $role = $_SESSION['role'];

        if (!in_array($role, ['student', 'admin'], true)) {
            http_response_code(403);
            exit('Access denied.');
        }

        $ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$ticketId || $ticketId < 1) {
            http_response_code(400);
            exit('Invalid ticket ID.');
        }

        $ticket = $this->ticket->getById($ticketId, $userId, $role);

        if (!$ticket) {
            http_response_code(404);
            exit('Ticket not found.');
        }

        $replyError = '';
        $replyMessage = '';

        if (!isset($_SESSION['reply_token'])) {
            $_SESSION['reply_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $this->input('reply_token');

            if (!hash_equals($_SESSION['reply_token'], $token)) {
                http_response_code(403);
                exit('Invalid form token.');
            }

            $action = $this->input('action');
            $replyMessage = trim($this->input('message'));

            if ($ticket['status'] === 'closed') {
                $replyError = 'This ticket is already closed.';

            } elseif ($action === 'close') {
                $this->closeTicket($ticketId, $userId, $role);

            } elseif ($action === 'reply' || $action === 'reply_close') {

                if ($replyMessage === '') {
                    $replyError = 'Enter your reply.';

                } elseif (mb_strlen($replyMessage) > 2000) {
                    $replyError = 'Reply must not exceed 2000 characters.';

                } else {
                    $close = $action === 'reply_close';

                    if ($close && $role !== 'admin') {
                        http_response_code(403);
                        exit('Access denied.');
                    }

                    $saved = $this->ticketReply->addReply(
                        $ticketId,
                        $userId,
                        $replyMessage,
                        $role,
                        $close
                    );

                    if ($saved) {

                        if ($close) {
                            $this->logClosure($ticketId, $userId);
                        }

                        header('Location: ticket.php?id=' . $ticketId, true, 303);
                        exit;
                    }

                    $replyError = 'This ticket no longer accepts replies.';
                }

            } else {
                $replyError = 'Invalid action.';
            }
        }

        $replies = $this->ticketReply->getByTicketId($ticketId);

        $warning = $_SESSION['log_warning'] ?? '';
        unset($_SESSION['log_warning']);

        return [
            'ticket' => $ticket,
            'ticketId' => $ticketId,
            'replies' => $replies,
            'replyError' => $replyError,
            'replyMessage' => $replyMessage,
            'isAdmin' => $role === 'admin',
            'warning' => $warning
        ];
    }

    private function closeTicket($ticketId, $userId, $role)
    {
        if ($role !== 'admin') {
            http_response_code(403);
            exit('Access denied.');
        }

        $closed = $this->ticket->close($ticketId);

        if ($closed) {
            $this->logClosure($ticketId, $userId);
        }

        header('Location: ticket.php?id=' . $ticketId, true, 303);
        exit;
    }

    private function logClosure($ticketId, $userId)
    {
        try {
            $this->logger->logClosed($ticketId, $userId);

        } catch (RuntimeException $e) {
            error_log($e->getMessage());

            $_SESSION['log_warning'] =
                'Ticket closed successfully, but logging failed.';
        }
    }

    private function input($name)
    {
        $value = $_POST[$name] ?? '';

        if (is_string($value)) {
            return $value;
        }

        return '';
    }
}