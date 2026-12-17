<?php
require_once __DIR__ . "/../config/i18n.php";
require_once __DIR__ . "/../config/ai_assistant_users.php";
require_once __DIR__ . "/../config/ai_assistant_records.php";
require_once __DIR__ . "/../config/ai_assistant_actions.php";
require_once __DIR__ . "/../config/audit.php";

header("Cache-Control: no-store");

function aiAssistantRespond(
    int $status,
    bool $ok,
    string $message,
    ?string $reply = null,
    array $extra = []
): void
{
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code($status);
    $payload = ["ok" => $ok];
    if ($ok) {
        if ($reply !== null) {
            $payload["reply"] = $reply;
        }
    } else {
        $payload["error"] = $message;
    }
    foreach ($extra as $key => $value) {
        if (!in_array($key, ["ok", "error", "reply"], true)) {
            $payload[$key] = $value;
        }
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function aiAssistantRequest(string $url, ?string $body, int $connectTimeout, int $timeout): array
{
    if (!function_exists("curl_init")) {
        return ["error" => "curl_unavailable"];
    }

    $curl = curl_init($url);
    if ($curl === false) {
        return ["error" => "request_setup_failed"];
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => $connectTimeout,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => ["Accept: application/json"],
    ];

    if ($body !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = $body;
        $options[CURLOPT_HTTPHEADER][] = "Content-Type: application/json";
    }

    if (!curl_setopt_array($curl, $options)) {
        curl_close($curl);
        return ["error" => "request_setup_failed"];
    }

    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        return ["error" => "connection_failed"];
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return ["error" => "invalid_response", "status" => $status];
    }

    return ["status" => $status, "body" => $decoded];
}

function aiAssistantAllowedEntity(string $entity): bool
{
    return $entity === "users" || array_key_exists($entity, aiAssistantRecordDefinitions());
}

function aiAssistantMaterialDestinations(PDO $pdo): array
{
    $destinations = $pdo->query(
        "SELECT l.id, l.title, md.title AS module_title, c.title AS course_title
         FROM lessons l
         INNER JOIN modules md ON md.id = l.module_id
         INNER JOIN courses c ON c.id = md.course_id
         ORDER BY c.title, md.position, l.position"
    )->fetchAll(PDO::FETCH_ASSOC);
    $rows = [];
    foreach ($destinations as $destination) {
        $rows[] = [
            "id" => (int) $destination["id"],
            "label" => $destination["course_title"] . " / " . $destination["module_title"] . " / " . $destination["title"],
        ];
    }

    return $rows;
}

function aiAssistantRequestSearch(PDO $pdo, array $request): array
{
    $entity = $request["entity"] ?? "";
    $search = $request["search"] ?? "";
    $page = filter_var($request["page"] ?? 1, FILTER_VALIDATE_INT);
    if (!is_string($entity) || !aiAssistantAllowedEntity($entity) || !is_string($search) || $page === false || $page < 1) {
        throw new InvalidArgumentException("Invalid search request.");
    }

    if ($entity === "users") {
        $filters = aiAssistantValidateUserFilters([
            "search" => $search,
            "role" => $request["role"] ?? "",
            "status" => $request["status"] ?? "",
        ]);
        return ["mode" => "record_search", "records" => array_merge([
            "entity" => "users",
            "label" => translate("Users"),
            "fields" => [
                "name" => translate("Name"),
                "email" => translate("Email"),
                "role" => translate("Role"),
                "status" => translate("Account status"),
            ],
        ], aiAssistantUserPage($pdo, $filters, $page))];
    }

    if (strlen($search) > 400 || preg_match("//u", $search) !== 1) {
        throw new InvalidArgumentException("Invalid search text.");
    }

    $result = ["mode" => "record_search", "records" => aiAssistantSearchRecords($pdo, $entity, $search, $page)];
    if ($entity === "materials") {
        $result["allow_organize"] = true;
        $result["destinations"] = aiAssistantMaterialDestinations($pdo);
    }

    return $result;
}

function aiAssistantIntentSearchTerm(string $message, string $entity): string
{
    $term = preg_replace(
        '/^\s*(?:(?:please|can|could)\s+(?:you\s+)?|(?:i want|i need)\s+(?:you\s+)?to\s+|(?:peux|pourrais)-tu\s+)?(?:list|show|find|search|filter|export|extract|download|display|get|who|what|details|records?|data|create|add|new|edit|update|modify|change|delete|remove|rename|move|manage|organize|organise|draft|send|liste|affiche|afficher|recherche|chercher|filtrer|exporter|extraire|t[eé]l[eé]charger|montre|r[eé]cup[eé]rer|consulter|détails|donne|donner|créer|ajouter|nouveau|modifier|supprimer|effacer|renommer|déplacer|deplacer|gérer|gerer|organiser|rédiger|rediger|envoyer)\b/iu',
        "",
        $message
    );
    $entityPatterns = [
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
    if (isset($entityPatterns[$entity])) {
        $term = preg_replace($entityPatterns[$entity], "", $term, 1);
    }
    if ($entity === "users") {
        $term = preg_replace('/\b(?:students?|learners?|parents?|company managers?|business managers?|teachers?|instructors?|admins?|administrators?|étudiants?|apprenants?|formateurs?|enseignants?|administrateurs?|active|inactive|disabled|enabled|actifs?|inactifs?|activés?|désactivés?|desactives?)\b/iu', "", (string) $term);
    }
    $term = preg_replace('/\b(?:please|all|every|the|me|my|i|have|here|details?|records?|data|list|show|users?|accounts?|courses?|formations?|lessons?|modules?|materials?|documents?|uploads?|files?|quizzes|exams?|enrollments?|certificates?|messages?|companies|company|contact requests?|course audiences?|target audiences?|course teachers?|homepage videos?|quiz attempts?|exam attempts?|attempt answers?|teacher reviews?|lesson progress|bookmarks?|assessment questions?|question answers?|feedback|attempts?|answers?|questions?|audiences?|teachers?|reviews?|videos?|and|in|on|of|for|with|about|that|there|platform|database)\b/iu', " ", (string) $term);
    for ($index = 0; $index < 4; $index++) {
        $term = preg_replace('/^\s*(?:all|every|the|of|for|named|called|with|about|matching|containing|tous|toutes|les|des|du|de|pour|nommé|nommee|avec)\b/iu', "", $term);
    }
    $term = preg_replace('/\b(?:i have in here|on this platform|on the platform|in the platform|in here|in the database|in my account|in our database)\b/iu', "", (string) $term);
    $term = trim((string) preg_replace('/^[\s,:;.-]+|[\s?!.;]+$/u', "", (string) $term));
    if (preg_match('/^(?:i|have|here|in|on|my|our|the|all|every|users?|accounts?|courses?|formations?|records?|data|platform|database|please|me|myself)+$/iu', $term) === 1) {
        $term = "";
    }

    return strlen($term) <= 400 ? $term : "";
}

function aiAssistantIntentUserFilters(string $message): array
{
    $role = "";
    $roles = [
        "student" => '/\b(?:students?|learners?|étudiants?|apprenants?)\b/iu',
        "parent" => '/\b(?:parents?)\b/iu',
        "company_manager" => '/\b(?:company managers?|business managers?|responsables? entreprise)\b/iu',
        "teacher" => '/\b(?:teachers?|instructors?|formateurs?|enseignants?)\b/iu',
        "admin" => '/\b(?:admins?|administrators?|administrateurs?)\b/iu',
    ];
    foreach ($roles as $value => $pattern) {
        if (preg_match($pattern, $message) === 1) {
            $role = $value;
            break;
        }
    }

    $status = "";
    if (preg_match('/\b(?:inactive|disabled|inactifs?|désactivés?|desactives?)\b/iu', $message) === 1) {
        $status = "inactive";
    } elseif (preg_match('/\b(?:active|enabled|actifs?|activés?|actives?)\b/iu', $message) === 1) {
        $status = "active";
    }

    return ["role" => $role, "status" => $status];
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    aiAssistantRespond(405, false, translate("This request must use POST."));
}

if (!isset($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    aiAssistantRespond(403, false, translate("Only administrators can use this assistant."));
}

require_once __DIR__ . "/../config/database.php";

if (strtolower(trim(explode(";", (string) ($_SERVER["CONTENT_TYPE"] ?? ""))[0])) !== "application/json") {
    aiAssistantRespond(415, false, translate("The request format is invalid."));
}

$maxRequestBytes = 524288;
$contentLength = filter_var($_SERVER["CONTENT_LENGTH"] ?? null, FILTER_VALIDATE_INT);
if ($contentLength !== false && $contentLength !== null && $contentLength > $maxRequestBytes) {
    aiAssistantRespond(413, false, translate("The request is too large."));
}

$rawBody = file_get_contents("php://input", false, null, 0, $maxRequestBytes + 1);
if ($rawBody === false || strlen($rawBody) > $maxRequestBytes) {
    aiAssistantRespond(413, false, translate("The request is too large."));
}

$request = json_decode($rawBody, true);
if (!is_array($request) || json_last_error() !== JSON_ERROR_NONE) {
    aiAssistantRespond(400, false, translate("The request format is invalid."));
}

$csrfToken = $request["csrf_token"] ?? "";
if (
    !is_string($csrfToken)
    || empty($_SESSION["csrf_token"])
    || !hash_equals((string) $_SESSION["csrf_token"], $csrfToken)
) {
    aiAssistantRespond(403, false, translate("Your session expired. Reload the page and try again."));
}

$action = $request["action"] ?? "chat";
if (!is_string($action) || !in_array($action, [
    "chat",
    "search_records",
    "export_records",
    "load_form",
    "save_record",
    "prepare_internal_message",
    "create_email_draft",
    "prepare_delete",
    "confirm_pending_action",
    "cancel_pending_action",
    "organize_material",
    "material_destinations",
    "lookup_users",
    "export_users",
], true)) {
    aiAssistantRespond(400, false, translate("The request format is invalid."));
}

if ($action === "search_records" || $action === "lookup_users") {
    try {
        $result = aiAssistantRequestSearch($pdo, $action === "lookup_users"
            ? array_merge($request, ["entity" => "users"])
            : $request);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("Invalid search or filter."));
    } catch (Throwable $exception) {
        error_log("AI assistant record search failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The requested platform search could not be completed."));
    }
    aiAssistantRespond(200, true, "", null, $result);
}

if ($action === "export_records" || $action === "export_users") {
    try {
        $entity = $action === "export_users" ? "users" : ($request["entity"] ?? "");
        if (!is_string($entity) || !aiAssistantAllowedEntity($entity)) {
            throw new InvalidArgumentException("Invalid export target.");
        }
        if ($entity === "users") {
            $filters = aiAssistantValidateUserFilters([
                "search" => $request["search"] ?? "",
                "role" => $request["role"] ?? "",
                "status" => $request["status"] ?? "",
            ]);
            aiAssistantStreamUsersCsv($pdo, $filters);
        } else {
            $search = $request["search"] ?? "";
            if (!is_string($search) || strlen($search) > 400 || preg_match("//u", $search) !== 1) {
                throw new InvalidArgumentException("Invalid export search.");
            }
            aiAssistantStreamRecordCsv($pdo, $entity, $search);
        }
        exit;
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("Invalid export filter."));
    } catch (Throwable $exception) {
        error_log("AI assistant record export failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The export could not be completed."));
    }
}

