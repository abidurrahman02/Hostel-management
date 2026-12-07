<?php
/**
 * AI-based room recommendation engine (pure PHP, no external libraries).
 *
 * Every room with a free bed in a hostel of the right gender is scored on
 * three signals and then ranked:
 *
 * 1. Preference match (50%)
 *    The student's wishes and each room's features become numeric vectors
 *    (room type, floor, fee, AC, attached bath) compared with cosine similarity.
 *
 * 2. Roommate compatibility (30%)
 *    How well the student's sleep schedule and study style match the people
 *    already in the room. An empty room scores a neutral 0.5.
 *
 * 3. Learned from history (20%)
 *    A k-nearest-neighbours search finds the past approved students whose
 *    preferences are closest (Euclidean distance) and checks how often they
 *    were placed in rooms of the same type and a nearby floor.
 *
 * Rooms over budget are penalised but still listed as a fallback. Each
 * recommendation carries short reasons so the decision is transparent.
 */

const REC_WEIGHTS = ['preference' => 0.5, 'roommates' => 0.3, 'history' => 0.2];
const REC_OVER_BUDGET_PENALTY = 0.35;
const REC_NEIGHBOURS = 5;
const REC_MAX_FLOOR = 6;
const REC_MAX_FEE = 12000;

function one_hot_type(string $type): array
{
    return [$type === 'single' ? 1.0 : 0.0, $type === 'double' ? 1.0 : 0.0, $type === 'triple' ? 1.0 : 0.0];
}

function room_vector(array $room): array
{
    return array_merge(one_hot_type($room['room_type']), [
        $room['floor'] / REC_MAX_FLOOR,
        min($room['monthly_fee'], REC_MAX_FEE) / REC_MAX_FEE,
        $room['has_ac'] ? 1.0 : 0.0,
        $room['attached_bath'] ? 1.0 : 0.0,
    ]);
}

function preference_vector(array $app): array
{
    return array_merge(one_hot_type($app['preferred_type']), [
        $app['preferred_floor'] / REC_MAX_FLOOR,
        min((int) $app['max_budget'], REC_MAX_FEE) / REC_MAX_FEE,
        $app['needs_ac'] ? 1.0 : 0.0,
        $app['needs_attached_bath'] ? 1.0 : 0.0,
    ]);
}

function cosine_similarity(array $a, array $b): float
{
    $dot = $normA = $normB = 0.0;
    foreach ($a as $i => $value) {
        $dot += $value * $b[$i];
        $normA += $value * $value;
        $normB += $b[$i] * $b[$i];
    }
    return ($normA == 0.0 || $normB == 0.0) ? 0.0 : $dot / (sqrt($normA) * sqrt($normB));
}

function lifestyle_vector(array $app): array
{
    return [
        array_search($app['preferred_type'], ROOM_TYPES, true) / 2,
        $app['preferred_floor'] / REC_MAX_FLOOR,
        min((int) $app['max_budget'], REC_MAX_FEE) / REC_MAX_FEE,
        $app['needs_ac'] ? 1.0 : 0.0,
        $app['sleep_schedule'] === 'late' ? 1.0 : 0.0,
        $app['study_style'] === 'social' ? 1.0 : 0.0,
    ];
}

function euclidean_distance(array $a, array $b): float
{
    $sum = 0.0;
    foreach ($a as $i => $value) {
        $sum += ($value - $b[$i]) ** 2;
    }
    return sqrt($sum);
}

