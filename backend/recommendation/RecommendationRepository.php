<?php

declare(strict_types=1);

final class RecommendationRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @param string[] $keywords
     */
    public function matchResources(array $keywords, array $profile = [], array $context = [], int $limit = 8): array
    {
        $keywords = $this->expandedKeywords($keywords, $profile, $context);
        if ($keywords === []) {
            return $this->topResources($limit);
        }

        $matchQuery = $this->buildBooleanMatchQuery($keywords);
        $scoreParts = [];
        $whereParts = [];
        $params = [];

        foreach (array_values($keywords) as $index => $keyword) {
            $like = '%' . strtolower($keyword) . '%';

            $scoreTitle = "score_title_{$index}";
            $scoreCourse = "score_course_{$index}";
            $scoreKeywords = "score_keywords_{$index}";
            $scoreDescription = "score_description_{$index}";
            $scoreDepartment = "score_department_{$index}";
            $scoreLevel = "score_level_{$index}";
            $scoreLearningStyle = "score_learning_style_{$index}";
            $whereTitle = "where_title_{$index}";
            $whereCourse = "where_course_{$index}";
            $whereKeywords = "where_keywords_{$index}";
            $whereDescription = "where_description_{$index}";
            $whereDepartment = "where_department_{$index}";
            $whereLevel = "where_level_{$index}";
            $whereLearningStyle = "where_learning_style_{$index}";

            foreach ([
                $scoreTitle, $scoreCourse, $scoreKeywords, $scoreDescription, $scoreDepartment, $scoreLevel, $scoreLearningStyle,
                $whereTitle, $whereCourse, $whereKeywords, $whereDescription, $whereDepartment, $whereLevel, $whereLearningStyle,
            ] as $param) {
                $params[$param] = $like;
            }

            $scoreParts[] = "(CASE WHEN LOWER(title) LIKE :{$scoreTitle} THEN 5 ELSE 0 END)";
            $scoreParts[] = "(CASE WHEN LOWER(course) LIKE :{$scoreCourse} THEN 8 ELSE 0 END)";
            $scoreParts[] = "(CASE WHEN LOWER(keywords) LIKE :{$scoreKeywords} THEN 3 ELSE 0 END)";
            $scoreParts[] = "(CASE WHEN LOWER(description) LIKE :{$scoreDescription} THEN 1 ELSE 0 END)";
            $scoreParts[] = "(CASE WHEN LOWER(department) LIKE :{$scoreDepartment} THEN 2 ELSE 0 END)";
            $scoreParts[] = "(CASE WHEN LOWER(level) LIKE :{$scoreLevel} THEN 2 ELSE 0 END)";
            $scoreParts[] = "(CASE WHEN LOWER(learning_style) LIKE :{$scoreLearningStyle} THEN 2 ELSE 0 END)";
            $whereParts[] = "LOWER(title) LIKE :{$whereTitle} OR LOWER(course) LIKE :{$whereCourse} OR LOWER(keywords) LIKE :{$whereKeywords} OR LOWER(description) LIKE :{$whereDescription} OR LOWER(department) LIKE :{$whereDepartment} OR LOWER(level) LIKE :{$whereLevel} OR LOWER(learning_style) LIKE :{$whereLearningStyle}";
        }

        if ($matchQuery !== '') {
            $scoreParts[] = "(MATCH(title, course, description, keywords, department, level, learning_style) AGAINST (:match_score_query IN BOOLEAN MODE) * 2)";
            $whereParts[] = "MATCH(title, course, description, keywords, department, level, learning_style) AGAINST (:match_where_query IN BOOLEAN MODE)";
            $params['match_score_query'] = $matchQuery;
            $params['match_where_query'] = $matchQuery;
        }

        $sql = 'SELECT id, title, course, type, link, description, department, level, learning_style, difficulty, (' . implode(' + ', $scoreParts) . ') AS score
                FROM resources
                WHERE is_active = 1 AND (' . implode(' OR ', $whereParts) . ')
                ORDER BY score DESC, course ASC, title ASC
                LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function topResources(int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, title, course, type, link, description, department, level, learning_style, difficulty, 0 AS score
             FROM resources
             WHERE is_active = 1
             ORDER BY created_at DESC
             LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    private function buildBooleanMatchQuery(array $keywords): string
    {
        $segments = [];

        foreach ($keywords as $keyword) {
            $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $keyword);
            foreach (preg_split('/\s+/', trim((string) $clean)) as $segment) {
                if ($segment === '' || mb_strlen($segment) < 2) {
                    continue;
                }
                $segments[] = '+' . $segment;
            }
        }

        return implode(' ', array_slice(array_unique($segments), 0, 12));
    }

    public function record(int $userId, int $resourceId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO recommendations (user_id, resource_id, created_at)
             VALUES (:user_id, :resource_id, NOW())'
        );

        $stmt->execute([
            'user_id' => $userId,
            'resource_id' => $resourceId,
        ]);
    }

    public function allResources(): array
    {
        return $this->db
            ->query('SELECT id, title, course, type, link, description, keywords, department, level, learning_style, difficulty, is_active, created_at FROM resources ORDER BY created_at DESC')
            ->fetchAll();
    }

    public function createResource(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO resources
                (title, course, type, link, description, keywords, department, level, learning_style, difficulty, owner_id, is_active, created_at, updated_at)
             VALUES
                (:title, :course, :type, :link, :description, :keywords, :department, :level, :learning_style, :difficulty, :owner_id, :is_active, NOW(), NOW())'
        );
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    public function updateResource(int $id, array $data): void
    {
        $data['id'] = $id;
        unset($data['owner_id']);
        $stmt = $this->db->prepare(
            'UPDATE resources
             SET title = :title, course = :course, type = :type, link = :link,
                 description = :description, keywords = :keywords, department = :department,
                 level = :level, learning_style = :learning_style, difficulty = :difficulty,
                 is_active = :is_active, updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function resourcesForOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, title, course, type, link, description, keywords, department, level, learning_style, difficulty, is_active, created_at
             FROM resources
             WHERE owner_id = :owner_id
             ORDER BY created_at DESC'
        );
        $stmt->execute(['owner_id' => $ownerId]);

        return $stmt->fetchAll();
    }

    public function analyticsForOwner(int $ownerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.course, r.title, COUNT(rec.id) AS recommendation_count, MAX(rec.created_at) AS last_recommended
             FROM resources r
             LEFT JOIN recommendations rec ON rec.resource_id = r.id
             WHERE r.owner_id = :owner_id
             GROUP BY r.id, r.course, r.title
             ORDER BY recommendation_count DESC, r.title ASC'
        );
        $stmt->execute(['owner_id' => $ownerId]);

        return $stmt->fetchAll();
    }

    public function deleteResource(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM resources WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function historyForUser(int $userId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.title, r.course, r.type, r.link, r.description, r.department, r.level,
                    r.learning_style, r.difficulty, MAX(rec.created_at) AS recommended_at
             FROM recommendations rec
             INNER JOIN resources r ON r.id = rec.resource_id
             WHERE rec.user_id = :user_id
             GROUP BY r.id, r.title, r.course, r.type, r.link, r.description, r.department, r.level, r.learning_style, r.difficulty
             ORDER BY recommended_at DESC
             LIMIT :limit'
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    private function expandedKeywords(array $keywords, array $profile, array $context): array
    {
        $expanded = $keywords;
        $hasRequestedCourse = !empty($context['requested_courses']);
        if (!$hasRequestedCourse) {
            foreach (($profile['current_courses'] ?? []) as $course) {
                $expanded[] = $course;
            }
        }
        foreach (($profile['support_needs'] ?? []) as $need) {
            $expanded[] = $need;
        }
        foreach (($profile['preferred_resource_types'] ?? []) as $type) {
            $expanded[] = $type;
        }
        foreach (['department', 'level', 'learning_style'] as $field) {
            if (!empty($profile[$field])) {
                $expanded[] = (string) $profile[$field];
            }
        }
        if (!empty($context['support_category'])) {
            $expanded[] = (string) $context['support_category'];
        }
        foreach (($context['support_challenges'] ?? []) as $challenge) {
            $expanded[] = $challenge;
        }

        return Validator::keywords($expanded);
    }
}