if ($action === "load_form") {
    $entity = $request["entity"] ?? "";
    $operation = $request["operation"] ?? "";
    $recordId = $request["record_id"] ?? null;
    if (!is_string($entity) || !is_string($operation)) {
        aiAssistantRespond(400, false, translate("Invalid form request."));
    }
    $parsedId = $recordId === null || $recordId === "" ? null : filter_var($recordId, FILTER_VALIDATE_INT);
    if ($parsedId === false || ($parsedId !== null && $parsedId < 1)) {
        aiAssistantRespond(400, false, translate("Invalid form request."));
    }
    try {
        $formResult = aiAssistantAdminForm($pdo, $entity, $operation, $parsedId);
        aiAssistantRespond(200, true, "", null, ["mode" => "form", "form" => $formResult]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("Unable to load that form."));
    } catch (Throwable $exception) {
        error_log("AI assistant form load failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The requested form could not be loaded."));
    }
}

if ($action === "save_record") {
    $entity = $request["entity"] ?? "";
    $operation = $request["operation"] ?? "";
    $recordId = $request["record_id"] ?? null;
    $fields = $request["fields"] ?? null;
    if (!is_string($entity) || !is_string($operation) || !is_array($fields)) {
        aiAssistantRespond(400, false, translate("Invalid form data."));
    }
    $parsedId = $recordId === null || $recordId === "" ? null : filter_var($recordId, FILTER_VALIDATE_INT);
    if ($parsedId === false || ($parsedId !== null && $parsedId < 1)) {
        aiAssistantRespond(400, false, translate("Invalid form data."));
    }
    try {
        $savedRecord = aiAssistantSaveAdminRecord($pdo, $entity, $operation, $parsedId, $fields, (int) $_SESSION["user_id"]);
        aiAssistantRespond(200, true, "", null, ["mode" => "saved", "record" => $savedRecord]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("The submitted content is invalid or no longer exists."));
    } catch (Throwable $exception) {
        error_log("AI assistant content save failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The content could not be saved."));
    }
}

