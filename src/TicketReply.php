<?php

class TicketReply
{
    private int $id;
    private int $ticketId;
    private int $authorId;
    private string $message;
    private ?string $createdAt;

    public function __construct(
        int $id,
        int $ticketId,
        int $authorId,
        string $message,
        ?string $createdAt
    ) {
        $this->id = $id;
        $this->ticketId = $ticketId;
        $this->authorId = $authorId;
        $this->message = $message;
        $this->createdAt = $createdAt;
    }
    public function getMessage(): string
    {
        return $this->message;
    }
}