CREATE TABLE access_controls (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    page TEXT NOT NULL,
    allowed INTEGER DEFAULT 1,
    updated_at TEXT DEFAULT (datetime('now','+03:30')),
    UNIQUE (user_id,page)
);

CREATE TABLE edit_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    exam_id INTEGER NOT NULL,
    reason TEXT,
    status TEXT DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
    requested_at TEXT DEFAULT (datetime('now','+03:30')),
    responded_at TEXT,
    admin_comment TEXT
);

CREATE TABLE exams (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    jalali_date TEXT NOT NULL,
    status TEXT DEFAULT 'pending' CHECK (status IN ('active','inactive','pending')),
    show_rank INTEGER DEFAULT 1,
    show_traz INTEGER DEFAULT 1,
    created_at TEXT DEFAULT (datetime('now','+03:30'))
);

CREATE TABLE exam_download_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    file_id INTEGER NOT NULL REFERENCES exam_files(id) ON DELETE CASCADE ON UPDATE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    downloaded_at TEXT DEFAULT (datetime('now','+03:30')),
    ip_address TEXT,
    user_agent TEXT
);

CREATE TABLE exam_files (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    exam_id INTEGER NOT NULL REFERENCES exams(id) ON DELETE CASCADE,
    file_name TEXT NOT NULL,
    original_name TEXT NOT NULL,
    file_path TEXT NOT NULL,
    file_size INTEGER DEFAULT 0,
    file_type TEXT DEFAULT 'pdf',
    is_active INTEGER DEFAULT 1,
    download_schedule TEXT,
    download_end_date TEXT,
    created_at TEXT DEFAULT (datetime('now','+03:30')),
    updated_at TEXT DEFAULT (datetime('now','+03:30')),
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    download_count INTEGER DEFAULT 0,
    max_downloads INTEGER DEFAULT 0,
    description TEXT
);

CREATE TABLE exam_lessons (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    exam_id INTEGER NOT NULL,
    lesson_id INTEGER NOT NULL,
    created_at TEXT DEFAULT (datetime('now','+03:30')),
    UNIQUE (exam_id,lesson_id)
);

CREATE TABLE homeworks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    deadline TEXT NOT NULL,
    student_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    created_by INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    progress_updates TEXT,
    edit_requested INTEGER DEFAULT 0,
    grade INTEGER,
    grade_comment TEXT,
    graded_at TEXT,
    created_at TEXT DEFAULT (datetime('now','+03:30')),
    status TEXT DEFAULT 'active' CHECK (status IN ('active','inactive'))
);

CREATE TABLE lessons (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    total_questions INTEGER DEFAULT 20,
    coefficient NUMERIC DEFAULT 1.0,
    created_at TEXT DEFAULT (datetime('now','+03:30')),
    UNIQUE (name)
);

CREATE TABLE logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT NOT NULL,
    details TEXT,
    ip TEXT,
    logged_at TEXT DEFAULT (datetime('now','+03:30'))
);

CREATE TABLE messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sender_id INTEGER NOT NULL,
    receiver_id INTEGER NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    is_read INTEGER DEFAULT 0,
    created_at TEXT DEFAULT (datetime('now','+03:30')),
    sender_hidden INTEGER NOT NULL DEFAULT 0,
    receiver_hidden INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE scores (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    exam_id INTEGER NOT NULL,
    lesson_id INTEGER NOT NULL,
    correct INTEGER DEFAULT 0,
    wrong INTEGER DEFAULT 0,
    unanswered INTEGER DEFAULT 0,
    percent NUMERIC DEFAULT 0.00,
    traz NUMERIC DEFAULT 0.00,
    approved INTEGER DEFAULT 0,
    entered_at TEXT DEFAULT (datetime('now','+03:30')),
    UNIQUE (user_id,exam_id,lesson_id)
);

CREATE TABLE scores_backup (
    id INTEGER NOT NULL DEFAULT 0,
    user_id INTEGER NOT NULL,
    exam_id INTEGER NOT NULL,
    lesson_id INTEGER NOT NULL,
    correct INTEGER DEFAULT 0,
    wrong INTEGER DEFAULT 0,
    unanswered INTEGER DEFAULT 0,
    percent NUMERIC DEFAULT 0.00,
    traz NUMERIC DEFAULT 0.00,
    approved INTEGER DEFAULT 0,
    entered_at TEXT DEFAULT (datetime('now','+03:30'))
);

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL,
    password TEXT NOT NULL,
    name TEXT NOT NULL,
    role TEXT DEFAULT 'student' CHECK (role IN ('student','admin')),
    created_at TEXT DEFAULT (datetime('now','+03:30')),
    UNIQUE (code)
);

CREATE INDEX inbox ON messages(receiver_id,receiver_hidden,is_read);
CREATE INDEX outbox ON messages(sender_id,sender_hidden,created_at);
CREATE INDEX results ON scores(exam_id,approved,user_id);
CREATE INDEX homework_student ON homeworks(student_id,status);
CREATE INDEX files_exam ON exam_files(exam_id);
CREATE INDEX requests_student ON edit_requests(user_id,exam_id,status);
CREATE TRIGGER file_timestamp AFTER UPDATE ON exam_files
WHEN NEW.updated_at = OLD.updated_at
BEGIN
    UPDATE exam_files SET updated_at=datetime('now','+03:30') WHERE id=NEW.id;
END;
PRAGMA user_version=1;
