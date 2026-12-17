<?php
// Keep the language preference in the session so it follows the visitor.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$supportedLanguages = [
    "en" => ["label" => "English", "dir" => "ltr"],
    "fr" => ["label" => "Français", "dir" => "ltr"],
];

if (isset($_GET["lang"]) && isset($supportedLanguages[$_GET["lang"]])) {
    $_SESSION["language"] = $_GET["lang"];
}

$currentLanguage = $_SESSION["language"] ?? "fr";
if (!isset($supportedLanguages[$currentLanguage])) {
    $currentLanguage = "fr";
}
$languageDirection = $supportedLanguages[$currentLanguage]["dir"];

function translate(string $text, ?string $language = null): string
{
    static $translations = [
        "fr" => [
            "Home" => "Accueil",
            "Courses" => "Formations",
            "About" => "À propos",
            "Dashboard" => "Tableau de bord",
            "Logout" => "Déconnexion",
            "Login" => "Connexion",
            "Request access" => "Demander un accès",
            "Request access to a course" => "Demander l'accès à une formation",
            "Check request status" => "Suivre ma demande",
            "Explore Courses" => "Découvrir les formations",
            "Online Training" => "Formation en ligne",
            "ONLINE PROFESSIONAL TRAINING" => "FORMATION PROFESSIONNELLE EN LIGNE",
            "Email" => "E-mail",
            "Password" => "Mot de passe",
            "Forgot your password?" => "Mot de passe oublié ?",
            "Back to Home" => "Retour à l'accueil",
            "Submit" => "Envoyer",
            "Save" => "Enregistrer",
            "Cancel" => "Annuler",
            "Edit" => "Modifier",
            "Delete" => "Supprimer",
            "Create" => "Créer",
            "Search" => "Rechercher",
            "Status" => "Statut",
            "Users" => "Utilisateurs",
            "Companies" => "Entreprises",
            "Lessons" => "Leçons",
            "Modules" => "Modules",
            "Quizzes" => "Quiz",
            "Exams" => "Examens",
            "Results" => "Résultats",
            "Certificates" => "Certificats",
            "Contact Requests" => "Demandes de contact",
            "Students" => "Étudiants",
            "Teachers" => "Formateurs",
            "Enrollments" => "Inscriptions",
            "Welcome" => "Bienvenue",
            "Progress" => "Progression",
            "View" => "Voir",
            "Continue" => "Continuer",
            "Published" => "Publié",
            "Draft" => "Brouillon",
            "Active" => "Actif",
            "Suspended" => "Suspendu",
            "Profile" => "Profil",
            "Settings" => "Paramètres",
            "AI Assistant" => "Assistant IA",
            "Administrator area" => "Espace administrateur",
            "Ask questions and get help from the model running in LM Studio." => "Posez vos questions et obtenez de l'aide du modèle exécuté dans LM Studio.",
            "General chat text is sent to LM Studio; platform records are retrieved by the application and are not included in model requests." => "Le texte de discussion générale est envoyé à LM Studio ; les données de la plateforme sont récupérées par l'application et ne sont pas incluses dans les requêtes au modèle.",
            "Your message" => "Votre message",
            "Type your message…" => "Saisissez votre message…",
            "Clear conversation" => "Effacer la conversation",
            "Send" => "Envoyer",
            "Thinking…" => "Réflexion…",
            "Something went wrong. Please try again." => "Une erreur s'est produite. Veuillez réessayer.",
            "Start a conversation with your local assistant." => "Commencez une conversation avec votre assistant local.",
            "Assistant" => "Assistant",
            "You" => "Vous",
            "Export CSV" => "Exporter en CSV",
            "Previous" => "Précédent",
            "Next" => "Suivant",
            "All roles" => "Tous les rôles",
            "All statuses" => "Tous les statuts",
            "Inactive" => "Inactif",
            "Account status" => "État du compte",
            "Role" => "Rôle",
            "Name" => "Nom",
            "Results" => "Résultats",
            "Platform records" => "Données de la plateforme",
            "Email draft" => "Brouillon d'e-mail",
            "Draft only — no email was sent." => "Brouillon uniquement — aucun e-mail n'a été envoyé.",
            "Registered recipient email" => "E-mail d'un destinataire inscrit",
            "File name" => "Nom du fichier",
            "Move to lesson" => "Déplacer vers la leçon",
            "Action completed." => "Action effectuée.",
            "Saved." => "Enregistré.",
            "The record was deleted, but a managed file could not be removed." => "L'enregistrement a été supprimé, mais un fichier géré n'a pas pu être retiré.",
            "Internal message sent." => "Message interne envoyé.",
            "Review this exact action before confirming." => "Vérifiez précisément cette action avant de la confirmer.",
            "Short description" => "Description courte",
            "Objectives" => "Objectifs",
            "Prerequisites" => "Prérequis",
            "Education level" => "Niveau d'études",
            "Not specified" => "Non précisé",
            "Beginner" => "Débutant",
            "Intermediate" => "Intermédiaire",
            "Advanced" => "Avancé",
            "Online" => "En ligne",
            "Hybrid" => "Hybride",
            "In person" => "En présentiel",
            "Category" => "Catégorie",
            "Sequential modules" => "Modules séquentiels",
            "Module" => "Module",
            "Instructions" => "Instructions",
            "Passing score" => "Score de réussite",
            "Max attempts" => "Nombre maximal de tentatives",
            "Random order" => "Ordre aléatoire",
            "Edit record" => "Modifier l'enregistrement",
            "Create record" => "Créer un enregistrement",
            "Send internal message to" => "Envoyer un message interne à",
            "Delete course" => "Supprimer la formation",
            "Delete lesson" => "Supprimer la leçon",
            "Delete quiz" => "Supprimer le quiz",
            "Delete material" => "Supprimer le support",
            "Delete message" => "Supprimer le message",
            "PDF text extraction is not available. I can search course-material titles and metadata." => "L'extraction de texte PDF n'est pas disponible. Je peux rechercher dans les titres et les métadonnées des supports de cours.",
            "Outbound email sending is not available. I can prepare an email draft for a registered user." => "L'envoi d'e-mails n'est pas disponible. Je peux préparer un brouillon destiné à un utilisateur inscrit.",
            "Only administrators can use this assistant." => "Seuls les administrateurs peuvent utiliser cet assistant.",
            "Invalid search or filter." => "Recherche ou filtre invalide.",
            "Invalid export filter." => "Filtre d'exportation invalide.",
            "Unable to load that form." => "Impossible de charger ce formulaire.",
            "The submitted content is invalid or no longer exists." => "Le contenu envoyé est invalide ou n'existe plus.",
            "The content could not be saved." => "Le contenu n'a pas pu être enregistré.",
            "Enter valid content and the email of an active registered platform user." => "Saisissez un contenu valide et l'e-mail d'un utilisateur actif inscrit sur la plateforme.",
            "Unable to prepare deletion for that record." => "Impossible de préparer la suppression de cet enregistrement.",
            "This confirmation is no longer valid. Prepare the action again." => "Cette confirmation n'est plus valide. Préparez à nouveau l'action.",
            "The confirmed action could not be completed." => "L'action confirmée n'a pas pu être effectuée.",
            "The selected upload or destination is invalid." => "Le fichier ou la destination sélectionnée est invalide.",
            "The upload could not be changed." => "Le fichier n'a pas pu être modifié.",
            "The requested platform search could not be completed." => "La recherche demandée sur la plateforme n'a pas pu aboutir.",
            "The export could not be completed." => "L'exportation n'a pas pu aboutir.",
            "The message draft could not be prepared." => "Le brouillon du message n'a pas pu être préparé.",
            "The deletion preview could not be prepared." => "L'aperçu de suppression n'a pas pu être préparé.",
            "The upload destinations could not be loaded." => "Les destinations de déplacement n'ont pas pu être chargées.",
            "This request must use POST." => "Cette requête doit utiliser POST.",
            "The request format is invalid." => "Le format de la requête est invalide.",
            "The request is too large." => "La requête est trop volumineuse.",
            "Your session expired. Reload the page and try again." => "Votre session a expiré. Rechargez la page et réessayez.",
            "The conversation is too long or invalid. Start a new conversation." => "La conversation est trop longue ou invalide. Commencez une nouvelle conversation.",
            "Enter a message before sending." => "Saisissez un message avant de l'envoyer.",
            "The LM Studio server configuration is invalid." => "La configuration du serveur LM Studio est invalide.",
            "The server is missing the PHP cURL extension." => "L'extension PHP cURL manque sur le serveur.",
            "LM Studio is unavailable. Check that its server is running and reachable from this web server." => "LM Studio est indisponible. Vérifiez que le serveur fonctionne et qu'il est accessible depuis ce serveur web.",
            "LM Studio did not return a usable model. Load a model and try again." => "LM Studio n'a pas renvoyé de modèle utilisable. Chargez un modèle et réessayez.",
            "The assistant request could not be prepared." => "La requête de l'assistant n'a pas pu être préparée.",
            "LM Studio could not complete the request. Check the local model server and try again." => "LM Studio n'a pas pu traiter la requête. Vérifiez le serveur de modèle local et réessayez.",
            "The assistant returned an empty response." => "L'assistant a renvoyé une réponse vide.",
            "Messages" => "Messages",
            "Notifications" => "Notifications",
            "Security" => "Sécurité",
            "Access" => "Accès",
            "Training" => "Formation",
            "Trainings" => "Formations",
            "Course" => "Formation",
            "Teacher" => "Formateur",
            "Student" => "Étudiant",
            "Company" => "Entreprise",
            "Company manager" => "Responsable entreprise",
            "Administrator" => "Administrateur",
            "New" => "Nouveau",
            "In progress" => "En cours",
            "Accepted" => "Acceptée",
            "Refused" => "Refusée",
            "Closed" => "Fermée",
            "Open" => "Ouvrir",
            "Add" => "Ajouter",
            "Update" => "Mettre à jour",
            "Save changes" => "Enregistrer les modifications",
            "Create account" => "Créer un compte",
            "Forgot Password" => "Mot de passe oublié",
            "Forgot password?" => "Mot de passe oublié ?",
            "Reset Password" => "Réinitialiser le mot de passe",
            "Confirm password" => "Confirmer le mot de passe",
            "Current password" => "Mot de passe actuel",
            "New password" => "Nouveau mot de passe",
            "First name" => "Prénom",
            "Last name" => "Nom",
            "Phone" => "Téléphone",
            "Address" => "Adresse",
            "City" => "Ville",
            "Country" => "Pays",
            "Website" => "Site web",
            "Industry" => "Secteur d'activité",
            "Filter" => "Filtrer",
            "Reset" => "Réinitialiser",
            "Actions" => "Actions",
            "Details" => "Détails",
            "Information" => "Informations",
            "Description" => "Description",
            "Duration" => "Durée",
            "Level" => "Niveau",
            "Price" => "Prix",
            "Instructor" => "Formateur",
            "No results found" => "Aucun résultat trouvé",
            "No courses available yet" => "Aucune formation disponible pour le moment",
            "View Course" => "Voir la formation",
            "Popular Courses" => "Formations populaires",
            "Professional Courses" => "Formations professionnelles",
            "Quizzes & Exams" => "Quiz et examens",
            "Track Your Progress" => "Suivez votre progression",
            "Language" => "Langue",
            "English" => "Anglais",
            "French" => "Français",
            "Unauthorized access." => "Accès non autorisé.",
            "Invalid request." => "Demande invalide.",
            "The requested item was not found." => "L'élément demandé est introuvable.",
        ],
    ];

    $lang = $language ?? ($_SESSION["language"] ?? "fr");
    $lang = isset($translations[$lang]) ? $lang : "fr";

    return $translations[$lang][$text] ?? $text;
}

