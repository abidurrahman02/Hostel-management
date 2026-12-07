<?php
/**
 * Business rules. Pages call these functions instead of writing SQL
 * directly, which keeps the rules in one place and makes them testable.
 */

const ROOM_TYPES = ['single', 'double', 'triple'];
const ROOM_CAPACITY = ['single' => 1, 'double' => 2, 'triple' => 3];
const COMPLAINT_CATEGORIES = ['electrical', 'plumbing', 'furniture', 'cleaning', 'internet', 'other'];

class RuleError extends RuntimeException
{
}

// ------------------------------------------------------------------ rooms

const ROOM_SELECT = "SELECT r.*, h.name AS hostel_name, h.gender AS hostel_gender,
        (SELECT COUNT(*) FROM allocations a WHERE a.room_id = r.id AND a.active = 1) AS occupied
    FROM rooms r JOIN hostels h ON h.id = r.hostel_id";

function room_find(int $id): ?array
{
    $room = row(ROOM_SELECT . ' WHERE r.id = ?', [$id]);
    return $room ? room_extend($room) : null;
}

function rooms_in_hostel(int $hostelId): array
{
    return array_map('room_extend',
        rows(ROOM_SELECT . ' WHERE r.hostel_id = ? ORDER BY r.number', [$hostelId]));
}

function rooms_with_vacancy(?string $gender): array
{
    $sql = ROOM_SELECT . ' WHERE r.is_active = 1';
    $params = [];
    if ($gender) {
        $sql .= ' AND h.gender = ?';
        $params[] = $gender;
    }
    $rooms = array_map('room_extend', rows($sql . ' ORDER BY h.name, r.number', $params));
    return array_values(array_filter($rooms, fn ($r) => $r['vacancies'] > 0));
}

function room_extend(array $room): array
{
    foreach (['id', 'hostel_id', 'floor', 'capacity', 'monthly_fee', 'has_ac', 'attached_bath',
                 'is_active', 'occupied'] as $key) {
        $room[$key] = (int) $room[$key];
    }
    $room['vacancies'] = $room['capacity'] - $room['occupied'];
    $room['label'] = $room['hostel_name'] . ' · Room ' . $room['number'];
    return $room;
}

