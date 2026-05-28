<?php

declare(strict_types=1);

final class RecommendationService
{
    public function __construct(private readonly RecommendationRepository $repository)
    {
    }

    /**
     * @param string[] $keywords
     */
    public function recommend(int $userId, array $keywords, array $context = []): array
    {
        $profile = $context['profile'] ?? [];
        $resources = $keywords === []
            ? $this->repository->topResources()
            : $this->repository->matchResources($keywords, $profile, $context);
        $resources = $this->filterRequestedCourse($resources, $context['requested_courses'] ?? [], $keywords);
        $resources = $this->uniqueResources($resources);

        foreach ($resources as $resource) {
            $this->repository->record($userId, (int) $resource['id']);
        }

        return array_map(static fn (array $resource): array => [
            'title' => $resource['title'],
            'course' => $resource['course'],
            'type' => $resource['type'],
            'link' => $resource['link'],
            'description' => $resource['description'],
            'department' => $resource['department'] ?? '',
            'level' => $resource['level'] ?? '',
            'learning_style' => $resource['learning_style'] ?? '',
            'difficulty' => $resource['difficulty'] ?? '',
            'score' => (int) $resource['score'],
            'reason' => self::reason($resource, $keywords, $context),
        ], $resources);
    }

    private static function reason(array $resource, array $keywords, array $context): string
    {
        $course = (string) ($resource['course'] ?? '');
        $category = (string) ($context['support_category'] ?? 'your request');
        $keyword = $keywords[0] ?? $course;

        if ($course !== '') {
            return "Matched {$course} with {$category} and {$keyword}.";
        }

        return "Matched this material with {$category}.";
    }

    private function uniqueResources(array $resources): array
    {
        $seen = [];
        $unique = [];

        foreach ($resources as $resource) {
            $key = mb_strtolower(($resource['title'] ?? '') . '|' . ($resource['link'] ?? ''));
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $resource;
        }

        return $unique;
    }

    private function filterRequestedCourse(array $resources, array $requestedCourses, array $keywords): array
    {
        $courses = $requestedCourses !== [] ? $requestedCourses : array_values(array_filter($keywords, static function (string $keyword): bool {
            return (bool) preg_match('/^[a-z]{2,4}\s?\d{3}$/i', $keyword);
        }));

        if ($courses === []) {
            return $resources;
        }

        $normalized = array_map(static fn (string $course): string => preg_replace('/\s+/', '', mb_strtolower($course)), $courses);
        $filtered = array_values(array_filter($resources, static function (array $resource) use ($normalized): bool {
            $course = preg_replace('/\s+/', '', mb_strtolower((string) ($resource['course'] ?? '')));
            foreach ($normalized as $requested) {
                if ($course === $requested || str_contains($course, $requested) || str_contains($requested, $course)) {
                    return true;
                }
            }

            return false;
        }));

        return $filtered;
    }
}
