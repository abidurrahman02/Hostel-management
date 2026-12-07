<?php
/**
 * Creates the tables and loads demo data.
 *
 *   php database/seed.php            create tables, add demo data if the database is empty
 *   php database/seed.php --reset    delete everything first (SQLite only)
 *
 * In the browser, open install.php instead.
 */

require_once __DIR__ . '/../includes/bootstrap.php';

function seed_database(bool $reset = false): string
{
    global $config;
    if ($reset && $config['db_driver'] === 'sqlite' && file_exists($config['sqlite_path'])) {
        unlink($config['sqlite_path']);
    }
    install_schema();
    if (value('SELECT COUNT(*) FROM users') > 0) {
        return 'The database already has data. Nothing was changed.';
    }

    mt_srand(42);
    $pick = fn (array $items) => $items[mt_rand(0, count($items) - 1)];
    $first = [
        'male' => ['Rahim', 'Karim', 'Tanvir', 'Fahim', 'Sakib', 'Nayeem', 'Arif', 'Imran',
                   'Rafi', 'Shuvo', 'Mahin', 'Ridwan', 'Sabbir', 'Tamim', 'Jubayer', 'Hasib'],
        'female' => ['Nusrat', 'Sadia', 'Farhana', 'Tasnia', 'Mim', 'Raisa', 'Anika', 'Jannat',
                     'Sumaiya', 'Lamia', 'Tahmina', 'Afsana', 'Nabila', 'Riya', 'Sharmin', 'Ishrat'],
    ];
    $last = ['Hossain', 'Rahman', 'Islam', 'Ahmed', 'Chowdhury', 'Khan', 'Akter', 'Sarker'];
    $departments = ['CSE', 'SWE', 'EEE', 'BBA', 'English', 'Pharmacy', 'Civil'];
    $fees = ['single' => 7500, 'double' => 5000, 'triple' => 3500];
    $ago = fn (int $days, int $hours = 0) => date('Y-m-d H:i:s', time() - $days * 86400 - $hours * 3600);

    db()->beginTransaction();

    create_user('System Admin', 'admin@hostel.test', 'admin123', 'admin');
    $wardenId = create_user('Md. Warden', 'warden@hostel.test', 'warden123', 'warden');

    // Two hostels, 24 rooms each over four floors
    $hostels = [];
    foreach (['male' => 'North Hall', 'female' => 'South Hall'] as $gender => $name) {
        $hostels[$gender] = insert('hostels', ['name' => $name, 'gender' => $gender]);
        for ($floor = 1; $floor <= 4; $floor++) {
            foreach (['single', 'double', 'double', 'triple', 'triple', 'double'] as $i => $type) {
                $ac = $type !== 'triple' && mt_rand(1, 100) <= 45;
                $bath = $type === 'single' || mt_rand(1, 100) <= 30;
                insert('rooms', [
                    'hostel_id' => $hostels[$gender], 'number' => $floor . '0' . ($i + 1),
                    'floor' => $floor, 'room_type' => $type, 'capacity' => ROOM_CAPACITY[$type],
                    'monthly_fee' => $fees[$type] + ($ac ? 1500 : 0) + ($bath ? 500 : 0) + 100 * $floor,
                    'has_ac' => $ac ? 1 : 0, 'attached_bath' => $bath ? 1 : 0,
                ]);
            }
        }
    }

    $student = function (string $gender, int $n, ?string $email = null, ?string $name = null)
        use ($pick, $first, $last, $departments) {
        return create_user($name ?? $pick($first[$gender]) . ' ' . $pick($last),
            $email ?? "student$n@hostel.test", 'student123', 'student', [
                'gender' => $gender, 'student_id' => '02423100' . (51000 + $n),
                'department' => $pick($departments), 'phone' => '+8801' . mt_rand(300000000, 999999999),
            ]);
    };
    $application = function (int $studentId, int $daysAgo) use ($pick, $fees, $ago) {
        $type = $pick(['single', 'double', 'double', 'triple']);
        return [
            'student_id' => $studentId, 'preferred_type' => $type,
            'preferred_floor' => mt_rand(1, 4),
            'max_budget' => $fees[$type] + $pick([0, 1000, 2000, 3000]),
            'needs_ac' => mt_rand(1, 100) <= 40 ? 1 : 0,
            'needs_attached_bath' => mt_rand(1, 100) <= 30 ? 1 : 0,
            'sleep_schedule' => $pick(['early', 'late']), 'study_style' => $pick(['quiet', 'social']),
            'created_at' => $ago($daysAgo),
        ];
    };

    // Past residents: approved applications placed close to their wishes
    $n = 1;
    foreach ($hostels as $gender => $hostelId) {
        for ($i = 0; $i < 22; $i++, $n++) {
            $studentId = $student($gender, $n);
            $app = $application($studentId, mt_rand(20, 200));
            $appId = insert('applications', $app);
            $rooms = array_filter(rooms_in_hostel($hostelId), fn ($r) => $r['vacancies'] > 0);
            $matching = array_filter($rooms, fn ($r) => $r['room_type'] === $app['preferred_type']);
            $candidates = $matching ?: $rooms;
            usort($candidates, fn ($a, $b) =>
                [abs($a['floor'] - $app['preferred_floor']), $a['monthly_fee'] > $app['max_budget']]
                <=> [abs($b['floor'] - $app['preferred_floor']), $b['monthly_fee'] > $app['max_budget']]);
            $room = $candidates[0];
            $decided = date('Y-m-d H:i:s', strtotime($app['created_at']) + 2 * 86400);
            q("UPDATE applications SET status = 'approved', room_id = ?, decided_at = ? WHERE id = ?",
                [$room['id'], $decided, $appId]);
            insert('allocations', ['student_id' => $studentId, 'room_id' => $room['id'],
                'application_id' => $appId, 'start_date' => $decided]);
        }
    }

    // Students waiting for a decision, including the demo login
    $demo = $student('male', 900, 'abidur@student.test', 'Abidur Rahman');
    insert('applications', [
        'student_id' => $demo, 'preferred_type' => 'double', 'preferred_floor' => 2,
        'max_budget' => 7000, 'needs_ac' => 1, 'needs_attached_bath' => 0,
        'sleep_schedule' => 'late', 'study_style' => 'quiet',
        'note' => 'Prefer a room near the stairs.', 'created_at' => $ago(0, 5),
    ]);
    foreach (['female', 'male', 'female'] as $gender) {
        insert('applications', $application($student($gender, $n++), mt_rand(0, 3)));
    }

    // Complaints and visitors
    $residents = rows('SELECT student_id, room_id FROM allocations WHERE active = 1');
    $issues = [
        ['electrical', 'The ceiling fan makes a loud noise and stops sometimes.', 'open'],
        ['plumbing', 'Water is leaking from the bathroom tap all night.', 'in_progress'],
        ['internet', 'Wi-Fi keeps disconnecting on the third floor in the evening.', 'open'],
        ['furniture', 'The study table drawer is broken and won\'t close.', 'resolved'],
        ['cleaning', 'The corridor bins have not been emptied for two days.', 'open'],
    ];
    foreach ($issues as [$category, $text, $status]) {
        $resident = $pick($residents);
        $when = $ago(mt_rand(0, 6));
        insert('complaints', ['student_id' => $resident['student_id'], 'room_id' => $resident['room_id'],
            'category' => $category, 'description' => $text, 'status' => $status,
            'response' => $status === 'open' ? null : 'Technician assigned.',
            'created_at' => $when, 'updated_at' => $when]);
    }
    foreach ([['Mr. Kabir Hossain', 'Father'], ['Shila Akter', 'Sister'], ['Rakib Hasan', 'Friend']] as [$name, $rel]) {
        $resident = $pick($residents);
        $in = $ago(0, mt_rand(1, 30));
        insert('visitors', ['student_id' => $resident['student_id'], 'visitor_name' => $name,
            'relation' => $rel, 'phone' => '+8801711000000', 'check_in' => $in,
            'check_out' => $rel === 'Friend' ? date('Y-m-d H:i:s', strtotime($in) + 3600) : null,
            'logged_by' => $wardenId]);
    }

    db()->commit();
    return 'Demo data loaded: 2 hostels, 48 rooms, 48 students, 1 warden, 1 admin.';
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    echo seed_database(in_array('--reset', $argv, true)), PHP_EOL;
}