function room_occupants(int $roomId): array
{
    return rows("SELECT u.id, u.name, a.id AS allocation_id, a.start_date
                 FROM allocations a JOIN users u ON u.id = a.student_id
                 WHERE a.room_id = ? AND a.active = 1 ORDER BY u.name", [$roomId]);
}

function hostels_with_occupancy(): array
{
    $hostels = rows('SELECT * FROM hostels ORDER BY name');
    foreach ($hostels as &$hostel) {
        $hostel['capacity'] = (int) value('SELECT COALESCE(SUM(capacity), 0) FROM rooms
                                           WHERE hostel_id = ? AND is_active = 1', [$hostel['id']]);
        $hostel['occupied'] = (int) value('SELECT COUNT(*) FROM allocations a JOIN rooms r ON r.id = a.room_id
                                           WHERE r.hostel_id = ? AND a.active = 1', [$hostel['id']]);
        $hostel['rooms'] = (int) value('SELECT COUNT(*) FROM rooms WHERE hostel_id = ? AND is_active = 1',
            [$hostel['id']]);
    }
    return $hostels;
}

function current_allocation(int $studentId): ?array
{
    $allocation = row('SELECT * FROM allocations WHERE student_id = ? AND active = 1', [$studentId]);
    if ($allocation) {
        $allocation['room'] = room_find((int) $allocation['room_id']);
    }
    return $allocation;
}

// ------------------------------------------------------------------ notifications

function notify(int $userId, string $message): void
{
    insert('notifications', ['user_id' => $userId, 'message' => $message, 'created_at' => now()]);
}

function unread_count(int $userId): int
{
    return (int) value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

// ------------------------------------------------------------------ users

function register_student(array $f): int
{
    $email = strtolower(trim($f['email'] ?? ''));
    $errors = [];
    if (trim($f['name'] ?? '') === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($f['password'] ?? '') < 6) $errors[] = 'Password must be at least 6 characters.';
    if (($f['password'] ?? '') !== ($f['confirm'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!in_array($f['gender'] ?? '', ['male', 'female'], true)) {
        $errors[] = 'Please select your gender (used to assign the right hostel).';
    }
    if (trim($f['student_id'] ?? '') === '') $errors[] = 'Student ID is required.';
    if (!$errors && value('SELECT 1 FROM users WHERE email = ?', [$email])) {
        $errors[] = 'An account with this email already exists.';
    }
    if (!$errors && value('SELECT 1 FROM users WHERE student_id = ?', [trim($f['student_id'])])) {
        $errors[] = 'This student ID is already registered.';
    }
    if ($errors) {
        throw new RuleError(implode(' ', $errors));
    }
    return create_user(trim($f['name']), $email, $f['password'], 'student', [
        'gender' => $f['gender'], 'student_id' => trim($f['student_id']),
        'department' => trim($f['department'] ?? ''), 'phone' => trim($f['phone'] ?? ''),
    ]);
}

function create_user(string $name, string $email, string $password, string $role, array $extra = []): int
{
    return insert('users', array_merge([
        'name' => $name, 'email' => strtolower($email),
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role, 'created_at' => now(),
    ], $extra));
}

// ------------------------------------------------------------------ applications

function application_find(int $id): ?array
{
    return row("SELECT a.*, u.name AS student_name, u.student_id AS student_code, u.department,
                       u.gender AS student_gender
                FROM applications a JOIN users u ON u.id = a.student_id WHERE a.id = ?", [$id]);
}

function submit_application(int $studentId, array $f): int
{
    if (current_allocation($studentId)) {
        throw new RuleError('You already have a room. Contact the warden to request a change.');
    }
    if (value("SELECT 1 FROM applications WHERE student_id = ? AND status = 'pending'", [$studentId])) {
        throw new RuleError('You already have an application under review.');
    }
    $type = $f['preferred_type'] ?? '';
    $floor = int_input($f['preferred_floor'] ?? null, 1, 6);
    $budget = int_input($f['max_budget'] ?? null, 1000, 50000);
    $sleep = $f['sleep_schedule'] ?? '';
    $study = $f['study_style'] ?? '';
    if (!in_array($type, ROOM_TYPES, true) || $floor === null || $budget === null
        || !in_array($sleep, ['early', 'late'], true) || !in_array($study, ['quiet', 'social'], true)) {
        throw new RuleError('Please complete every field with a valid value.');
    }
    return insert('applications', [
        'student_id' => $studentId, 'preferred_type' => $type, 'preferred_floor' => $floor,
        'max_budget' => $budget, 'needs_ac' => empty($f['needs_ac']) ? 0 : 1,
        'needs_attached_bath' => empty($f['needs_attached_bath']) ? 0 : 1,
        'sleep_schedule' => $sleep, 'study_style' => $study,
        'note' => trim($f['note'] ?? '') ?: null, 'created_at' => now(),
    ]);
}

/** Approve an application and give the student a bed, inside one transaction. */
function approve_application(int $applicationId, int $roomId, string $note = ''): void
{
    db()->beginTransaction();
    try {
        $app = application_find($applicationId);
        if (!$app || $app['status'] !== 'pending') {
            throw new RuleError('This application has already been decided.');
        }
        $room = room_find($roomId);
        if (!$room || !$room['is_active'] || $room['vacancies'] <= 0) {
            throw new RuleError('That room is not available any more. Pick another one.');
        }
        if ($app['student_gender'] && $room['hostel_gender'] !== $app['student_gender']) {
            throw new RuleError('That room is in a hostel for a different gender.');
        }
        q("UPDATE applications SET status = 'approved', room_id = ?, decision_note = ?, decided_at = ?
           WHERE id = ?", [$roomId, $note ?: null, now(), $applicationId]);
        insert('allocations', ['student_id' => $app['student_id'], 'room_id' => $roomId,
            'application_id' => $applicationId, 'start_date' => now()]);
        notify((int) $app['student_id'], 'Your hostel application was approved: ' . $room['label'] . '.');
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

function reject_application(int $applicationId, string $note = ''): void
{
    $app = application_find($applicationId);
    if (!$app || $app['status'] !== 'pending') {
        throw new RuleError('This application has already been decided.');
    }
    q("UPDATE applications SET status = 'rejected', decision_note = ?, decided_at = ? WHERE id = ?",
        [$note ?: null, now(), $applicationId]);
    notify((int) $app['student_id'],
        'Your hostel application was not approved.' . ($note ? " Note: $note" : ''));
}

function end_allocation(int $allocationId): array
{
    $allocation = row('SELECT a.*, u.name FROM allocations a JOIN users u ON u.id = a.student_id
                       WHERE a.id = ? AND a.active = 1', [$allocationId]);
    if (!$allocation) {
        throw new RuleError('This stay has already ended.');
    }
    $room = room_find((int) $allocation['room_id']);
    q('UPDATE allocations SET active = 0, end_date = ? WHERE id = ?', [now(), $allocationId]);
    notify((int) $allocation['student_id'], 'Your stay in ' . $room['label'] . ' has ended.');
    return ['name' => $allocation['name'], 'room' => $room['label']];
}

// ------------------------------------------------------------------ complaints

function submit_complaint(int $studentId, string $category, string $description): int
{
    $description = trim($description);
    if (!in_array($category, COMPLAINT_CATEGORIES, true) || mb_strlen($description) < 10) {
        throw new RuleError('Choose a category and describe the problem (at least 10 characters).');
    }
    $allocation = current_allocation($studentId);
    return insert('complaints', [
        'student_id' => $studentId, 'room_id' => $allocation['room_id'] ?? null,
        'category' => $category, 'description' => $description,
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

function update_complaint(int $complaintId, string $status, string $response): void
{
    if (!in_array($status, ['open', 'in_progress', 'resolved'], true)) {
        throw new RuleError('Unknown status.');
    }
    $complaint = row('SELECT * FROM complaints WHERE id = ?', [$complaintId]);
    if (!$complaint) {
        throw new RuleError('Complaint not found.');
    }
    q('UPDATE complaints SET status = ?, response = ?, updated_at = ? WHERE id = ?',
        [$status, trim($response) ?: $complaint['response'], now(), $complaintId]);
    notify((int) $complaint['student_id'], 'Your ' . $complaint['category'] . ' complaint is now '
        . str_replace('_', ' ', $status) . '.');
}

// ------------------------------------------------------------------ visitors

function visitor_check_in(int $studentId, string $name, string $relation, string $phone, int $staffId): int
{
    $name = trim($name);
    if ($name === '' || !current_allocation($studentId)) {
        throw new RuleError('Choose a resident and enter the visitor\'s name.');
    }
    $id = insert('visitors', ['student_id' => $studentId, 'visitor_name' => $name,
        'relation' => trim($relation) ?: null, 'phone' => trim($phone) ?: null,
        'check_in' => now(), 'logged_by' => $staffId]);
    notify($studentId, "Visitor $name has checked in to see you.");
    return $id;
}

function visitor_check_out(int $visitorId): string
{
    $visit = row('SELECT * FROM visitors WHERE id = ? AND check_out IS NULL', [$visitorId]);
    if (!$visit) {
        throw new RuleError('This visitor has already checked out.');
    }
    q('UPDATE visitors SET check_out = ? WHERE id = ?', [now(), $visitorId]);
    return $visit['visitor_name'];
}
