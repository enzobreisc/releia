<?php

namespace App\Services\Ai\Chat;

use RuntimeException;

/** The server accepted the request but did not answer in time: it is running, so it is not "unreachable". */
final class ChatModelTimedOut extends RuntimeException {}
