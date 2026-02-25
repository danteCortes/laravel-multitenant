<?php

namespace DevCortes\LaravelMultitenant\Exceptions;

use Exception;

/**
 * DatabaseCreationException
 * 
 * This exception is thrown when database creation fails.
 */
class DatabaseCreationException extends Exception
{
    /**
     * Create a new exception instance
     *
     * @param string $message
     */
    public function __construct(string $message = "Failed to create database")
    {
        parent::__construct($message);
    }
}
