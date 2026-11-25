<?php

declare(strict_types=1);

namespace App\Model;

class Item
{
    public function __construct(
        public string $type,
        public string $name,
        public string $emoji,
        public int $value
    ) {
    }

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'name' => $this->name,
            'emoji' => $this->emoji,
            'value' => $this->value,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['type'],
            (string) $data['name'],
            (string) $data['emoji'],
            (int) $data['value']
        );
    }
}