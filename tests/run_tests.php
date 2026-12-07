<?php
/**
 * Tests for the business rules and the recommendation engine.
 * They use a temporary SQLite database, so MySQL is not needed.
 *
 *   php tests/run_tests.php
 */

putenv('DB_DRIVER=sqlite');
putenv('SQLITE_PATH=' . sys_get_temp_dir() . '/hostel_test_' . getmypid() . '.sqlite');
require_once __DIR__ . '/../includes/bootstrap.php';

$passed = 0;
$failed = 0;

function check(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        $test();
        $passed++;
        echo "  ✓ $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  ✗ $name\n      " . $e->getMessage() . "\n";
    }
}

function assert_true($condition, string $message = 'Assertion failed'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assert_throws(callable $fn, string $contains): void
{
    try {
        $fn();
    } catch (RuleError $e) {
        assert_true(str_contains($e->getMessage(), $contains),
            "Expected error containing \"$contains\", got \"{$e->getMessage()}\"");
        return;
    }
    throw new RuntimeException("Expected an error containing \"$contains\"");
}

// ------------------------------------------------------------------ fixtures
install_schema();
$north = insert('hostels', ['name' => 'North Hall', 'gender' => 'male']);
$south = insert('hostels', ['name' => 'South Hall', 'gender' => 'female']);
$room = fn (int $hostel, string $number, int $floor, string $type, int $fee, int $ac = 0, int $bath = 0) =>
    insert('rooms', ['hostel_id' => $hostel, 'number' => $number, 'floor' => $floor, 'room_type' => $type,
        'capacity' => ROOM_CAPACITY[$type], 'monthly_fee' => $fee, 'has_ac' => $ac, 'attached_bath' => $bath]);
$single = $room($north, '101', 1, 'single', 8000, 1, 1);
$double = $room($north, '201', 2, 'double', 6000, 1);
$triple = $room($north, '301', 3, 'triple', 3600);
$femaleDouble = $room($south, '201', 2, 'double', 6000, 1);

$warden = create_user('Warden', 'warden@test.bd', 'secret1', 'warden');
$rahim = create_user('Rahim', 'rahim@test.bd', 'secret1', 'student', ['gender' => 'male', 'student_id' => 'S1']);
$karim = create_user('Karim', 'karim@test.bd', 'secret1', 'student', ['gender' => 'male', 'student_id' => 'S2']);
$nusrat = create_user('Nusrat', 'nusrat@test.bd', 'secret1', 'student', ['gender' => 'female', 'student_id' => 'S3']);

$form = ['preferred_type' => 'double', 'preferred_floor' => '2', 'max_budget' => '6500',
         'sleep_schedule' => 'early', 'study_style' => 'quiet', 'needs_ac' => 'on'];

echo "Smart Hostel tests\n";

check('passwords are hashed, never stored as plain text', function () use ($rahim) {
    $hash = value('SELECT password_hash FROM users WHERE id = ?', [$rahim]);
    assert_true($hash !== 'secret1' && password_verify('secret1', $hash));
});

check('registration validates input', function () {
    assert_throws(fn () => register_student(['name' => 'X', 'email' => 'bad', 'password' => '1',
        'confirm' => '2', 'gender' => '', 'student_id' => '']), 'valid email');
    assert_throws(fn () => register_student(['name' => 'X', 'email' => 'rahim@test.bd', 'password' => 'secret1',
        'confirm' => 'secret1', 'gender' => 'male', 'student_id' => 'S9']), 'already exists');
});

check('cosine similarity of identical vectors is 1', function () {
    assert_true(abs(cosine_similarity([1, 0, 1], [1, 0, 1]) - 1.0) < 1e-9);
    assert_true(cosine_similarity([1, 0], [0, 1]) == 0.0);
});

check('recommendations rank the matching room first and respect gender', function () use ($rahim, $form, $double) {
    $id = submit_application($rahim, $form);
    $recs = recommend_rooms(application_find($id));
    assert_true($recs[0]['room']['id'] === $double, 'Expected the double room on floor 2 first');
    foreach ($recs as $rec) {
        assert_true($rec['room']['hostel_gender'] === 'male', 'Recommended a room in a female hostel');
    }
    assert_true(in_array('Double room as requested', $recs[0]['reasons'], true));
});

check('a student can only have one pending application', function () use ($rahim, $form) {
    assert_throws(fn () => submit_application($rahim, $form), 'under review');
});

check('invalid application values are rejected', function () use ($karim) {
    assert_throws(fn () => submit_application($karim, ['preferred_type' => 'palace']), 'valid value');
});

check('approving allocates a bed and notifies the student', function () use ($rahim, $double) {
    $appId = (int) value("SELECT id FROM applications WHERE student_id = ? AND status = 'pending'", [$rahim]);
    approve_application($appId, $double);
    assert_true(application_find($appId)['status'] === 'approved');
    assert_true(room_find($double)['vacancies'] === 1);
    assert_true(current_allocation($rahim)['room_id'] == $double);
    assert_true(unread_count($rahim) === 1);
});

check('a student with a room cannot apply again', function () use ($rahim, $form) {
    assert_throws(fn () => submit_application($rahim, $form), 'already have a room');
});

check('rooms in a hostel for another gender cannot be allocated', function () use ($nusrat, $form, $single) {
    $appId = submit_application($nusrat, $form);
    assert_throws(fn () => approve_application($appId, $single), 'different gender');
});

check('a full room cannot be allocated', function () use ($karim, $form, $single) {
    $other = create_user('Tanvir', 'tanvir@test.bd', 'secret1', 'student', ['gender' => 'male', 'student_id' => 'S4']);
    approve_application(submit_application($other, $form), $single);
    $appId = submit_application($karim, $form);
    assert_throws(fn () => approve_application($appId, $single), 'not available');
});

check('roommate compatibility rewards matching habits', function () use ($karim, $double) {
    $app = application_find((int) value("SELECT id FROM applications WHERE student_id = ?", [$karim]));
    [$score, $mates] = roommate_compatibility($app, room_find($double));
    assert_true($mates === 1 && $score == 1.0, "Expected full compatibility, got $score");
});

check('rejecting records the note and notifies', function () use ($nusrat) {
    $appId = (int) value("SELECT id FROM applications WHERE student_id = ?", [$nusrat]);
    reject_application($appId, 'No beds this semester');
    assert_true(application_find($appId)['status'] === 'rejected');
    assert_throws(fn () => reject_application($appId), 'already been decided');
});

check('complaint lifecycle', function () use ($rahim) {
    assert_throws(fn () => submit_complaint($rahim, 'plumbing', 'short'), 'at least 10');
    $id = submit_complaint($rahim, 'plumbing', 'The tap is leaking badly.');
    update_complaint($id, 'resolved', 'Fixed by plumber.');
    $c = row('SELECT * FROM complaints WHERE id = ?', [$id]);
    assert_true($c['status'] === 'resolved' && $c['response'] === 'Fixed by plumber.' && $c['room_id'] !== null);
});

check('visitor check-in and check-out', function () use ($rahim, $nusrat, $warden) {
    assert_throws(fn () => visitor_check_in($nusrat, 'Guest', '', '', $warden), 'Choose a resident');
    $id = visitor_check_in($rahim, 'Mr. Karim', 'Father', '', $warden);
    assert_true(visitor_check_out($id) === 'Mr. Karim');
    assert_throws(fn () => visitor_check_out($id), 'already checked out');
});

check('ending a stay frees the bed', function () use ($rahim, $double) {
    $allocation = current_allocation($rahim);
    end_allocation((int) $allocation['id']);
    assert_true(current_allocation($rahim) === null);
    assert_true(room_find($double)['occupied'] === 0);
});

@unlink(getenv('SQLITE_PATH'));
echo "\n$passed passed, $failed failed\n";
exit($failed ? 1 : 0);
