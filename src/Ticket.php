<?php

class Ticket
{
    public const CATEGORIES = [
        'registration',
        'documents',
        'general',
    ];

    public const STATUS_OPEN = 'open';

    private $studentId;
    private $subject;
    private $category;
    private $question;
    private $status;

    private function __construct($studentId, $subject, $category, $question)
    {
        $this->studentId = $studentId;
        $this->subject = $subject;
        $this->category = $category;
        $this->question = $question;
        $this->status = self::STATUS_OPEN;
    }

    public static function open($studentId, $subject, $category, $question)
    {
        $subject = trim($subject);
        $question = trim($question);

        if ($subject === '' || mb_strlen($subject, 'UTF-8') > 150) {
            throw new InvalidArgumentException('Enter a subject of 1 to 150 characters.');
        }

        if (!in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException('Select a valid category.');
        }

        if ($question === '') {
            throw new InvalidArgumentException('Enter your question.');
        }

        return new self($studentId, $subject, $category, $question);
    }

    public function getStudentId()
    {
        return $this->studentId;
    }

    public function getSubject()
    {
        return $this->subject;
    }

    public function getCategory()
    {
        return $this->category;
    }

    public function getQuestion()
    {
        return $this->question;
    }

    public function getStatus()
    {
        return $this->status;
    }
}