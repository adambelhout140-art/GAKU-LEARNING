<?php

function aiAssistantDetectPlatformIntent(string $message): ?array
{
    $mentionsPdf = preg_match('/\b(?:pdf|uploaded document|document contents?|file contents?)\b/iu', $message) === 1;
    $requestsContentRead = preg_match('/\b(?:read|search|summari[sz]e|analy[sz]e|review|explain|lire|recherche|résume|resume|analyse)\b/iu', $message) === 1;
    if ($mentionsPdf && $requestsContentRead) {
        return ["type" => "unsupported", "message" => translate("PDF text extraction is not available. I can search course-material titles and metadata.")];
    }

    $mentionsEmail = preg_match('/\b(?:email|e-mail|courriel)\b/iu', $message) === 1;
    $requestsSend = preg_match('/\b(?:send|mail|email|envoyer|envoie|transmets)\b/iu', $message) === 1;
    if ($mentionsEmail && $requestsSend && preg_match('/\b(?:draft|write|prepare|rédige|redige|prépare|prepare)\b/iu', $message) !== 1) {
        return ["type" => "unsupported", "message" => translate("Outbound email sending is not available. I can prepare an email draft for a registered user.")];
    }
    if ($mentionsEmail && preg_match('/\b(?:draft|write|prepare|create|add|rédige|redige|prépare|prepare|créer|ajouter)\b/iu', $message) === 1) {
        return ["type" => "form", "entity" => "email_draft", "operation" => "draft"];
    }

    $entities = [
        "users" => '/\b(?:users?|accounts?|utilisateurs?|comptes?)\b/iu',
        "companies" => '/\b(?:companies|company|entreprises?|sociétés?)\b/iu',
        "contact_requests" => '/\b(?:contact requests?|demande[s]? de contact|contact forms?)\b/iu',
        "course_target_audiences" => '/\b(?:course target audiences?|course audience assignments?|target audiences?|publics? cibles?)\b/iu',
        "course_audiences" => '/\b(?:course audiences?|audiences de formation)\b/iu',
        "course_teachers" => '/\b(?:course teachers?|teacher assignments?|formateurs? des formations)\b/iu',
        "homepage_videos" => '/\b(?:homepage videos?|home page videos?|vidéos? de la page d.?accueil)\b/iu',
        "quiz_attempts" => '/\b(?:quiz attempts?|tentatives? de quiz)\b/iu',
        "exam_attempts" => '/\b(?:exam attempts?|tentatives? d.?examen)\b/iu',
        "attempt_answers" => '/\b(?:attempt answers?|submitted answers?|réponses? soumises?)\b/iu',
        "quiz_attempt_feedback" => '/\b(?:quiz attempt feedback|quiz feedback|retours? de quiz)\b/iu',
        "exam_attempt_feedback" => '/\b(?:exam attempt feedback|exam feedback|retours? d.?examen)\b/iu',
        "lesson_check_answers" => '/\b(?:lesson check answers?|lesson answers?|réponses? aux questions de leçon)\b/iu',
        "lesson_check_questions" => '/\b(?:lesson check questions?|lesson questions?|questions? de leçon)\b/iu',
        "lesson_check_options" => '/\b(?:lesson check options?|lesson options?|options? de question de leçon)\b/iu',
        "question_answers" => '/\b(?:assessment answers?|question answers?|answer choices?|réponses? de quiz|choix de réponse)\b/iu',
        "questions" => '/\b(?:assessment questions?|quiz questions?|exam questions?|questions? d.?évaluation)\b/iu',
        "teacher_reviews" => '/\b(?:teacher reviews?|instructor reviews?|avis sur les formateurs?)\b/iu',
        "lesson_progress" => '/\b(?:lesson progress|learning progress|progression des leçons?|progression des formations?)\b/iu',
        "bookmarks" => '/\b(?:bookmarks?|favoris|marque-pages?)\b/iu',
        "courses" => '/\b(?:courses?|formations?)\b/iu',
        "modules" => '/\b(?:modules?)\b/iu',
        "lessons" => '/\b(?:lessons?|leçons?)\b/iu',
        "materials" => '/\b(?:materials?|documents?|uploads?|files?|fichiers?|supports?)\b/iu',
        "quizzes" => '/\b(?:quizzes|quiz|tests?)\b/iu',
        "exams" => '/\b(?:exams?|examens?)\b/iu',
        "enrollments" => '/\b(?:enrollments?|inscriptions?)\b/iu',
        "certificates" => '/\b(?:certificates?|certificats?)\b/iu',
        "messages" => '/\b(?:messages?)\b/iu',
    ];

    $entity = null;
    foreach ($entities as $name => $pattern) {
        if (preg_match($pattern, $message) === 1) {
            $entity = $name;
            break;
        }
    }

    $readIntent = preg_match('/\b(?:list|show|find|search|filter|export|extract|download|display|get|who|what|details|records?|data|liste|affiche|afficher|recherche|chercher|filtrer|exporter|extraire|t[eé]l[eé]charger|montre|r[eé]cup[eé]rer|consulter|détails|donne|donner)\b/iu', $message) === 1;
    $writeIntent = preg_match('/\b(?:create|add|new|edit|update|modify|change|delete|remove|rename|move|draft|send|organize|organise|créer|ajouter|nouveau|modifier|mettre à jour|supprimer|effacer|renommer|déplacer|deplacer|rédiger|rediger|envoyer|organiser)\b/iu', $message) === 1;
    $manageIntent = preg_match('/\b(?:manage|organize|organise|gérer|gerer|organiser)\b/iu', $message) === 1;

    if ($entity === null && preg_match('/\b(?:all|every|platform|database|records|data|content|tous|toutes|plateforme|base de données|base de donnees|contenu)\b/iu', $message) === 1 && ($readIntent || $manageIntent || $writeIntent)) {
        return ["type" => "entity_picker"];
    }

    if ($entity === "users" && aiAssistantIsUserLookupIntent($message)) {
        return ["type" => "search", "entity" => "users"];
    }

    if ($entity !== null && $readIntent) {
        return ["type" => "search", "entity" => $entity];
    }

    if ($entity === "materials" && $manageIntent) {
        return ["type" => "manage_files"];
    }

    if ($entity === "messages" && $writeIntent) {
        if ($mentionsEmail) {
            return ["type" => "form", "entity" => "email_draft", "operation" => "draft"];
        }
        if (preg_match('/\b(?:delete|remove|supprimer|effacer)\b/iu', $message) === 1) {
            return ["type" => "search", "entity" => "messages", "allow_delete" => true];
        }
        if (preg_match('/\b(?:edit|update|modify|change|modifier|mettre à jour)\b/iu', $message) === 1) {
            return ["type" => "search", "entity" => "messages", "allow_edit" => true];
        }

        return ["type" => "form", "entity" => "internal_message", "operation" => "draft"];
    }

    if (in_array($entity, ["courses", "lessons", "quizzes"], true) && $writeIntent) {
        if (preg_match('/\b(?:delete|remove|supprimer|effacer)\b/iu', $message) === 1) {
            return ["type" => "search", "entity" => $entity, "allow_delete" => true];
        }

        if (preg_match('/\b(?:edit|update|modify|change|modifier|mettre à jour)\b/iu', $message) === 1) {
            return ["type" => "search", "entity" => $entity, "allow_edit" => true];
        }
        return ["type" => "form", "entity" => $entity, "operation" => "create"];
    }

    if ($entity === "materials" && $writeIntent) {
        if (preg_match('/\b(?:delete|remove|supprimer|effacer)\b/iu', $message) === 1) {
            return ["type" => "search", "entity" => "materials", "allow_delete" => true];
        }
        return ["type" => "manage_files"];
    }

    return null;
}

