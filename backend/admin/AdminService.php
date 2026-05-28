<?php

declare(strict_types=1);

final class AdminService
{
    public function __construct(
        private readonly RecommendationRepository $resources
    ) {
    }

    public function resources(): array
    {
        return $this->resources->allResources();
    }

    public function createResource(array $body, ?int $ownerId = null): int
    {
        $data = $this->validatedResource($body);
        $data['owner_id'] = $ownerId;
        return $this->resources->createResource($data);
    }

    public function updateResource(int $id, array $body): void
    {
        $this->resources->updateResource($id, $this->validatedResource($body));
    }

    public function deleteResource(int $id): void
    {
        $this->resources->deleteResource($id);
    }

    private function validatedResource(array $body): array
    {
        $type = strtoupper(Validator::string($body['type'] ?? '', 'type', 2, 20));
        if (!in_array($type, ['PDF', 'VIDEO', 'LINK'], true)) {
            Http::json(['error' => 'type must be PDF, VIDEO, or LINK.'], 422);
        }

        $link = Validator::string($body['link'] ?? '', 'link', 5, 500);
        if (!filter_var($link, FILTER_VALIDATE_URL)) {
            Http::json(['error' => 'link must be a valid URL.'], 422);
        }

        return [
            'title' => Validator::string($body['title'] ?? '', 'title', 2, 180),
            'course' => strtoupper(Validator::string($body['course'] ?? '', 'course', 2, 30)),
            'type' => $type,
            'link' => $link,
            'description' => Validator::string($body['description'] ?? '', 'description', 0, 1000),
            'keywords' => implode(',', Validator::keywords($body['keywords'] ?? [])),
            'department' => Validator::string($body['department'] ?? '', 'department', 0, 120),
            'level' => Validator::string($body['level'] ?? '', 'level', 0, 30),
            'learning_style' => Validator::string($body['learning_style'] ?? '', 'learning_style', 0, 50),
            'difficulty' => Validator::string($body['difficulty'] ?? '', 'difficulty', 0, 30),
            'owner_id' => null,
            'is_active' => array_key_exists('is_active', $body) ? (!empty($body['is_active']) ? 1 : 0) : 1,
        ];
    }
}