if ($action === "prepare_internal_message" || $action === "create_email_draft") {
    $fields = $request["fields"] ?? null;
    if (!is_array($fields)) {
        aiAssistantRespond(400, false, translate("Invalid message draft."));
    }
    try {
        if (array_diff(array_keys($fields), ["recipient_email", "subject", "body"])) {
            throw new InvalidArgumentException("Unexpected message fields.");
        }
        $recipientEmail = aiAssistantValidateTextField($fields, "recipient_email", 254, true);
        $subject = aiAssistantValidateTextField($fields, "subject", 150, true);
        $body = aiAssistantValidateTextField($fields, "body", 5000, true);
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid recipient.");
        }
        $recipientSql = "SELECT id, first_name, last_name, email, role FROM users WHERE email = ? AND is_active = 1";
        if ($action === "prepare_internal_message") {
            $recipientSql .= " AND role IN ('student', 'parent', 'teacher', 'company_manager')";
        }
        $recipientSql .= " LIMIT 1";
        $recipientQuery = $pdo->prepare($recipientSql);
        $recipientQuery->execute([$recipientEmail]);
        $recipient = $recipientQuery->fetch(PDO::FETCH_ASSOC);
        if (!$recipient) {
            throw new InvalidArgumentException("Recipient is not registered.");
        }

        if ($action === "create_email_draft") {
            aiAssistantRespond(200, true, "", null, [
                "mode" => "email_draft",
                "draft" => [
                    "recipient_name" => trim($recipient["first_name"] . " " . $recipient["last_name"]),
                    "recipient_email" => $recipient["email"],
                    "subject" => $subject,
                    "body" => $body,
                    "sent" => false,
                ],
            ]);
        }

        $recipientName = trim($recipient["first_name"] . " " . $recipient["last_name"]);
        $preview = translate("Send internal message to") . " " . $recipientName . " <" . $recipient["email"] . ">"
            . "\n" . translate("Subject") . ": " . $subject
            . "\n" . translate("Message") . ": " . $body;
        $pending = aiAssistantCreatePendingAction("send_internal_message", [
            "recipient_id" => (int) $recipient["id"],
            "recipient_email" => (string) $recipient["email"],
            "subject" => $subject,
            "body" => $body,
        ], $preview, (int) $_SESSION["user_id"]);
        aiAssistantRespond(200, true, "", null, ["mode" => "confirmation", "confirmation" => $pending]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("Enter valid content and the email of an active registered platform user."));
    } catch (Throwable $exception) {
        error_log("AI assistant message preparation failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The message draft could not be prepared."));
    }
}

