<?php

function aiAssistantRecordDefinitions(): array
{
    return [
        "companies" => [
            "label" => translate("Companies"),
            "select" => "SELECT id, company_name, industry, email, city, country, is_active",
            "from" => " FROM companies",
            "search_columns" => ["company_name", "industry", "email"],
            "fields" => ["id" => translate("ID"), "company_name" => translate("Company"), "industry" => translate("Industry"), "email" => translate("Email"), "city" => translate("City"), "country" => translate("Country"), "status" => translate("Account status")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "company_name" => (string) $row["company_name"], "industry" => (string) ($row["industry"] ?? ""), "email" => (string) ($row["email"] ?? ""), "city" => (string) ($row["city"] ?? ""), "country" => (string) ($row["country"] ?? ""), "status" => (int) $row["is_active"] === 1 ? "active" : "inactive"];
            },
        ],
        "contact_requests" => [
            "label" => translate("Contact requests"),
            "select" => "SELECT cr.id, cr.first_name, cr.last_name, cr.email, cr.phone, cr.company_name, cr.request_type, cr.request_kind, c.title AS course_title, cr.subject, cr.message, cr.status, cr.created_at",
            "from" => " FROM contact_requests cr LEFT JOIN courses c ON c.id = cr.course_id",
            "search_columns" => ["cr.first_name", "cr.last_name", "cr.email", "cr.phone", "cr.company_name", "cr.subject", "cr.message", "c.title"],
            "fields" => ["id" => translate("ID"), "name" => translate("Name"), "email" => translate("Email"), "phone" => translate("Phone"), "company_name" => translate("Company"), "request_type" => translate("Request type"), "request_kind" => translate("Request kind"), "course_title" => translate("Course"), "subject" => translate("Subject"), "message" => translate("Message"), "status" => translate("Status"), "created_at" => translate("Created at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "name" => trim((string) $row["first_name"] . " " . (string) ($row["last_name"] ?? "")), "email" => (string) $row["email"], "phone" => (string) ($row["phone"] ?? ""), "company_name" => (string) ($row["company_name"] ?? ""), "request_type" => (string) $row["request_type"], "request_kind" => (string) $row["request_kind"], "course_title" => (string) ($row["course_title"] ?? ""), "subject" => (string) ($row["subject"] ?? ""), "message" => (string) $row["message"], "status" => (string) $row["status"], "created_at" => (string) $row["created_at"]];
            },
        ],
        "course_audiences" => [
            "label" => translate("Course audiences"),
            "select" => "SELECT id, name, created_at",
            "from" => " FROM course_audiences",
            "search_columns" => ["name"],
            "fields" => ["id" => translate("ID"), "name" => translate("Name"), "created_at" => translate("Created at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "name" => (string) $row["name"], "created_at" => (string) $row["created_at"]];
            },
        ],
        "course_target_audiences" => [
            "label" => translate("Course audience assignments"),
            "select" => "SELECT cta.course_id, c.title AS course_title, cta.audience_id, ca.name AS audience_name",
            "from" => " FROM course_target_audiences cta INNER JOIN courses c ON c.id = cta.course_id INNER JOIN course_audiences ca ON ca.id = cta.audience_id",
            "search_columns" => ["c.title", "ca.name"],
            "fields" => ["course_id" => translate("Course ID"), "course_title" => translate("Course"), "audience_id" => translate("Audience ID"), "audience_name" => translate("Audience")],
            "map" => static function (array $row): array {
                return ["course_id" => (int) $row["course_id"], "course_title" => (string) $row["course_title"], "audience_id" => (int) $row["audience_id"], "audience_name" => (string) $row["audience_name"]];
            },
        ],
        "course_teachers" => [
            "label" => translate("Course teachers"),
            "select" => "SELECT ct.course_id, c.title AS course_title, ct.teacher_id, CONCAT(u.first_name, ' ', u.last_name) AS teacher_name, u.email AS teacher_email, ct.created_at",
            "from" => " FROM course_teachers ct INNER JOIN courses c ON c.id = ct.course_id INNER JOIN users u ON u.id = ct.teacher_id",
            "search_columns" => ["c.title", "u.first_name", "u.last_name", "u.email"],
            "fields" => ["course_id" => translate("Course ID"), "course_title" => translate("Course"), "teacher_id" => translate("Teacher ID"), "teacher_name" => translate("Teacher"), "teacher_email" => translate("Email"), "created_at" => translate("Created at")],
            "map" => static function (array $row): array {
                return ["course_id" => (int) $row["course_id"], "course_title" => (string) $row["course_title"], "teacher_id" => (int) $row["teacher_id"], "teacher_name" => (string) $row["teacher_name"], "teacher_email" => (string) $row["teacher_email"], "created_at" => (string) $row["created_at"]];
            },
        ],
        "homepage_videos" => [
            "label" => translate("Homepage videos"),
            "select" => "SELECT id, title, description, video_url, position, is_active, created_at, updated_at",
            "from" => " FROM homepage_videos",
            "search_columns" => ["title", "description", "video_url"],
            "fields" => ["id" => translate("ID"), "title" => translate("Title"), "description" => translate("Description"), "video_url" => translate("Video URL"), "position" => translate("Position"), "status" => translate("Status"), "created_at" => translate("Created at"), "updated_at" => translate("Updated at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "title" => (string) $row["title"], "description" => (string) ($row["description"] ?? ""), "video_url" => (string) $row["video_url"], "position" => (int) $row["position"], "status" => (int) $row["is_active"] === 1 ? "active" : "inactive", "created_at" => (string) $row["created_at"], "updated_at" => (string) $row["updated_at"]];
            },
        ],
        "courses" => [
            "label" => translate("Courses"),
            "select" => "SELECT id, title, short_description, description, objectives, prerequisites, duration_hours, level, format, category, price, status",
            "from" => " FROM courses",
            "search_columns" => ["title", "short_description", "description", "objectives", "prerequisites", "category"],
            "fields" => ["id" => translate("ID"), "title" => translate("Title"), "short_description" => translate("Short description"), "description" => translate("Description"), "objectives" => translate("Objectives"), "prerequisites" => translate("Prerequisites"), "duration_hours" => translate("Duration"), "level" => translate("Level"), "format" => translate("Format"), "category" => translate("Category"), "price" => translate("Price"), "status" => translate("Status")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "title" => (string) $row["title"], "short_description" => (string) ($row["short_description"] ?? ""), "description" => (string) ($row["description"] ?? ""), "objectives" => (string) ($row["objectives"] ?? ""), "prerequisites" => (string) ($row["prerequisites"] ?? ""), "duration_hours" => (string) ($row["duration_hours"] ?? ""), "level" => (string) $row["level"], "format" => (string) $row["format"], "category" => (string) ($row["category"] ?? ""), "price" => (string) ($row["price"] ?? ""), "status" => (string) $row["status"]];
            },
        ],
        "modules" => [
            "label" => translate("Modules"),
            "select" => "SELECT id, course_id, title, description, position",
            "from" => " FROM modules",
            "search_columns" => ["title", "description"],
            "fields" => ["id" => translate("ID"), "course_id" => translate("Course ID"), "title" => translate("Title"), "description" => translate("Description"), "position" => translate("Position")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "course_id" => (int) $row["course_id"], "title" => (string) $row["title"], "description" => (string) ($row["description"] ?? ""), "position" => (int) $row["position"]];
            },
        ],
        "lessons" => [
            "label" => translate("Lessons"),
            "select" => "SELECT id, module_id, title, description, content, position, estimated_minutes, is_published",
            "from" => " FROM lessons",
            "search_columns" => ["title", "description", "content"],
            "fields" => ["id" => translate("ID"), "module_id" => translate("Module ID"), "title" => translate("Title"), "description" => translate("Description"), "content" => translate("Content"), "position" => translate("Position"), "estimated_minutes" => translate("Duration"), "status" => translate("Status")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "module_id" => (int) $row["module_id"], "title" => (string) $row["title"], "description" => (string) ($row["description"] ?? ""), "content" => (string) ($row["content"] ?? ""), "position" => (int) $row["position"], "estimated_minutes" => $row["estimated_minutes"] === null ? "" : (int) $row["estimated_minutes"], "status" => (int) $row["is_published"] === 1 ? "published" : "draft"];
            },
        ],
        "materials" => [
            "label" => translate("Course materials"),
            "select" => "SELECT id, lesson_id, title, type, CASE WHEN type = 'text' THEN content ELSE NULL END AS content, file_name, file_size, mime_type, external_url, position",
            "from" => " FROM materials",
            "search_columns" => ["title", "file_name", "type = 'text' AND content"],
            "fields" => ["id" => translate("ID"), "lesson_id" => translate("Lesson ID"), "title" => translate("Title"), "type" => translate("Type"), "content" => translate("Content"), "file_name" => translate("File name"), "file_size" => translate("File size"), "mime_type" => translate("File type"), "external_url" => translate("External URL"), "position" => translate("Position")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "lesson_id" => (int) $row["lesson_id"], "title" => (string) $row["title"], "type" => (string) $row["type"], "content" => (string) ($row["content"] ?? ""), "file_name" => (string) ($row["file_name"] ?? ""), "file_size" => $row["file_size"] === null ? "" : (int) $row["file_size"], "mime_type" => (string) ($row["mime_type"] ?? ""), "external_url" => (string) ($row["external_url"] ?? ""), "position" => (int) $row["position"]];
            },
        ],
        "quizzes" => [
            "label" => translate("Quizzes"),
            "select" => "SELECT id, module_id, title, instructions, passing_score, max_attempts, random_order, is_published",
            "from" => " FROM quizzes",
            "search_columns" => ["title", "instructions"],
            "fields" => ["id" => translate("ID"), "module_id" => translate("Module ID"), "title" => translate("Title"), "instructions" => translate("Instructions"), "passing_score" => translate("Passing score"), "max_attempts" => translate("Max attempts"), "random_order" => translate("Random order"), "status" => translate("Status")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "module_id" => (int) $row["module_id"], "title" => (string) $row["title"], "instructions" => (string) ($row["instructions"] ?? ""), "passing_score" => (string) $row["passing_score"], "max_attempts" => $row["max_attempts"] === null ? "" : (int) $row["max_attempts"], "random_order" => (int) $row["random_order"] === 1 ? "yes" : "no", "status" => (int) $row["is_published"] === 1 ? "published" : "draft"];
            },
        ],
        "questions" => [
            "label" => translate("Assessment questions"),
            "select" => "SELECT q.id, q.quiz_id, q.exam_id, COALESCE(qz.title, ex.title) AS assessment_title, q.question_text, q.question_type, q.points, q.explanation, q.position",
            "from" => " FROM questions q LEFT JOIN quizzes qz ON qz.id = q.quiz_id LEFT JOIN exams ex ON ex.id = q.exam_id",
            "search_columns" => ["q.question_text", "q.explanation", "qz.title", "ex.title"],
            "fields" => ["id" => translate("ID"), "assessment_title" => translate("Assessment"), "question_text" => translate("Question"), "question_type" => translate("Question type"), "points" => translate("Points"), "explanation" => translate("Explanation"), "position" => translate("Position")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "assessment_title" => (string) ($row["assessment_title"] ?? ""), "question_text" => (string) $row["question_text"], "question_type" => (string) $row["question_type"], "points" => (string) $row["points"], "explanation" => (string) ($row["explanation"] ?? ""), "position" => (int) $row["position"]];
            },
        ],
        "question_answers" => [
            "label" => translate("Assessment answers"),
            "select" => "SELECT qa.id, qa.question_id, q.question_text, qa.answer_text, qa.is_correct, qa.position",
            "from" => " FROM question_answers qa INNER JOIN questions q ON q.id = qa.question_id",
            "search_columns" => ["q.question_text", "qa.answer_text"],
            "fields" => ["id" => translate("ID"), "question_id" => translate("Question ID"), "question_text" => translate("Question"), "answer_text" => translate("Answer"), "is_correct" => translate("Correct"), "position" => translate("Position")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "question_id" => (int) $row["question_id"], "question_text" => (string) $row["question_text"], "answer_text" => (string) $row["answer_text"], "is_correct" => (int) $row["is_correct"] === 1 ? "yes" : "no", "position" => (int) $row["position"]];
            },
        ],
        "lesson_check_questions" => [
            "label" => translate("Lesson check questions"),
            "select" => "SELECT q.id, q.lesson_id, l.title AS lesson_title, q.question_text, q.position, q.created_at",
            "from" => " FROM lesson_check_questions q INNER JOIN lessons l ON l.id = q.lesson_id",
            "search_columns" => ["l.title", "q.question_text"],
            "fields" => ["id" => translate("ID"), "lesson_id" => translate("Lesson ID"), "lesson_title" => translate("Lesson"), "question_text" => translate("Question"), "position" => translate("Position"), "created_at" => translate("Created at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "lesson_id" => (int) $row["lesson_id"], "lesson_title" => (string) $row["lesson_title"], "question_text" => (string) $row["question_text"], "position" => (int) $row["position"], "created_at" => (string) $row["created_at"]];
            },
        ],
        "lesson_check_options" => [
            "label" => translate("Lesson check options"),
            "select" => "SELECT o.id, o.question_id, q.question_text, o.option_text, o.is_correct, o.position",
            "from" => " FROM lesson_check_options o INNER JOIN lesson_check_questions q ON q.id = o.question_id",
            "search_columns" => ["q.question_text", "o.option_text"],
            "fields" => ["id" => translate("ID"), "question_id" => translate("Question ID"), "question_text" => translate("Question"), "option_text" => translate("Option"), "is_correct" => translate("Correct"), "position" => translate("Position")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "question_id" => (int) $row["question_id"], "question_text" => (string) $row["question_text"], "option_text" => (string) $row["option_text"], "is_correct" => (int) $row["is_correct"] === 1 ? "yes" : "no", "position" => (int) $row["position"]];
            },
        ],
        "quiz_attempts" => [
            "label" => translate("Quiz attempts"),
            "select" => "SELECT qa.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, q.title AS quiz_title, qa.attempt_number, qa.score, qa.total_points, qa.percentage, qa.passed, qa.started_at, qa.completed_at",
            "from" => " FROM quiz_attempts qa INNER JOIN users u ON u.id = qa.user_id INNER JOIN quizzes q ON q.id = qa.quiz_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "q.title"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "quiz_title" => translate("Quiz"), "attempt_number" => translate("Attempt"), "score" => translate("Score"), "total_points" => translate("Total points"), "percentage" => translate("Percentage"), "passed" => translate("Passed"), "started_at" => translate("Started at"), "completed_at" => translate("Completed at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "quiz_title" => (string) $row["quiz_title"], "attempt_number" => (int) $row["attempt_number"], "score" => (string) $row["score"], "total_points" => (string) $row["total_points"], "percentage" => (string) $row["percentage"], "passed" => (int) $row["passed"] === 1 ? "yes" : "no", "started_at" => (string) ($row["started_at"] ?? ""), "completed_at" => (string) ($row["completed_at"] ?? "")];
            },
        ],
        "exam_attempts" => [
            "label" => translate("Exam attempts"),
            "select" => "SELECT ea.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, ex.title AS exam_title, ea.attempt_number, ea.score, ea.total_points, ea.percentage, ea.combined_percentage, ea.overall_passed, ea.passed, ea.started_at, ea.completed_at",
            "from" => " FROM exam_attempts ea INNER JOIN users u ON u.id = ea.user_id INNER JOIN exams ex ON ex.id = ea.exam_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "ex.title"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "exam_title" => translate("Exam"), "attempt_number" => translate("Attempt"), "score" => translate("Score"), "total_points" => translate("Total points"), "percentage" => translate("Percentage"), "combined_percentage" => translate("Combined percentage"), "overall_passed" => translate("Overall passed"), "passed" => translate("Passed"), "started_at" => translate("Started at"), "completed_at" => translate("Completed at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "exam_title" => (string) $row["exam_title"], "attempt_number" => (int) $row["attempt_number"], "score" => (string) $row["score"], "total_points" => (string) $row["total_points"], "percentage" => (string) $row["percentage"], "combined_percentage" => (string) $row["combined_percentage"], "overall_passed" => (int) $row["overall_passed"] === 1 ? "yes" : "no", "passed" => (int) $row["passed"] === 1 ? "yes" : "no", "started_at" => (string) ($row["started_at"] ?? ""), "completed_at" => (string) ($row["completed_at"] ?? "")];
            },
        ],
        "attempt_answers" => [
            "label" => translate("Assessment answers"),
            "select" => "SELECT aa.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, COALESCE(qz.title, ex.title) AS assessment_title, q.question_text, COALESCE(answer.answer_text, aa.answer_text, '') AS submitted_answer, aa.is_correct, aa.points_earned",
            "from" => " FROM attempt_answers aa INNER JOIN questions q ON q.id = aa.question_id LEFT JOIN question_answers answer ON answer.id = aa.answer_id LEFT JOIN quiz_attempts qa ON qa.id = aa.quiz_attempt_id LEFT JOIN exam_attempts ea ON ea.id = aa.exam_attempt_id LEFT JOIN users u ON u.id = COALESCE(qa.user_id, ea.user_id) LEFT JOIN quizzes qz ON qz.id = qa.quiz_id LEFT JOIN exams ex ON ex.id = ea.exam_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "q.question_text", "answer.answer_text", "aa.answer_text", "qz.title", "ex.title"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "assessment_title" => translate("Assessment"), "question_text" => translate("Question"), "submitted_answer" => translate("Submitted answer"), "is_correct" => translate("Correct"), "points_earned" => translate("Points earned")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) ($row["user_name"] ?? ""), "email" => (string) ($row["email"] ?? ""), "assessment_title" => (string) ($row["assessment_title"] ?? ""), "question_text" => (string) $row["question_text"], "submitted_answer" => (string) $row["submitted_answer"], "is_correct" => (int) $row["is_correct"] === 1 ? "yes" : "no", "points_earned" => (string) $row["points_earned"]];
            },
        ],
        "quiz_attempt_feedback" => [
            "label" => translate("Quiz attempt feedback"),
            "select" => "SELECT f.id, CONCAT(u.first_name, ' ', u.last_name) AS teacher_name, u.email AS teacher_email, q.title AS quiz_title, f.purpose, f.visibility, f.comment, f.created_at, f.updated_at",
            "from" => " FROM quiz_attempt_feedback f INNER JOIN users u ON u.id = f.teacher_id INNER JOIN quiz_attempts qa ON qa.id = f.quiz_attempt_id INNER JOIN quizzes q ON q.id = qa.quiz_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "q.title", "f.comment"],
            "fields" => ["id" => translate("ID"), "teacher_name" => translate("Teacher"), "teacher_email" => translate("Email"), "quiz_title" => translate("Quiz"), "purpose" => translate("Purpose"), "visibility" => translate("Visibility"), "comment" => translate("Comment"), "created_at" => translate("Created at"), "updated_at" => translate("Updated at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "teacher_name" => (string) $row["teacher_name"], "teacher_email" => (string) $row["teacher_email"], "quiz_title" => (string) $row["quiz_title"], "purpose" => (string) $row["purpose"], "visibility" => (string) $row["visibility"], "comment" => (string) $row["comment"], "created_at" => (string) $row["created_at"], "updated_at" => (string) $row["updated_at"]];
            },
        ],
        "exam_attempt_feedback" => [
            "label" => translate("Exam attempt feedback"),
            "select" => "SELECT f.id, CONCAT(u.first_name, ' ', u.last_name) AS teacher_name, u.email AS teacher_email, ex.title AS exam_title, f.purpose, f.visibility, f.comment, f.created_at, f.updated_at",
            "from" => " FROM exam_attempt_feedback f INNER JOIN users u ON u.id = f.teacher_id INNER JOIN exam_attempts ea ON ea.id = f.exam_attempt_id INNER JOIN exams ex ON ex.id = ea.exam_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "ex.title", "f.comment"],
            "fields" => ["id" => translate("ID"), "teacher_name" => translate("Teacher"), "teacher_email" => translate("Email"), "exam_title" => translate("Exam"), "purpose" => translate("Purpose"), "visibility" => translate("Visibility"), "comment" => translate("Comment"), "created_at" => translate("Created at"), "updated_at" => translate("Updated at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "teacher_name" => (string) $row["teacher_name"], "teacher_email" => (string) $row["teacher_email"], "exam_title" => (string) $row["exam_title"], "purpose" => (string) $row["purpose"], "visibility" => (string) $row["visibility"], "comment" => (string) $row["comment"], "created_at" => (string) $row["created_at"], "updated_at" => (string) $row["updated_at"]];
            },
        ],
        "lesson_check_answers" => [
            "label" => translate("Lesson check answers"),
            "select" => "SELECT a.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, l.title AS lesson_title, q.question_text, a.is_correct, a.answered_at",
            "from" => " FROM lesson_check_answers a INNER JOIN users u ON u.id = a.user_id INNER JOIN lesson_check_questions q ON q.id = a.question_id INNER JOIN lessons l ON l.id = q.lesson_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "l.title", "q.question_text"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "lesson_title" => translate("Lesson"), "question_text" => translate("Question"), "is_correct" => translate("Correct"), "answered_at" => translate("Answered at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "lesson_title" => (string) $row["lesson_title"], "question_text" => (string) $row["question_text"], "is_correct" => (int) $row["is_correct"] === 1 ? "yes" : "no", "answered_at" => (string) $row["answered_at"]];
            },
        ],
        "bookmarks" => [
            "label" => translate("Bookmarks"),
            "select" => "SELECT b.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, c.title AS course_title, l.title AS lesson_title, b.created_at",
            "from" => " FROM bookmarks b INNER JOIN users u ON u.id = b.user_id LEFT JOIN courses c ON c.id = b.course_id LEFT JOIN lessons l ON l.id = b.lesson_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "c.title", "l.title"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "course_title" => translate("Course"), "lesson_title" => translate("Lesson"), "created_at" => translate("Created at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "course_title" => (string) ($row["course_title"] ?? ""), "lesson_title" => (string) ($row["lesson_title"] ?? ""), "created_at" => (string) $row["created_at"]];
            },
        ],
        "teacher_reviews" => [
            "label" => translate("Teacher reviews"),
            "select" => "SELECT tr.id, c.title AS course_title, CONCAT(t.first_name, ' ', t.last_name) AS teacher_name, CONCAT(s.first_name, ' ', s.last_name) AS student_name, tr.rating, tr.comment, tr.created_at",
            "from" => " FROM teacher_reviews tr INNER JOIN courses c ON c.id = tr.course_id INNER JOIN users t ON t.id = tr.teacher_id INNER JOIN users s ON s.id = tr.student_id",
            "search_columns" => ["c.title", "t.first_name", "t.last_name", "s.first_name", "s.last_name", "tr.comment"],
            "fields" => ["id" => translate("ID"), "course_title" => translate("Course"), "teacher_name" => translate("Teacher"), "student_name" => translate("Student"), "rating" => translate("Rating"), "comment" => translate("Comment"), "created_at" => translate("Created at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "course_title" => (string) $row["course_title"], "teacher_name" => (string) $row["teacher_name"], "student_name" => (string) $row["student_name"], "rating" => (int) $row["rating"], "comment" => (string) ($row["comment"] ?? ""), "created_at" => (string) $row["created_at"]];
            },
        ],
        "lesson_progress" => [
            "label" => translate("Lesson progress"),
            "select" => "SELECT lp.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, c.title AS course_title, l.title AS lesson_title, lp.completed, lp.progress_percent, lp.total_time_seconds, lp.started_at, lp.completed_at, lp.updated_at",
            "from" => " FROM lesson_progress lp INNER JOIN users u ON u.id = lp.user_id INNER JOIN lessons l ON l.id = lp.lesson_id INNER JOIN modules md ON md.id = l.module_id INNER JOIN courses c ON c.id = md.course_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "c.title", "l.title"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "course_title" => translate("Course"), "lesson_title" => translate("Lesson"), "completed" => translate("Completed"), "progress_percent" => translate("Progress"), "total_time_seconds" => translate("Time spent (seconds)"), "started_at" => translate("Started at"), "completed_at" => translate("Completed at"), "updated_at" => translate("Updated at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "course_title" => (string) $row["course_title"], "lesson_title" => (string) $row["lesson_title"], "completed" => (int) $row["completed"] === 1 ? "yes" : "no", "progress_percent" => (string) $row["progress_percent"], "total_time_seconds" => (int) $row["total_time_seconds"], "started_at" => (string) ($row["started_at"] ?? ""), "completed_at" => (string) ($row["completed_at"] ?? ""), "updated_at" => (string) ($row["updated_at"] ?? "")];
            },
        ],
        "exams" => [
            "label" => translate("Exams"),
            "select" => "SELECT id, course_id, title, instructions, passing_score, max_attempts, duration_minutes, random_order, is_published",
            "from" => " FROM exams",
            "search_columns" => ["title", "instructions"],
            "fields" => ["id" => translate("ID"), "course_id" => translate("Course ID"), "title" => translate("Title"), "instructions" => translate("Instructions"), "passing_score" => translate("Passing score"), "max_attempts" => translate("Max attempts"), "duration_minutes" => translate("Duration"), "random_order" => translate("Random order"), "status" => translate("Status")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "course_id" => (int) $row["course_id"], "title" => (string) $row["title"], "instructions" => (string) ($row["instructions"] ?? ""), "passing_score" => (string) $row["passing_score"], "max_attempts" => (int) $row["max_attempts"], "duration_minutes" => $row["duration_minutes"] === null ? "" : (int) $row["duration_minutes"], "random_order" => (int) $row["random_order"] === 1 ? "yes" : "no", "status" => (int) $row["is_published"] === 1 ? "published" : "draft"];
            },
        ],
        "enrollments" => [
            "label" => translate("Enrollments"),
            "select" => "SELECT e.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, c.title AS course_title, e.status, e.enrolled_at, e.completed_at",
            "from" => " FROM enrollments e INNER JOIN users u ON u.id = e.user_id INNER JOIN courses c ON c.id = e.course_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "c.title", "e.status"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "course_title" => translate("Course"), "status" => translate("Status"), "enrolled_at" => translate("Enrolled at"), "completed_at" => translate("Completed at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "course_title" => (string) $row["course_title"], "status" => (string) $row["status"], "enrolled_at" => (string) ($row["enrolled_at"] ?? ""), "completed_at" => (string) ($row["completed_at"] ?? "")];
            },
        ],
        "certificates" => [
            "label" => translate("Certificates"),
            "select" => "SELECT ce.id, CONCAT(u.first_name, ' ', u.last_name) AS user_name, u.email, c.title AS course_title, ce.certificate_number, ce.issue_date",
            "from" => " FROM certificates ce INNER JOIN users u ON u.id = ce.user_id INNER JOIN courses c ON c.id = ce.course_id",
            "search_columns" => ["u.first_name", "u.last_name", "u.email", "c.title", "ce.certificate_number"],
            "fields" => ["id" => translate("ID"), "user_name" => translate("Name"), "email" => translate("Email"), "course_title" => translate("Course"), "certificate_number" => translate("Certificate number"), "issue_date" => translate("Issue date")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "user_name" => (string) $row["user_name"], "email" => (string) $row["email"], "course_title" => (string) $row["course_title"], "certificate_number" => (string) $row["certificate_number"], "issue_date" => (string) $row["issue_date"]];
            },
        ],
        "messages" => [
            "label" => translate("Messages"),
            "select" => "SELECT m.id, CONCAT(s.first_name, ' ', s.last_name) AS sender_name, s.email AS sender_email, CONCAT(r.first_name, ' ', r.last_name) AS recipient_name, r.email AS recipient_email, m.subject, m.body, m.created_at",
            "from" => " FROM messages m INNER JOIN users s ON s.id = m.sender_id INNER JOIN users r ON r.id = m.recipient_id",
            "search_columns" => ["s.first_name", "s.last_name", "s.email", "r.first_name", "r.last_name", "r.email", "m.subject", "m.body"],
            "fields" => ["id" => translate("ID"), "sender_name" => translate("Sender"), "sender_email" => translate("Sender email"), "recipient_name" => translate("Recipient"), "recipient_email" => translate("Recipient email"), "subject" => translate("Subject"), "body" => translate("Message"), "created_at" => translate("Sent at")],
            "map" => static function (array $row): array {
                return ["id" => (int) $row["id"], "sender_name" => (string) $row["sender_name"], "sender_email" => (string) $row["sender_email"], "recipient_name" => (string) $row["recipient_name"], "recipient_email" => (string) $row["recipient_email"], "subject" => (string) $row["subject"], "body" => (string) $row["body"], "created_at" => (string) $row["created_at"]];
            },
        ],
    ];
}