function aiAssistantAdminForm(PDO $pdo, string $entity, string $operation, ?int $recordId = null): array
{
    $definitions = [
        "courses" => [
            "title" => ["label" => translate("Title"), "type" => "text", "required" => true, "maxlength" => 200],
            "short_description" => ["label" => translate("Short description"), "type" => "textarea", "maxlength" => 2000],
            "description" => ["label" => translate("Description"), "type" => "textarea", "maxlength" => 20000],
            "objectives" => ["label" => translate("Objectives"), "type" => "textarea", "maxlength" => 10000],
            "prerequisites" => ["label" => translate("Prerequisites"), "type" => "textarea", "maxlength" => 10000],
            "duration_hours" => ["label" => translate("Duration"), "type" => "number", "min" => 0, "max" => 999.99, "step" => 0.01],
            "level" => ["label" => translate("Level"), "type" => "select", "options" => ["beginner" => translate("Beginner"), "intermediate" => translate("Intermediate"), "advanced" => translate("Advanced")]],
            "education_level" => ["label" => translate("Education level"), "type" => "select", "options" => ["" => translate("Not specified"), "preschool" => translate("Preschool"), "primary" => translate("Primary"), "middle_school" => translate("Middle school"), "high_school" => translate("High school"), "post_secondary_non_tertiary" => translate("Post-secondary non-tertiary"), "higher_education" => translate("Higher education"), "vocational_training" => translate("Vocational training"), "other" => translate("Other")]],
            "format" => ["label" => translate("Format"), "type" => "select", "options" => ["online" => translate("Online"), "hybrid" => translate("Hybrid"), "in_person" => translate("In person")]],
            "category" => ["label" => translate("Category"), "type" => "text", "maxlength" => 100],
            "price" => ["label" => translate("Price"), "type" => "number", "min" => 0, "max" => 99999999.99, "step" => 0.01],
            "status" => ["label" => translate("Status"), "type" => "select", "options" => ["draft" => translate("Draft"), "published" => translate("Published"), "unpublished" => translate("Unpublished")]],
            "sequential_modules" => ["label" => translate("Sequential modules"), "type" => "checkbox"],
        ],
        "lessons" => [
            "module_id" => ["label" => translate("Module"), "type" => "select"],
            "title" => ["label" => translate("Title"), "type" => "text", "required" => true, "maxlength" => 200],
            "description" => ["label" => translate("Description"), "type" => "textarea", "maxlength" => 10000],
            "content" => ["label" => translate("Content"), "type" => "textarea", "maxlength" => 100000],
            "estimated_minutes" => ["label" => translate("Duration"), "type" => "number", "min" => 1, "max" => 100000],
            "is_published" => ["label" => translate("Published"), "type" => "checkbox"],
        ],
        "quizzes" => [
            "module_id" => ["label" => translate("Module"), "type" => "select"],
            "title" => ["label" => translate("Title"), "type" => "text", "required" => true, "maxlength" => 200],
            "instructions" => ["label" => translate("Instructions"), "type" => "textarea", "maxlength" => 10000],
            "passing_score" => ["label" => translate("Passing score"), "type" => "number", "min" => 0, "max" => 100, "step" => 0.01],
            "max_attempts" => ["label" => translate("Max attempts"), "type" => "number", "min" => 1, "max" => 100],
            "random_order" => ["label" => translate("Random order"), "type" => "checkbox"],
            "is_published" => ["label" => translate("Published"), "type" => "checkbox"],
        ],
        "messages" => [
            "subject" => ["label" => translate("Subject"), "type" => "text", "required" => true, "maxlength" => 150],
            "body" => ["label" => translate("Message"), "type" => "textarea", "required" => true, "maxlength" => 5000],
        ],
        "internal_message" => [
            "recipient_email" => ["label" => translate("Registered recipient email"), "type" => "email", "required" => true, "maxlength" => 254],
            "subject" => ["label" => translate("Subject"), "type" => "text", "required" => true, "maxlength" => 150],
            "body" => ["label" => translate("Message"), "type" => "textarea", "required" => true, "maxlength" => 5000],
        ],
        "email_draft" => [
            "recipient_email" => ["label" => translate("Registered recipient email"), "type" => "email", "required" => true, "maxlength" => 254],
            "subject" => ["label" => translate("Subject"), "type" => "text", "required" => true, "maxlength" => 150],
            "body" => ["label" => translate("Message"), "type" => "textarea", "required" => true, "maxlength" => 5000],
        ],
    ];

    if (!isset($definitions[$entity]) || !in_array($operation, ["create", "edit", "draft"], true)) {
        throw new InvalidArgumentException("Unsupported assistant form.");
    }

    $fields = $definitions[$entity];
    if (in_array($entity, ["lessons", "quizzes"], true)) {
        $modules = $pdo->query("SELECT modules.id, modules.title, courses.title AS course_title FROM modules INNER JOIN courses ON courses.id = modules.course_id ORDER BY courses.title, modules.position")->fetchAll(PDO::FETCH_ASSOC);
        $fields["module_id"]["options"] = [];
        foreach ($modules as $module) {
            $fields["module_id"]["options"][(string) $module["id"]] = $module["course_title"] . " / " . $module["title"];
        }
    }

    $values = [];
    foreach ($fields as $name => $_field) {
        $values[$name] = "";
    }

    if ($operation === "edit") {
        if (!$recordId || $recordId < 1) {
            throw new InvalidArgumentException("A record ID is required.");
        }
        $columns = [
            "courses" => "title, short_description, description, objectives, prerequisites, duration_hours, level, education_level, format, category, price, status, sequential_modules",
            "lessons" => "module_id, title, description, content, estimated_minutes, is_published",
            "quizzes" => "module_id, title, instructions, passing_score, max_attempts, random_order, is_published",
            "messages" => "subject, body",
        ];
        if (!isset($columns[$entity])) {
            throw new InvalidArgumentException("Unsupported assistant form.");
        }
        $statement = $pdo->prepare("SELECT " . $columns[$entity] . " FROM " . $entity . " WHERE id = ? LIMIT 1");
        $statement->execute([$recordId]);
        $record = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$record) {
            throw new InvalidArgumentException("The selected record was not found.");
        }

        foreach ($fields as $name => $_field) {
            if (array_key_exists($name, $record)) {
                $values[$name] = $record[$name] === null ? "" : $record[$name];
            }
        }
    } else {
        $defaults = [
            "courses" => ["level" => "beginner", "format" => "online", "status" => "draft"],
            "quizzes" => ["passing_score" => "50", "max_attempts" => "1"],
            "lessons" => ["is_published" => false],
        ];
        foreach ($defaults[$entity] ?? [] as $name => $value) {
            $values[$name] = $value;
        }
    }

    $fieldList = [];
    foreach ($fields as $name => $field) {
        $field["name"] = $name;
        $fieldList[] = $field;
    }

    return [
        "entity" => $entity,
        "operation" => $operation,
        "record_id" => $recordId,
        "title" => translate($operation === "edit" ? "Edit record" : "Create record"),
        "fields" => $fieldList,
        "values" => $values,
    ];
}

