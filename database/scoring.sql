CREATE TABLE IF NOT EXISTS exam_rules (
    exam_id INTEGER PRIMARY KEY REFERENCES exams(id) ON DELETE CASCADE,
    sample_reasoning REAL NOT NULL DEFAULT 10 CHECK(sample_reasoning BETWEEN 0 AND 100),
    sample_grade REAL NOT NULL DEFAULT 30 CHECK(sample_grade BETWEEN 0 AND 100),
    gifted_reasoning REAL NOT NULL DEFAULT 50 CHECK(gifted_reasoning BETWEEN 0 AND 100),
    CHECK(sample_reasoning + sample_grade <= 100)
);
CREATE TABLE IF NOT EXISTS exam_grades (
    exam_id INTEGER REFERENCES exams(id) ON DELETE CASCADE,
    user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
    grade REAL NOT NULL CHECK(grade BETWEEN 0 AND 20),
    PRIMARY KEY(exam_id,user_id)
);
CREATE TABLE IF NOT EXISTS exam_subjects (
    exam_id INTEGER REFERENCES exams(id) ON DELETE CASCADE,
    lesson_id INTEGER NOT NULL,
    weight REAL NOT NULL CHECK(weight>0),
    reasoning INTEGER NOT NULL DEFAULT 0 CHECK(reasoning IN (0,1)),
    questions INTEGER NOT NULL CHECK(questions>0),
    PRIMARY KEY(exam_id,lesson_id)
);
-- Reconstruct historical totals from recorded answers before using current lesson defaults.
INSERT INTO exam_subjects
SELECT s.exam_id,l.id,l.coefficient,(l.name LIKE '%هوش%' OR l.name LIKE '%تحلیلی%'),
       max(s.correct+s.wrong+s.unanswered)
FROM scores s JOIN lessons l ON l.id=s.lesson_id JOIN exams e ON e.id=s.exam_id
GROUP BY s.exam_id,l.id HAVING max(s.correct+s.wrong+s.unanswered)>0
ON CONFLICT DO NOTHING;
INSERT INTO exam_subjects
SELECT el.exam_id,l.id,l.coefficient,(l.name LIKE '%هوش%' OR l.name LIKE '%تحلیلی%'),l.total_questions
FROM exam_lessons el JOIN lessons l ON l.id=el.lesson_id JOIN exams e ON e.id=el.exam_id
WHERE l.total_questions>0 ON CONFLICT DO NOTHING;
CREATE TRIGGER IF NOT EXISTS snapshot_lesson AFTER INSERT ON exam_lessons BEGIN
    INSERT OR IGNORE INTO exam_subjects
    SELECT NEW.exam_id,id,coefficient,(name LIKE '%هوش%' OR name LIKE '%تحلیلی%'),total_questions
    FROM lessons WHERE id=NEW.lesson_id;
END;
CREATE TRIGGER IF NOT EXISTS detach_lesson AFTER DELETE ON exam_lessons BEGIN
    DELETE FROM exam_subjects WHERE exam_id=OLD.exam_id AND lesson_id=OLD.lesson_id
      AND NOT EXISTS(SELECT 1 FROM scores WHERE exam_id=OLD.exam_id AND lesson_id=OLD.lesson_id);
END;
PRAGMA user_version=2;