// This keeps the first multilingual rollout centralized while existing PHP pages
// continue to use their current markup.
ob_start(function (string $html) use ($currentLanguage, $languageDirection, $supportedLanguages): string {
    if (stripos($html, "</body>") === false) {
        return $html;
    }

    $payload = json_encode([
        "language" => $currentLanguage,
        "direction" => $languageDirection,
        "translations" => [
            "fr" => [
                "Home" => "Accueil",
                "Courses" => "Formations",
                "About" => "À propos",
                "Dashboard" => "Tableau de bord",
                "Logout" => "Déconnexion",
                "Login" => "Connexion",
                "Request access" => "Demander un accès",
                "Check request status" => "Suivre ma demande",
                "Explore Courses" => "Découvrir les formations",
                "Online Training" => "Formation en ligne",
                "ONLINE PROFESSIONAL TRAINING" => "FORMATION PROFESSIONNELLE EN LIGNE",
                "Email" => "E-mail",
                "Password" => "Mot de passe",
                "Forgot your password?" => "Mot de passe oublié ?",
                "Back to Home" => "Retour à l'accueil",
                "Submit" => "Envoyer",
                "Save" => "Enregistrer",
                "Cancel" => "Annuler",
                "Edit" => "Modifier",
                "Delete" => "Supprimer",
                "Create" => "Créer",
                "Search" => "Rechercher",
                "Status" => "Statut",
                "Users" => "Utilisateurs",
                "Companies" => "Entreprises",
                "Lessons" => "Leçons",
                "Modules" => "Modules",
                "Quizzes" => "Quiz",
                "Exams" => "Examens",
                "Results" => "Résultats",
                "Certificates" => "Certificats",
                "Contact Requests" => "Demandes de contact",
                "Students" => "Étudiants",
                "Teachers" => "Formateurs",
                "Enrollments" => "Inscriptions",
                "Welcome" => "Bienvenue",
                "Progress" => "Progression",
                "View" => "Voir",
                "Continue" => "Continuer",
                "Published" => "Publié",
                "Draft" => "Brouillon",
                "Active" => "Actif",
                "Suspended" => "Suspendu",
                "Profile" => "Profil",
                "Settings" => "Paramètres",
                "Messages" => "Messages",
                "Notifications" => "Notifications",
                "Security" => "Sécurité",
                "Access" => "Accès",
                "Training" => "Formation",
                "Trainings" => "Formations",
                "Course" => "Formation",
                "Teacher" => "Formateur",
                "Student" => "Étudiant",
                "Company" => "Entreprise",
                "Company manager" => "Responsable entreprise",
                "Administrator" => "Administrateur",
                "New" => "Nouveau",
                "In progress" => "En cours",
                "Accepted" => "Acceptée",
                "Refused" => "Refusée",
                "Closed" => "Fermée",
                "Open" => "Ouvrir",
                "Add" => "Ajouter",
                "Update" => "Mettre à jour",
                "Save changes" => "Enregistrer les modifications",
                "Create account" => "Créer un compte",
                "Forgot Password" => "Mot de passe oublié",
                "Forgot password?" => "Mot de passe oublié ?",
                "Reset Password" => "Réinitialiser le mot de passe",
                "Confirm password" => "Confirmer le mot de passe",
                "Current password" => "Mot de passe actuel",
                "New password" => "Nouveau mot de passe",
                "First name" => "Prénom",
                "Last name" => "Nom",
                "Phone" => "Téléphone",
                "Address" => "Adresse",
                "City" => "Ville",
                "Country" => "Pays",
                "Website" => "Site web",
                "Industry" => "Secteur d'activité",
                "Filter" => "Filtrer",
                "Reset" => "Réinitialiser",
                "Actions" => "Actions",
                "Details" => "Détails",
                "Information" => "Informations",
                "Description" => "Description",
                "Duration" => "Durée",
                "Level" => "Niveau",
                "Price" => "Prix",
                "Instructor" => "Formateur",
                "No results found" => "Aucun résultat trouvé",
                "No courses available yet" => "Aucune formation disponible pour le moment",
                "View Course" => "Voir la formation",
                "Popular Courses" => "Formations populaires",
                "Professional Courses" => "Formations professionnelles",
                "Quizzes & Exams" => "Quiz et examens",
                "Track Your Progress" => "Suivez votre progression",
                "Language" => "Langue",
                "English" => "Anglais",
                "French" => "Français",
                "Unauthorized access." => "Accès non autorisé.",
                "Invalid request." => "Demande invalide.",
                "The requested item was not found." => "L'élément demandé est introuvable.",
            ],
        ],
        "languages" => array_map(
            static function (array $language): string {
                return $language["label"];
            },
            $supportedLanguages
        ),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    $script = <<<HTML
<script>
(function () {
    const config = {$payload};
    const selector = document.createElement("select");
    selector.className = "language-selector";
    selector.setAttribute("aria-label", "Language");
    Object.entries(config.languages).forEach(function ([code, label]) {
        const option = document.createElement("option");
        option.value = code;
        option.textContent = label;
        option.selected = code === config.language;
        selector.appendChild(option);
    });
    selector.addEventListener("change", function () {
        const url = new URL(window.location.href);
        url.searchParams.set("lang", selector.value);
        window.location.assign(url.toString());
    });
    document.body.appendChild(selector);
    document.documentElement.lang = config.language;
    document.documentElement.dir = config.direction;
    if (config.translations && config.translations[config.language]) {
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }
        nodes.forEach(function (node) {
            const value = node.nodeValue.trim();
            if (config.translations[config.language][value]) {
                node.nodeValue = node.nodeValue.replace(value, config.translations[config.language][value]);
            }
        });
    }
})();
</script>
HTML;

    return str_ireplace("</body>", $script . "</body>", $html);
});
