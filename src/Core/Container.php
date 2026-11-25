<?php

namespace App\Core;

use LogicException;
use ReflectionClass;
use ReflectionNamedType;

// Minimal dependency-injection container: builds a class by reading its
// constructor type hints, and shares one instance of each class per request.
final class Container
{
    /** @var array<string, object> */
    private array $instances = [];

    // Register a ready-made object (e.g. the PDO connection).
    public function set(string $id, object $instance): void
    {
        $this->instances[$id] = $instance;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function get(string $id): object
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        $class = new ReflectionClass($id);
        $arguments = [];
        foreach ($class->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if (!$type instanceof ReflectionNamedType || $type->isBuiltin()) {
                throw new LogicException("Cannot autowire \${$parameter->getName()} of $id.");
            }
            $arguments[] = $this->get($type->getName());
        }

        return $this->instances[$id] = $class->newInstanceArgs($arguments);
    }
}
