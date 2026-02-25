<?php

namespace DevCortes\LaravelMultitenant\Exceptions;

use Exception;

/**
 * TenantNotFoundException
 * 
 * This exception is thrown when a tenant is not found in the database.
 */
class TenantNotFoundException extends Exception
{
    /**
     * Create a new exception instance
     *
     * @param string $message
     */
    public function __construct(string $message = "Tenant not found")
    {
        parent::__construct($message);
    }
}
