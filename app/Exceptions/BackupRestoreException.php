<?php

namespace App\Exceptions;

use RuntimeException;

/** Galat pemulihan backup yang pesannya aman & berguna ditampilkan langsung ke pengguna. */
class BackupRestoreException extends RuntimeException {}
