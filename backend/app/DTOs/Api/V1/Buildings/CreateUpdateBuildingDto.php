<?php declare(strict_types=1);
namespace App\DTOs\Api\V1\Buildings;

class CreateUpdateBuildingDto
{
    public function __construct(
        public string $name,
        public int $floors,
        public int $rooms,
        public ?string $google_map_link,
    ) {}

    /**
     * @param array{
     *     name: string,
     *     floors: int,
     *     rooms: int,
     *     google_map_link?: string|null,
     * } $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            floors: (int) $data['floors'],
            rooms: (int) $data['rooms'],
            google_map_link: (string) $data['google_map_link'] ?? null,
        );
    }
}