if ($action === "prepare_delete") {
    $entity = $request["entity"] ?? "";
    $recordId = filter_var($request["record_id"] ?? null, FILTER_VALIDATE_INT);
    if (!is_string($entity) || $recordId === false || $recordId < 1) {
        aiAssistantRespond(400, false, translate("Invalid delete target."));
    }
    try {
        $confirmation = aiAssistantPrepareDelete($pdo, $entity, $recordId, (int) $_SESSION["user_id"]);
        aiAssistantRespond(200, true, "", null, ["mode" => "confirmation", "confirmation" => $confirmation]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("Unable to prepare deletion for that record."));
    } catch (Throwable $exception) {
        error_log("AI assistant delete preview failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The deletion preview could not be prepared."));
    }
}

if ($action === "confirm_pending_action") {
    $pendingId = $request["pending_id"] ?? "";
    if (!is_string($pendingId)) {
        aiAssistantRespond(400, false, translate("Invalid confirmation."));
    }
    try {
        $result = aiAssistantConfirmPendingAction($pdo, $pendingId, (int) $_SESSION["user_id"]);
        aiAssistantRespond(200, true, "", null, ["mode" => "action_completed", "result" => $result]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("This confirmation is no longer valid. Prepare the action again."));
    } catch (Throwable $exception) {
        error_log("AI assistant confirmed action failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The confirmed action could not be completed."));
    }
}

