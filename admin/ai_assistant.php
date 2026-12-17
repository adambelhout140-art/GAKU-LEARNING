<?php
require_once __DIR__ . "/../config/i18n.php";

if (($_SESSION["user_role"] ?? "") !== "admin" || !isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit(translate("Only administrators can use this assistant."));
}

require_once __DIR__ . "/../config/database.php";
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$assistantCopy = [
    "thinking" => translate("Thinking…"),
    "genericError" => translate("Something went wrong. Please try again."),
    "welcome" => translate("Start a conversation with your local assistant."),
    "assistant" => translate("Assistant"),
    "you" => translate("You"),
    "search" => translate("Search"),
    "exportCsv" => translate("Export CSV"),
    "previous" => translate("Previous"),
    "next" => translate("Next"),
    "edit" => translate("Edit"),
    "delete" => translate("Delete"),
    "rename" => translate("Rename"),
    "move" => translate("Move"),
    "save" => translate("Save"),
    "cancel" => translate("Cancel"),
    "role" => translate("Role"),
    "status" => translate("Account status"),
    "allRoles" => translate("All roles"),
    "allStatuses" => translate("All statuses"),
    "active" => translate("Active"),
    "inactive" => translate("Inactive"),
    "student" => translate("Student"),
    "parent" => translate("Parent"),
    "companyManager" => translate("Company manager"),
    "teacher" => translate("Teacher"),
    "administrator" => translate("Administrator"),
    "noResults" => translate("No results found"),
    "results" => translate("Results"),
    "confirm" => translate("Confirm"),
    "confirmationRequired" => translate("Review this exact action before confirming."),
    "emailNotSent" => translate("Draft only — no email was sent."),
    "registeredRecipient" => translate("Registered recipient email"),
    "fileName" => translate("File name"),
    "lessonDestination" => translate("Move to lesson"),
    "actionComplete" => translate("Action completed."),
    "saved" => translate("Saved."),
    "fileCleanupWarning" => translate("The record was deleted, but a managed file could not be removed."),
    "internalMessageSent" => translate("Internal message sent."),
    "title" => translate("Title"),
    "subject" => translate("Subject"),
    "platformRecords" => translate("Platform records"),
    "emailDraftTitle" => translate("Email draft"),
];
$assistantCopyJson = json_encode(
    $assistantCopy,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLanguage, ENT_QUOTES, "UTF-8") ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(translate("AI Assistant"), ENT_QUOTES, "UTF-8") ?> - <?= htmlspecialchars(platformBranding($pdo)["platform_name"], ENT_QUOTES, "UTF-8") ?></title>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(platformLogoUrl($pdo), ENT_QUOTES, "UTF-8") ?>">
    <link rel="stylesheet" href="../assets/css/style.css?v=20260925e">
    <style>
        .ai-assistant-card {
            display: flex;
            flex-direction: column;
            width: min(100%, 1000px);
            min-height: min(70vh, 760px);
            margin: 0 auto;
            overflow: hidden;
            border: 1px solid #dce7f0;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 12px 30px rgba(16, 42, 67, .07);
        }
        .ai-assistant-note {
            margin: 0;
            padding: 14px 20px;
            border-bottom: 1px solid #e7eef5;
            color: #627d98;
            font-size: .9rem;
        }
        .ai-assistant-history {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 14px;
            min-height: 280px;
            max-height: 56vh;
            overflow-y: auto;
            padding: 22px;
        }
        .ai-assistant-message {
            max-width: min(82%, 720px);
            padding: 13px 16px;
            border-radius: 14px;
            color: #18324b;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }
        .ai-assistant-message--assistant {
            align-self: flex-start;
            border: 1px solid #e1eaf2;
            background: #f5f8fc;
        }
        .ai-assistant-message--user {
            align-self: flex-end;
            background: #e8f2ff;
        }
        .ai-assistant-message-label {
            display: block;
            margin-bottom: 5px;
            color: #627d98;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .ai-assistant-message p {
            margin: 0;
            white-space: pre-wrap;
        }
        .ai-assistant-status {
            min-height: 1.4em;
            margin: 0;
            padding: 0 22px 10px;
            color: #9b2c2c;
            font-size: .9rem;
        }
        .ai-assistant-form {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 12px;
            padding: 18px 20px;
            border-top: 1px solid #e7eef5;
            background: #fbfdff;
        }
        .ai-assistant-form textarea {
            width: 100%;
            min-height: 54px;
            max-height: 180px;
            resize: vertical;
            padding: 13px 14px;
            border: 1px solid #cbd8e5;
            border-radius: 12px;
            color: #18324b;
            font: inherit;
        }
        .ai-assistant-form textarea:focus {
            outline: 3px solid rgba(39, 124, 255, .18);
            border-color: #277cff;
        }
        .ai-assistant-actions {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }
        .ai-assistant-actions button {
            min-height: 46px;
            padding: 0 16px;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
        }
        .ai-assistant-send {
            background: #277cff;
            color: #fff;
        }
        .ai-assistant-clear {
            background: #edf2f7;
            color: #334e68;
        }
        .ai-assistant-actions button:disabled {
            cursor: wait;
            opacity: .6;
        }
        .ai-assistant-result-card {
            width: 100%;
            padding: 18px;
            border: 1px solid #dce7f0;
            border-radius: 14px;
            background: #fff;
            color: #18324b;
        }
        .ai-assistant-result-card h3 {
            margin: 0 0 12px;
            font-size: 1rem;
        }
        .ai-assistant-result-controls,
        .ai-assistant-result-pager,
        .ai-assistant-row-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin: 10px 0;
        }
        .ai-assistant-result-controls input,
        .ai-assistant-result-controls select,
        .ai-assistant-result-card input,
        .ai-assistant-result-card select,
        .ai-assistant-result-card textarea {
            min-width: 150px;
            max-width: 100%;
            padding: 8px 10px;
            border: 1px solid #cbd8e5;
            border-radius: 8px;
            color: #18324b;
            font: inherit;
        }
        .ai-assistant-result-card textarea {
            width: 100%;
            min-height: 100px;
        }
        .ai-assistant-result-card button {
            min-height: 34px;
            padding: 6px 10px;
            border: 1px solid #cbd8e5;
            border-radius: 8px;
            background: #f5f8fc;
            color: #18324b;
            cursor: pointer;
            font: inherit;
            font-size: .85rem;
            font-weight: 600;
        }
        .ai-assistant-result-card button.ai-assistant-confirm {
            border-color: #b42318;
            background: #b42318;
            color: #fff;
        }
        .ai-assistant-result-card button:disabled {
            cursor: wait;
            opacity: .6;
        }
        .ai-assistant-result-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .ai-assistant-result-table {
            width: 100%;
            border-collapse: collapse;
            font-size: .85rem;
        }
        .ai-assistant-result-table th,
        .ai-assistant-result-table td {
            max-width: 280px;
            padding: 8px;
            border: 1px solid #e1eaf2;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }
        .ai-assistant-result-table th {
            background: #f5f8fc;
        }
        .ai-assistant-result-field {
            display: grid;
            gap: 5px;
            margin: 10px 0;
            font-size: .9rem;
            font-weight: 600;
        }
        .ai-assistant-result-field input[type="checkbox"] {
            justify-self: start;
            min-width: auto;
        }
        .ai-assistant-result-preview {
            margin: 8px 0 14px;
            padding: 12px;
            border: 1px solid #e1eaf2;
            border-radius: 8px;
            background: #f5f8fc;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .ai-assistant-result-note {
            color: #627d98;
            font-size: .85rem;
        }
        @media (max-width: 700px) {
            .ai-assistant-history {
                max-height: 52vh;
                padding: 16px;
            }
            .ai-assistant-message {
                max-width: 94%;
            }
            .ai-assistant-form {
                grid-template-columns: 1fr;
                padding: 14px;
            }
            .ai-assistant-actions {
                justify-content: flex-end;
            }
            .ai-assistant-result-controls {
                align-items: stretch;
                flex-direction: column;
            }
            .ai-assistant-result-controls input,
            .ai-assistant-result-controls select,
            .ai-assistant-result-card input,
            .ai-assistant-result-card select {
                width: 100%;
            }
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-layout">
        <?php require_once __DIR__ . "/config/admin_sidebar.php"; renderAdminSidebar("ai_assistant.php"); ?>
        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="student-eyebrow"><?= htmlspecialchars(translate("Administrator area"), ENT_QUOTES, "UTF-8") ?></p>
                    <h1><?= htmlspecialchars(translate("AI Assistant"), ENT_QUOTES, "UTF-8") ?></h1>
                    <p><?= htmlspecialchars(translate("Ask questions and get help from the model running in LM Studio."), ENT_QUOTES, "UTF-8") ?></p>
                </div>
            </header>
            <section class="ai-assistant-card" aria-label="<?= htmlspecialchars(translate("AI Assistant"), ENT_QUOTES, "UTF-8") ?>">
                <p class="ai-assistant-note"><?= htmlspecialchars(translate("General chat text is sent to LM Studio; platform records are retrieved by the application and are not included in model requests."), ENT_QUOTES, "UTF-8") ?></p>
                <div id="ai-assistant-history" class="ai-assistant-history" role="log" aria-live="polite">
                    <article class="ai-assistant-message ai-assistant-message--assistant">
                        <span class="ai-assistant-message-label"><?= htmlspecialchars($assistantCopy["assistant"], ENT_QUOTES, "UTF-8") ?></span>
                        <p><?= htmlspecialchars($assistantCopy["welcome"], ENT_QUOTES, "UTF-8") ?></p>
                    </article>
                </div>
                <p id="ai-assistant-status" class="ai-assistant-status" role="status" aria-live="polite"></p>
                <form id="ai-assistant-form" class="ai-assistant-form">
                    <input type="hidden" id="ai-assistant-csrf" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
                    <textarea id="ai-assistant-prompt" aria-label="<?= htmlspecialchars(translate("Your message"), ENT_QUOTES, "UTF-8") ?>" maxlength="2000" required placeholder="<?= htmlspecialchars(translate("Type your message…"), ENT_QUOTES, "UTF-8") ?>"></textarea>
                    <div class="ai-assistant-actions">
                        <button id="ai-assistant-clear" class="ai-assistant-clear" type="button"><?= htmlspecialchars(translate("Clear conversation"), ENT_QUOTES, "UTF-8") ?></button>
                        <button id="ai-assistant-send" class="ai-assistant-send" type="submit"><?= htmlspecialchars(translate("Send"), ENT_QUOTES, "UTF-8") ?></button>
                    </div>
                </form>
            </section>
        </main>
    </div>
    <script src="../assets/js/admin-sidebar.js?v=20260925e"></script>
    <script>
        (function () {
            "use strict";

            const copy = <?= $assistantCopyJson ?>;
            const historyElement = document.getElementById("ai-assistant-history");
            const statusElement = document.getElementById("ai-assistant-status");
            const form = document.getElementById("ai-assistant-form");
            const promptInput = document.getElementById("ai-assistant-prompt");
            const csrfToken = document.getElementById("ai-assistant-csrf").value;
            const sendButton = document.getElementById("ai-assistant-send");
            const clearButton = document.getElementById("ai-assistant-clear");
            let messages = [];
            let pendingConfirmationIds = [];
            let sending = false;

            function appendMessage(role, content) {
                const article = document.createElement("article");
                article.className = "ai-assistant-message ai-assistant-message--" + role;

                const label = document.createElement("span");
                label.className = "ai-assistant-message-label";
                label.textContent = role === "user" ? copy.you : copy.assistant;

                const paragraph = document.createElement("p");
                paragraph.textContent = content;
                article.appendChild(label);
                article.appendChild(paragraph);
                historyElement.appendChild(article);
                historyElement.scrollTop = historyElement.scrollHeight;
                return article;
            }

            function createButton(label, className, handler) {
                const button = document.createElement("button");
                button.type = "button";
                button.textContent = label;
                if (className) {
                    button.className = className;
                }
                button.addEventListener("click", handler);
                return button;
            }

            function createCard(title) {
                const card = document.createElement("section");
                card.className = "ai-assistant-result-card";
                const heading = document.createElement("h3");
                heading.textContent = title;
                card.appendChild(heading);
                historyElement.appendChild(card);
                historyElement.scrollTop = historyElement.scrollHeight;
                return card;
            }

            async function callApi(action, parameters) {
                const response = await fetch("ai_assistant_api.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    credentials: "same-origin",
                    body: JSON.stringify(Object.assign({
                        action: action,
                        csrf_token: csrfToken
                    }, parameters || {}))
                });
                let result;
                try {
                    result = await response.json();
                } catch (error) {
                    throw new Error(copy.genericError);
                }
                if (!response.ok || !result || typeof result !== "object" || !result.ok) {
                    throw new Error(result && typeof result.error === "string" ? result.error : copy.genericError);
                }
                return result;
            }

            function searchRequestFor(records, page, searchInput, roleSelect, statusSelect) {
                const data = {
                    entity: records.entity,
                    search: searchInput.value.trim(),
                    page: page
                };
                if (records.entity === "users") {
                    data.role = roleSelect.value;
                    data.status = statusSelect.value;
                }
                return data;
            }

            function appendRecordCard(result) {
                const records = result.records;
                const card = createCard(records.label || records.entity);
                const searchInput = document.createElement("input");
                searchInput.type = "search";
                searchInput.maxLength = 400;
                searchInput.value = records.search || (records.filters && records.filters.search) || "";
                searchInput.setAttribute("aria-label", copy.search);
                const controls = document.createElement("form");
                controls.className = "ai-assistant-result-controls";
                controls.addEventListener("submit", function (event) {
                    event.preventDefault();
                    refresh(1);
                });
                controls.appendChild(searchInput);

                let roleSelect = null;
                let statusSelect = null;
                if (records.entity === "users") {
                    roleSelect = document.createElement("select");
                    roleSelect.setAttribute("aria-label", copy.role);
                    [
                        ["", copy.allRoles],
                        ["student", copy.student],
                        ["parent", copy.parent],
                        ["company_manager", copy.companyManager],
                        ["teacher", copy.teacher],
                        ["admin", copy.administrator]
                    ].forEach(function (option) {
                        const element = document.createElement("option");
                        element.value = option[0];
                        element.textContent = option[1];
                        element.selected = option[0] === ((records.filters && records.filters.role) || "");
                        roleSelect.appendChild(element);
                    });
                    statusSelect = document.createElement("select");
                    statusSelect.setAttribute("aria-label", copy.status);
                    [["", copy.allStatuses], ["active", copy.active], ["inactive", copy.inactive]].forEach(function (option) {
                        const element = document.createElement("option");
                        element.value = option[0];
                        element.textContent = option[1];
                        element.selected = option[0] === ((records.filters && records.filters.status) || "");
                        statusSelect.appendChild(element);
                    });
                    controls.appendChild(roleSelect);
                    controls.appendChild(statusSelect);
                }
                controls.appendChild(createButton(copy.search, "", function () {
                    refresh(1);
                }));
                card.appendChild(controls);

                const exportButton = createButton(copy.exportCsv, "", function () {
                    exportCsv();
                });
                const exportControls = document.createElement("div");
                exportControls.className = "ai-assistant-result-controls";
                exportControls.appendChild(exportButton);
                card.appendChild(exportControls);

                const tableWrap = document.createElement("div");
                tableWrap.className = "ai-assistant-result-table-wrap";
                card.appendChild(tableWrap);
                const pager = document.createElement("div");
                pager.className = "ai-assistant-result-pager";
                card.appendChild(pager);

                const allowOrganize = Boolean(result.allow_organize);
                const destinations = Array.isArray(result.destinations) ? result.destinations : [];
                const editableEntities = ["courses", "lessons", "quizzes", "messages"];
                const deletableEntities = ["courses", "lessons", "quizzes", "materials", "messages"];

                function renderRows(pageResult) {
                    records.page = pageResult.page;
                    tableWrap.textContent = "";
                    pager.textContent = "";
                    const fields = pageResult.fields || {};
                    const keys = Object.keys(fields);
                    const table = document.createElement("table");
                    table.className = "ai-assistant-result-table";
                    const head = document.createElement("thead");
                    const headerRow = document.createElement("tr");
                    keys.forEach(function (key) {
                        const cell = document.createElement("th");
                        cell.scope = "col";
                        cell.textContent = fields[key];
                        headerRow.appendChild(cell);
                    });
                    if (pageResult.entity !== "users") {
                        const actionHeading = document.createElement("th");
                        actionHeading.scope = "col";
                        actionHeading.textContent = copy.edit;
                        headerRow.appendChild(actionHeading);
                    }
                    head.appendChild(headerRow);
                    table.appendChild(head);

                    const body = document.createElement("tbody");
                    (pageResult.rows || []).forEach(function (row) {
                        const rowElement = document.createElement("tr");
                        keys.forEach(function (key) {
                            const cell = document.createElement("td");
                            let value = row[key] === null || typeof row[key] === "undefined" ? "" : String(row[key]);
                            if (pageResult.entity === "users" && key === "status") {
                                value = value === "active" ? copy.active : copy.inactive;
                            } else if (pageResult.entity === "users" && key === "role") {
                                const roleLabels = {
                                    student: copy.student,
                                    parent: copy.parent,
                                    company_manager: copy.companyManager,
                                    teacher: copy.teacher,
                                    admin: copy.administrator
                                };
                                value = roleLabels[value] || value;
                            }
                            cell.textContent = value;
                            rowElement.appendChild(cell);
                        });
                        if (pageResult.entity !== "users") {
                            const actionCell = document.createElement("td");
                            const rowActions = document.createElement("div");
                            rowActions.className = "ai-assistant-row-actions";
                            if (editableEntities.indexOf(pageResult.entity) !== -1) {
                                rowActions.appendChild(createButton(copy.edit, "", async function () {
                                    try {
                                        const response = await callApi("load_form", {
                                            entity: pageResult.entity,
                                            operation: "edit",
                                            record_id: row.id
                                        });
                                        renderResult(response);
                                    } catch (error) {
                                        statusElement.textContent = error.message || copy.genericError;
                                    }
                                }));
                            }
                            if (allowOrganize && pageResult.entity === "materials" && row.type === "file") {
                                rowActions.appendChild(createButton(copy.rename, "", function () {
                                    renderMaterialEditor(actionCell, row, "rename", refresh);
                                }));
                                rowActions.appendChild(createButton(copy.move, "", function () {
                                    renderMaterialEditor(actionCell, row, "move", refresh);
                                }));
                            }
                            if (deletableEntities.indexOf(pageResult.entity) !== -1) {
                                rowActions.appendChild(createButton(copy.delete, "", async function () {
                                    try {
                                        const response = await callApi("prepare_delete", {
                                            entity: pageResult.entity,
                                            record_id: row.id
                                        });
                                        renderResult(response);
                                    } catch (error) {
                                        statusElement.textContent = error.message || copy.genericError;
                                    }
                                }));
                            }
                            actionCell.appendChild(rowActions);
                            rowElement.appendChild(actionCell);
                        }
                        body.appendChild(rowElement);
                    });
                    if (!(pageResult.rows || []).length) {
                        const emptyRow = document.createElement("tr");
                        const emptyCell = document.createElement("td");
                        emptyCell.colSpan = Math.max(keys.length, 1) + (pageResult.entity === "users" ? 0 : 1);
                        emptyCell.textContent = copy.noResults;
                        emptyRow.appendChild(emptyCell);
                        body.appendChild(emptyRow);
                    }
                    table.appendChild(body);
                    tableWrap.appendChild(table);

                    const pageInfo = document.createElement("span");
                    pageInfo.className = "ai-assistant-result-note";
                    pageInfo.textContent = copy.results + ": " + pageResult.total + " — " + pageResult.page + " / " + pageResult.total_pages;
                    pager.appendChild(pageInfo);
                    const previous = createButton(copy.previous, "", function () {
                        refresh(Math.max(1, pageResult.page - 1));
                    });
                    previous.disabled = pageResult.page <= 1;
                    const next = createButton(copy.next, "", function () {
                        refresh(Math.min(pageResult.total_pages, pageResult.page + 1));
                    });
                    next.disabled = pageResult.page >= pageResult.total_pages;
                    pager.appendChild(previous);
                    pager.appendChild(next);
                }

                async function refresh(page) {
                    try {
                        const response = await callApi("search_records", searchRequestFor(records, page, searchInput, roleSelect, statusSelect));
                        renderRows(response.records);
                        records.search = response.records.search || "";
                        records.filters = response.records.filters || records.filters;
                    } catch (error) {
                        statusElement.textContent = error.message || copy.genericError;
                    }
                }

                async function exportCsv() {
                    try {
                        const parameters = searchRequestFor(records, 1, searchInput, roleSelect, statusSelect);
                        const response = await fetch("ai_assistant_api.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            credentials: "same-origin",
                            body: JSON.stringify(Object.assign({ action: "export_records", csrf_token: csrfToken }, parameters))
                        });
                        if (!response.ok) {
                            let errorResult = {};
                            try {
                                errorResult = await response.json();
                            } catch (error) {
                                errorResult = {};
                            }
                            throw new Error(errorResult.error || copy.genericError);
                        }
                        const blob = await response.blob();
                        const url = URL.createObjectURL(blob);
                        const link = document.createElement("a");
                        link.href = url;
                        link.download = "gaku-" + records.entity + "-export.csv";
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        URL.revokeObjectURL(url);
                        statusElement.textContent = "";
                    } catch (error) {
                        statusElement.textContent = error.message || copy.genericError;
                    }
                }

                function renderMaterialEditor(cell, row, operation, refreshCallback) {
                    cell.textContent = "";
                    const editor = document.createElement("form");
                    editor.className = "ai-assistant-result-editor";
                    function addEditorField(label, name, value, type) {
                        const wrapper = document.createElement("label");
                        wrapper.className = "ai-assistant-result-field";
                        wrapper.textContent = label;
                        let input;
                        if (type === "select") {
                            input = document.createElement("select");
                            destinations.forEach(function (destination) {
                                const option = document.createElement("option");
                                option.value = String(destination.id);
                                option.textContent = destination.label;
                                input.appendChild(option);
                            });
                        } else {
                            input = document.createElement("input");
                            input.type = "text";
                            input.maxLength = name === "file_name" ? 255 : 200;
                            input.value = value || "";
                        }
                        input.name = name;
                        input.required = true;
                        wrapper.appendChild(input);
                        editor.appendChild(wrapper);
                        return input;
                    }
                    if (operation === "rename") {
                        const titleInput = addEditorField(copy.title, "title", row.title, "text");
                        const fileNameInput = addEditorField(copy.fileName, "file_name", row.file_name, "text");
                        fileNameInput.required = false;
                        editor.addEventListener("submit", async function (event) {
                            event.preventDefault();
                            try {
                                await callApi("organize_material", {
                                    operation: "rename",
                                    record_id: row.id,
                                    title: titleInput.value,
                                    file_name: fileNameInput.value
                                });
                                appendMessage("assistant", copy.saved);
                                refreshCallback(records.page || 1);
                            } catch (error) {
                                statusElement.textContent = error.message || copy.genericError;
                            }
                        });
                    } else {
                        if (!destinations.length) {
                            const note = document.createElement("p");
                            note.textContent = copy.noResults;
                            editor.appendChild(note);
                        } else {
                            const lessonSelect = addEditorField(copy.lessonDestination, "lesson_id", "", "select");
                            editor.addEventListener("submit", async function (event) {
                                event.preventDefault();
                                try {
                                    await callApi("organize_material", {
                                        operation: "move",
                                        record_id: row.id,
                                        lesson_id: lessonSelect.value
                                    });
                                    appendMessage("assistant", copy.saved);
                                    refreshCallback(records.page || 1);
                                } catch (error) {
                                    statusElement.textContent = error.message || copy.genericError;
                                }
                            });
                        }
                    }
                    editor.appendChild(createButton(copy.save, "", function () {
                        editor.requestSubmit();
                    }));
                    cell.appendChild(editor);
                }

                renderRows(records);
            }

            function appendEntityPicker(entities) {
                const card = createCard(copy.platformRecords);
                const controls = document.createElement("div");
                controls.className = "ai-assistant-result-controls";
                entities.forEach(function (entity) {
                    controls.appendChild(createButton(entity.label, "", async function () {
                        try {
                            const response = await callApi("search_records", {
                                entity: entity.id,
                                search: "",
                                page: 1
                            });
                            appendRecordCard(response);
                        } catch (error) {
                            statusElement.textContent = error.message || copy.genericError;
                        }
                    }));
                });
                card.appendChild(controls);
            }

            function appendFormCard(formData) {
                const card = createCard(formData.title);
                const formElement = document.createElement("form");
                formData.fields.forEach(function (field) {
                    const label = document.createElement("label");
                    label.className = "ai-assistant-result-field";
                    label.textContent = field.label;
                    let input;
                    if (field.type === "textarea") {
                        input = document.createElement("textarea");
                    } else if (field.type === "select") {
                        input = document.createElement("select");
                        Object.keys(field.options || {}).forEach(function (value) {
                            const option = document.createElement("option");
                            option.value = value;
                            option.textContent = field.options[value];
                            input.appendChild(option);
                        });
                    } else {
                        input = document.createElement("input");
                        input.type = field.type === "checkbox" ? "checkbox" : field.type;
                    }
                    input.name = field.name;
                    input.dataset.field = field.name;
                    if (field.type === "checkbox") {
                        input.checked = formData.values[field.name] === true || Number(formData.values[field.name]) === 1;
                    } else {
                        const fieldValue = formData.values[field.name];
                        input.value = fieldValue === null || typeof fieldValue === "undefined" ? "" : String(fieldValue);
                    }
                    if (field.required) {
                        input.required = true;
                    }
                    if (field.maxlength) {
                        input.maxLength = field.maxlength;
                    }
                    if (field.min !== undefined) {
                        input.min = field.min;
                    }
                    if (field.max !== undefined) {
                        input.max = field.max;
                    }
                    if (field.step !== undefined) {
                        input.step = field.step;
                    }
                    label.appendChild(input);
                    formElement.appendChild(label);
                });
                formElement.addEventListener("submit", async function (event) {
                    event.preventDefault();
                    const fields = {};
                    formData.fields.forEach(function (field) {
                        const input = formElement.querySelector('[data-field="' + field.name + '"]');
                        fields[field.name] = field.type === "checkbox" ? input.checked : input.value;
                    });
                    try {
                        const action = formData.entity === "internal_message"
                            ? "prepare_internal_message"
                            : (formData.entity === "email_draft" ? "create_email_draft" : "save_record");
                        const response = await callApi(action, {
                            entity: formData.entity,
                            operation: formData.operation,
                            record_id: formData.record_id,
                            fields: fields
                        });
                        renderResult(response);
                    } catch (error) {
                        statusElement.textContent = error.message || copy.genericError;
                    }
                });
                formElement.appendChild(createButton(copy.save, "", function () {
                    formElement.requestSubmit();
                }));
                card.appendChild(formElement);
            }

            function appendConfirmation(confirmation) {
                const card = createCard(copy.confirmationRequired);
                pendingConfirmationIds.push(confirmation.id);
                const preview = document.createElement("div");
                preview.className = "ai-assistant-result-preview";
                preview.textContent = confirmation.preview;
                card.appendChild(preview);
                const confirmButton = createButton(copy.confirm, "ai-assistant-confirm", async function () {
                    confirmButton.disabled = true;
                    try {
                        const response = await callApi("confirm_pending_action", { pending_id: confirmation.id });
                        pendingConfirmationIds = pendingConfirmationIds.filter(function (id) {
                            return id !== confirmation.id;
                        });
                        renderResult(response);
                    } catch (error) {
                        statusElement.textContent = error.message || copy.genericError;
                        confirmButton.disabled = false;
                    }
                });
                card.appendChild(confirmButton);
                card.appendChild(createButton(copy.cancel, "", async function () {
                    try {
                        await callApi("cancel_pending_action", { pending_id: confirmation.id });
                        pendingConfirmationIds = pendingConfirmationIds.filter(function (id) {
                            return id !== confirmation.id;
                        });
                        card.remove();
                    } catch (error) {
                        statusElement.textContent = error.message || copy.genericError;
                    }
                }));
            }

            function appendEmailDraft(draft) {
                const card = createCard(copy.emailDraftTitle);
                const preview = document.createElement("div");
                preview.className = "ai-assistant-result-preview";
                preview.textContent = copy.registeredRecipient + ": " + draft.recipient_name + " <" + draft.recipient_email + ">\n"
                    + copy.subject + ": " + draft.subject + "\n\n" + draft.body;
                card.appendChild(preview);
                const note = document.createElement("p");
                note.className = "ai-assistant-result-note";
                note.textContent = copy.emailNotSent;
                card.appendChild(note);
            }

            function renderResult(result) {
                if (typeof result.reply === "string") {
                    appendMessage("assistant", result.reply);
                    return;
                }
                if (result.mode === "record_search") {
                    appendRecordCard(result);
                } else if (result.mode === "form") {
                    appendFormCard(result.form);
                } else if (result.mode === "entity_picker") {
                    appendEntityPicker(result.entities);
                } else if (result.mode === "confirmation") {
                    appendConfirmation(result.confirmation);
                } else if (result.mode === "email_draft") {
                    appendEmailDraft(result.draft);
                } else if (result.mode === "saved") {
                    appendMessage("assistant", copy.saved + " " + result.record.title);
                } else if (result.mode === "file_organized") {
                    appendMessage("assistant", copy.saved);
                } else if (result.mode === "action_completed") {
                    const actionResult = result.result || {};
                    if (actionResult.file_cleanup_warning) {
                        appendMessage("assistant", copy.fileCleanupWarning);
                    } else if (actionResult.sent) {
                        appendMessage("assistant", copy.internalMessageSent);
                    } else {
                        appendMessage("assistant", copy.actionComplete);
                    }
                } else {
                    appendMessage("assistant", copy.genericError);
                }
            }

            function setBusy(busy) {
                sending = busy;
                sendButton.disabled = busy;
                clearButton.disabled = busy;
                promptInput.disabled = busy;
                statusElement.textContent = busy ? copy.thinking : "";
            }

            function fitRequestMessages(content) {
                const requestMessages = messages.concat([{ role: "user", content: content }]);
                const encoder = new TextEncoder();
                while (requestMessages.length > 1) {
                    const contentBytes = requestMessages.reduce(function (total, message) {
                        return total + encoder.encode(message.content).length;
                    }, 0);
                    const requestBytes = encoder.encode(JSON.stringify({
                        csrf_token: csrfToken,
                        messages: requestMessages
                    })).length;
                    if (contentBytes <= 24000 && requestBytes <= 32768) {
                        break;
                    }
                    requestMessages.splice(0, 2);
                }
                return requestMessages;
            }

            form.addEventListener("submit", async function (event) {
                event.preventDefault();
                if (sending) {
                    return;
                }

                const content = promptInput.value.trim();
                if (!content) {
                    promptInput.focus();
                    return;
                }

                appendMessage("user", content);
                promptInput.value = "";
                statusElement.textContent = "";
                const requestMessages = fitRequestMessages(content);
                setBusy(true);

                try {
                    const result = await callApi("chat", { messages: requestMessages });
                    if (typeof result.reply === "string") {
                        messages = requestMessages.concat([{ role: "assistant", content: result.reply }]);
                        while (messages.length > 18) {
                            messages.splice(0, 2);
                        }
                    }
                    renderResult(result);
                } catch (error) {
                    statusElement.textContent = error instanceof Error && error.name === "Error"
                        ? error.message
                        : copy.genericError;
                } finally {
                    setBusy(false);
                    promptInput.focus();
                }
            });

            promptInput.addEventListener("keydown", function (event) {
                if (event.key === "Enter" && !event.shiftKey) {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });

            clearButton.addEventListener("click", async function () {
                if (sending) {
                    return;
                }
                const pendingIds = pendingConfirmationIds.slice();
                try {
                    await Promise.all(pendingIds.map(function (pendingId) {
                        return callApi("cancel_pending_action", { pending_id: pendingId });
                    }));
                } catch (error) {
                    statusElement.textContent = error.message || copy.genericError;
                    return;
                }
                pendingConfirmationIds = [];
                messages = [];
                while (historyElement.firstChild) {
                    historyElement.removeChild(historyElement.firstChild);
                }
                appendMessage("assistant", copy.welcome);
                statusElement.textContent = "";
                promptInput.focus();
            });
        }());
    </script>
</body>
</html>
