<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan alur bisnis (mis. loncat status, ubah order yang sudah terkunci). */
class WorkflowException extends RuntimeException {}