if ($action === "cancel_pending_action") {
    $pendingId = $request["pending_id"] ?? "";
    if (!is_string($pendingId)) {
        aiAssistantRespond(400, false, translate("Invalid confirmation."));
    }
    try {
        aiAssistantCancelPendingAction($pendingId, (int) $_SESSION["user_id"]);
        aiAssistantRespond(200, true, "", null, ["mode" => "action_cancelled"]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("This confirmation is no longer valid. Prepare the action again."));
    }
}

if ($action === "organize_material") {
    $operation = $request["operation"] ?? "";
    $recordId = filter_var($request["record_id"] ?? null, FILTER_VALIDATE_INT);
    if (!is_string($operation) || $recordId === false || $recordId < 1) {
        aiAssistantRespond(400, false, translate("Invalid file operation."));
    }
    try {
        $materialQuery = $pdo->prepare("SELECT id, type, title, file_name FROM materials WHERE id = ? LIMIT 1");
        $materialQuery->execute([$recordId]);
        $material = $materialQuery->fetch(PDO::FETCH_ASSOC);
        if (!$material || $material["type"] !== "file") {
            throw new InvalidArgumentException("The selected upload was not found.");
        }
        if ($operation === "rename") {
            $title = aiAssistantValidateTextField($request, "title", 200, true);
            $fileName = aiAssistantValidateTextField($request, "file_name", 255);
            if ($fileName !== "" && preg_match('/[\/\\\\\x00-\x1f]/u', $fileName) === 1) {
                throw new InvalidArgumentException("File names cannot include paths or control characters.");
            }
            $statement = $pdo->prepare("UPDATE materials SET title = ?, file_name = ? WHERE id = ? AND type = 'file'");
            $statement->execute([$title, $fileName !== "" ? $fileName : $material["file_name"], $recordId]);
        } elseif ($operation === "move") {
            $lessonId = filter_var($request["lesson_id"] ?? null, FILTER_VALIDATE_INT);
            if ($lessonId === false || $lessonId < 1) {
                throw new InvalidArgumentException("Invalid lesson.");
            }
            $lessonQuery = $pdo->prepare("SELECT id FROM lessons WHERE id = ? LIMIT 1");
            $lessonQuery->execute([$lessonId]);
            if (!$lessonQuery->fetchColumn()) {
                throw new InvalidArgumentException("The selected lesson was not found.");
            }
            $positionQuery = $pdo->prepare("SELECT COALESCE(MAX(position), 0) + 1 FROM materials WHERE lesson_id = ?");
            $positionQuery->execute([$lessonId]);
            $position = (int) $positionQuery->fetchColumn();
            $statement = $pdo->prepare("UPDATE materials SET lesson_id = ?, position = ? WHERE id = ? AND type = 'file'");
            $statement->execute([$lessonId, $position, $recordId]);
        } else {
            throw new InvalidArgumentException("Unsupported file operation.");
        }
        auditLog($pdo, (int) $_SESSION["user_id"], "material_" . $operation, "material", $recordId);
        aiAssistantRespond(200, true, "", null, ["mode" => "file_organized", "id" => $recordId, "operation" => $operation]);
    } catch (InvalidArgumentException $exception) {
        aiAssistantRespond(400, false, translate("The selected upload or destination is invalid."));
    } catch (Throwable $exception) {
        error_log("AI assistant file organization failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The upload could not be changed."));
    }
}