/** k-NN: the past approved applications most similar to this one. */
function nearest_past_applications(array $app, int $k = REC_NEIGHBOURS): array
{
    $past = rows("SELECT a.*, r.room_type AS given_type, r.floor AS given_floor
                  FROM applications a JOIN rooms r ON r.id = a.room_id
                  WHERE a.status = 'approved' AND a.student_id <> ?", [$app['student_id']]);
    if (count($past) < 2) {
        return [];
    }
    $target = lifestyle_vector($app);
    usort($past, fn ($x, $y) =>
        euclidean_distance($target, lifestyle_vector($x)) <=> euclidean_distance($target, lifestyle_vector($y)));
    return array_slice($past, 0, $k);
}

function history_affinity(array $neighbours, array $room): float
{
    if (!$neighbours) {
        return 0.5;
    }
    $hits = 0.0;
    foreach ($neighbours as $past) {
        $hits += 0.6 * ($past['given_type'] === $room['room_type'] ? 1 : 0);
        $hits += 0.4 * (abs($past['given_floor'] - $room['floor']) <= 1 ? 1 : 0);
    }
    return $hits / count($neighbours);
}

/** Returns [score 0..1, number of current roommates]. */
function roommate_compatibility(array $app, array $room): array
{
    $mates = rows("SELECT ap.sleep_schedule, ap.study_style FROM allocations al
                   JOIN applications ap ON ap.id = al.application_id
                   WHERE al.room_id = ? AND al.active = 1", [$room['id']]);
    if (!$mates) {
        return [0.5, 0];
    }
    $matches = 0.0;
    foreach ($mates as $mate) {
        $matches += 0.5 * ($mate['sleep_schedule'] === $app['sleep_schedule'] ? 1 : 0);
        $matches += 0.5 * ($mate['study_style'] === $app['study_style'] ? 1 : 0);
    }
    return [$matches / count($mates), count($mates)];
}

/** The best rooms for an application, highest score first. */
function recommend_rooms(array $app, int $limit = 5): array
{
    $gender = $app['student_gender'] ?? value('SELECT gender FROM users WHERE id = ?', [$app['student_id']]);
    $rooms = rooms_with_vacancy($gender ?: null);
    if (!$rooms) {
        return [];
    }
    $preferences = preference_vector($app);
    $neighbours = nearest_past_applications($app);

    $results = [];
    foreach ($rooms as $room) {
        $prefScore = cosine_similarity($preferences, room_vector($room));
        [$mateScore, $mateCount] = roommate_compatibility($app, $room);
        $histScore = history_affinity($neighbours, $room);
        $score = REC_WEIGHTS['preference'] * $prefScore
               + REC_WEIGHTS['roommates'] * $mateScore
               + REC_WEIGHTS['history'] * $histScore;

        $reasons = [];
        if ($room['room_type'] === $app['preferred_type']) {
            $reasons[] = ucfirst($room['room_type']) . ' room as requested';
        }
        if ($room['floor'] === (int) $app['preferred_floor']) {
            $reasons[] = 'On preferred floor ' . $room['floor'];
        }
        if ($room['monthly_fee'] <= $app['max_budget']) {
            $reasons[] = 'Within budget (' . taka($room['monthly_fee']) . '/month)';
        } else {
            $score -= REC_OVER_BUDGET_PENALTY;
            $reasons[] = 'Over budget by ' . taka($room['monthly_fee'] - (int) $app['max_budget']);
        }
        if ($app['needs_ac'] && $room['has_ac']) {
            $reasons[] = 'Has AC';
        }
        if ($mateCount && $mateScore >= 0.75) {
            $reasons[] = 'Compatible roommates';
        } elseif ($mateCount && $mateScore <= 0.25) {
            $reasons[] = 'Roommates have different habits';
        }
        if ($neighbours && $histScore >= 0.7) {
            $reasons[] = 'Similar students were placed in similar rooms';
        }

        $results[] = [
            'room' => $room,
            'score' => max(0.0, min(1.0, $score)),
            'preference' => $prefScore,
            'roommates' => $mateScore,
            'history' => $histScore,
            'reasons' => $reasons,
        ];
    }

    usort($results, fn ($a, $b) =>
        [$b['score'], $a['room']['monthly_fee']] <=> [$a['score'], $b['room']['monthly_fee']]);
    return array_slice($results, 0, $limit);
}
