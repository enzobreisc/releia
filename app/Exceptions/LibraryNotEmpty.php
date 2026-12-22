<?php

namespace App\Exceptions;

use RuntimeException;

class LibraryNotEmpty extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The sample library can only be loaded into an empty library.');
    }
}