if ($action === "material_destinations") {
    try {
        aiAssistantRespond(200, true, "", null, ["destinations" => aiAssistantMaterialDestinations($pdo)]);
    } catch (Throwable $exception) {
        error_log("AI assistant material destinations failed: " . $exception->getMessage());
        aiAssistantRespond(500, false, translate("The upload destinations could not be loaded."));
    }
}

$messages = $request["messages"] ?? null;
if (!is_array($messages) || count($messages) < 1 || count($messages) > 20 || count($messages) % 2 !== 1) {
    aiAssistantRespond(400, false, translate("The conversation is too long or invalid. Start a new conversation."));
}

$validatedMessages = [];
$totalMessageBytes = 0;
foreach (array_values($messages) as $index => $message) {
    $expectedRole = $index % 2 === 0 ? "user" : "assistant";
    if (
        !is_array($message)
        || ($message["role"] ?? null) !== $expectedRole
        || !isset($message["content"])
        || !is_string($message["content"])
    ) {
        aiAssistantRespond(400, false, translate("The conversation is too long or invalid. Start a new conversation."));
    }

    $content = trim($message["content"]);
    $contentBytes = strlen($content);
    $totalMessageBytes += $contentBytes;
    if (
        $content === ""
        || $contentBytes > 8000
        || $totalMessageBytes > 24000
        || preg_match("//u", $content) !== 1
    ) {
        aiAssistantRespond(400, false, translate("The conversation is too long or invalid. Start a new conversation."));
    }

    $validatedMessages[] = ["role" => $expectedRole, "content" => $content];
}

if (end($validatedMessages)["role"] !== "user") {
    aiAssistantRespond(400, false, translate("Enter a message before sending."));
}

