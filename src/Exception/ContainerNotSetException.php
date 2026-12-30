<?php

declare(strict_types=1);

namespace SuperKernel\Context\Exception;

use RuntimeException;

/**
 * Raised by ApplicationContext::getContainer() when no container was set and super-kernel/di is not installed.
 */
final class ContainerNotSetException extends RuntimeException
{
}
