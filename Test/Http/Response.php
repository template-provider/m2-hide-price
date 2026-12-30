<?php

declare(strict_types = 1);

namespace TemplateProvider\Hideprice\Test\Http;

use RuntimeException;

final readonly class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public int $status,
        public array $headers,
        public string $body,
    ) {
    }

    /**
     * The value at this path in the JSON body, or the whole body without a path.
     */
    public function json(int|string ...$path): mixed
    {
        $value = json_decode($this->body, true, 512, JSON_THROW_ON_ERROR);

        foreach ($path as $key) {
            if (!\is_array($value) || !\array_key_exists($key, $value)) {
                throw new RuntimeException('No "' . implode('.', $path) . '" in ' . $this->body);
            }

            $value = $value[$key];
        }

        return $value;
    }

    public function integer(int|string ...$path): int
    {
        $value = $this->json(...$path);

        return is_numeric($value) ? (int) $value : throw new RuntimeException('Not a number: ' . $this->body);
    }

    public function text(int|string ...$path): string
    {
        $value = $this->json(...$path);

        return \is_string($value) ? $value : throw new RuntimeException('Not a text: ' . $this->body);
    }

    /**
     * @return array<mixed>
     */
    public function list(int|string ...$path): array
    {
        $value = $this->json(...$path);

        return \is_array($value) ? $value : throw new RuntimeException('Not a list: ' . $this->body);
    }
}