function aiAssistantValidateTextField(array $input, string $name, int $maxLength, bool $required = false): string
{
    $value = $input[$name] ?? "";
    if (!is_string($value) && !is_numeric($value)) {
        throw new InvalidArgumentException("Invalid field: " . $name);
    }
    $value = trim((string) $value);
    $length = function_exists("mb_strlen") ? mb_strlen($value, "UTF-8") : strlen($value);
    if ($length > $maxLength || ($required && $value === "") || preg_match("//u", $value) !== 1) {
        throw new InvalidArgumentException("Invalid field: " . $name);
    }

    return $value;
}

function aiAssistantValidateNumberField(array $input, string $name, float $minimum, float $maximum, bool $integer = false, bool $required = false): ?float
{
    $value = $input[$name] ?? "";
    if ($value === "" && !$required) {
        return null;
    }
    if (!is_numeric($value)) {
        throw new InvalidArgumentException("Invalid field: " . $name);
    }
    $number = (float) $value;
    if ($number < $minimum || $number > $maximum || ($integer && floor($number) !== $number)) {
        throw new InvalidArgumentException("Invalid field: " . $name);
    }

    return $number;
}

function aiAssistantValidateCheckbox(array $input, string $name): int
{
    $value = $input[$name] ?? false;
    if (!in_array($value, [true, false, 1, 0, "1", "0"], true)) {
        throw new InvalidArgumentException("Invalid field: " . $name);
    }

    return in_array($value, [true, 1, "1"], true) ? 1 : 0;
}

