<?php

namespace App\Support\Mail;

use RuntimeException;

/**
 * The mail server could not be used. The message is written for an admin to read.
 */
class SmtpConnectionException extends RuntimeException {}
