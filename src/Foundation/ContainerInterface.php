<?php

declare(strict_types=1);

namespace Strux\Foundation;

/**
 * Strux's PSR-11 container with its service lifecycle binding operations.
 */
interface ContainerInterface extends \Psr\Container\ContainerInterface
{
    /** Bind a service with the requested lifecycle. */
    public function bind(string $id, mixed $concrete, string $lifecycle = 'transient'): void;

    /** Bind a service that is resolved once and then shared. */
    public function singleton(string $id, mixed $concrete): void;

    /** Bind a service scoped to the current application scope. */
    public function scoped(string $id, mixed $concrete): void;

    /** Bind a service that is resolved anew each time. */
    public function transient(string $id, mixed $concrete): void;
}