$latestMessage = end($validatedMessages)["content"];
$intent = aiAssistantDetectPlatformIntent($latestMessage);
if ($intent !== null) {
    if (($intent["type"] ?? "") === "unsupported") {
        aiAssistantRespond(200, true, "", (string) $intent["message"]);
    }
    if (($intent["type"] ?? "") === "entity_picker") {
        $pickerEntities = [
            ["id" => "users", "label" => translate("Users")],
            ["id" => "modules", "label" => translate("Modules")],
        ];
        foreach (aiAssistantRecordDefinitions() as $entityId => $definition) {
            $pickerEntities[] = ["id" => $entityId, "label" => $definition["label"]];
        }
        aiAssistantRespond(200, true, "", null, [
            "mode" => "entity_picker",
            "entities" => $pickerEntities,
        ]);
    }
    if (($intent["type"] ?? "") === "form") {
        try {
            $formResult = aiAssistantAdminForm(
                $pdo,
                (string) $intent["entity"],
                (string) $intent["operation"]
            );
            aiAssistantRespond(200, true, "", null, ["mode" => "form", "form" => $formResult]);
        } catch (Throwable $exception) {
            error_log("AI assistant form load failed: " . $exception->getMessage());
            aiAssistantRespond(500, false, translate("The requested form could not be loaded."));
        }
    }
    if (($intent["type"] ?? "") === "search" || ($intent["type"] ?? "") === "manage_files") {
        $entity = ($intent["type"] ?? "") === "manage_files" ? "materials" : (string) $intent["entity"];
        try {
            $result = aiAssistantRequestSearch($pdo, [
                "entity" => $entity,
                "search" => aiAssistantIntentSearchTerm($latestMessage, $entity),
                "page" => 1,
            ] + ($entity === "users" ? aiAssistantIntentUserFilters($latestMessage) : []));
        } catch (Throwable $exception) {
            error_log("AI assistant platform search failed: " . $exception->getMessage());
            aiAssistantRespond(500, false, translate("The requested platform search could not be completed."));
        }
        if (!empty($intent["allow_edit"])) {
            $result["allow_edit"] = true;
        }
        if (!empty($intent["allow_delete"])) {
            $result["allow_delete"] = true;
        }
        aiAssistantRespond(200, true, "", null, $result);
    }
}

$configuration = require __DIR__ . "/../config/ai_assistant.php";
$baseUrl = rtrim((string) ($configuration["base_url"] ?? ""), "/");
$scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));
$host = parse_url($baseUrl, PHP_URL_HOST);
if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ["http", "https"], true) || !$host) {
    aiAssistantRespond(500, false, translate("The LM Studio server configuration is invalid."));
}
if (!function_exists("curl_init")) {
    aiAssistantRespond(500, false, translate("The server is missing the PHP cURL extension."));
}

$modelsResponse = aiAssistantRequest(
    $baseUrl . "/models",
    null,
    $configuration["connect_timeout"],
    $configuration["timeout"]
);
if (
    isset($modelsResponse["error"])
    || ($modelsResponse["status"] ?? 500) < 200
    || ($modelsResponse["status"] ?? 500) >= 300
) {
    aiAssistantRespond(502, false, translate("LM Studio is unavailable. Check that its server is running and reachable from this web server."));
}

$modelId = $modelsResponse["body"]["data"][0]["id"] ?? null;
if (!is_string($modelId) || trim($modelId) === "" || strlen($modelId) > 255) {
    aiAssistantRespond(502, false, translate("LM Studio did not return a usable model. Load a model and try again."));
}

$completionMessages = array_merge(
    [[
        "role" => "system",
        "content" => "You are a helpful assistant for an administrator of GAKU Learning. Give only the final answer in at most 120 words. Do not output internal reasoning, analysis, or scratch work. Be concise and do not claim access to platform data unless it appears in the conversation.",
    ]],
    $validatedMessages
);
$completionBody = json_encode([
    "model" => $modelId,
    "messages" => $completionMessages,
    "temperature" => 0.7,
    "max_tokens" => 1200,
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

if ($completionBody === false) {
    aiAssistantRespond(500, false, translate("The assistant request could not be prepared."));
}

$completionResponse = aiAssistantRequest(
    $baseUrl . "/chat/completions",
    $completionBody,
    $configuration["connect_timeout"],
    $configuration["timeout"]
);
if (
    isset($completionResponse["error"])
    || ($completionResponse["status"] ?? 500) < 200
    || ($completionResponse["status"] ?? 500) >= 300
) {
    aiAssistantRespond(502, false, translate("LM Studio could not complete the request. Check the local model server and try again."));
}

$reply = $completionResponse["body"]["choices"][0]["message"]["content"] ?? null;
if (!is_string($reply) || trim($reply) === "") {
    aiAssistantRespond(502, false, translate("The assistant returned an empty response."));
}

aiAssistantRespond(200, true, "", trim($reply));
