<?php

declare(strict_types=1);

namespace Trawis\Base\Cron;

use RuntimeException;

/** A failure that the task expected and explains itself. The message goes to the output of cron, not to the error log. */
final class TaskFailed extends RuntimeException {}
