<?php

declare(strict_types=1);

namespace MODX\Revolution {
    class modX
    {
        public const LOG_LEVEL_ERROR = 1;

        public $context;
        public $resource;
        public $event;
        public $services;
        public array $options = [];
        public array $logs = [];

        public function __construct()
        {
            $this->services = new class {
                private array $entries = [];

                public function add(string $id, $value): void
                {
                    $this->entries[$id] = $value;
                }

                public function has(string $id): bool
                {
                    return array_key_exists($id, $this->entries);
                }

                public function get(string $id)
                {
                    return $this->entries[$id] instanceof \Closure
                        ? ($this->entries[$id])()
                        : $this->entries[$id];
                }
            };
        }

        public function getOption(string $key, $options = null, $default = null)
        {
            return $this->options[$key] ?? $default;
        }

        public function log($level, $message, $target = ''): void
        {
            $this->logs[] = [$level, $message];
        }
    }

    class modContext
    {
        private array $data;

        public function __construct(array $data = [])
        {
            $this->data = $data;
        }

        public function get(string $key)
        {
            return $this->data[$key] ?? null;
        }
    }
}
