<?php

namespace App\Enums;

enum AuthorshipRole: string
{
    case FirstAuthor = 'first_author';
    case CoAuthor = 'co_author';
    case CorrespondingAuthor = 'corresponding_author';

    public function label(): string
    {
        return match ($this) {
            self::FirstAuthor => 'Penulis Pertama',
            self::CoAuthor => 'Penulis Pendamping (Co-Author)',
            self::CorrespondingAuthor => 'Penulis Korespondensi',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
            ],
            self::cases(),
        );
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