function aiAssistantGenerateCourseSlug(PDO $pdo, string $title, ?int $recordId): string
{
    $slugSource = function_exists("iconv") ? iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $title) : $title;
    $slug = strtolower((string) $slugSource);
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), "-");
    $slug = substr($slug !== "" ? $slug : "course", 0, 200);
    $base = $slug;
    $suffix = 2;

    while (true) {
        $sql = "SELECT id FROM courses WHERE slug = ?";
        $parameters = [$slug];
        if ($recordId !== null) {
            $sql .= " AND id <> ?";
            $parameters[] = $recordId;
        }
        $sql .= " LIMIT 1";
        $statement = $pdo->prepare($sql);
        $statement->execute($parameters);
        if (!$statement->fetchColumn()) {
            return $slug;
        }

        $suffixText = "-" . $suffix++;
        $slug = substr($base, 0, 220 - strlen($suffixText)) . $suffixText;
    }
}

function aiAssistantSaveAdminRecord(PDO $pdo, string $entity, string $operation, ?int $recordId, array $input, int $actorId): array
{
    if (!in_array($operation, ["create", "edit"], true) || !in_array($entity, ["courses", "lessons", "quizzes", "messages"], true)) {
        throw new InvalidArgumentException("Unsupported content operation.");
    }

    if (!is_array($input)) {
        throw new InvalidArgumentException("Invalid form data.");
    }

    if ($entity === "courses") {
        $allowed = ["title", "short_description", "description", "objectives", "prerequisites", "duration_hours", "level", "education_level", "format", "category", "price", "status", "sequential_modules"];
        if (array_diff(array_keys($input), $allowed)) {
            throw new InvalidArgumentException("Unexpected course fields.");
        }
        $title = aiAssistantValidateTextField($input, "title", 200, true);
        $shortDescription = aiAssistantValidateTextField($input, "short_description", 2000);
        $description = aiAssistantValidateTextField($input, "description", 20000);
        $objectives = aiAssistantValidateTextField($input, "objectives", 10000);
        $prerequisites = aiAssistantValidateTextField($input, "prerequisites", 10000);
        $category = aiAssistantValidateTextField($input, "category", 100);
        $duration = aiAssistantValidateNumberField($input, "duration_hours", 0, 999.99);
        $price = aiAssistantValidateNumberField($input, "price", 0, 99999999.99);
        $level = aiAssistantValidateTextField($input, "level", 20, true);
        $educationLevel = aiAssistantValidateTextField($input, "education_level", 40);
        $format = aiAssistantValidateTextField($input, "format", 20, true);
        $status = aiAssistantValidateTextField($input, "status", 20, true);
        $sequential = aiAssistantValidateCheckbox($input, "sequential_modules");

        if (!in_array($level, ["beginner", "intermediate", "advanced"], true)
            || !in_array($educationLevel, ["", "preschool", "primary", "middle_school", "high_school", "post_secondary_non_tertiary", "higher_education", "vocational_training", "other"], true)
            || !in_array($format, ["online", "hybrid", "in_person"], true)
            || !in_array($status, ["draft", "published", "unpublished"], true)
        ) {
            throw new InvalidArgumentException("Invalid course selection.");
        }

        $slug = aiAssistantGenerateCourseSlug($pdo, $title, $recordId);
        $publishedAt = $status === "published" ? date("Y-m-d H:i:s") : null;
        $values = [
            $title, $slug, $shortDescription !== "" ? $shortDescription : null, $description !== "" ? $description : null,
            $objectives !== "" ? $objectives : null, $prerequisites !== "" ? $prerequisites : null, $duration,
            $level, $educationLevel !== "" ? $educationLevel : null, $format, $category !== "" ? $category : null,
            $price ?? 0, $status, $sequential, $publishedAt,
        ];
        if ($operation === "create") {
            $statement = $pdo->prepare(
                "INSERT INTO courses (teacher_id, title, slug, short_description, description, objectives, prerequisites, duration_hours, level, education_level, format, category, price, status, sequential_modules, published_at)
                 VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $statement->execute($values);
            $id = (int) $pdo->lastInsertId();
            auditLog($pdo, $actorId, "course_created", "course", $id, null, ["title" => $title]);
        } else {
            if (!$recordId || $recordId < 1) {
                throw new InvalidArgumentException("A course ID is required.");
            }
            $publishedQuery = $pdo->prepare("SELECT published_at FROM courses WHERE id = ? LIMIT 1");
            $publishedQuery->execute([$recordId]);
            $previousPublishedAt = $publishedQuery->fetchColumn();
            if ($previousPublishedAt === false) {
                throw new InvalidArgumentException("The selected course was not found.");
            }
            $values[14] = $status === "published"
                ? ($previousPublishedAt ?: date("Y-m-d H:i:s"))
                : null;
            $values[] = $recordId;
            $statement = $pdo->prepare(
                "UPDATE courses SET title = ?, slug = ?, short_description = ?, description = ?, objectives = ?, prerequisites = ?, duration_hours = ?, level = ?, education_level = ?, format = ?, category = ?, price = ?, status = ?, sequential_modules = ?, published_at = ? WHERE id = ?"
            );
            $statement->execute($values);
            if ($statement->rowCount() === 0) {
                $check = $pdo->prepare("SELECT id FROM courses WHERE id = ?");
                $check->execute([$recordId]);
                if (!$check->fetchColumn()) {
                    throw new InvalidArgumentException("The selected course was not found.");
                }
            }
            $id = $recordId;
            auditLog($pdo, $actorId, "course_updated", "course", $id, null, ["title" => $title]);
        }

        return ["entity" => $entity, "id" => $id, "title" => $title];
    }

    if ($entity === "lessons") {
        $allowed = ["module_id", "title", "description", "content", "estimated_minutes", "is_published"];
        if (array_diff(array_keys($input), $allowed)) {
            throw new InvalidArgumentException("Unexpected lesson fields.");
        }
        $moduleId = (int) aiAssistantValidateNumberField($input, "module_id", 1, 2147483647, true, true);
        $moduleCheck = $pdo->prepare("SELECT id FROM modules WHERE id = ? LIMIT 1");
        $moduleCheck->execute([$moduleId]);
        if (!$moduleCheck->fetchColumn()) {
            throw new InvalidArgumentException("The selected module was not found.");
        }
        $title = aiAssistantValidateTextField($input, "title", 200, true);
        $description = aiAssistantValidateTextField($input, "description", 10000);
        $content = aiAssistantValidateTextField($input, "content", 100000);
        $minutes = aiAssistantValidateNumberField($input, "estimated_minutes", 1, 100000, true);
        $published = aiAssistantValidateCheckbox($input, "is_published");
        if ($operation === "create") {
            $positionQuery = $pdo->prepare("SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?");
            $positionQuery->execute([$moduleId]);
            $position = (int) $positionQuery->fetchColumn();
            $statement = $pdo->prepare("INSERT INTO lessons (module_id, title, description, content, position, estimated_minutes, is_published) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $statement->execute([$moduleId, $title, $description ?: null, $content ?: null, $position, $minutes, $published]);
            $id = (int) $pdo->lastInsertId();
            auditLog($pdo, $actorId, "lesson_created", "lesson", $id, null, ["title" => $title, "module_id" => $moduleId]);
        } else {
            if (!$recordId || $recordId < 1) {
                throw new InvalidArgumentException("A lesson ID is required.");
            }
            $oldQuery = $pdo->prepare("SELECT module_id, position FROM lessons WHERE id = ? LIMIT 1");
            $oldQuery->execute([$recordId]);
            $old = $oldQuery->fetch(PDO::FETCH_ASSOC);
            if (!$old) {
                throw new InvalidArgumentException("The selected lesson was not found.");
            }
            $position = (int) $old["position"];
            if ((int) $old["module_id"] !== $moduleId) {
                $positionQuery = $pdo->prepare("SELECT COALESCE(MAX(position), 0) + 1 FROM lessons WHERE module_id = ?");
                $positionQuery->execute([$moduleId]);
                $position = (int) $positionQuery->fetchColumn();
            }
            $statement = $pdo->prepare("UPDATE lessons SET module_id = ?, title = ?, description = ?, content = ?, position = ?, estimated_minutes = ?, is_published = ? WHERE id = ?");
            $statement->execute([$moduleId, $title, $description ?: null, $content ?: null, $position, $minutes, $published, $recordId]);
            $id = $recordId;
            auditLog($pdo, $actorId, "lesson_updated", "lesson", $id, null, ["title" => $title, "module_id" => $moduleId]);
        }

        return ["entity" => $entity, "id" => $id, "title" => $title];
    }

    if ($entity === "quizzes") {
        $allowed = ["module_id", "title", "instructions", "passing_score", "max_attempts", "random_order", "is_published"];
        if (array_diff(array_keys($input), $allowed)) {
            throw new InvalidArgumentException("Unexpected quiz fields.");
        }
        $moduleId = (int) aiAssistantValidateNumberField($input, "module_id", 1, 2147483647, true, true);
        $moduleCheck = $pdo->prepare("SELECT id FROM modules WHERE id = ? LIMIT 1");
        $moduleCheck->execute([$moduleId]);
        if (!$moduleCheck->fetchColumn()) {
            throw new InvalidArgumentException("The selected module was not found.");
        }
        $title = aiAssistantValidateTextField($input, "title", 200, true);
        $instructions = aiAssistantValidateTextField($input, "instructions", 10000);
        $passingScore = aiAssistantValidateNumberField($input, "passing_score", 0, 100, false, true);
        $maxAttempts = aiAssistantValidateNumberField($input, "max_attempts", 1, 100, true);
        $randomOrder = aiAssistantValidateCheckbox($input, "random_order");
        $published = aiAssistantValidateCheckbox($input, "is_published");
        $existing = $pdo->prepare("SELECT id FROM quizzes WHERE module_id = ? AND id <> ? LIMIT 1");
        $existing->execute([$moduleId, $operation === "edit" ? (int) $recordId : 0]);
        if ($existing->fetchColumn()) {
            throw new InvalidArgumentException("A quiz already exists for this module.");
        }

        if ($operation === "create") {
            $statement = $pdo->prepare("INSERT INTO quizzes (module_id, title, instructions, passing_score, max_attempts, random_order, is_published) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $statement->execute([$moduleId, $title, $instructions ?: null, $passingScore, $maxAttempts, $randomOrder, $published]);
            $id = (int) $pdo->lastInsertId();
            auditLog($pdo, $actorId, "quiz_created", "quiz", $id, null, ["title" => $title]);
        } else {
            if (!$recordId || $recordId < 1) {
                throw new InvalidArgumentException("A quiz ID is required.");
            }
            $statement = $pdo->prepare("UPDATE quizzes SET module_id = ?, title = ?, instructions = ?, passing_score = ?, max_attempts = ?, random_order = ?, is_published = ? WHERE id = ?");
            $statement->execute([$moduleId, $title, $instructions ?: null, $passingScore, $maxAttempts, $randomOrder, $published, $recordId]);
            if ($statement->rowCount() === 0) {
                $check = $pdo->prepare("SELECT id FROM quizzes WHERE id = ?");
                $check->execute([$recordId]);
                if (!$check->fetchColumn()) {
                    throw new InvalidArgumentException("The selected quiz was not found.");
                }
            }
            $id = $recordId;
            auditLog($pdo, $actorId, "quiz_updated", "quiz", $id, null, ["title" => $title]);
        }

        return ["entity" => $entity, "id" => $id, "title" => $title];
    }

    if ($entity === "messages") {
        if ($operation !== "edit" || !$recordId || $recordId < 1 || array_diff(array_keys($input), ["subject", "body"])) {
            throw new InvalidArgumentException("Unsupported message operation.");
        }
        $subject = aiAssistantValidateTextField($input, "subject", 150, true);
        $body = aiAssistantValidateTextField($input, "body", 5000, true);
        $statement = $pdo->prepare("UPDATE messages SET subject = ?, body = ? WHERE id = ?");
        $statement->execute([$subject, $body, $recordId]);
        $check = $pdo->prepare("SELECT id FROM messages WHERE id = ?");
        $check->execute([$recordId]);
        if (!$check->fetchColumn()) {
            throw new InvalidArgumentException("The selected message was not found.");
        }
        return ["entity" => $entity, "id" => $recordId, "title" => $subject];
    }

    throw new InvalidArgumentException("Unsupported content operation.");
}

function aiAssistantCreatePendingAction(string $type, array $arguments, string $preview, int $userId): array
{
    $now = time();
    $pending = $_SESSION["ai_assistant_pending_actions"] ?? [];
    foreach ($pending as $id => $action) {
        if (($action["expires_at"] ?? 0) < $now || ($action["user_id"] ?? 0) !== $userId) {
            unset($pending[$id]);
        }
    }
    if (count($pending) >= 10) {
        $pending = array_slice($pending, -9, null, true);
    }
    $id = bin2hex(random_bytes(16));
    $pending[$id] = [
        "type" => $type,
        "arguments" => $arguments,
        "preview" => $preview,
        "user_id" => $userId,
        "expires_at" => $now + 300,
    ];
    $_SESSION["ai_assistant_pending_actions"] = $pending;

    return ["id" => $id, "preview" => $preview, "expires_in" => 300];
}

function aiAssistantSafeManagedFilePath(string $kind, ?string $storedName): ?string
{
    if ($storedName === null || $storedName === "") {
        return null;
    }

    $rules = [
        "document" => ["documents", '/^[a-f0-9]{32}\.pdf$/i'],
        "course_image" => ["courses", '/^[a-f0-9]{32}\.(?:jpg|jpeg|png|webp)$/i'],
    ];
    if (!isset($rules[$kind])) {
        throw new InvalidArgumentException("Unsupported managed file type.");
    }
    [$directory, $pattern] = $rules[$kind];
    if (basename(str_replace("\\", "/", $storedName)) !== $storedName || preg_match($pattern, $storedName) !== 1) {
        throw new RuntimeException("A managed file path failed validation; no files were changed.");
    }

    $projectRoot = realpath(dirname(__DIR__));
    if ($projectRoot === false) {
        throw new RuntimeException("The project storage root could not be resolved.");
    }
    $uploadsPath = $projectRoot . DIRECTORY_SEPARATOR . "uploads";
    $rootPath = $uploadsPath . DIRECTORY_SEPARATOR . $directory;
    if (is_link($uploadsPath) || is_link($rootPath)) {
        throw new RuntimeException("A managed storage directory is a symbolic link; no files were changed.");
    }
    $root = realpath($rootPath);
    if ($root === false) {
        return null;
    }
    $projectPrefix = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (strpos(strtolower($root), strtolower($projectPrefix)) !== 0) {
        throw new RuntimeException("A managed storage directory is outside the project; no files were changed.");
    }
    $path = $root . DIRECTORY_SEPARATOR . $storedName;
    if (is_link($path)) {
        throw new RuntimeException("A managed file is a symbolic link; no files were changed.");
    }
    if (!file_exists($path)) {
        return null;
    }
    if (!is_file($path)) {
        throw new RuntimeException("A managed file is not a regular file; no files were changed.");
    }
    $realPath = realpath($path);
    $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if ($realPath === false || strpos(strtolower($realPath), strtolower($rootPrefix)) !== 0) {
        throw new RuntimeException("A managed file is outside its storage directory; no files were changed.");
    }

    return $realPath;
}

function aiAssistantPrepareDelete(PDO $pdo, string $entity, int $recordId, int $userId): array
{
    if ($recordId < 1 || !in_array($entity, ["courses", "lessons", "quizzes", "materials", "messages"], true)) {
        throw new InvalidArgumentException("Unsupported delete target.");
    }

    if ($entity === "courses") {
        $statement = $pdo->prepare(
            "SELECT c.id, c.title, c.cover_image,
                (SELECT COUNT(*) FROM modules m WHERE m.course_id = c.id) AS module_count,
                (SELECT COUNT(*) FROM modules m INNER JOIN lessons l ON l.module_id = m.id WHERE m.course_id = c.id) AS lesson_count,
                (SELECT COUNT(*) FROM modules m INNER JOIN quizzes q ON q.module_id = m.id WHERE m.course_id = c.id) AS quiz_count,
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enrollment_count
             FROM courses c WHERE c.id = ? LIMIT 1"
        );
        $statement->execute([$recordId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new InvalidArgumentException("The selected course was not found.");
        }
        $preview = sprintf(
            "%s: %s. This removes %d module(s), %d lesson(s), %d quiz(zes), and %d enrollment(s), plus the managed course cover if present.",
            translate("Delete course"),
            $row["title"],
            (int) $row["module_count"],
            (int) $row["lesson_count"],
            (int) $row["quiz_count"],
            (int) $row["enrollment_count"]
        );
    } elseif ($entity === "lessons") {
        $statement = $pdo->prepare(
            "SELECT l.id, l.title, l.module_id, l.position, COUNT(ma.id) AS material_count
             FROM lessons l LEFT JOIN materials ma ON ma.lesson_id = l.id
             WHERE l.id = ? GROUP BY l.id, l.title, l.module_id, l.position LIMIT 1"
        );
        $statement->execute([$recordId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new InvalidArgumentException("The selected lesson was not found.");
        }
        $preview = sprintf(
            "%s: %s. This also removes %d attached material record(s) and reorders the remaining lessons in its module.",
            translate("Delete lesson"),
            $row["title"],
            (int) $row["material_count"]
        );
    } elseif ($entity === "quizzes") {
        $statement = $pdo->prepare(
            "SELECT q.id, q.title, q.module_id,
                (SELECT COUNT(*) FROM questions qs WHERE qs.quiz_id = q.id) AS question_count,
                (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count
             FROM quizzes q WHERE q.id = ? LIMIT 1"
        );
        $statement->execute([$recordId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new InvalidArgumentException("The selected quiz was not found.");
        }
        $preview = sprintf(
            "%s: %s. This removes %d question(s) and %d attempt(s) if the database's configured cascades apply.",
            translate("Delete quiz"),
            $row["title"],
            (int) $row["question_count"],
            (int) $row["attempt_count"]
        );
    } elseif ($entity === "materials") {
        $statement = $pdo->prepare("SELECT id, title, type, file_name FROM materials WHERE id = ? LIMIT 1");
        $statement->execute([$recordId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new InvalidArgumentException("The selected material was not found.");
        }
        $preview = translate("Delete material") . ": " . $row["title"];
        if (!empty($row["file_name"])) {
            $preview .= " (" . $row["file_name"] . ")";
        }
    } else {
        $statement = $pdo->prepare(
            "SELECT m.id, m.subject, m.body, CONCAT(s.first_name, ' ', s.last_name) AS sender_name,
                    CONCAT(r.first_name, ' ', r.last_name) AS recipient_name
             FROM messages m
             INNER JOIN users s ON s.id = m.sender_id
             INNER JOIN users r ON r.id = m.recipient_id
             WHERE m.id = ? LIMIT 1"
        );
        $statement->execute([$recordId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new InvalidArgumentException("The selected message was not found.");
        }
        $preview = translate("Delete message") . ": " . $row["sender_name"] . " → " . $row["recipient_name"]
            . "\n" . translate("Subject") . ": " . $row["subject"]
            . "\n" . translate("Message") . ": " . $row["body"];
    }

    return aiAssistantCreatePendingAction("delete_entity", ["entity" => $entity, "id" => $recordId], $preview, $userId);
}

function aiAssistantExecuteDelete(PDO $pdo, string $entity, int $recordId, int $userId): array
{
    $filePaths = [];
    if ($entity === "courses") {
        $courseQuery = $pdo->prepare("SELECT title, cover_image FROM courses WHERE id = ? LIMIT 1");
        $courseQuery->execute([$recordId]);
        $course = $courseQuery->fetch(PDO::FETCH_ASSOC);
        if (!$course) {
            throw new InvalidArgumentException("The selected course no longer exists.");
        }
        if (!empty($course["cover_image"])) {
            $path = aiAssistantSafeManagedFilePath("course_image", (string) $course["cover_image"]);
            if ($path !== null) {
                $filePaths[] = $path;
            }
        }
        $materials = $pdo->prepare(
            "SELECT ma.file_path FROM materials ma
             INNER JOIN lessons l ON l.id = ma.lesson_id
             INNER JOIN modules md ON md.id = l.module_id
             WHERE md.course_id = ? AND ma.type = 'file' AND ma.file_path IS NOT NULL"
        );
        $materials->execute([$recordId]);
        foreach ($materials->fetchAll(PDO::FETCH_COLUMN) as $filePath) {
            $path = aiAssistantSafeManagedFilePath("document", (string) $filePath);
            if ($path !== null) {
                $filePaths[] = $path;
            }
        }
    } elseif ($entity === "lessons") {
        $lessonQuery = $pdo->prepare("SELECT module_id, position FROM lessons WHERE id = ? LIMIT 1");
        $lessonQuery->execute([$recordId]);
        $lesson = $lessonQuery->fetch(PDO::FETCH_ASSOC);
        if (!$lesson) {
            throw new InvalidArgumentException("The selected lesson no longer exists.");
        }
        $materials = $pdo->prepare("SELECT file_path FROM materials WHERE lesson_id = ? AND type = 'file' AND file_path IS NOT NULL");
        $materials->execute([$recordId]);
        foreach ($materials->fetchAll(PDO::FETCH_COLUMN) as $filePath) {
            $path = aiAssistantSafeManagedFilePath("document", (string) $filePath);
            if ($path !== null) {
                $filePaths[] = $path;
            }
        }
    } elseif ($entity === "materials") {
        $materialQuery = $pdo->prepare("SELECT title, file_path, type FROM materials WHERE id = ? LIMIT 1");
        $materialQuery->execute([$recordId]);
        $material = $materialQuery->fetch(PDO::FETCH_ASSOC);
        if (!$material) {
            throw new InvalidArgumentException("The selected material no longer exists.");
        }
        if ($material["type"] === "file" && !empty($material["file_path"])) {
            $path = aiAssistantSafeManagedFilePath("document", (string) $material["file_path"]);
            if ($path !== null) {
                $filePaths[] = $path;
            }
        }
    } elseif ($entity === "quizzes") {
        $exists = $pdo->prepare("SELECT id FROM quizzes WHERE id = ? LIMIT 1");
        $exists->execute([$recordId]);
        if (!$exists->fetchColumn()) {
            throw new InvalidArgumentException("The selected quiz no longer exists.");
        }
    } elseif ($entity === "messages") {
        $exists = $pdo->prepare("SELECT id FROM messages WHERE id = ? LIMIT 1");
        $exists->execute([$recordId]);
        if (!$exists->fetchColumn()) {
            throw new InvalidArgumentException("The selected message no longer exists.");
        }
    } else {
        throw new InvalidArgumentException("Unsupported delete target.");
    }

    $pdo->beginTransaction();
    try {
        if ($entity === "lessons") {
            $delete = $pdo->prepare("DELETE FROM lessons WHERE id = ?");
            $delete->execute([$recordId]);
            $pdo->prepare("UPDATE lessons SET position = position - 1 WHERE module_id = ? AND position > ?")
                ->execute([(int) $lesson["module_id"], (int) $lesson["position"]]);
        } else {
            $tables = ["courses" => "courses", "quizzes" => "quizzes", "materials" => "materials", "messages" => "messages"];
            $table = $tables[$entity] ?? null;
            if ($table === null) {
                throw new InvalidArgumentException("Unsupported delete target.");
            }
            $pdo->prepare("DELETE FROM " . $table . " WHERE id = ?")->execute([$recordId]);
        }
        $entityType = [
            "courses" => "course",
            "lessons" => "lesson",
            "quizzes" => "quiz",
            "materials" => "material",
            "messages" => "message",
        ][$entity];
        auditLog($pdo, $userId, $entityType . "_deleted", $entityType, $recordId);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $cleanupFailed = false;
    foreach (array_unique($filePaths) as $filePath) {
        if (is_file($filePath) && !unlink($filePath)) {
            $cleanupFailed = true;
        }
    }

    return [
        "entity" => $entity,
        "id" => $recordId,
        "file_cleanup_warning" => $cleanupFailed,
    ];
}

function aiAssistantConfirmPendingAction(PDO $pdo, string $pendingId, int $userId): array
{
    if (preg_match('/^[a-f0-9]{32}$/', $pendingId) !== 1) {
        throw new InvalidArgumentException("Invalid confirmation.");
    }
    $pending = $_SESSION["ai_assistant_pending_actions"][$pendingId] ?? null;
    if (
        !is_array($pending)
        || ($pending["user_id"] ?? null) !== $userId
        || ($pending["expires_at"] ?? 0) < time()
    ) {
        unset($_SESSION["ai_assistant_pending_actions"][$pendingId]);
        throw new InvalidArgumentException("This confirmation expired. Prepare the action again.");
    }
    unset($_SESSION["ai_assistant_pending_actions"][$pendingId]);

    if (($pending["type"] ?? null) === "delete_entity") {
        return aiAssistantExecuteDelete(
            $pdo,
            (string) ($pending["arguments"]["entity"] ?? ""),
            (int) ($pending["arguments"]["id"] ?? 0),
            $userId
        );
    }

    if (($pending["type"] ?? null) === "send_internal_message") {
        $arguments = $pending["arguments"] ?? [];
        $recipientId = (int) ($arguments["recipient_id"] ?? 0);
        $recipient = $pdo->prepare(
            "SELECT id, email FROM users
             WHERE id = ? AND email = ? AND is_active = 1
               AND role IN ('student', 'parent', 'teacher', 'company_manager')
             LIMIT 1"
        );
        $recipient->execute([$recipientId, (string) ($arguments["recipient_email"] ?? "")]);
        if (!$recipient->fetch(PDO::FETCH_ASSOC)) {
            throw new InvalidArgumentException("The registered recipient is no longer available.");
        }

        require_once __DIR__ . "/messaging.php";
        require_once __DIR__ . "/notifications.php";
        $pdo->beginTransaction();
        try {
            sendPlatformMessage(
                $pdo,
                $userId,
                $recipientId,
                (string) ($arguments["subject"] ?? ""),
                (string) ($arguments["body"] ?? "")
            );
            notifyUser(
                $pdo,
                $recipientId,
                (string) ($arguments["subject"] ?? ""),
                (string) ($arguments["body"] ?? ""),
                "system"
            );
            auditLog($pdo, $userId, "admin_message_sent", "user", $recipientId, null, ["subject" => (string) ($arguments["subject"] ?? "")]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        return ["entity" => "messages", "recipient_id" => $recipientId, "sent" => true];
    }

    throw new InvalidArgumentException("Unsupported confirmation.");
}

function aiAssistantCancelPendingAction(string $pendingId, int $userId): void
{
    if (preg_match('/^[a-f0-9]{32}$/', $pendingId) !== 1) {
        throw new InvalidArgumentException("Invalid cancellation.");
    }
    $pending = $_SESSION["ai_assistant_pending_actions"][$pendingId] ?? null;
    if (is_array($pending) && ($pending["user_id"] ?? null) === $userId) {
        unset($_SESSION["ai_assistant_pending_actions"][$pendingId]);
    }
}
