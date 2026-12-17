<?php

class User
{
    private $id;
    private $firstName;
    private $lastName;
    private $email;
    private $role;
    private $passwordHash;

    public function __construct($id, $firstName, $lastName, $email, $role, $passwordHash)
    {
        $this->id = $id;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        $this->role = $role;
        $this->passwordHash = $passwordHash;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getFirstName()
    {
        return $this->firstName;
    }

    public function getLastName()
    {
        return $this->lastName;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getRole()
    {
        return $this->role;
    }

    public function verifyPassword($password)
    {
        return password_verify($password, $this->passwordHash);
    }
}