<?php

declare(strict_types=1);

namespace Strux\Support;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Strux\Component\Exceptions\Container\ContainerException;
use Strux\Foundation\Application;

/**
 * Class ContainerBridge
 *
 * Provides static access to core framework services, primarily the DI container.
 * This acts as a controlled service locator for global helper functions.
 */
class ContainerBridge
{
    private static ?ContainerInterface $container = null;
    private static ?Application $application = null;

    /**
     * Sets the global container instance.
     * This should be called once during application bootstrap.
     *
     * @param ContainerInterface $containerInstance
     * @return void
     */
    public static function setContainer(ContainerInterface $containerInstance): void
    {
        self::$container = $containerInstance;
        self::$application = null;
    }

    public static function hasContainer(): bool
    {
        return self::$container !== null;
    }

    public static function reset(): void
    {
        self::$container = null;
        self::$application = null;
    }

    public static function setApplication(Application $application): void
    {
        self::$application = $application;
    }

    public static function getApplication(): ?Application
    {
        return self::$application;
    }

    /**
     * Gets the global container instance.
     *
     * @return ContainerInterface
     * @throws ContainerException if the container has not been initialized.
     */
    public static function getContainer(): ContainerInterface
    {
        if (self::$container === null) {
            throw new ContainerException("ContainerBridge: The DI container has not been initialized. Call ContainerBridge::setContainer() first.");
        }
        return self::$container;
    }

    /**
     * Resolves a service from the container by its ID.
     *
     * @param string $id The ID of the service to retrieve.
     * @return mixed The resolved service.
     * @throws NotFoundExceptionInterface If the service is not found.
     * @throws ContainerExceptionInterface If any other error occurs during resolution.
     * @throws ContainerException if the container has not been initialized.
     */
    public static function resolve(string $id): mixed
    {
        return self::getContainer()->get($id);
    }

    /**
     * Instance method to get a service from the container.
     * This allows usage of ContainerBridge as an object if needed.
     *
     * @param string $id The ID of the service to retrieve.
     * @return mixed The resolved service.
     * @throws NotFoundExceptionInterface If the service is not found.
     * @throws ContainerExceptionInterface If any other error occurs during resolution.
     * @throws ContainerException if the container has not been initialized.
     */
    public static function get(string $id): mixed
    {
        return self::resolve($id);
    }

    /**
     * Checks if a service is registered in the container.
     *
     * @param string $id The ID of the service.
     * @return bool True if the service exists, false otherwise.
     * @throws ContainerException if the container has not been initialized.
     */
    public static function has(string $id): bool
    {
        return self::getContainer()->has($id);
    }
}