function aiAssistantRecordWhere(array $definition, string $search): array
{
    if ($search === "") {
        return ["sql" => "", "parameters" => []];
    }

    $escaped = strtr($search, ["!" => "!!", "%" => "!%", "_" => "!_"]);
    $pattern = "%" . $escaped . "%";
    $conditions = [];
    $parameters = [];
    foreach ($definition["search_columns"] as $index => $column) {
        $placeholder = ":search_" . $index;
        if ($column === "type = 'text' AND content") {
            $conditions[] = "(type = 'text' AND content LIKE " . $placeholder . " ESCAPE '!')";
        } else {
            $conditions[] = $column . " LIKE " . $placeholder . " ESCAPE '!'";
        }
        $parameters[$placeholder] = $pattern;
    }

    return [
        "sql" => " WHERE (" . implode(" OR ", $conditions) . ")",
        "parameters" => $parameters,
    ];
}

function aiAssistantSearchRecords(PDO $pdo, string $entity, string $search, int $requestedPage): array
{
    $definitions = aiAssistantRecordDefinitions();
    if (!isset($definitions[$entity])) {
        throw new InvalidArgumentException("Unsupported record type.");
    }

    if (strlen($search) > 400 || preg_match("//u", $search) !== 1) {
        throw new InvalidArgumentException("Invalid search text.");
    }

    $definition = $definitions[$entity];
    $where = aiAssistantRecordWhere($definition, trim($search));
    $count = $pdo->prepare("SELECT COUNT(*)" . $definition["from"] . $where["sql"]);
    aiAssistantBindUserFilters($count, $where["parameters"]);
    $count->execute();
    $total = (int) $count->fetchColumn();

    $perPage = 50;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $requestedPage), $pages);
    $statement = $pdo->prepare(
        $definition["select"] . $definition["from"] . $where["sql"]
        . " ORDER BY 1 DESC LIMIT :page_size OFFSET :page_offset"
    );
    aiAssistantBindUserFilters($statement, $where["parameters"]);
    $statement->bindValue(":page_size", $perPage, PDO::PARAM_INT);
    $statement->bindValue(":page_offset", ($page - 1) * $perPage, PDO::PARAM_INT);
    $statement->execute();

    $rows = [];
    while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = $definition["map"]($row);
    }

    return [
        "entity" => $entity,
        "label" => $definition["label"],
        "fields" => $definition["fields"],
        "rows" => $rows,
        "search" => trim($search),
        "page" => $page,
        "per_page" => $perPage,
        "total" => $total,
        "total_pages" => $pages,
    ];
}

