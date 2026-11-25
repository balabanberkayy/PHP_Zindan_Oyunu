<?php

declare(strict_types=1);

namespace App\Model;

class Monster
{
    public function __construct(
        public string $type,
        public string $name,
        public string $emoji,
        public int $hp,
        public int $maxHp,
        public int $atk,
        public int $def,
        public int $scoreValue
    ) {
    }

    /** @return array<string, int|string> */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'name' => $this->name,
            'emoji' => $this->emoji,
            'hp' => $this->hp,
            'maxHp' => $this->maxHp,
            'atk' => $this->atk,
            'def' => $this->def,
            'scoreValue' => $this->scoreValue,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['type'],
            (string) $data['name'],
            (string) $data['emoji'],
            (int) $data['hp'],
            (int) $data['maxHp'],
            (int) $data['atk'],
            (int) $data['def'],
            (int) $data['scoreValue']
        );
    }
}