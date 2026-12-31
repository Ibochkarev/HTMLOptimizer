<?php

declare(strict_types=1);

namespace HtmlOptimizer\Tests\Stubs;

final class FakeResource
{
    public $_output = '';

    public function __construct(private array $fields = [], string $output = '')
    {
        $this->_output = $output;
    }

    public function get(string $key)
    {
        return $this->fields[$key] ?? null;
    }

    public function getOne(string $class)
    {
        if ($class === 'ContentType' && isset($this->fields['mime_type'])) {
            return new class($this->fields['mime_type']) {
                public function __construct(private string $mime) {}

                public function get(string $key)
                {
                    return $key === 'mime_type' ? $this->mime : null;
                }
            };
        }

        return null;
    }
}
