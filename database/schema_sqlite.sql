-- Same schema for SQLite (quick testing without MySQL)

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'student' CHECK (role IN ('student', 'warden', 'admin')),
    gender TEXT NULL CHECK (gender IN ('male', 'female')),
    student_id TEXT NULL UNIQUE,
    department TEXT NULL,
    phone TEXT NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS hostels (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    gender TEXT NOT NULL CHECK (gender IN ('male', 'female'))
);

CREATE TABLE IF NOT EXISTS rooms (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    hostel_id INTEGER NOT NULL REFERENCES hostels(id),
    number TEXT NOT NULL,
    floor INTEGER NOT NULL,
    room_type TEXT NOT NULL CHECK (room_type IN ('single', 'double', 'triple')),
    capacity INTEGER NOT NULL,
    monthly_fee INTEGER NOT NULL,
    has_ac INTEGER NOT NULL DEFAULT 0,
    attached_bath INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    UNIQUE (hostel_id, number)
);

CREATE TABLE IF NOT EXISTS applications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES users(id),
    preferred_type TEXT NOT NULL,
    preferred_floor INTEGER NOT NULL,
    max_budget INTEGER NOT NULL,
    needs_ac INTEGER NOT NULL DEFAULT 0,
    needs_attached_bath INTEGER NOT NULL DEFAULT 0,
    sleep_schedule TEXT NOT NULL,
    study_style TEXT NOT NULL,
    note TEXT NULL,
    status TEXT NOT NULL DEFAULT 'pending',
    room_id INTEGER NULL REFERENCES rooms(id),
    decision_note TEXT NULL,
    created_at TEXT NOT NULL,
    decided_at TEXT NULL
);

CREATE TABLE IF NOT EXISTS allocations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES users(id),
    room_id INTEGER NOT NULL REFERENCES rooms(id),
    application_id INTEGER NULL REFERENCES applications(id),
    start_date TEXT NOT NULL,
    end_date TEXT NULL,
    active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS complaints (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES users(id),
    room_id INTEGER NULL REFERENCES rooms(id),
    category TEXT NOT NULL,
    description TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'open',
    response TEXT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS visitors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL REFERENCES users(id),
    visitor_name TEXT NOT NULL,
    relation TEXT NULL,
    phone TEXT NULL,
    check_in TEXT NOT NULL,
    check_out TEXT NULL,
    logged_by INTEGER NULL REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id),
    message TEXT NOT NULL,
    created_at TEXT NOT NULL,
    is_read INTEGER NOT NULL DEFAULT 0
)
