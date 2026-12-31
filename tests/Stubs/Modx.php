<?php

declare(strict_types=1);

namespace MODX\Revolution {
    class modX
    {
        public const LOG_LEVEL_ERROR = 1;
        public const LOG_LEVEL_INFO = 2;

        public $context;
        public $resource;
        public $event;
        public $services;
        public array $options = [];
        public array $logs = [];
        public $cacheManager;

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

        public function getCacheManager()
        {
            if ($this->cacheManager === null) {
                $this->cacheManager = new class {
                    public array $entries = [];
                    public int $gets = 0;
                    public int $sets = 0;

                    public function get($key, $options = [])
                    {
                        ++$this->gets;
                        $partition = $options[\xPDO\xPDO::OPT_CACHE_KEY] ?? 'default';
                        $entry = $this->entries[$partition][$key] ?? null;
                        if ($entry === null) {
                            return false;
                        }
                        if ($entry['expires'] > 0 && $entry['expires'] < time()) {
                            unset($this->entries[$partition][$key]);
                            return false;
                        }

                        return $entry['data'];
                    }

                    public function set($key, &$var, $lifetime = 0, $options = [])
                    {
                        ++$this->sets;
                        $partition = $options[\xPDO\xPDO::OPT_CACHE_KEY] ?? 'default';
                        $this->entries[$partition][$key] = [
                            'data' => $var,
                            'expires' => $lifetime > 0 ? time() + $lifetime : 0,
                        ];

                        return true;
                    }
                };
            }

            return $this->cacheManager;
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

namespace xPDO {
    class xPDO
    {
        public const OPT_CACHE_KEY = 'xPDO_opt_cache_key';
    }
}
