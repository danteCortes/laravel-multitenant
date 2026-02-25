<?php

namespace DevCortes\LaravelMultitenant\Exceptions;

use Exception;

/**
 * TenantCreationException
 * 
 * This exception is thrown when tenant creation fails.
 */
class TenantCreationException extends Exception
{
    /**
     * Create a new exception instance
     *
     * @param string $message
     */
    public function __construct(string $message = "Failed to create tenant")
    {
        parent::__construct($message);
    }
}
