<?php

function aiAssistantIsUserLookupIntent(string $message): bool
{
    $mentionsUsers = preg_match('/\b(?:users?|accounts?|utilisateurs?|comptes?)\b/iu', $message) === 1;
    $requestsAction = preg_match('/\b(?:list|show|find|search|filter|export|extract|download|display|get|who|liste|affiche|afficher|recherche|chercher|filtrer|exporter|extraire|t[eé]l[eé]charger|montre|r[eé]cup[eé]rer)\b/iu', $message) === 1;

    return $mentionsUsers && $requestsAction;
}

function aiAssistantValidateUserFilters(array $request): array
{
    $search = $request["search"] ?? "";
    $role = $request["role"] ?? "";
    $status = $request["status"] ?? "";

    if (!is_string($search) || strlen($search) > 400 || preg_match("//u", $search) !== 1) {
        throw new InvalidArgumentException("Invalid user search.");
    }

    $search = trim($search);
    if (!is_string($role) || !in_array($role, ["", "student", "parent", "company_manager", "teacher", "admin"], true)) {
        throw new InvalidArgumentException("Invalid user role filter.");
    }
    if (!is_string($status) || !in_array($status, ["", "active", "inactive"], true)) {
        throw new InvalidArgumentException("Invalid account status filter.");
    }

    return ["search" => $search, "role" => $role, "status" => $status];
}

function aiAssistantBuildUserWhere(array $filters): array
{
    $conditions = [];
    $parameters = [];

    if ($filters["search"] !== "") {
        $escapedSearch = strtr($filters["search"], ["!" => "!!", "%" => "!%", "_" => "!_"]);
        $searchPattern = "%" . $escapedSearch . "%";
        $conditions[] = "(first_name LIKE :search_first ESCAPE '!' OR last_name LIKE :search_last ESCAPE '!' OR email LIKE :search_email ESCAPE '!')";
        $parameters[":search_first"] = $searchPattern;
        $parameters[":search_last"] = $searchPattern;
        $parameters[":search_email"] = $searchPattern;
    }

    if ($filters["role"] !== "") {
        $conditions[] = "role = :role";
        $parameters[":role"] = $filters["role"];
    }

    if ($filters["status"] !== "") {
        $conditions[] = "is_active = :is_active";
        $parameters[":is_active"] = $filters["status"] === "active" ? 1 : 0;
    }

    return [
        "sql" => $conditions ? " WHERE " . implode(" AND ", $conditions) : "",
        "parameters" => $parameters,
    ];
}

function aiAssistantBindUserFilters(PDOStatement $statement, array $parameters): void
{
    foreach ($parameters as $name => $value) {
        $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
}

function aiAssistantUserPage(PDO $pdo, array $filters, int $requestedPage): array
{
    $where = aiAssistantBuildUserWhere($filters);
    $countStatement = $pdo->prepare("SELECT COUNT(*) FROM users" . $where["sql"]);
    aiAssistantBindUserFilters($countStatement, $where["parameters"]);
    $countStatement->execute();
    $total = (int) $countStatement->fetchColumn();

    $perPage = 50;
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $requestedPage), $totalPages);
    $offset = ($page - 1) * $perPage;
    $statement = $pdo->prepare(
        "SELECT first_name, last_name, email, role, is_active
         FROM users" . $where["sql"] . "
         ORDER BY last_name ASC, first_name ASC, email ASC
         LIMIT :page_size OFFSET :page_offset"
    );
    aiAssistantBindUserFilters($statement, $where["parameters"]);
    $statement->bindValue(":page_size", $perPage, PDO::PARAM_INT);
    $statement->bindValue(":page_offset", $offset, PDO::PARAM_INT);
    $statement->execute();

    $rows = [];
    while ($user = $statement->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = [
            "name" => trim((string) $user["first_name"] . " " . (string) $user["last_name"]),
            "email" => (string) $user["email"],
            "role" => (string) $user["role"],
            "status" => (int) $user["is_active"] === 1 ? "active" : "inactive",
        ];
    }

    return [
        "filters" => $filters,
        "rows" => $rows,
        "page" => $page,
        "per_page" => $perPage,
        "total" => $total,
        "total_pages" => $totalPages,
    ];
}

function aiAssistantCsvCell(string $value): string
{
    if (
        preg_match('/^[\t\r\n]/', $value) === 1
        || preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
    ) {
        return "'" . $value;
    }

    return $value;
}

function aiAssistantStreamUsersCsv(PDO $pdo, array $filters): void
{
    $where = aiAssistantBuildUserWhere($filters);
    $statement = $pdo->prepare(
        "SELECT first_name, last_name, email, role, is_active
         FROM users" . $where["sql"] . "
         ORDER BY last_name ASC, first_name ASC, email ASC"
    );
    aiAssistantBindUserFilters($statement, $where["parameters"]);
    $statement->execute();

    header("Content-Type: text/csv; charset=UTF-8");
    header('Content-Disposition: attachment; filename="gaku-users-export.csv"');
    $output = fopen("php://output", "wb");
    if ($output === false) {
        throw new RuntimeException("Unable to open CSV output.");
    }

    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [translate("Name"), translate("Email"), translate("Role"), translate("Account status")], ",", '"', "");
    while ($user = $statement->fetch(PDO::FETCH_ASSOC)) {
        $name = trim((string) $user["first_name"] . " " . (string) $user["last_name"]);
        $role = translate(aiAssistantRoleTranslationKey((string) $user["role"]));
        $status = (int) $user["is_active"] === 1 ? translate("Active") : translate("Inactive");
        fputcsv($output, [
            aiAssistantCsvCell($name),
            aiAssistantCsvCell((string) $user["email"]),
            aiAssistantCsvCell($role),
            aiAssistantCsvCell($status),
        ], ",", '"', "");
    }

    fclose($output);
}

function aiAssistantRoleTranslationKey(string $role): string
{
    $roles = [
        "student" => "Student",
        "parent" => "Parent",
        "company_manager" => "Company manager",
        "teacher" => "Teacher",
        "admin" => "Administrator",
    ];

    return $roles[$role] ?? $role;
}
