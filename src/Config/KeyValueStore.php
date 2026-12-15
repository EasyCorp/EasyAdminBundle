<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Config;

/**
 * Code adapted from https://github.com/adbario/php-dot-notation/blob/2.x/src/Dot.php
 * Copyright (c) Riku Särkinen <riku@adbar.io> - MIT License.
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class KeyValueStore
{
    /**
     * @param array<string, mixed> $map
     */
    private function __construct(
        private array $map,
        private readonly ?string $delimiter,
    ) {
    }

    /**
     * @param array<string, mixed> $keyValuePairs
     */
    public static function new(array $keyValuePairs = [], ?string $delimiter = '.'): self
    {
        return new self($keyValuePairs, $delimiter);
    }

    public function isEmpty(): bool
    {
        return 0 === \count($this->map);
    }

    public function has(string $key): bool
    {
        if (0 === \count($this->map)) {
            return false;
        }

        $items = $this->map;
        if (\array_key_exists($key, $items)) {
            return true;
        }

        foreach ($this->segments($key) as $segment) {
            if (!\is_array($items) || !\array_key_exists($segment, $items)) {
                return false;
            }

            $items = $items[$segment];
        }

        return true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (\array_key_exists($key, $this->map)) {
            return $this->map[$key];
        }

        if (null !== $this->delimiter && !str_contains($key, $this->delimiter)) {
            return $default;
        }

        $items = $this->map;
        foreach ($this->segments($key) as $segment) {
            if (!\is_array($items) || !\array_key_exists($segment, $items)) {
                return $default;
            }

            $items = &$items[$segment];
        }

        return $items;
    }

    public function set(string $key, mixed $value): void
    {
        $segments = $this->segments($key);
        if (\count($segments) > 1) {
            // a literal dotted key would shadow the nested value in get()
            unset($this->map[$key]);
        }

        $items = &$this->map;
        foreach ($segments as $segment) {
            if (!isset($items[$segment]) || !\is_array($items[$segment])) {
                $items[$segment] = [];
            }

            $items = &$items[$segment];
        }

        $items = $value;
    }

    public function setIfNotSet(string $key, mixed $value): void
    {
        if (!$this->has($key)) {
            $this->set($key, $value);
        }
    }

    /**
     * @param array<string, mixed> $keyValuePairs
     */
    public function setAll(array $keyValuePairs): void
    {
        foreach ($keyValuePairs as $key => $value) {
            $this->set($key, $value);
        }
    }

    public function delete(string $key): void
    {
        if (\array_key_exists($key, $this->map)) {
            unset($this->map[$key]);

            return;
        }

        $items = &$this->map;
        $segments = $this->segments($key);
        $lastSegment = array_pop($segments);

        foreach ($segments as $segment) {
            if (!isset($items[$segment]) || !\is_array($items[$segment])) {
                return;
            }

            $items = &$items[$segment];
        }

        unset($items[$lastSegment]);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->map;
    }

    /**
     * @return string[]
     */
    private function segments(string $key): array
    {
        if (null === $this->delimiter || '' === $this->delimiter) {
            return [$key];
        }

        return explode($this->delimiter, $key);
    }
}