function aiAssistantStreamRecordCsv(PDO $pdo, string $entity, string $search): void
{
    $definitions = aiAssistantRecordDefinitions();
    if (!isset($definitions[$entity])) {
        throw new InvalidArgumentException("Unsupported record type.");
    }
    if (strlen($search) > 400 || preg_match("//u", $search) !== 1) {
        throw new InvalidArgumentException("Invalid search text.");
    }
    $definition = $definitions[$entity];
    $where = aiAssistantRecordWhere($definition, trim($search));
    $statement = $pdo->prepare($definition["select"] . $definition["from"] . $where["sql"] . " ORDER BY 1 DESC");
    aiAssistantBindUserFilters($statement, $where["parameters"]);
    $statement->execute();

    header("Content-Type: text/csv; charset=UTF-8");
    header('Content-Disposition: attachment; filename="gaku-' . preg_replace('/[^a-z0-9_-]/i', '', $entity) . '-export.csv"');
    $output = fopen("php://output", "wb");
    if ($output === false) {
        throw new RuntimeException("Unable to open CSV output.");
    }

    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, array_values($definition["fields"]), ",", '"', "");
    while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
        $safeRow = $definition["map"]($row);
        $values = [];
        foreach (array_keys($definition["fields"]) as $field) {
            $values[] = aiAssistantCsvCell((string) ($safeRow[$field] ?? ""));
        }
        fputcsv($output, $values, ",", '"', "");
    }
    fclose($output);
}
