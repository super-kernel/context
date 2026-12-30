<?php

declare(strict_types=1);

namespace SuperKernel\Context\Exception;

use RuntimeException;

/**
 * Raised by ApplicationContext::getContainer() when DI's ContainerProvider cannot create the application container;
 * the previous exception holds the cause.
 */
final class ContainerInitializationException extends RuntimeException
{
}
