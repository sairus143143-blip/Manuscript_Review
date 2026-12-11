<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Database;
use App\Models\ManuscriptModel;
use App\Models\NotificationModel;
use App\Models\UserModel;
use App\Support\SmtpMailer;
use DateTimeImmutable;
use finfo;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;
use function send_json;

function require_admin(PDO $pdo): array
{
    if (!isset($_SESSION['user_id'])) {
        send_json(['error' => 'Please log in to continue.'], 401);
    }

    $user = UserModel::findById($pdo, (int)$_SESSION['user_id']);
    if (!$user) {
        unset($_SESSION['user_id']);
        send_json(['error' => 'Your account could not be found. Please log in again.'], 401);
    }
    if ($user['account_status'] !== 'active') {
        unset($_SESSION['user_id']);
        send_json(['error' => 'This account is not active. Contact an administrator for help.'], 403);
    }
    if ($user['role'] !== 'admin') {
        send_json(['error' => 'Administrator access is required.'], 403);
    }

    return $user;
}

function require_user(PDO $pdo): array
{
    if (!isset($_SESSION['user_id'])) {
        send_json(['error' => 'Please log in to continue.'], 401);
    }

    $user = UserModel::findById($pdo, (int)$_SESSION['user_id']);
    if (!$user) {
        unset($_SESSION['user_id']);
        send_json(['error' => 'Your account could not be found. Please log in again.'], 401);
    }
    if ($user['account_status'] !== 'active') {
        unset($_SESSION['user_id']);
        send_json(['error' => 'This account is not active. Contact an administrator for help.'], 403);
    }

    return $user;
}

function serve_profile_image(array $user): void
{
    $storedName = $user['profile_image'] ?? null;
    if (!is_string($storedName) || !preg_match('/\A[a-f0-9]{64}\.(?:jpg|png|webp)\z/', $storedName)) {
        send_json(['error' => 'This account has no profile picture.'], 404);
    }
    try {
        $path = Database::uploadDirectory() . DIRECTORY_SEPARATOR . $storedName;
    } catch (RuntimeException $exception) {
        error_log('NEMSU profile image storage unavailable: ' . $exception->getMessage());
        send_json(['error' => 'Private image storage is unavailable.'], 503);
    }
    if (!is_file($path) || !is_readable($path)) {
        send_json(['error' => 'The profile picture could not be found.'], 404);
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        send_json(['error' => 'The profile picture could not be opened.'], 415);
    }
    $size = filesize($path);
    if ($size === false) {
        send_json(['error' => 'The profile picture could not be opened.'], 500);
    }
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . $size);
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

function manuscript_list_visibility(array $user): array
{
    return ManuscriptModel::listVisibility($user);
}

function accessible_manuscript(PDO $pdo, int $manuscriptId, array $user): array
{
    $manuscript = ManuscriptModel::findWithOwnerAndTeam($pdo, $manuscriptId);
    if (!$manuscript) {
        send_json(['error' => 'That manuscript could not be found.'], 404);
    }

    if ((int)$manuscript['owner_id'] === (int)$user['id']) {
        $manuscript['collaboration_permission'] = 'owner';
    } elseif ($user['role'] === 'admin') {
        $manuscript['collaboration_permission'] = 'admin';
    } else {
        $permission = ManuscriptModel::collaboratorPermission($pdo, $manuscriptId, (int)$user['id']);
        if ($permission !== null) {
            $manuscript['collaboration_permission'] = $permission;
        } else {
            $teamRole = [
                'adviser' => 'adviser',
                'coordinator' => 'coordinator',
                'panelist' => 'panelist',
                'reviewer' => 'panelist',
            ][$user['role']] ?? null;
            $hasTeamAccess = false;
            if ($teamRole !== null && $manuscript['status'] !== 'draft') {
                if ($teamRole === 'panelist') {
                    $hasTeamAccess = ManuscriptModel::hasPanelAccess(
                        $pdo,
                        $manuscriptId,
                        (int)$user['id']
                    );
                } else {
                    $hasTeamAccess = ManuscriptModel::hasTeamRole(
                        $pdo,
                        $manuscriptId,
                        (int)$user['id'],
                        $teamRole
                    );
                }
            }
            if (!$hasTeamAccess) {
                send_json(['error' => 'You do not have access to this manuscript.'], 403);
            }
            $manuscript['collaboration_permission'] = 'team';
        }
    }

    return $manuscript;
}

function add_user_notifications(PDO $pdo, int $manuscriptId, int $actorId, string $code, string $title, string $message, string $severity): void
{
    NotificationModel::notifyManuscriptParticipants(
        $pdo,
        $manuscriptId,
        $actorId,
        $code,
        $title,
        $message,
        $severity
    );
}

final class ApiController
{
    public function handle(): void
    {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();

        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        set_exception_handler(static function (Throwable $exception): void {
            error_log('NEMSU API request failed: ' . $exception->getMessage());
            send_json(['error' => 'The request could not be completed. Please try again.'], 500);
        });

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $action = $_GET['action'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($action === 'session' && $method === 'GET') {
    $user = null;
    if (isset($_SESSION['user_id'])) {
        $user = UserModel::findById(Database::connection(), (int)$_SESSION['user_id']);
        if ($user === null || $user['account_status'] !== 'active') {
            unset($_SESSION['user_id']);
            $user = null;
        }
    }
    send_json(['user' => $user, 'csrfToken' => $_SESSION['csrf_token']]);
}

if ($action === 'my-profile-image' && $method === 'GET') {
    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The database is not ready. Import database/schema.sql and check the database settings, then try again.'], 503);
    }

    $user = require_user($pdo);
    serve_profile_image($user);
}

if ($action === 'team-profile-image' && $method === 'GET') {
    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The database is not ready. Import database/schema.sql and check the database settings, then try again.'], 503);
    }

    $user = require_user($pdo);
    $profileUserId = filter_var($_GET['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$profileUserId || $profileUserId < 1) {
        send_json(['error' => 'Choose a valid team member.'], 422);
    }
    $profileQuery = $pdo->prepare(
        'SELECT users.id, users.profile_image
         FROM team_members AS student
         JOIN team_members AS support
           ON support.team_id = student.team_id
         JOIN users ON users.id = support.user_id
         WHERE student.user_id = ?
           AND student.member_role = "student"
           AND support.user_id = ?
           AND support.member_role IN ("adviser", "panelist", "coordinator")
         LIMIT 1'
    );
    $profileQuery->execute([$user['id'], $profileUserId]);
    $profile = $profileQuery->fetch();
    if (!$profile) {
        send_json(['error' => 'That profile is not available in your research team.'], 404);
    }
    serve_profile_image($profile);
}

if ($action === 'manuscripts' && $method === 'GET') {
    if (!isset($_SESSION['user_id'])) {
        send_json(['error' => 'Please log in to view manuscript data.'], 401);
    }
    $pdo = Database::connection();
    $user = require_user($pdo);
    $role = $user['role'];
    if ($role === 'admin') {
        $statement = $pdo->query(
            'SELECT title, department, status, updated_at FROM manuscripts ORDER BY updated_at DESC LIMIT 5'
        );
    } else {
        $statement = $pdo->prepare(
            'SELECT title, department, status, updated_at FROM manuscripts WHERE owner_id = ? ORDER BY updated_at DESC LIMIT 5'
        );
        $statement->execute([$user['id']]);
    }
    send_json(['manuscripts' => $statement->fetchAll()]);
}

$userReadActions = [
    'my-profile',
    'researcher-dashboard',
    'researcher-manuscripts',
    'researcher-teams',
    'researcher-notifications',
    'manuscript',
];
if (in_array($action, $userReadActions, true) && $method === 'GET') {
    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The database is not ready. Import database/schema.sql and check the database settings, then try again.'], 503);
    }
    $user = require_user($pdo);

    if ($action === 'my-profile') {
        send_json(['profile' => $user]);
    }

    if ($action === 'researcher-dashboard' || $action === 'researcher-manuscripts') {
        [$visibilitySql, $visibilityParams] = manuscript_list_visibility($user);
        $summary = $pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status = 'draft'), 0) AS drafts,
                COALESCE(SUM(status = 'submitted'), 0) AS submitted,
                COALESCE(SUM(status = 'in_review'), 0) AS in_review,
                COALESCE(SUM(status = 'revision'), 0) AS revision,
                COALESCE(SUM(status = 'completed'), 0) AS completed
             FROM (
                SELECT DISTINCT manuscripts.id, manuscripts.status
                FROM manuscripts
                LEFT JOIN team_manuscripts ON team_manuscripts.manuscript_id = manuscripts.id
                LEFT JOIN team_members ON team_members.team_id = team_manuscripts.team_id
                LEFT JOIN manuscript_collaborators AS shares
                    ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
                LEFT JOIN manuscript_panelists AS assigned_panelists
                    ON assigned_panelists.manuscript_id = manuscripts.id
                    AND assigned_panelists.user_id = team_members.user_id
                WHERE {$visibilitySql}
             ) AS accessible_items"
        );
        $summary->execute($visibilityParams);
        $stats = $summary->fetch();
        $teamCount = $pdo->prepare('SELECT COUNT(*) FROM team_members WHERE user_id = ?');
        $teamCount->execute([$user['id']]);
        $stats['teams'] = (int)$teamCount->fetchColumn();

        $manuscriptQuery = $pdo->prepare(
            "SELECT DISTINCT manuscripts.id, manuscripts.title, manuscripts.department,
                    manuscripts.status, manuscripts.updated_at, users.name AS owner_name,
                    (SELECT id FROM manuscript_files WHERE manuscript_id = manuscripts.id ORDER BY uploaded_at DESC, id DESC LIMIT 1) AS file_id,
                    (SELECT original_name FROM manuscript_files WHERE manuscript_id = manuscripts.id ORDER BY uploaded_at DESC, id DESC LIMIT 1) AS file_name,
                    (SELECT scheduled_at FROM panel_schedules WHERE manuscript_id = manuscripts.id LIMIT 1) AS panel_scheduled_at,
                    (SELECT name FROM research_teams
                     JOIN team_manuscripts AS manuscript_teams ON manuscript_teams.team_id = research_teams.id
                     WHERE manuscript_teams.manuscript_id = manuscripts.id LIMIT 1) AS team_name
             FROM manuscripts
             JOIN users ON users.id = manuscripts.owner_id
             LEFT JOIN team_manuscripts ON team_manuscripts.manuscript_id = manuscripts.id
             LEFT JOIN team_members ON team_members.team_id = team_manuscripts.team_id
             LEFT JOIN manuscript_collaborators AS shares
                ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
             LEFT JOIN manuscript_panelists AS assigned_panelists
                ON assigned_panelists.manuscript_id = manuscripts.id
                AND assigned_panelists.user_id = team_members.user_id
             WHERE {$visibilitySql}
             ORDER BY manuscripts.updated_at DESC, manuscripts.id DESC"
        );
        $manuscriptQuery->execute($visibilityParams);
        $manuscripts = $manuscriptQuery->fetchAll();

        if ($action === 'researcher-manuscripts') {
            $teams = $pdo->prepare(
                'SELECT research_teams.id, research_teams.name, research_teams.department
                 FROM research_teams JOIN team_members ON team_members.team_id = research_teams.id
                 WHERE team_members.user_id = ? ORDER BY research_teams.name'
            );
            $teams->execute([$user['id']]);
            send_json(['manuscripts' => $manuscripts, 'teams' => $teams->fetchAll(), 'role' => $user['role']]);
        }

        $pendingComments = $pdo->prepare(
            'SELECT COUNT(*) FROM manuscript_comments
             JOIN manuscripts ON manuscripts.id = manuscript_comments.manuscript_id
             WHERE manuscripts.owner_id = ? AND manuscript_comments.author_id != ?'
        );
        $pendingComments->execute([$user['id'], $user['id']]);
        $stats['feedback'] = (int)$pendingComments->fetchColumn();
        $unreadNotifications = $pdo->prepare(
            'SELECT COUNT(*) FROM user_notifications WHERE user_id = ? AND read_at IS NULL'
        );
        $unreadNotifications->execute([$user['id']]);
        $stats['unread_notifications'] = (int)$unreadNotifications->fetchColumn();
        send_json([
            'stats' => $stats,
            'recentManuscripts' => array_slice($manuscripts, 0, 5),
            'role' => $user['role'],
        ]);
    }

    if ($action === 'researcher-teams') {
        $teamQuery = $pdo->prepare(
            'SELECT research_teams.id, research_teams.name, research_teams.department,
                    team_members.member_role
             FROM research_teams JOIN team_members ON team_members.team_id = research_teams.id
             WHERE team_members.user_id = ? ORDER BY research_teams.name'
        );
        $teamQuery->execute([$user['id']]);
        $teams = $teamQuery->fetchAll();
        $membersQuery = $pdo->prepare(
            'SELECT users.id, users.name, users.email, users.role,
                    CASE WHEN team_members.member_role IN ("adviser", "panelist", "coordinator") THEN users.profile_image ELSE NULL END AS profile_image,
                    team_members.member_role
             FROM team_members JOIN users ON users.id = team_members.user_id
             WHERE team_members.team_id = ? ORDER BY FIELD(team_members.member_role, "adviser", "coordinator", "panelist", "student"), users.name'
        );
        foreach ($teams as &$team) {
            $membersQuery->execute([$team['id']]);
            $team['members'] = $membersQuery->fetchAll();
        }
        unset($team);
        send_json(['teams' => $teams]);
    }

    if ($action === 'researcher-notifications') {
        $statement = $pdo->prepare(
            'SELECT id, title, message, severity, created_at, read_at
             FROM user_notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([$user['id']]);
        $notifications = $statement->fetchAll();
        $unread = count(array_filter($notifications, static fn(array $item): bool => $item['read_at'] === null));
        send_json(['notifications' => $notifications, 'unread' => $unread]);
    }

    $manuscriptId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$manuscriptId || $manuscriptId < 1) {
        send_json(['error' => 'Choose a valid manuscript.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $user);
    $fileQuery = $pdo->prepare(
        'SELECT id, original_name, mime_type, size_bytes, uploaded_at
         FROM manuscript_files WHERE manuscript_id = ? ORDER BY uploaded_at DESC, id DESC LIMIT 1'
    );
    $fileQuery->execute([$manuscriptId]);
    $textQuery = $pdo->prepare('SELECT body, updated_at FROM manuscript_text WHERE manuscript_id = ?');
    $textQuery->execute([$manuscriptId]);
    $commentQuery = $pdo->prepare(
        'SELECT manuscript_comments.id, manuscript_comments.author_id, manuscript_comments.body,
                manuscript_comments.excerpt, manuscript_comments.selection_start,
                manuscript_comments.selection_end, manuscript_comments.created_at,
                users.name AS author_name, users.role AS author_role
         FROM manuscript_comments JOIN users ON users.id = manuscript_comments.author_id
         WHERE manuscript_comments.manuscript_id = ? ORDER BY manuscript_comments.created_at, manuscript_comments.id'
    );
    $commentQuery->execute([$manuscriptId]);
    $collaborators = [];
    if ((int)$manuscript['owner_id'] === (int)$user['id']) {
        $collaboratorQuery = $pdo->prepare(
            'SELECT users.id, users.name, users.email, manuscript_collaborators.permission
             FROM manuscript_collaborators
             JOIN users ON users.id = manuscript_collaborators.user_id
             WHERE manuscript_collaborators.manuscript_id = ?
               AND manuscript_collaborators.revoked_at IS NULL
             ORDER BY users.name'
        );
        $collaboratorQuery->execute([$manuscriptId]);
        $collaborators = $collaboratorQuery->fetchAll();
    }
    $isAdviser = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "adviser" LIMIT 1'
    );
    $isAdviser->execute([$manuscriptId, $user['id']]);
    $userIsAdviser = (bool)$isAdviser->fetchColumn();
    $isCoordinator = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "coordinator" LIMIT 1'
    );
    $isCoordinator->execute([$manuscriptId, $user['id']]);
    $userIsCoordinator = (bool)$isCoordinator->fetchColumn();
    $isOwner = (int)$manuscript['owner_id'] === (int)$user['id'];
    $isAdmin = $user['role'] === 'admin';
    $canEditText = $isAdmin
        || (
            in_array($manuscript['status'], ['draft', 'revision'], true)
            && ($isOwner || $manuscript['collaboration_permission'] === 'editor')
        );
    $canAssignPanelists = $isAdmin || ($user['role'] === 'coordinator' && $userIsCoordinator);
    $availablePanelists = [];
    if ($canAssignPanelists) {
        $panelistQuery = $pdo->prepare(
            'SELECT DISTINCT users.id, users.name, users.email
             FROM team_manuscripts
             JOIN team_members ON team_members.team_id = team_manuscripts.team_id
             JOIN users ON users.id = team_members.user_id
             WHERE team_manuscripts.manuscript_id = ?
               AND team_members.member_role = "panelist"
               AND users.role IN ("panelist", "reviewer")
             ORDER BY users.name'
        );
        $panelistQuery->execute([$manuscriptId]);
        $availablePanelists = $panelistQuery->fetchAll();
    }
    $assignedPanelistQuery = $pdo->prepare(
        'SELECT users.id, users.name, users.email
         FROM manuscript_panelists
         JOIN users ON users.id = manuscript_panelists.user_id
         WHERE manuscript_panelists.manuscript_id = ?
         ORDER BY users.name'
    );
    $assignedPanelistQuery->execute([$manuscriptId]);
    $assignedPanelists = $assignedPanelistQuery->fetchAll();
    $instructionQuery = $pdo->prepare(
        'SELECT adviser_instructions.id, adviser_instructions.author_id, adviser_instructions.title,
                adviser_instructions.body, adviser_instructions.due_at, adviser_instructions.student_response,
                adviser_instructions.status, adviser_instructions.addressed_at, adviser_instructions.closed_at,
                adviser_instructions.created_at, adviser_instructions.updated_at,
                users.name AS author_name
         FROM adviser_instructions
         JOIN users ON users.id = adviser_instructions.author_id
         WHERE adviser_instructions.manuscript_id = ?
         ORDER BY adviser_instructions.created_at, adviser_instructions.id'
    );
    $instructionQuery->execute([$manuscriptId]);
    $instructions = $instructionQuery->fetchAll();
    $validationQuery = $pdo->prepare(
        'SELECT coordinator_validations.id, coordinator_validations.decision,
                coordinator_validations.notes, coordinator_validations.created_at,
                coordinator_validations.updated_at, coordinator_validations.submitted_by,
                coordinator_validations.coordinator_id, submitter.name AS submitter_name,
                coordinator.name AS coordinator_name
         FROM coordinator_validations
         JOIN users AS submitter ON submitter.id = coordinator_validations.submitted_by
         LEFT JOIN users AS coordinator ON coordinator.id = coordinator_validations.coordinator_id
         WHERE coordinator_validations.manuscript_id = ?
         ORDER BY coordinator_validations.id DESC LIMIT 1'
    );
    $validationQuery->execute([$manuscriptId]);
    $coordinatorValidation = $validationQuery->fetch() ?: null;
    $scheduleQuery = $pdo->prepare(
        'SELECT panel_schedules.id, panel_schedules.scheduled_at, panel_schedules.venue_or_link,
                panel_schedules.agenda, panel_schedules.created_at, panel_schedules.updated_at,
                panel_schedules.created_by, users.name AS scheduler_name
         FROM panel_schedules
         JOIN users ON users.id = panel_schedules.created_by
         WHERE panel_schedules.manuscript_id = ?'
    );
    $scheduleQuery->execute([$manuscriptId]);
    $panelSchedule = $scheduleQuery->fetch() ?: null;
    $submissionTeams = [];
    if ($isOwner && $user['role'] === 'researcher') {
        $submissionTeamQuery = $pdo->prepare(
            'SELECT research_teams.id, research_teams.name
             FROM research_teams
             JOIN team_members ON team_members.team_id = research_teams.id
             WHERE team_members.user_id = ? AND team_members.member_role = "student"
             ORDER BY research_teams.name'
        );
        $submissionTeamQuery->execute([$user['id']]);
        $submissionTeams = $submissionTeamQuery->fetchAll();
    }
    send_json([
        'manuscript' => $manuscript,
        'file' => $fileQuery->fetch() ?: null,
        'text' => $textQuery->fetch() ?: null,
        'comments' => $commentQuery->fetchAll(),
        'collaborators' => $collaborators,
        'instructions' => $instructions,
        'coordinatorValidation' => $coordinatorValidation,
        'panelSchedule' => $panelSchedule,
        'availablePanelists' => $availablePanelists,
        'assignedPanelists' => $assignedPanelists,
        'submissionTeams' => $submissionTeams,
        'permissions' => [
            'canEditText' => $canEditText,
            'canManageCollaborators' => $isOwner,
            'canSubmit' => in_array($manuscript['status'], ['draft', 'revision'], true)
                && (
                    ($user['role'] === 'researcher' && ($isOwner || $manuscript['collaboration_permission'] === 'editor'))
                    || ($user['role'] === 'adviser' && $userIsAdviser)
                ),
            'canPostInstructions' => $user['role'] === 'adviser' && $userIsAdviser,
            'canAddressInstructions' => $user['role'] === 'researcher'
                && ($isOwner || $manuscript['collaboration_permission'] === 'editor'),
            'canValidate' => $user['role'] === 'coordinator' && $userIsCoordinator
                && $manuscript['status'] === 'submitted'
                && ($coordinatorValidation['decision'] ?? null) === 'pending',
            'canSchedule' => $user['role'] === 'coordinator' && $userIsCoordinator
                && in_array($manuscript['status'], ['submitted', 'in_review'], true)
                && ($coordinatorValidation['decision'] ?? null) === 'approved',
            'canSetStatus' => $isAdmin || ($user['role'] === 'adviser' && $userIsAdviser),
            'canAssignPanelists' => false,
        ],
        'currentUser' => ['id' => $user['id'], 'role' => $user['role']],
    ]);
}

if ($action === 'download-file' && $method === 'GET') {
    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The database is not ready. Import database/schema.sql and check the database settings, then try again.'], 503);
    }
    $user = require_user($pdo);
    $fileId = filter_var($_GET['file_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$fileId || $fileId < 1) {
        send_json(['error' => 'Choose a valid file.'], 422);
    }
    $fileQuery = $pdo->prepare(
        'SELECT manuscript_files.*, manuscripts.owner_id, manuscripts.id AS parent_manuscript_id
         FROM manuscript_files
         JOIN manuscripts ON manuscripts.id = manuscript_files.manuscript_id
         WHERE manuscript_files.id = ?'
    );
    $fileQuery->execute([$fileId]);
    $file = $fileQuery->fetch();
    if (!$file) {
        send_json(['error' => 'That manuscript file could not be found.'], 404);
    }
    accessible_manuscript($pdo, (int)$file['parent_manuscript_id'], $user);
    if (!preg_match('/^[a-f0-9]{64}\.(pdf|doc|docx)$/', $file['stored_name'])) {
        send_json(['error' => 'That file cannot be opened.'], 404);
    }
    try {
        $path = Database::uploadDirectory() . DIRECTORY_SEPARATOR . $file['stored_name'];
    } catch (RuntimeException $exception) {
        error_log('NEMSU upload storage unavailable: ' . $exception->getMessage());
        send_json(['error' => 'The private file storage is unavailable.'], 503);
    }
    if (!is_file($path)) {
        send_json(['error' => 'The stored manuscript file could not be found.'], 404);
    }

    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file['original_name']) ?: 'manuscript';
    header('Content-Type: ' . $file['mime_type']);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($file['mime_type'] === 'application/pdf' ? 'inline' : 'attachment')
        . '; filename="' . $safeName . '"; filename*=UTF-8\'\'' . rawurlencode($file['original_name']));
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

$adminReadActions = ['admin-dashboard', 'admin-manuscripts', 'admin-users', 'admin-logins', 'admin-notifications', 'admin-profile'];
if (in_array($action, $adminReadActions, true) && $method === 'GET') {
    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The database is not ready. Import database/schema.sql and check the database settings, then try again.'], 503);
    }
    require_admin($pdo);

    if ($action === 'admin-dashboard') {
        $stats = $pdo->query(
            "SELECT
                COUNT(*) AS total_users,
                COALESCE(SUM(role = 'researcher'), 0) AS researchers,
                COALESCE(SUM(role IN ('reviewer', 'adviser', 'panelist', 'coordinator')), 0) AS reviewers,
                COALESCE(SUM(account_status = 'pending'), 0) AS pending_accounts
             FROM users
             WHERE account_status <> 'deleted'"
        )->fetch();
        $stats['total_manuscripts'] = (int)$pdo->query('SELECT COUNT(*) FROM manuscripts')->fetchColumn();
        $stats['total_logins'] = (int)$pdo->query('SELECT COUNT(*) FROM login_events')->fetchColumn();
        $stats['unread_notifications'] = (int)$pdo->query('SELECT COUNT(*) FROM notifications WHERE read_at IS NULL')->fetchColumn();

        $recentUsers = $pdo->query(
            'SELECT name, email, role, created_at FROM users
             WHERE account_status <> "deleted"
             ORDER BY created_at DESC LIMIT 5'
        )->fetchAll();
        $recentLogins = $pdo->query(
            'SELECT users.name, users.email, login_events.logged_at
             FROM login_events JOIN users ON users.id = login_events.user_id
             ORDER BY login_events.logged_at DESC LIMIT 5'
        )->fetchAll();
        send_json(['stats' => $stats, 'recentUsers' => $recentUsers, 'recentLogins' => $recentLogins]);
    }

    if ($action === 'admin-manuscripts') {
        $manuscripts = $pdo->query(
            'SELECT manuscripts.id, manuscripts.title, manuscripts.department, manuscripts.status,
                    manuscripts.updated_at, owner.name AS researcher_name, owner.email AS researcher_email,
                    (SELECT research_teams.name
                     FROM team_manuscripts
                     JOIN research_teams ON research_teams.id = team_manuscripts.team_id
                     WHERE team_manuscripts.manuscript_id = manuscripts.id
                     ORDER BY research_teams.name LIMIT 1) AS team_name,
                    (SELECT GROUP_CONCAT(DISTINCT panelist.name ORDER BY panelist.name SEPARATOR ", ")
                     FROM manuscript_panelists
                     JOIN users AS panelist ON panelist.id = manuscript_panelists.user_id
                     WHERE manuscript_panelists.manuscript_id = manuscripts.id) AS panelist_names,
                    (SELECT coordinator_validations.decision
                     FROM coordinator_validations
                     WHERE coordinator_validations.manuscript_id = manuscripts.id
                     ORDER BY coordinator_validations.id DESC LIMIT 1) AS coordinator_decision,
                    (SELECT panel_schedules.scheduled_at
                     FROM panel_schedules
                     WHERE panel_schedules.manuscript_id = manuscripts.id LIMIT 1) AS panel_scheduled_at
             FROM manuscripts
             JOIN users AS owner ON owner.id = manuscripts.owner_id
             ORDER BY manuscripts.updated_at DESC, manuscripts.id DESC'
        )->fetchAll();
        send_json(['manuscripts' => $manuscripts]);
    }

    if ($action === 'admin-users') {
        $users = $pdo->query(
            'SELECT users.id, users.name, users.email, users.role, users.account_status, users.created_at, users.deleted_at,
                    (SELECT team_members.team_id FROM team_members
                     WHERE team_members.user_id = users.id ORDER BY team_members.team_id LIMIT 1) AS team_id
             FROM users
             ORDER BY FIELD(users.account_status, "pending", "active", "suspended"),
                      users.created_at DESC, users.name ASC'
        )->fetchAll();
        $teams = $pdo->query('SELECT id, name FROM research_teams ORDER BY name')->fetchAll();
        send_json(['users' => $users, 'teams' => $teams]);
    }

    if ($action === 'admin-logins') {
        $total = (int)$pdo->query('SELECT COUNT(*) FROM login_events')->fetchColumn();
        $events = $pdo->query(
            'SELECT users.name, users.email, users.role, login_events.logged_at
             FROM login_events JOIN users ON users.id = login_events.user_id
             ORDER BY login_events.logged_at DESC LIMIT 50'
        )->fetchAll();
        send_json(['total' => $total, 'events' => $events]);
    }

    if ($action === 'admin-notifications') {
        $notifications = $pdo->query(
            'SELECT id, title, message, severity, created_at, read_at
             FROM notifications ORDER BY created_at DESC, id DESC'
        )->fetchAll();
        $unread = (int)$pdo->query('SELECT COUNT(*) FROM notifications WHERE read_at IS NULL')->fetchColumn();
        send_json(['notifications' => $notifications, 'unread' => $unread]);
    }

    $profileStatement = $pdo->prepare('SELECT id, name, email, role, created_at, profile_image FROM users WHERE id = ?');
    $profileStatement->execute([$_SESSION['user_id']]);
    send_json(['profile' => $profileStatement->fetch()]);
}

if (!in_array($action, [
    'login', 'register', 'logout', 'request-password-reset', 'reset-password',
    'admin-profile', 'admin-notifications-read', 'admin-assign-user', 'admin-update-account-status', 'admin-soft-delete-user', 'admin-restore-user',
    'upload-manuscript', 'submit-manuscript', 'assign-manuscript-panelists',
    'upload-profile-image',
    'post-adviser-instruction', 'update-adviser-instruction',
    'coordinator-validate-manuscript', 'schedule-panel-review',
    'save-manuscript-text', 'add-comment',
    'share-manuscript', 'revoke-manuscript-share', 'update-manuscript-status',
    'my-profile', 'mark-notification-read',
    'student-assistant',
], true) || $method !== 'POST') {
    send_json(['error' => 'This request is not supported.'], 404);
}

$rawPublicBody = file_get_contents('php://input');
$publicInput = json_decode($rawPublicBody === false ? '' : $rawPublicBody, true);
if (!is_array($publicInput)) {
    $publicInput = [];
}

if ($action === 'request-password-reset') {
    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The password reset service is temporarily unavailable.'], 503);
    }

    $email = strtolower(trim((string)($publicInput['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        send_json(['error' => 'Enter a valid email address.'], 422);
    }

    $statement = $pdo->prepare(
        'SELECT id, name, email FROM users
         WHERE email = ? AND account_status IN ("pending", "active", "suspended")'
    );
    $statement->execute([$email]);
    $user = $statement->fetch();

    if ($user) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $pdo->prepare('UPDATE password_reset_tokens SET used_at = COALESCE(used_at, CURRENT_TIMESTAMP) WHERE user_id = ? AND used_at IS NULL')
            ->execute([(int)$user['id']]);
        $insert = $pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 30 MINUTE))'
        );
        $insert->execute([(int)$user['id'], $tokenHash]);

        $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
        $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $resetUrl = $scheme . '://' . $host . $basePath . '/index.php?reset_token=' . rawurlencode($token);
        $settings = require dirname(__DIR__, 2) . '/config/database.php';
        $html = '<p>Hello ' . htmlspecialchars((string)$user['name'], ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Use this link to create a new password:</p>'
            . '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">Reset my password</a></p>'
            . '<p>This link expires in 30 minutes. If you did not request it, ignore this email.</p>';
        try {
            SmtpMailer::send($settings['smtp'], (string)$user['email'], 'Reset your NEMSU account password', $html);
        } catch (Throwable $exception) {
            error_log('NEMSU password reset email failed: ' . $exception->getMessage());
            send_json(['error' => 'The reset email could not be sent. Check the SMTP settings and try again.'], 503);
        }
    }

    send_json([
        'ok' => true,
        'message' => 'If an active account uses that email, a password reset link will be sent shortly.',
    ]);
}

if ($action === 'reset-password') {
    $token = (string)($publicInput['token'] ?? '');
    $password = (string)($publicInput['password'] ?? '');
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        send_json(['error' => 'The password reset link is invalid.'], 422);
    }
    if (strlen($password) < 8 || strlen($password) > 200) {
        send_json(['error' => 'Use a password between 8 and 200 characters.'], 422);
    }

    try {
        $pdo = Database::connection();
    } catch (PDOException $exception) {
        error_log('NEMSU database connection failed: ' . $exception->getMessage());
        send_json(['error' => 'The password reset service is temporarily unavailable.'], 503);
    }

    $tokenHash = hash('sha256', $token);
    $lookup = $pdo->prepare(
        'SELECT password_reset_tokens.id, password_reset_tokens.user_id
         FROM password_reset_tokens
         JOIN users ON users.id = password_reset_tokens.user_id
         WHERE password_reset_tokens.token_hash = ?
           AND password_reset_tokens.used_at IS NULL
           AND password_reset_tokens.expires_at > CURRENT_TIMESTAMP
           AND users.account_status IN ("pending", "active", "suspended")
         LIMIT 1'
    );
    $lookup->execute([$tokenHash]);
    $reset = $lookup->fetch();
    if (!$reset) {
        send_json(['error' => 'This password reset link is invalid or has expired.'], 410);
    }

    try {
        $pdo->beginTransaction();
        $updatePassword = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $updatePassword->execute([password_hash($password, PASSWORD_DEFAULT), (int)$reset['user_id']]);
        $useToken = $pdo->prepare(
            'UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP
             WHERE id = ? AND used_at IS NULL'
        );
        $useToken->execute([(int)$reset['id']]);
        $pdo->prepare('UPDATE password_reset_tokens SET used_at = COALESCE(used_at, CURRENT_TIMESTAMP) WHERE user_id = ? AND id <> ?')
            ->execute([(int)$reset['user_id'], (int)$reset['id']]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('NEMSU password reset failed: ' . $exception->getMessage());
        send_json(['error' => 'The password could not be changed. Please try again.'], 500);
    }

    send_json(['ok' => true, 'message' => 'Your password was changed successfully.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    send_json(['error' => 'Your session expired. Refresh the page and try again.'], 419);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    send_json(['ok' => true]);
}

try {
    $pdo = Database::connection();
} catch (PDOException $exception) {
    error_log('NEMSU database connection failed: ' . $exception->getMessage());
    send_json(['error' => 'The database is not ready. Import database/schema.sql and check the database settings, then try again.'], 503);
}

$adminWriteActions = [
    'admin-profile',
    'admin-notifications-read',
    'admin-assign-user',
    'admin-update-account-status',
    'admin-soft-delete-user',
    'admin-restore-user',
];
if (in_array($action, $adminWriteActions, true)) {
    require_admin($pdo);
}

$userWriteActions = [
    'upload-manuscript', 'submit-manuscript', 'assign-manuscript-panelists',
    'upload-profile-image',
    'post-adviser-instruction', 'update-adviser-instruction',
    'coordinator-validate-manuscript', 'schedule-panel-review',
    'save-manuscript-text', 'add-comment',
    'share-manuscript', 'revoke-manuscript-share', 'update-manuscript-status',
    'my-profile', 'mark-notification-read', 'student-assistant',
];
$currentUser = in_array($action, $userWriteActions, true) ? require_user($pdo) : null;

if ($action === 'upload-manuscript') {
    if ($currentUser['role'] !== 'researcher') {
        send_json(['error' => 'Only researcher accounts can upload manuscripts.'], 403);
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $department = trim((string)($_POST['department'] ?? ''));
    $manuscriptText = trim((string)($_POST['manuscript_text'] ?? ''));
    $teamId = filter_var($_POST['team_id'] ?? '', FILTER_VALIDATE_INT);
    if (strlen($title) < 3 || strlen($title) > 255) {
        send_json(['error' => 'Enter a manuscript title between 3 and 255 characters.'], 422);
    }
    if (strlen($department) < 2 || strlen($department) > 160) {
        send_json(['error' => 'Enter a department between 2 and 160 characters.'], 422);
    }
    if (strlen($manuscriptText) > 250000) {
        send_json(['error' => 'The manuscript text is too long. Keep it under 250,000 characters.'], 422);
    }
    if ($teamId !== false && $teamId !== null && $teamId !== '') {
        $membership = $pdo->prepare('SELECT 1 FROM team_members WHERE team_id = ? AND user_id = ?');
        $membership->execute([$teamId, $currentUser['id']]);
        if (!$membership->fetchColumn()) {
            send_json(['error' => 'Choose a research team you belong to.'], 403);
        }
    } else {
        $teamId = null;
    }

    $file = $_FILES['document'] ?? null;
    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'The file exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'The file is larger than the 20 MB limit.',
            UPLOAD_ERR_PARTIAL => 'The file upload was incomplete. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Choose a PDF, DOC, or DOCX manuscript file.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload folder is unavailable.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded file.',
        ];
        $errorCode = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        send_json(['error' => $uploadErrors[$errorCode] ?? 'The file could not be uploaded. Please try again.'], 422);
    }
    if ((int)$file['size'] < 1 || (int)$file['size'] > 20 * 1024 * 1024) {
        send_json(['error' => 'Choose a file smaller than 20 MB.'], 422);
    }

    $originalName = basename(str_replace('\\', '/', (string)$file['name']));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedMimes = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];
    if (!isset($allowedMimes[$extension]) || !is_uploaded_file($file['tmp_name'])) {
        send_json(['error' => 'Only PDF, DOC, and DOCX files are accepted.'], 415);
    }
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($file['tmp_name']);
    if (!is_string($mimeType) || !in_array($mimeType, $allowedMimes[$extension], true)) {
        send_json(['error' => 'The file contents do not match a supported PDF, DOC, or DOCX document.'], 415);
    }
    $originalName = substr($originalName, 0, 255);

    try {
        $directory = Database::uploadDirectory();
    } catch (RuntimeException $exception) {
        error_log('NEMSU upload storage unavailable: ' . $exception->getMessage());
        send_json(['error' => 'Private file storage is unavailable. Check the server storage settings.'], 503);
    }
    $storedName = bin2hex(random_bytes(32)) . '.' . $extension;
    $storedPath = $directory . DIRECTORY_SEPARATOR . $storedName;
    if (!move_uploaded_file($file['tmp_name'], $storedPath)) {
        send_json(['error' => 'The server could not save the uploaded file. Please try again.'], 500);
    }

    try {
        $pdo->beginTransaction();
        $insertManuscript = $pdo->prepare(
            "INSERT INTO manuscripts (owner_id, title, department, status)
             VALUES (?, ?, ?, 'draft')"
        );
        $insertManuscript->execute([$currentUser['id'], $title, $department]);
        $manuscriptId = (int)$pdo->lastInsertId();

        $insertFile = $pdo->prepare(
            'INSERT INTO manuscript_files
                (manuscript_id, uploader_id, original_name, stored_name, mime_type, size_bytes)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertFile->execute([
            $manuscriptId,
            $currentUser['id'],
            $originalName,
            $storedName,
            $mimeType,
            (int)$file['size'],
        ]);
        if ($manuscriptText !== '') {
            $insertText = $pdo->prepare(
                'INSERT INTO manuscript_text (manuscript_id, body, updated_by) VALUES (?, ?, ?)'
            );
            $insertText->execute([$manuscriptId, $manuscriptText, $currentUser['id']]);
        }
        if ($teamId !== null) {
            $teamLink = $pdo->prepare('INSERT INTO team_manuscripts (team_id, manuscript_id) VALUES (?, ?)');
            $teamLink->execute([$teamId, $manuscriptId]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (is_file($storedPath)) {
            unlink($storedPath);
        }
        error_log('NEMSU manuscript upload failed: ' . $exception->getMessage());
        send_json(['error' => 'The manuscript could not be saved. Please try again.'], 500);
    }

    send_json(['ok' => true, 'manuscriptId' => $manuscriptId], 201);
}

if ($action === 'upload-profile-image') {
    $file = $_FILES['profile_image'] ?? null;
    if (!is_array($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'Choose an image no larger than 2 MB.',
            UPLOAD_ERR_PARTIAL => 'The image upload was incomplete. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Choose a profile picture to upload.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server upload folder is unavailable.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not save the image.',
        ];
        $errorCode = is_array($file) ? (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
        send_json(['error' => $uploadErrors[$errorCode] ?? 'The image could not be uploaded. Please try again.'], 422);
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    $fileSize = (int)($file['size'] ?? 0);
    if ($fileSize < 1 || $fileSize > 2 * 1024 * 1024) {
        send_json(['error' => 'Choose an image no larger than 2 MB.'], 422);
    }
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        send_json(['error' => 'The uploaded file could not be verified. Please try again.'], 415);
    }

    $allowedImageTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $imageInfo = is_string($mimeType) && isset($allowedImageTypes[$mimeType])
        ? @getimagesize($temporaryPath)
        : false;
    if (!is_string($mimeType) || !isset($allowedImageTypes[$mimeType])
        || !is_array($imageInfo) || ($imageInfo['mime'] ?? '') !== $mimeType) {
        send_json(['error' => 'Use a valid JPG, PNG, or WebP image.'], 415);
    }
    $width = (int)$imageInfo[0];
    $height = (int)$imageInfo[1];
    if ($width < 1 || $height < 1 || $width > 4096 || $height > 4096 || $width * $height > 8_000_000) {
        send_json(['error' => 'Choose an image no larger than 4096 × 4096 pixels.'], 422);
    }

    try {
        $directory = Database::uploadDirectory();
    } catch (RuntimeException $exception) {
        error_log('NEMSU profile image storage unavailable: ' . $exception->getMessage());
        send_json(['error' => 'Private image storage is unavailable. Check the server storage settings.'], 503);
    }
    $storedName = bin2hex(random_bytes(32)) . '.' . $allowedImageTypes[$mimeType];
    $storedPath = $directory . DIRECTORY_SEPARATOR . $storedName;
    if (!move_uploaded_file($temporaryPath, $storedPath)) {
        send_json(['error' => 'The server could not save the image. Please try again.'], 500);
    }

    try {
        $statement = $pdo->prepare('UPDATE users SET profile_image = ? WHERE id = ?');
        $statement->execute([$storedName, $currentUser['id']]);
    } catch (PDOException $exception) {
        if (is_file($storedPath) && !unlink($storedPath)) {
            error_log('NEMSU could not remove an unsaved profile image: ' . $storedPath);
        }
        error_log('NEMSU profile image update failed: ' . $exception->getMessage());
        send_json(['error' => 'The profile picture could not be saved. Please try again.'], 500);
    }

    $oldStoredName = $currentUser['profile_image'] ?? null;
    if (is_string($oldStoredName) && preg_match('/\A[a-f0-9]{64}\.(?:jpg|png|webp)\z/', $oldStoredName)) {
        $oldPath = $directory . DIRECTORY_SEPARATOR . $oldStoredName;
        if (is_file($oldPath) && !unlink($oldPath)) {
            error_log('NEMSU could not remove a replaced profile image: ' . $oldPath);
        }
    }
    send_json(['profile' => UserModel::findById($pdo, (int)$currentUser['id'])]);
}

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody === false ? '' : $rawBody, true);
if (!is_array($input)) {
    send_json(['error' => 'Please check the information and try again.'], 400);
}

if ($action === 'student-assistant') {
    if ($currentUser['role'] !== 'researcher') {
        send_json(['error' => 'The research assistant is available only to student/researcher accounts.'], 403);
    }

    $question = trim((string)($input['message'] ?? ''));
    if ($question === '' || strlen($question) > 500) {
        send_json(['error' => 'Enter a question of 1–500 characters.'], 422);
    }

    [$visibilitySql, $visibilityParams] = manuscript_list_visibility($currentUser);
    $manuscriptQuery = $pdo->prepare(
        "SELECT DISTINCT manuscripts.id, manuscripts.title, manuscripts.department, manuscripts.status, manuscripts.updated_at,
                (SELECT users.name FROM users WHERE users.id = manuscripts.owner_id) AS owner_name,
                (SELECT research_teams.name
                 FROM team_manuscripts
                 JOIN research_teams ON research_teams.id = team_manuscripts.team_id
                 WHERE team_manuscripts.manuscript_id = manuscripts.id
                 ORDER BY research_teams.name LIMIT 1) AS team_name,
                (SELECT coordinator_validations.decision
                 FROM coordinator_validations
                 WHERE coordinator_validations.manuscript_id = manuscripts.id
                 ORDER BY coordinator_validations.id DESC LIMIT 1) AS coordinator_decision,
                (SELECT coordinator_validations.notes
                 FROM coordinator_validations
                 WHERE coordinator_validations.manuscript_id = manuscripts.id
                 ORDER BY coordinator_validations.id DESC LIMIT 1) AS coordinator_notes,
                (SELECT GROUP_CONCAT(DISTINCT panelist.name ORDER BY panelist.name SEPARATOR ', ')
                 FROM manuscript_panelists
                 JOIN users AS panelist ON panelist.id = manuscript_panelists.user_id
                 WHERE manuscript_panelists.manuscript_id = manuscripts.id) AS panelist_names,
                (SELECT COUNT(*) FROM adviser_instructions
                 WHERE adviser_instructions.manuscript_id = manuscripts.id
                   AND adviser_instructions.status = 'open') AS open_instructions,
                (SELECT COUNT(*) FROM manuscript_comments
                 WHERE manuscript_comments.manuscript_id = manuscripts.id
                   AND manuscript_comments.author_id <> ?) AS feedback_count
         FROM manuscripts
         LEFT JOIN manuscript_collaborators AS shares
            ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
         WHERE {$visibilitySql}
         ORDER BY manuscripts.updated_at DESC, manuscripts.id DESC
         LIMIT 100"
    );
    $manuscriptQuery->execute(array_merge([(int)$currentUser['id']], $visibilityParams));
    $manuscripts = $manuscriptQuery->fetchAll();

    $notificationQuery = $pdo->prepare(
        'SELECT title, message, created_at, read_at
         FROM user_notifications
         WHERE user_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT 5'
    );
    $notificationQuery->execute([$currentUser['id']]);
    $notifications = $notificationQuery->fetchAll();
    $unreadQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM user_notifications WHERE user_id = ? AND read_at IS NULL'
    );
    $unreadQuery->execute([$currentUser['id']]);

    $scheduleQuery = $pdo->prepare(
        "SELECT DISTINCT manuscripts.title, panel_schedules.scheduled_at, panel_schedules.venue_or_link,
                panel_schedules.agenda
         FROM panel_schedules
         JOIN manuscripts ON manuscripts.id = panel_schedules.manuscript_id
         LEFT JOIN manuscript_collaborators AS shares
            ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
         WHERE {$visibilitySql} AND panel_schedules.scheduled_at >= CURRENT_TIMESTAMP
         ORDER BY panel_schedules.scheduled_at
         LIMIT 5"
    );
    $scheduleQuery->execute($visibilityParams);
    $schedules = $scheduleQuery->fetchAll();

    $studentTeamQuery = $pdo->prepare(
        'SELECT research_teams.name AS team_name, research_teams.department
         FROM research_teams
         JOIN team_members ON team_members.team_id = research_teams.id
         WHERE team_members.user_id = ? AND team_members.member_role = "student"
         ORDER BY research_teams.name'
    );
    $studentTeamQuery->execute([$currentUser['id']]);
    $studentTeams = $studentTeamQuery->fetchAll();

    $teamMemberQuery = $pdo->prepare(
        'SELECT research_teams.name AS team_name, research_teams.department,
                team_members.member_role, users.name AS member_name, users.email AS member_email
         FROM team_members AS students
         JOIN research_teams ON research_teams.id = students.team_id
         JOIN team_members ON team_members.team_id = students.team_id
         JOIN users ON users.id = team_members.user_id
         WHERE students.user_id = ? AND students.member_role = "student"
           AND team_members.member_role IN ("adviser", "coordinator", "panelist")
           AND users.role IN ("adviser", "coordinator", "panelist", "reviewer")
         ORDER BY research_teams.name,
                  FIELD(team_members.member_role, "adviser", "coordinator", "panelist"),
                  users.name'
    );
    $teamMemberQuery->execute([$currentUser['id']]);
    $teamMembers = $teamMemberQuery->fetchAll();

    $instructionQuery = $pdo->prepare(
        "SELECT manuscripts.title AS manuscript_title, adviser_instructions.title,
                LEFT(adviser_instructions.body, 600) AS body, adviser_instructions.due_at,
                adviser_instructions.status, users.name AS adviser_name
         FROM adviser_instructions
         JOIN manuscripts ON manuscripts.id = adviser_instructions.manuscript_id
         JOIN users ON users.id = adviser_instructions.author_id
         LEFT JOIN manuscript_collaborators AS shares
            ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
         WHERE {$visibilitySql} AND adviser_instructions.status = 'open'
         ORDER BY adviser_instructions.due_at, adviser_instructions.created_at DESC
         LIMIT 10"
    );
    $instructionQuery->execute($visibilityParams);
    $openInstructions = $instructionQuery->fetchAll();

    $feedbackQuery = $pdo->prepare(
        "SELECT manuscripts.title AS manuscript_title, users.name AS author_name,
                LEFT(manuscript_comments.body, 400) AS body, manuscript_comments.created_at
         FROM manuscript_comments
         JOIN manuscripts ON manuscripts.id = manuscript_comments.manuscript_id
         JOIN users ON users.id = manuscript_comments.author_id
         LEFT JOIN manuscript_collaborators AS shares
            ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
         WHERE {$visibilitySql}
         ORDER BY manuscript_comments.created_at DESC, manuscript_comments.id DESC
         LIMIT 8"
    );
    $feedbackQuery->execute($visibilityParams);
    $recentFeedback = $feedbackQuery->fetchAll();
    $normalizedQuestion = strtolower($question);
    $explanationQuestion = preg_match(
        '/\b(explain|explanation|meaning|mean|means|define|clarify|interpret|understand)\b|\b(?:suggest(?:ed)?|recommend(?:ed)?)\b.{0,40}\b(?:corrections?|edits?|changes?|revisions?|fixes?)\b|\bhow can i fix\b|\bhow to address\b/',
        $normalizedQuestion
    ) === 1;
    $revisionHowToQuestion = preg_match('/\bhow (?:do|can|should) i\b/', $normalizedQuestion) === 1
        && preg_match('/\b(?:revise|write|edit|format|cite|structure|proofread|improve|outline)\b/', $normalizedQuestion) === 1
        && preg_match('/\b(?:which|what|need to|needs to|currently|marked|status|do i have|have i)\b/', $normalizedQuestion) !== 1;
    $generalWritingQuestion = $revisionHowToQuestion
        && preg_match('/\b(?:advis(?:er|or)|feedback|comments?|instructions?|status|progress|deadline|due date|system|workspace|notifications?|assigned)\b/', $normalizedQuestion) !== 1;
    $unreadCount = (int)$unreadQuery->fetchColumn();
    $matchingManuscripts = array_values(array_filter(
        $manuscripts,
        static fn(array $manuscript): bool => stripos($question, (string)$manuscript['title']) !== false
    ));
    $matchingTitles = array_fill_keys(
        array_map(static fn(array $manuscript): string => (string)$manuscript['title'], $matchingManuscripts),
        true
    );
    $questionInstructions = array_values(array_filter(
        $openInstructions,
        static fn(array $instruction): bool => $matchingTitles === []
            || isset($matchingTitles[$instruction['manuscript_title']])
    ));
    $questionFeedback = array_values(array_filter(
        $recentFeedback,
        static fn(array $feedback): bool => $matchingTitles === []
            || isset($matchingTitles[$feedback['manuscript_title']])
    ));
    $feedbackText = implode(' ', array_column($questionFeedback, 'body'));
    $feedbackHasSpecificTarget = preg_match(
        '/\b(?:abstract|introduction|literature review|background|rationale|methodology|methods|research design|sampling|sample|instrument|analysis|results|findings|interpretation|discussion|recommendations|conclusion|section|paragraph|sentence|title|citation|reference|source|data|table|figure|argument|claim|objective|problem statement|research question|hypothesis|format|grammar|clarity|evidence)\b/i',
        $feedbackText
    ) === 1;
    $quotedCommentProvided = preg_match('/["“‘][^"”’]{3,}["”’]/u', $question) === 1;
    $needsFeedbackClarification = $explanationQuestion
        && !$quotedCommentProvided
        && $questionInstructions === []
        && $questionFeedback !== []
        && !$feedbackHasSpecificTarget;
    $response = '';
    $localOnlyResponse = false;

    if ($needsFeedbackClarification) {
        $localOnlyResponse = true;
        $response = 'Your recent feedback says:';
        foreach (array_slice($questionFeedback, 0, 3) as $feedback) {
            $response .= "\n• {$feedback['manuscript_title']}: “{$feedback['body']}”";
        }
        $response .= "\n\nThese comments do not identify the exact passage or change, so I can’t suggest a reliable correction without guessing. Ask your adviser which section or sentence they mean and what they expect it to include. If you choose, share only the relevant sentence or a short excerpt with the AI for a more specific edit.";
    } elseif (preg_match('/\bnotifications?\b|\bannouncements?\b|\balerts?\b|\bsystem updates?\b|\b(my|any|latest|recent|unread) updates?\b/', $normalizedQuestion)) {
        $localOnlyResponse = true;
        if ($unreadCount === 0) {
            $response = "You have no unread system notifications.";
        } else {
            $response = "You have {$unreadCount} unread system notification(s).";
        }
        if ($notifications !== []) {
            $response .= "\n\nRecent updates:";
            foreach (array_slice($notifications, 0, 3) as $notification) {
                $response .= "\n• {$notification['title']}: {$notification['message']}";
            }
            $response .= "\n\nOpen Notifications in your workspace to read the full updates.";
        } else {
            $response .= ' New system updates will appear in your Notifications page.';
        }
    } elseif (preg_match(
        '/\b(who|name|email|contact|reach)\b.*\b(advis(?:er|or)s?|supervisors?|mentors?)\b|\b(my|our)\s+(advis(?:er|or)s?|supervisors?|mentors?)\s*[?!.]*$/',
        $normalizedQuestion
    )) {
        $localOnlyResponse = true;
        $includeContact = preg_match('/email|contact|reach/', $normalizedQuestion) === 1;
        $advisers = array_values(array_filter(
            $teamMembers,
            static fn(array $member): bool => $member['member_role'] === 'adviser'
        ));
        if ($advisers === []) {
            $response = "I don't see an adviser assigned to your research team in the system yet. Check with your research coordinator or administrator.";
        } else {
            $advisersByTeam = [];
            foreach ($advisers as $adviser) {
                $adviserDetails = $adviser['member_name'];
                if ($includeContact) {
                    $adviserDetails .= ' — ' . $adviser['member_email'];
                }
                $advisersByTeam[$adviser['team_name']][] = $adviserDetails;
            }
            $response = 'Your assigned adviser(s):';
            foreach ($advisersByTeam as $teamName => $adviserNames) {
                $response .= "\n• {$teamName}: " . implode(', ', $adviserNames);
            }
        }
    } elseif (
        preg_match('/\bcoordinators?\b/', $normalizedQuestion)
        && (preg_match('/\bwho\b|\bname\b|\bemail\b|\bcontact\b|\breach\b|\bmy coordinators?\b|\bour coordinators?\b/', $normalizedQuestion))
        && !preg_match('/validation|submission|submit|schedule|panel/', $normalizedQuestion)
    ) {
        $localOnlyResponse = true;
        $includeContact = preg_match('/email|contact|reach/', $normalizedQuestion) === 1;
        $coordinators = array_values(array_filter(
            $teamMembers,
            static fn(array $member): bool => $member['member_role'] === 'coordinator'
        ));
        if ($coordinators === []) {
            $response = "I don't see a coordinator assigned to your research team in the system yet. Check with an administrator.";
        } else {
            $coordinatorsByTeam = [];
            foreach ($coordinators as $coordinator) {
                $coordinatorDetails = $coordinator['member_name'];
                if ($includeContact) {
                    $coordinatorDetails .= ' — ' . $coordinator['member_email'];
                }
                $coordinatorsByTeam[$coordinator['team_name']][] = $coordinatorDetails;
            }
            $response = 'Your assigned coordinator(s):';
            foreach ($coordinatorsByTeam as $teamName => $coordinatorNames) {
                $response .= "\n• {$teamName}: " . implode(', ', $coordinatorNames);
            }
        }
    } elseif (
        preg_match('/\bpanelists?\b|\bpanel members?\b/', $normalizedQuestion)
        && preg_match('/\b(who|names?|my|our|assigned|list|show|contact|email)\b/', $normalizedQuestion)
    ) {
        $localOnlyResponse = true;
        $includeContact = preg_match('/email|contact|reach/', $normalizedQuestion) === 1;
        $teamPanelists = array_values(array_filter(
            $teamMembers,
            static fn(array $member): bool => $member['member_role'] === 'panelist'
        ));

        $assignedPanelistQuery = $pdo->prepare(
            "SELECT DISTINCT manuscripts.title, panelist.name AS panelist_name, panelist.email AS panelist_email
             FROM manuscripts
             JOIN manuscript_panelists ON manuscript_panelists.manuscript_id = manuscripts.id
             JOIN users AS panelist ON panelist.id = manuscript_panelists.user_id
             LEFT JOIN manuscript_collaborators AS shares
               ON shares.manuscript_id = manuscripts.id AND shares.revoked_at IS NULL
             WHERE {$visibilitySql} AND manuscripts.status <> 'draft'
             ORDER BY manuscripts.title, panelist.name"
        );
        $assignedPanelistQuery->execute($visibilityParams);
        $assignedPanelists = $assignedPanelistQuery->fetchAll();

        if ($teamPanelists === [] && $assignedPanelists === []) {
            $response = "I couldn't find any panelists assigned to your research team or manuscripts yet. Ask your coordinator to assign panelists; they'll appear here once added.";
        } else {
            if ($teamPanelists !== []) {
                $teamPanelistNames = [];
                foreach ($teamPanelists as $teamPanelist) {
                    $panelistName = $teamPanelist['member_name'];
                    if ($includeContact) {
                        $panelistName .= ' — ' . $teamPanelist['member_email'];
                    }
                    $teamPanelistNames[$teamPanelist['team_name']][] = $panelistName;
                }
                $response = 'Panelists in your research team(s):';
                foreach ($teamPanelistNames as $teamName => $panelistNames) {
                    $response .= "\n• {$teamName}: " . implode(', ', $panelistNames);
                }
            }

            if ($assignedPanelists !== []) {
                $assignedByManuscript = [];
                foreach ($assignedPanelists as $assignedPanelist) {
                    $panelistName = $assignedPanelist['panelist_name'];
                    if ($includeContact) {
                        $panelistName .= ' — ' . $assignedPanelist['panelist_email'];
                    }
                    $assignedByManuscript[$assignedPanelist['title']][] = $panelistName;
                }
                $response .= ($response === '' ? '' : "\n\n") . 'Panelists assigned to your manuscripts:';
                foreach ($assignedByManuscript as $title => $panelistNames) {
                    $response .= "\n• {$title}: " . implode(', ', $panelistNames);
                }
            } elseif ($teamPanelists !== []) {
                $response .= "\n\nI don't see panelists assigned to your individual manuscripts yet; your coordinator can assign team panelists during scheduling.";
            }
        }
    } elseif (
        preg_match('/\bschedule\b|\bscheduled\b|\bmeeting\b|\bdefen[cs]e\b|\bpanel review\b/', $normalizedQuestion)
        && preg_match('/\b(my|our|upcoming|next|when|panel|review)\b/', $normalizedQuestion)
    ) {
        $localOnlyResponse = true;
        $questionSchedules = array_values(array_filter(
            $schedules,
            static fn(array $schedule): bool => $matchingTitles === []
                || isset($matchingTitles[$schedule['title']])
        ));
        if ($questionSchedules === []) {
            $response = "There are no upcoming panel reviews scheduled for your manuscripts in the system right now.";
        } else {
            $response = "Here are your upcoming panel reviews:";
            foreach ($questionSchedules as $schedule) {
                $scheduledAt = (new DateTimeImmutable((string)$schedule['scheduled_at']))->format('M j, Y \a\t g:i A');
                $response .= "\n• {$schedule['title']} — {$scheduledAt}; {$schedule['venue_or_link']}";
                if (is_string($schedule['agenda']) && $schedule['agenda'] !== '') {
                    $response .= "\n  Agenda: {$schedule['agenda']}";
                }
            }
            $response .= "\n\nCheck the manuscript page for its agenda and any new team updates.";
        }
    } elseif (
        preg_match('/\b(revisions?|revise[sd]?|revising)\b/', $normalizedQuestion)
        && preg_match('/\b(my|our|which|what)\b/', $normalizedQuestion)
        && !$revisionHowToQuestion
        && !$explanationQuestion
    ) {
        $localOnlyResponse = true;
        $revisionCandidates = $matchingManuscripts !== [] ? $matchingManuscripts : $manuscripts;
        $revisionProjects = array_values(array_filter(
            $revisionCandidates,
            static fn(array $manuscript): bool => $manuscript['status'] === 'revision'
        ));
        if ($revisionProjects === []) {
            $response = "No manuscript is currently marked as needing revision.";
            if ($questionFeedback !== []) {
                $response .= "\n\nRecent feedback to review (these comments do not change the formal status):";
                foreach (array_slice($questionFeedback, 0, 5) as $feedback) {
                    $response .= "\n• {$feedback['manuscript_title']} — {$feedback['author_name']}: {$feedback['body']}";
                }
            }
        } else {
            $response = 'These manuscripts are currently marked as needing revision:';
            foreach ($revisionProjects as $manuscript) {
                $response .= "\n• {$manuscript['title']}";
            }
        }
        if ($questionInstructions !== []) {
            $response .= "\n\nOpen adviser instructions to address:";
            foreach ($questionInstructions as $instruction) {
                $response .= "\n• {$instruction['manuscript_title']} — {$instruction['title']}";
                if ($instruction['due_at'] !== null) {
                    $response .= " (due {$instruction['due_at']})";
                }
            }
        }
    } elseif (
        (
            (
                preg_match('/feedback|comments?|instructions?/', $normalizedQuestion)
                && preg_match('/\b(my|our|which|what|show|list)\b/', $normalizedQuestion)
            )
            || (
                preg_match('/\b(advis(?:er|or)|supervisor|mentor)\b/', $normalizedQuestion)
                && preg_match('/\b(say|says|said|tell|tells|told|want|wants|asked|request|message)\b/', $normalizedQuestion)
            )
        )
        && !$explanationQuestion
    ) {
        $localOnlyResponse = true;
        if ($questionInstructions === [] && $questionFeedback === []) {
            $response = "I couldn't find open adviser instructions or recent feedback on your manuscripts.";
        } else {
            if ($questionInstructions !== []) {
                $response = 'Open adviser instructions:';
                foreach ($questionInstructions as $instruction) {
                    $response .= "\n• {$instruction['manuscript_title']} — {$instruction['title']}: {$instruction['body']}";
                    if ($instruction['due_at'] !== null) {
                        $response .= " (due {$instruction['due_at']})";
                    }
                }
            }
            if ($questionFeedback !== []) {
                $response .= ($response === '' ? '' : "\n\n") . 'Recent feedback comments:';
                foreach (array_slice($questionFeedback, 0, 5) as $feedback) {
                    $response .= "\n• {$feedback['manuscript_title']} — {$feedback['author_name']}: {$feedback['body']}";
                }
            }
        }
    } elseif (
        $matchingManuscripts === []
        && (
            preg_match('/\bupload\b|\bdraft\b/', $normalizedQuestion)
            || preg_match('/\b(how|where|when|can|should)\b.*\b(submit|submission)\b/', $normalizedQuestion)
            || preg_match('/\bsubmit(?:ting)?\s+(?:a|my|the|this)\b/', $normalizedQuestion)
        )
    ) {
        $localOnlyResponse = true;
        $drafts = array_values(array_filter(
            $manuscripts,
            static fn(array $manuscript): bool => $manuscript['status'] === 'draft'
        ));
        if ($drafts !== []) {
            $response = 'You have ' . count($drafts) . ' draft manuscript(s). Open a draft to check its details and file, then use “Submit to coordinator” when it is ready. Your assigned adviser/coordinator can guide you on any department-specific requirements.';
        } else {
            $response = 'To submit a paper, open your manuscript, make sure its details and review text are ready, and choose “Submit to coordinator.” The coordinator validates it before panel scheduling. Check your manuscript status and Notifications for the next update.';
        }
    } elseif (preg_match('/\b(my|our)(?: research)? teams?\b|\bteam members?\b|\bteammates?\b|\bdepartment\b/', $normalizedQuestion)) {
        $localOnlyResponse = true;
        if ($studentTeams === []) {
            $response = "I don't see a research team assigned to your account in the system yet.";
        } else {
            $response = 'Your research team information:';
            foreach ($studentTeams as $team) {
                $response .= "\n• {$team['team_name']} — {$team['department']}";
                $teamRoles = array_values(array_filter(
                    $teamMembers,
                    static fn(array $member): bool => $member['team_name'] === $team['team_name']
                ));
                foreach ($teamRoles as $member) {
                    $roleLabel = [
                        'adviser' => 'Adviser',
                        'coordinator' => 'Coordinator',
                        'panelist' => 'Panelist',
                    ][$member['member_role']];
                    $memberDetails = $member['member_name'];
                    if (preg_match('/email|contact|reach/', $normalizedQuestion) === 1) {
                        $memberDetails .= ' — ' . $member['member_email'];
                    }
                    $response .= "\n  - {$roleLabel}: {$memberDetails}";
                }
            }
        }
    } elseif ($matchingManuscripts !== [] && !$explanationQuestion) {
        $localOnlyResponse = true;
        $statusLabels = [
            'draft' => 'Draft',
            'submitted' => 'Submitted',
            'in_review' => 'In review',
            'revision' => 'Needs revision',
            'completed' => 'Completed',
        ];
        $response = 'System details for the matching manuscript(s):';
        foreach ($matchingManuscripts as $manuscript) {
            $response .= "\n• {$manuscript['title']} — " . ($statusLabels[$manuscript['status']] ?? $manuscript['status']);
            if (is_string($manuscript['department']) && $manuscript['department'] !== '') {
                $response .= "; department: {$manuscript['department']}";
            }
            if (is_string($manuscript['team_name']) && $manuscript['team_name'] !== '') {
                $response .= "; team: {$manuscript['team_name']}";
            }
            if (is_string($manuscript['coordinator_decision']) && $manuscript['coordinator_decision'] !== '') {
                $decisionLabels = ['pending' => 'pending validation', 'approved' => 'approved', 'returned' => 'returned for revision'];
                $decision = $decisionLabels[$manuscript['coordinator_decision']] ?? $manuscript['coordinator_decision'];
                $response .= "; coordinator decision: {$decision}";
                if (is_string($manuscript['coordinator_notes']) && $manuscript['coordinator_notes'] !== '') {
                    $response .= " ({$manuscript['coordinator_notes']})";
                }
            }
            if (is_string($manuscript['panelist_names']) && $manuscript['panelist_names'] !== '') {
                $response .= "; panelists: {$manuscript['panelist_names']}";
            }
            if ((int)$manuscript['open_instructions'] > 0) {
                $response .= "; {$manuscript['open_instructions']} open adviser instruction(s)";
            }
        }
    } elseif (
        preg_match('/\b(my|our)\b.*\b(project|manuscript|paper)s?\b|\bwhat (?:project|manuscript|paper)s?\b|\b(list|show)\b.*\b(project|manuscript|paper)s?\b/', $normalizedQuestion)
        && !$generalWritingQuestion
        && !$explanationQuestion
    ) {
        $localOnlyResponse = true;
        if ($manuscripts === []) {
            $response = "I don't see any manuscripts in your workspace yet.";
        } else {
            $statusLabels = [
                'draft' => 'Draft',
                'submitted' => 'Submitted',
                'in_review' => 'In review',
                'revision' => 'Needs revision',
                'completed' => 'Completed',
            ];
            $response = 'Your manuscripts and current system status:';
            foreach (array_slice($manuscripts, 0, 10) as $manuscript) {
                $response .= "\n• {$manuscript['title']} — " . ($statusLabels[$manuscript['status']] ?? $manuscript['status']);
                if (is_string($manuscript['team_name']) && $manuscript['team_name'] !== '') {
                    $response .= "; team: {$manuscript['team_name']}";
                }
                if (is_string($manuscript['panelist_names']) && $manuscript['panelist_names'] !== '') {
                    $response .= "; panelists: {$manuscript['panelist_names']}";
                }
                if ((int)$manuscript['open_instructions'] > 0) {
                    $response .= "; {$manuscript['open_instructions']} open adviser instruction(s)";
                }
            }
        }
    } elseif (
        (
            preg_match('/next step|what should|what is next|workspace|\bmy progress\b|\bmy status\b/', $normalizedQuestion)
            || (preg_match('/\b(status|progress)\b/', $normalizedQuestion) && preg_match('/\b(my|our|project|manuscript|paper)\b/', $normalizedQuestion))
        )
        && !$explanationQuestion
    ) {
        $localOnlyResponse = true;
        $counts = ['draft' => 0, 'submitted' => 0, 'in_review' => 0, 'revision' => 0, 'completed' => 0];
        foreach ($manuscripts as $manuscript) {
            if (isset($counts[$manuscript['status']])) {
                $counts[$manuscript['status']]++;
            }
        }
        $nextStepManuscript = null;
        foreach (['revision', 'draft', 'submitted', 'in_review', 'completed'] as $priorityStatus) {
            foreach ($manuscripts as $manuscript) {
                if ($manuscript['status'] === $priorityStatus) {
                    $nextStepManuscript = $manuscript;
                    break 2;
                }
            }
        }
        if ($manuscripts === []) {
            $response = "You don't have any manuscripts in your workspace yet. Start by opening Manuscripts and uploading your paper. I can also help explain the submission steps or show system updates.";
        } else {
            $response = 'Your workspace has ' . count($manuscripts) . ' recent manuscript(s): '
                . "{$counts['draft']} draft, {$counts['submitted']} submitted, {$counts['in_review']} in review, "
                . "{$counts['revision']} needing revision, and {$counts['completed']} completed.";
            if ($nextStepManuscript !== null) {
                $nextStep = [
                    'revision' => 'review the feedback and any open adviser instructions, then submit your revision when ready',
                    'draft' => 'check the manuscript details and submit it to your coordinator when it is ready',
                    'submitted' => 'watch for coordinator validation updates in Notifications',
                    'in_review' => 'watch for feedback or schedule updates from your review team',
                    'completed' => 'check with your adviser or coordinator if you need help with the final steps',
                ][$nextStepManuscript['status']];
                $response .= "\n\nSuggested next step for “{$nextStepManuscript['title']}”: {$nextStep}.";
            }
        }
    } elseif (preg_match('/\b(hi|hello|hey)\b/', $normalizedQuestion)) {
        $response = "Hello! I can check your manuscript progress, revisions and comments, panel schedule, or system notifications. Choose one of the suggested questions or ask me in your own words.";
    } else {
        $response = 'I can help with your manuscript status and next step, feedback or revisions, panel schedule, submission process, or system notifications. Which would you like to know about?';
    }

    if ($localOnlyResponse) {
        send_json(['response' => $response]);
    }

    $revisionProjectTitles = array_values(array_map(
        static fn(array $manuscript): string => (string)$manuscript['title'],
        array_filter($manuscripts, static fn(array $manuscript): bool => $manuscript['status'] === 'revision')
    ));
    $workspaceContext = json_encode([
        'student' => $currentUser['name'],
        'research_teams' => $studentTeams,
        'teams_and_support_members' => $teamMembers,
        'manuscripts' => $manuscripts,
        'projects_marked_needing_revision' => $revisionProjectTitles,
        'upcoming_panel_reviews' => $schedules,
        'open_adviser_instructions' => $openInstructions,
        'recent_feedback' => $recentFeedback,
        'notifications' => [
            'unread_count' => $unreadCount,
            'recent' => $notifications,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $workspaceQuestion = preg_match(
        '/\b(?:in (?:my|our) workspace|in the system|on my dashboard|my account)\b/',
        $normalizedQuestion
    ) === 1 || (
        preg_match('/\b(?:my|our|do i have|have i|did i|am i|are we)\b/', $normalizedQuestion) === 1
        && preg_match(
            '/\b(?:advis(?:er|or)s?|supervisors?|mentors?|panelists?|panel members?|coordinators?|teams?|departments?|manuscripts?|projects?|papers?|submissions?|reviews?|schedules?|status|progress|feedback|comments?|instructions?|revisions?|notifications?|updates?|deadlines?|due dates?)\b/',
            $normalizedQuestion
        ) === 1
    );
    if ($explanationQuestion && $matchingManuscripts !== []) {
        $workspaceQuestion = true;
    }
    if ($generalWritingQuestion) {
        $workspaceQuestion = false;
    }
    if ($explanationQuestion && $workspaceQuestion) {
        $workspaceContext = json_encode([
            'recent_feedback_comments' => array_slice($questionFeedback, 0, 5),
            'open_adviser_instructions' => array_slice($questionInstructions, 0, 5),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } elseif (!$workspaceQuestion) {
        $workspaceContext = '';
    }

    $ollamaModel = getenv('OLLAMA_MODEL');
    $ollamaModel = is_string($ollamaModel) && trim($ollamaModel) !== '' ? trim($ollamaModel) : 'qwen3.5:0.8b';
    $providerRequest = curl_init('http://127.0.0.1:11434/api/chat');
    if ($providerRequest === false) {
        error_log('NEMSU could not initialize the local Ollama request.');
        send_json(['error' => 'The local AI assistant is temporarily unavailable. Please try again later.'], 503);
    }
    $systemPrompt = $explanationQuestion && $workspaceQuestion
        ? 'You help university students understand adviser feedback. The JSON contains only recent feedback comments and open adviser instructions, not manuscript status or other workspace data. Explain only the provided comment or instruction in plain language. Give at most three practical suggestions directly supported by its wording. If it is brief or ambiguous, say what cannot be determined and offer a clarifying question for the adviser; do not invent a requested change. Do not claim any manuscript status, panel assignment, schedule, notification, role, email, or fact not present in the comment itself. Keep the answer focused on the feedback.'
        : ($workspaceQuestion
            ? 'You are a concise, supportive research assistant for university students. The verified JSON in the user message describes only this student’s workspace. For NEMSU questions, answer only what was asked using those records, preserve exact names and project titles, and say when a record is absent instead of guessing. A manuscript is marked as needing revision only when its status is "revision"; comments or open instructions alone do not change that status. Explain adviser comments in plain language, define unfamiliar academic terms in context, and suggest practical corrections based only on the comment and verified records. Clearly label suggestions as suggestions, identify ambiguity, and never invent requirements or research facts. Team member roles identify advisers, coordinators, and panelists. Never claim access to information outside the provided records or ask for credentials or confidential information.'
            : 'You are a concise, supportive research assistant for university students. Answer general academic questions with practical guidance in at most five brief steps or bullets. Explain quoted adviser comments in plain language, define unfamiliar academic terms, and suggest practical corrections without inventing requirements or research facts. Do not claim access to the student’s workspace or introduce personal status, project, or system details. Never ask for credentials or confidential information.');
    $requestBody = json_encode([
        'model' => $ollamaModel,
        'messages' => [
            [
                'role' => 'system',
                'content' => $systemPrompt,
            ],
            [
                'role' => 'user',
                'content' => "Question: {$question}" . ($workspaceQuestion
                    ? "\n\nVerified workspace records (JSON):\n{$workspaceContext}"
                    : ''),
            ],
        ],
        'stream' => false,
        'think' => false,
        'keep_alive' => '5m',
        'options' => [
            'num_predict' => 400,
            'temperature' => 0.2,
        ],
    ], JSON_THROW_ON_ERROR);
    curl_setopt_array($providerRequest, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $requestBody,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 60,
    ]);
    $providerBody = curl_exec($providerRequest);
    if ($providerBody === false) {
        $providerError = curl_error($providerRequest);
        curl_close($providerRequest);
        error_log('NEMSU local Ollama request failed: ' . $providerError);
        send_json(['error' => 'Ollama is not reachable. Start Ollama on this computer and try again.'], 503);
    }
    $providerStatus = (int)curl_getinfo($providerRequest, CURLINFO_RESPONSE_CODE);
    curl_close($providerRequest);
    if ($providerStatus === 404) {
        error_log('NEMSU local Ollama model was not found: ' . $ollamaModel . '.');
        send_json(['error' => "The Ollama model '{$ollamaModel}' is not installed. Run `ollama pull {$ollamaModel}` in a terminal, then try again."], 503);
    }
    if ($providerStatus < 200 || $providerStatus >= 300) {
        error_log('NEMSU local Ollama returned HTTP ' . $providerStatus . '.');
        send_json(['error' => 'The local AI model could not answer. Check that Ollama is running and try again.'], 502);
    }
    $providerResult = json_decode($providerBody, true);
    if (!is_array($providerResult)) {
        error_log('NEMSU local Ollama returned an invalid response.');
        send_json(['error' => 'The local AI model returned an invalid response. Please try again.'], 502);
    }
    $providerContent = $providerResult['message']['content'] ?? null;
    $assistantReply = is_string($providerContent) ? trim($providerContent) : '';
    if ($assistantReply === '') {
        error_log('NEMSU local Ollama returned an empty chat response.');
        send_json(['error' => 'The local AI model returned an empty response. Please try again.'], 502);
    }
    send_json(['response' => $assistantReply]);
}

if ($action === 'post-adviser-instruction') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $title = trim((string)($input['title'] ?? ''));
    $body = trim((string)($input['body'] ?? ''));
    $dueAt = trim((string)($input['due_at'] ?? ''));
    if (!$manuscriptId || $manuscriptId < 1 || strlen($title) < 3 || strlen($title) > 180 || strlen($body) < 5 || strlen($body) > 3000) {
        send_json(['error' => 'Enter an instruction title (3–180 characters) and clear instructions (5–3,000 characters).'], 422);
    }
    if ($dueAt !== '') {
        $dueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dueAt);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$dueDate || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) || $dueDate->format('Y-m-d') !== $dueAt) {
            send_json(['error' => 'Choose a valid instruction due date.'], 422);
        }
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    $adviserMembership = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "adviser" LIMIT 1'
    );
    $adviserMembership->execute([$manuscriptId, $currentUser['id']]);
    if ($currentUser['role'] !== 'adviser' || !$adviserMembership->fetchColumn()) {
        send_json(['error' => 'Only the manuscript’s assigned adviser can post instructions.'], 403);
    }
    if (in_array($manuscript['status'], ['draft', 'completed'], true)) {
        send_json(['error' => 'Instructions can be posted after the manuscript is submitted and before it is completed.'], 409);
    }
    $statement = $pdo->prepare(
        'INSERT INTO adviser_instructions (manuscript_id, author_id, title, body, due_at)
         VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute([$manuscriptId, $currentUser['id'], $title, $body, $dueAt !== '' ? $dueAt : null]);
    $instructionId = (int)$pdo->lastInsertId();
    add_user_notifications(
        $pdo,
        $manuscriptId,
        (int)$currentUser['id'],
        'instruction-' . $instructionId,
        'New adviser instruction',
        $currentUser['name'] . ' posted instructions for "' . $manuscript['title'] . '".',
        'attention'
    );
    send_json(['ok' => true, 'instructionId' => $instructionId], 201);
}

if ($action === 'update-adviser-instruction') {
    $instructionId = filter_var($input['instruction_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string)($input['status'] ?? '');
    $response = trim((string)($input['student_response'] ?? ''));
    if (!$instructionId || $instructionId < 1 || !in_array($status, ['addressed', 'closed'], true)) {
        send_json(['error' => 'Choose a valid instruction and action.'], 422);
    }
    $instructionQuery = $pdo->prepare(
        'SELECT id, manuscript_id, status FROM adviser_instructions WHERE id = ?'
    );
    $instructionQuery->execute([$instructionId]);
    $instruction = $instructionQuery->fetch();
    if (!$instruction) {
        send_json(['error' => 'That adviser instruction could not be found.'], 404);
    }
    $manuscript = accessible_manuscript($pdo, (int)$instruction['manuscript_id'], $currentUser);
    if ($status === 'addressed') {
        if ($currentUser['role'] !== 'researcher' || strlen($response) < 2 || strlen($response) > 2000) {
            send_json(['error' => 'A researcher must add a brief response (2–2,000 characters) when marking an instruction addressed.'], 422);
        }
        if (!in_array($manuscript['collaboration_permission'], ['owner', 'editor'], true)) {
            send_json(['error' => 'Only the researcher or an editor collaborator can respond to instructions.'], 403);
        }
        $update = $pdo->prepare(
            'UPDATE adviser_instructions
             SET status = "addressed", student_response = ?, addressed_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = "open"'
        );
        $update->execute([$response, $instructionId]);
        if ($update->rowCount() !== 1) {
            send_json(['error' => 'This instruction is no longer open. Refresh the manuscript to see its current status.'], 409);
        }
        add_user_notifications(
            $pdo,
            (int)$instruction['manuscript_id'],
            (int)$currentUser['id'],
            'instruction-addressed-' . $instructionId,
            'Student addressed adviser instruction',
            $currentUser['name'] . ' responded to an instruction for "' . $manuscript['title'] . '".',
            'info'
        );
    } else {
        $adviserMembership = $pdo->prepare(
            'SELECT 1 FROM team_manuscripts
             JOIN team_members ON team_members.team_id = team_manuscripts.team_id
             WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
               AND team_members.member_role = "adviser" LIMIT 1'
        );
        $adviserMembership->execute([$instruction['manuscript_id'], $currentUser['id']]);
        if ($currentUser['role'] !== 'adviser' || !$adviserMembership->fetchColumn()) {
            send_json(['error' => 'Only the assigned adviser can close an instruction.'], 403);
        }
        $update = $pdo->prepare(
            'UPDATE adviser_instructions
             SET status = "closed", closed_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = "addressed"'
        );
        $update->execute([$instructionId]);
        if ($update->rowCount() !== 1) {
            send_json(['error' => 'Only an instruction addressed by the student can be closed.'], 409);
        }
        add_user_notifications(
            $pdo,
            (int)$instruction['manuscript_id'],
            (int)$currentUser['id'],
            'instruction-closed-' . $instructionId,
            'Adviser confirmed an instruction',
            $currentUser['name'] . ' confirmed an instruction for "' . $manuscript['title'] . '".',
            'success'
        );
    }
    send_json(['ok' => true, 'status' => $status]);
}

if ($action === 'coordinator-validate-manuscript') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = (string)($input['decision'] ?? '');
    $notes = trim((string)($input['notes'] ?? ''));
    if (!$manuscriptId || $manuscriptId < 1 || !in_array($decision, ['approved', 'returned'], true)) {
        send_json(['error' => 'Choose a manuscript and a valid validation decision.'], 422);
    }
    if (($decision === 'returned' && (strlen($notes) < 5 || strlen($notes) > 3000)) || strlen($notes) > 3000) {
        send_json(['error' => 'Give a reason of at least 5 characters when returning a paper; notes may not exceed 3,000 characters.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    $coordinatorMembership = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "coordinator" LIMIT 1'
    );
    $coordinatorMembership->execute([$manuscriptId, $currentUser['id']]);
    if ($currentUser['role'] !== 'coordinator' || !$coordinatorMembership->fetchColumn()) {
        send_json(['error' => 'Only the coordinator assigned to this team can validate the manuscript.'], 403);
    }
    if ($manuscript['status'] !== 'submitted') {
        send_json(['error' => 'Only papers awaiting coordinator validation can be checked.'], 409);
    }
    $validation = $pdo->prepare(
        'SELECT id FROM coordinator_validations
         WHERE manuscript_id = ? AND decision = "pending"
         ORDER BY id DESC LIMIT 1'
    );
    $validation->execute([$manuscriptId]);
    $validationId = $validation->fetchColumn();
    if (!$validationId) {
        send_json(['error' => 'There is no pending coordinator validation request for this manuscript.'], 409);
    }
    $pdo->beginTransaction();
    try {
        $updateValidation = $pdo->prepare(
            'UPDATE coordinator_validations
             SET decision = ?, notes = ?, coordinator_id = ?
             WHERE id = ? AND decision = "pending"'
        );
        $updateValidation->execute([$decision, $notes, $currentUser['id'], $validationId]);
        if ($updateValidation->rowCount() !== 1) {
            throw new RuntimeException('The validation request has already been processed.');
        }
        if ($decision === 'returned') {
            $updateManuscript = $pdo->prepare(
                'UPDATE manuscripts SET status = "revision", updated_at = CURRENT_TIMESTAMP WHERE id = ?'
            );
            $updateManuscript->execute([$manuscriptId]);
        }
        add_user_notifications(
            $pdo,
            $manuscriptId,
            (int)$currentUser['id'],
            'validation-' . $validationId,
            $decision === 'approved' ? 'Coordinator approved the manuscript' : 'Coordinator returned the manuscript',
            $decision === 'approved'
                ? $currentUser['name'] . ' validated "' . $manuscript['title'] . '". The coordinator can now schedule panel review.'
                : $currentUser['name'] . ' returned "' . $manuscript['title'] . '" for revision: ' . $notes,
            $decision === 'approved' ? 'success' : 'attention'
        );
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    send_json(['ok' => true, 'decision' => $decision]);
}

if ($action === 'schedule-panel-review') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $scheduledAtInput = trim((string)($input['scheduled_at'] ?? ''));
    $venueOrLink = trim((string)($input['venue_or_link'] ?? ''));
    $agenda = trim((string)($input['agenda'] ?? ''));
    $panelistValues = $input['panelist_ids'] ?? null;
    $scheduledAt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $scheduledAtInput);
    $dateErrors = DateTimeImmutable::getLastErrors();
    if (
        !$manuscriptId || $manuscriptId < 1 || !$scheduledAt
        || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        || $scheduledAt->format('Y-m-d\TH:i') !== $scheduledAtInput
    ) {
        send_json(['error' => 'Choose a valid panel review date and time.'], 422);
    }
    if (strlen($venueOrLink) < 2 || strlen($venueOrLink) > 500 || strlen($agenda) < 5 || strlen($agenda) > 3000) {
        send_json(['error' => 'Enter a venue or meeting link (2–500 characters) and panel agenda (5–3,000 characters).'], 422);
    }
    if (!is_array($panelistValues) || count($panelistValues) < 1 || count($panelistValues) > 20) {
        send_json(['error' => 'Select between 1 and 20 panelists for this schedule.'], 422);
    }
    $panelistIds = [];
    foreach ($panelistValues as $value) {
        $panelistId = filter_var($value, FILTER_VALIDATE_INT);
        if (!$panelistId || $panelistId < 1) {
            send_json(['error' => 'Choose valid panelist accounts.'], 422);
        }
        $panelistIds[] = (int)$panelistId;
    }
    $panelistIds = array_values(array_unique($panelistIds));
    if (count($panelistIds) !== count($panelistValues)) {
        send_json(['error' => 'Choose each panelist only once.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    $coordinatorMembership = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "coordinator" LIMIT 1'
    );
    $coordinatorMembership->execute([$manuscriptId, $currentUser['id']]);
    if ($currentUser['role'] !== 'coordinator' || !$coordinatorMembership->fetchColumn()) {
        send_json(['error' => 'Only the coordinator assigned to this team can schedule its panel review.'], 403);
    }
    $latestValidation = $pdo->prepare(
        'SELECT decision FROM coordinator_validations
         WHERE manuscript_id = ? ORDER BY id DESC LIMIT 1'
    );
    $latestValidation->execute([$manuscriptId]);
    if ($latestValidation->fetchColumn() !== 'approved') {
        send_json(['error' => 'The coordinator must approve this manuscript before scheduling panel review.'], 409);
    }
    if (!in_array($manuscript['status'], ['submitted', 'in_review'], true)) {
        send_json(['error' => 'Only an approved manuscript awaiting panel review can be scheduled.'], 409);
    }
    $eligibleQuery = $pdo->prepare(
        'SELECT DISTINCT team_members.user_id
         FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         JOIN users ON users.id = team_members.user_id
         WHERE team_manuscripts.manuscript_id = ?
           AND team_members.member_role = "panelist"
           AND users.role IN ("panelist", "reviewer")'
    );
    $eligibleQuery->execute([$manuscriptId]);
    $eligibleIds = array_map('intval', $eligibleQuery->fetchAll(PDO::FETCH_COLUMN));
    if (array_diff($panelistIds, $eligibleIds)) {
        send_json(['error' => 'Select only panelists assigned to this manuscript’s research team.'], 422);
    }
    $pdo->beginTransaction();
    try {
        $saveSchedule = $pdo->prepare(
            'INSERT INTO panel_schedules (manuscript_id, scheduled_at, venue_or_link, agenda, created_by)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE scheduled_at = VALUES(scheduled_at),
                 venue_or_link = VALUES(venue_or_link), agenda = VALUES(agenda),
                 created_by = VALUES(created_by), updated_at = CURRENT_TIMESTAMP'
        );
        $saveSchedule->execute([
            $manuscriptId,
            $scheduledAt->format('Y-m-d H:i:s'),
            $venueOrLink,
            $agenda,
            $currentUser['id'],
        ]);
        $removeAssignments = $pdo->prepare('DELETE FROM manuscript_panelists WHERE manuscript_id = ?');
        $removeAssignments->execute([$manuscriptId]);
        $insertAssignment = $pdo->prepare(
            'INSERT INTO manuscript_panelists (manuscript_id, user_id, assigned_by) VALUES (?, ?, ?)'
        );
        foreach ($panelistIds as $panelistId) {
            $insertAssignment->execute([$manuscriptId, $panelistId, $currentUser['id']]);
        }
        $updateManuscript = $pdo->prepare(
            'UPDATE manuscripts SET status = "in_review", updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $updateManuscript->execute([$manuscriptId]);
        add_user_notifications(
            $pdo,
            $manuscriptId,
            (int)$currentUser['id'],
            'panel-schedule-' . $manuscriptId . '-' . bin2hex(random_bytes(6)),
            'Panel review scheduled',
            'Panel review for "' . $manuscript['title'] . '" is scheduled for ' . $scheduledAt->format('M j, Y g:i A') . '.',
            'attention'
        );
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
    send_json(['ok' => true, 'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s')]);
}

if ($action === 'submit-manuscript') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$manuscriptId || $manuscriptId < 1) {
        send_json(['error' => 'Choose a valid manuscript.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    $researcherCanSubmit = $currentUser['role'] === 'researcher'
        && in_array($manuscript['collaboration_permission'], ['owner', 'editor'], true);
    $adviserMembership = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "adviser" LIMIT 1'
    );
    $adviserMembership->execute([$manuscriptId, $currentUser['id']]);
    $adviserCanSubmit = $currentUser['role'] === 'adviser' && (bool)$adviserMembership->fetchColumn();
    if (!$researcherCanSubmit && !$adviserCanSubmit) {
        send_json(['error' => 'Only the researcher or assigned adviser can submit this manuscript.'], 403);
    }
    if (!in_array($manuscript['status'], ['draft', 'revision'], true)) {
        send_json(['error' => 'Only a draft or manuscript marked for revision can be submitted.'], 409);
    }
    $openInstructions = $pdo->prepare(
        'SELECT COUNT(*) FROM adviser_instructions WHERE manuscript_id = ? AND status = "open"'
    );
    $openInstructions->execute([$manuscriptId]);
    if ((int)$openInstructions->fetchColumn() > 0) {
        send_json(['error' => 'Address all open adviser instructions before submitting this manuscript.'], 409);
    }

    $existingTeamQuery = $pdo->prepare(
        'SELECT team_id FROM team_manuscripts WHERE manuscript_id = ? ORDER BY team_id LIMIT 1'
    );
    $existingTeamQuery->execute([$manuscriptId]);
    $teamId = $existingTeamQuery->fetchColumn();
    $hasExistingTeam = $teamId !== false;
    if (!$hasExistingTeam) {
        $teamId = filter_var($input['team_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$teamId || $teamId < 1) {
            send_json(['error' => 'Choose one of your research teams before submitting this manuscript.'], 422);
        }
        $teamMembership = $pdo->prepare(
            'SELECT 1 FROM team_members
             WHERE team_id = ? AND user_id = ? AND member_role = "student" LIMIT 1'
        );
        $teamMembership->execute([$teamId, $currentUser['id']]);
        if (!$teamMembership->fetchColumn()) {
            send_json(['error' => 'Choose a research team you belong to.'], 403);
        }
    } elseif (isset($input['team_id']) && (int)$input['team_id'] !== (int)$teamId) {
        send_json(['error' => 'This manuscript is already linked to a different research team.'], 422);
    }

    $coordinatorQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM team_members
         WHERE team_id = ? AND member_role = "coordinator"'
    );
    $coordinatorQuery->execute([$teamId]);
    if ((int)$coordinatorQuery->fetchColumn() === 0) {
        send_json(['error' => 'No coordinator is assigned to this team yet. Ask an administrator to assign one before submitting.'], 409);
    }

    try {
        $pdo->beginTransaction();
        if (!$hasExistingTeam) {
            $teamLink = $pdo->prepare('INSERT INTO team_manuscripts (team_id, manuscript_id) VALUES (?, ?)');
            $teamLink->execute([$teamId, $manuscriptId]);
        }
        if ($manuscript['status'] === 'revision') {
            $clearPanelists = $pdo->prepare('DELETE FROM manuscript_panelists WHERE manuscript_id = ?');
            $clearPanelists->execute([$manuscriptId]);
            $clearSchedule = $pdo->prepare('DELETE FROM panel_schedules WHERE manuscript_id = ?');
            $clearSchedule->execute([$manuscriptId]);
        }
        $update = $pdo->prepare(
            'UPDATE manuscripts SET status = "submitted", updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $update->execute([$manuscriptId]);
        $validation = $pdo->prepare(
            'INSERT INTO coordinator_validations (manuscript_id, submitted_by, decision)
             VALUES (?, ?, "pending")'
        );
        $validation->execute([$manuscriptId, $currentUser['id']]);
        add_user_notifications(
            $pdo,
            $manuscriptId,
            (int)$currentUser['id'],
            'submission-' . $manuscriptId . '-' . bin2hex(random_bytes(6)),
            'Manuscript submitted for coordinator review',
            $currentUser['name'] . ' submitted "' . $manuscript['title'] . '" for review.',
            'attention'
        );
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('NEMSU manuscript submission failed: ' . $exception->getMessage());
        send_json(['error' => 'The manuscript could not be submitted. Please try again.'], 500);
    }

    send_json(['ok' => true, 'status' => 'submitted']);
}

if ($action === 'assign-manuscript-panelists') {
    send_json(['error' => 'Panelists are assigned through the coordinator’s validated panel schedule.'], 409);
}

if ($action === 'my-profile') {
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    if (strlen($name) < 2 || strlen($name) > 120) {
        send_json(['error' => 'Enter your name (2–120 characters).'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        send_json(['error' => 'Enter a valid email address.'], 422);
    }
    try {
        $statement = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $statement->execute([$name, $email, $currentUser['id']]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            send_json(['error' => 'That email address is already used by another account.'], 409);
        }
        error_log('NEMSU profile update failed: ' . $exception->getMessage());
        send_json(['error' => 'We could not update your profile right now. Please try again.'], 500);
    }
    $statement = $pdo->prepare('SELECT id, name, email, role, created_at, profile_image FROM users WHERE id = ?');
    $statement->execute([$currentUser['id']]);
    send_json(['profile' => $statement->fetch()]);
}

if ($action === 'mark-notification-read') {
    $notificationId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$notificationId || $notificationId < 1) {
        send_json(['error' => 'Choose a valid notification.'], 422);
    }
    $statement = $pdo->prepare(
        'UPDATE user_notifications SET read_at = COALESCE(read_at, CURRENT_TIMESTAMP)
         WHERE id = ? AND user_id = ?'
    );
    $statement->execute([$notificationId, $currentUser['id']]);
    if ($statement->rowCount() === 0) {
        $check = $pdo->prepare('SELECT id FROM user_notifications WHERE id = ? AND user_id = ?');
        $check->execute([$notificationId, $currentUser['id']]);
        if (!$check->fetch()) {
            send_json(['error' => 'That notification could not be found.'], 404);
        }
    }
    send_json(['ok' => true]);
}

if ($action === 'save-manuscript-text') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $body = trim((string)($input['body'] ?? ''));
    if (!$manuscriptId || $manuscriptId < 1) {
        send_json(['error' => 'Choose a valid manuscript.'], 422);
    }
    if (strlen($body) > 250000) {
        send_json(['error' => 'The manuscript text must be under 250,000 characters.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    if (
        $currentUser['role'] !== 'admin'
        && (
            !in_array($manuscript['status'], ['draft', 'revision'], true)
            || (
                (int)$manuscript['owner_id'] !== (int)$currentUser['id']
                && $manuscript['collaboration_permission'] !== 'editor'
            )
        )
    ) {
        send_json(['error' => 'Only the owner or an editor collaborator can edit draft or revision-stage manuscript text.'], 403);
    }
    $statement = $pdo->prepare(
        'INSERT INTO manuscript_text (manuscript_id, body, updated_by)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE body = VALUES(body), updated_by = VALUES(updated_by)'
    );
    $statement->execute([$manuscriptId, $body, $currentUser['id']]);
    $updated = $pdo->prepare('UPDATE manuscripts SET updated_at = CURRENT_TIMESTAMP WHERE id = ?');
    $updated->execute([$manuscriptId]);
    send_json(['ok' => true]);
}

if ($action === 'add-comment') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $body = trim((string)($input['body'] ?? ''));
    $excerpt = trim((string)($input['excerpt'] ?? ''));
    $startValue = $input['selection_start'] ?? null;
    $endValue = $input['selection_end'] ?? null;
    if (!$manuscriptId || $manuscriptId < 1) {
        send_json(['error' => 'Choose a valid manuscript.'], 422);
    }
    if ($body === '' || strlen($body) > 3000) {
        send_json(['error' => 'Enter a comment (up to 3,000 characters).'], 422);
    }
    $start = null;
    $end = null;
    if ($startValue !== null || $endValue !== null || $excerpt !== '') {
        $start = filter_var($startValue, FILTER_VALIDATE_INT);
        $end = filter_var($endValue, FILTER_VALIDATE_INT);
        if ($start === false || $end === false || $start < 0 || $end <= $start || $end > 250000 || $excerpt === '' || strlen($excerpt) > 2000) {
            send_json(['error' => 'Select a valid passage before adding an anchored comment.'], 422);
        }
    }

    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    $statement = $pdo->prepare(
        'INSERT INTO manuscript_comments
            (manuscript_id, author_id, body, excerpt, selection_start, selection_end)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $manuscriptId,
        $currentUser['id'],
        $body,
        $excerpt !== '' ? $excerpt : null,
        $start,
        $end,
    ]);
    $commentId = (int)$pdo->lastInsertId();
    add_user_notifications(
        $pdo,
        $manuscriptId,
        (int)$currentUser['id'],
        'comment-' . $commentId,
        'New feedback on a manuscript',
        $currentUser['name'] . ' commented on "' . $manuscript['title'] . '".',
        'info'
    );
    send_json(['ok' => true, 'commentId' => $commentId], 201);
}

if ($action === 'share-manuscript') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $permission = (string)($input['permission'] ?? '');
    if (!$manuscriptId || $manuscriptId < 1) {
        send_json(['error' => 'Choose a valid manuscript.'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        send_json(['error' => 'Enter a valid collaborator email address.'], 422);
    }
    if (!in_array($permission, ['editor', 'commenter'], true)) {
        send_json(['error' => 'Choose Editor or Commenter access.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    if ((int)$manuscript['owner_id'] !== (int)$currentUser['id']) {
        send_json(['error' => 'Only the manuscript owner can manage collaborators.'], 403);
    }
    $targetQuery = $pdo->prepare('SELECT id, name, role FROM users WHERE email = ?');
    $targetQuery->execute([$email]);
    $target = $targetQuery->fetch();
    if (!$target) {
        send_json(['error' => 'No account uses that email. Ask the student to register first.'], 404);
    }
    if ((int)$target['id'] === (int)$currentUser['id']) {
        send_json(['error' => 'You already own this manuscript.'], 422);
    }
    if ($target['role'] !== 'researcher') {
        send_json(['error' => 'Only student/researcher accounts can be added as collaborators.'], 422);
    }
    $share = $pdo->prepare(
        'INSERT INTO manuscript_collaborators (manuscript_id, user_id, invited_by, permission)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE invited_by = VALUES(invited_by), permission = VALUES(permission), revoked_at = NULL'
    );
    $share->execute([$manuscriptId, $target['id'], $currentUser['id'], $permission]);
    $notification = $pdo->prepare(
        'INSERT INTO user_notifications (user_id, code, title, message, severity)
         VALUES (?, ?, ?, ?, "info")'
    );
    $notification->execute([
        $target['id'],
        'collaboration-' . $manuscriptId . '-' . bin2hex(random_bytes(6)),
        'Manuscript shared with you',
        $currentUser['name'] . ' shared "' . $manuscript['title'] . '" with you as a ' . $permission . '.',
    ]);
    send_json(['ok' => true, 'collaborator' => ['id' => $target['id'], 'name' => $target['name'], 'email' => $email, 'permission' => $permission]], 201);
}

if ($action === 'revoke-manuscript-share') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $targetId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$manuscriptId || $manuscriptId < 1 || !$targetId || $targetId < 1) {
        send_json(['error' => 'Choose a valid manuscript and collaborator.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    if ((int)$manuscript['owner_id'] !== (int)$currentUser['id']) {
        send_json(['error' => 'Only the manuscript owner can remove collaborators.'], 403);
    }
    $remove = $pdo->prepare(
        'UPDATE manuscript_collaborators
         SET revoked_at = CURRENT_TIMESTAMP
         WHERE manuscript_id = ? AND user_id = ? AND revoked_at IS NULL'
    );
    $remove->execute([$manuscriptId, $targetId]);
    if ($remove->rowCount() === 0) {
        send_json(['error' => 'That collaborator is not currently shared on this manuscript.'], 404);
    }
    send_json(['ok' => true]);
}

if ($action === 'update-manuscript-status') {
    $manuscriptId = filter_var($input['manuscript_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string)($input['status'] ?? '');
    if (!$manuscriptId || $manuscriptId < 1) {
        send_json(['error' => 'Choose a valid manuscript.'], 422);
    }
    if (!in_array($status, ['in_review', 'revision', 'completed'], true)) {
        send_json(['error' => 'Choose a valid review status.'], 422);
    }
    $manuscript = accessible_manuscript($pdo, $manuscriptId, $currentUser);
    $isAdviser = $pdo->prepare(
        'SELECT 1 FROM team_manuscripts
         JOIN team_members ON team_members.team_id = team_manuscripts.team_id
         WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
           AND team_members.member_role = "adviser" LIMIT 1'
    );
    $isAdviser->execute([$manuscriptId, $currentUser['id']]);
    if ($currentUser['role'] !== 'admin' && ($currentUser['role'] !== 'adviser' || !$isAdviser->fetchColumn())) {
        send_json(['error' => 'Only the assigned adviser can update this review status.'], 403);
    }
    if ($status === 'in_review') {
        send_json(['error' => 'The coordinator starts panel review by creating an approved panel schedule.'], 403);
    }
    if ($status === 'completed' && $currentUser['role'] !== 'admin') {
        $scheduleExists = $pdo->prepare(
            'SELECT 1 FROM panel_schedules WHERE manuscript_id = ? LIMIT 1'
        );
        $scheduleExists->execute([$manuscriptId]);
        if ($manuscript['status'] !== 'in_review' || !$scheduleExists->fetchColumn()) {
            send_json(['error' => 'A manuscript can be completed after its scheduled panel review.'], 409);
        }
    }
    if ($manuscript['status'] !== $status) {
        $pdo->beginTransaction();
        try {
            $update = $pdo->prepare('UPDATE manuscripts SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $update->execute([$status, $manuscriptId]);
            if ($status === 'revision') {
                $removeAssignments = $pdo->prepare('DELETE FROM manuscript_panelists WHERE manuscript_id = ?');
                $removeAssignments->execute([$manuscriptId]);
                $removeSchedule = $pdo->prepare('DELETE FROM panel_schedules WHERE manuscript_id = ?');
                $removeSchedule->execute([$manuscriptId]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        $statusLabels = [
            'in_review' => 'In review',
            'revision' => 'Needs revision',
            'completed' => 'Completed',
        ];
        add_user_notifications(
            $pdo,
            $manuscriptId,
            (int)$currentUser['id'],
            'status-' . $manuscriptId . '-' . bin2hex(random_bytes(6)),
            'Manuscript review status updated',
            $currentUser['name'] . ' changed "' . $manuscript['title'] . '" to ' . $statusLabels[$status] . '.',
            $status === 'revision' ? 'attention' : 'info'
        );
    }
    send_json(['ok' => true]);
}

if ($action === 'admin-notifications-read') {
    $notificationId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$notificationId || $notificationId < 1) {
        send_json(['error' => 'Choose a valid notification.'], 422);
    }
    $statement = $pdo->prepare('UPDATE notifications SET read_at = COALESCE(read_at, CURRENT_TIMESTAMP) WHERE id = ?');
    $statement->execute([$notificationId]);
    if ($statement->rowCount() === 0) {
        $check = $pdo->prepare('SELECT id FROM notifications WHERE id = ?');
        $check->execute([$notificationId]);
        if (!$check->fetch()) {
            send_json(['error' => 'That notification could not be found.'], 404);
        }
    }
    send_json(['ok' => true]);
}

if ($action === 'admin-soft-delete-user') {
    $targetId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$targetId || $targetId < 1) {
        send_json(['error' => 'Choose a valid user account.'], 422);
    }

    $targetQuery = $pdo->prepare('SELECT id, name, email, role, account_status FROM users WHERE id = ?');
    $targetQuery->execute([$targetId]);
    $target = $targetQuery->fetch();
    if (!$target) {
        send_json(['error' => 'That user account could not be found.'], 404);
    }
    if ($target['role'] === 'admin') {
        send_json(['error' => 'Administrator accounts cannot be deleted.'], 403);
    }
    if ($target['account_status'] === 'deleted') {
        send_json(['ok' => true, 'changed' => false]);
    }

    try {
        $pdo->beginTransaction();
        $delete = $pdo->prepare(
            'UPDATE users SET account_status = "deleted", deleted_at = CURRENT_TIMESTAMP
             WHERE id = ?'
        );
        $delete->execute([$targetId]);
        $audit = $pdo->prepare(
            'INSERT INTO notifications (code, title, message, severity)
             VALUES (?, "User account deleted", ?, "attention")'
        );
        $audit->execute([
            'user-deleted-' . $targetId . '-' . bin2hex(random_bytes(5)),
            $target['name'] . ' (' . $target['email'] . ') was soft-deleted. Their records remain in the system.',
        ]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('NEMSU soft delete failed: ' . $exception->getMessage());
        send_json(['error' => 'The user account could not be deleted. Please try again.'], 500);
    }

    send_json(['ok' => true, 'changed' => true]);
}

if ($action === 'admin-restore-user') {
    $targetId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$targetId || $targetId < 1) {
        send_json(['error' => 'Choose a valid user account.'], 422);
    }

    $targetQuery = $pdo->prepare('SELECT id, name, email, role, account_status FROM users WHERE id = ?');
    $targetQuery->execute([$targetId]);
    $target = $targetQuery->fetch();
    if (!$target) {
        send_json(['error' => 'That user account could not be found.'], 404);
    }
    if ($target['role'] === 'admin') {
        send_json(['error' => 'Administrator accounts cannot be restored from this action.'], 403);
    }
    if ($target['account_status'] !== 'deleted') {
        send_json(['ok' => true, 'changed' => false]);
    }

    try {
        $pdo->beginTransaction();
        $restore = $pdo->prepare(
            'UPDATE users SET account_status = "active", deleted_at = NULL
             WHERE id = ?'
        );
        $restore->execute([$targetId]);
        $audit = $pdo->prepare(
            'INSERT INTO notifications (code, title, message, severity)
             VALUES (?, "User account restored", ?, "info")'
        );
        $audit->execute([
            'user-restored-' . $targetId . '-' . bin2hex(random_bytes(5)),
            $target['name'] . ' (' . $target['email'] . ') was restored.',
        ]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('NEMSU account restore failed: ' . $exception->getMessage());
        send_json(['error' => 'The user account could not be restored. Please try again.'], 500);
    }

    send_json(['ok' => true, 'changed' => true]);
}

if ($action === 'admin-update-account-status') {
    $targetId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
    $accountStatus = (string)($input['account_status'] ?? '');
    if (!$targetId || $targetId < 1 || !in_array($accountStatus, ['active', 'suspended'], true)) {
        send_json(['error' => 'Choose a valid user and account action.'], 422);
    }

    $targetQuery = $pdo->prepare('SELECT id, name, email, role, account_status FROM users WHERE id = ?');
    $targetQuery->execute([$targetId]);
    $target = $targetQuery->fetch();
    if (!$target) {
        send_json(['error' => 'That user account could not be found.'], 404);
    }
    if ($target['role'] === 'admin') {
        send_json(['error' => 'Administrator accounts cannot be approved or suspended from this screen.'], 403);
    }
    if ($target['account_status'] === $accountStatus) {
        send_json(['ok' => true, 'account_status' => $accountStatus, 'changed' => false]);
    }

    $previousStatus = $target['account_status'];
    $statusLabels = [
        'pending' => 'Awaiting approval',
        'active' => 'Active',
        'suspended' => 'Suspended',
    ];
    try {
        $pdo->beginTransaction();
        $updateStatus = $pdo->prepare('UPDATE users SET account_status = ? WHERE id = ?');
        $updateStatus->execute([$accountStatus, $targetId]);
        $audit = $pdo->prepare(
            'INSERT INTO notifications (code, title, message, severity)
             VALUES (?, "Account access updated", ?, ?)'
        );
        $audit->execute([
            'account-status-' . $targetId . '-' . bin2hex(random_bytes(5)),
            $target['name'] . ' (' . $target['email'] . ') changed from '
                . $statusLabels[$previousStatus] . ' to ' . $statusLabels[$accountStatus] . '.',
            $accountStatus === 'suspended' ? 'attention' : 'info',
        ]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('NEMSU account status update failed: ' . $exception->getMessage());
        send_json(['error' => 'The account access could not be updated. Please try again.'], 500);
    }
    send_json(['ok' => true, 'account_status' => $accountStatus, 'changed' => true]);
}

if ($action === 'admin-assign-user') {
    $targetId = filter_var($input['user_id'] ?? null, FILTER_VALIDATE_INT);
    $role = (string)($input['role'] ?? '');
    $teamValue = $input['team_id'] ?? '';
    $teamId = $teamValue === '' ? null : filter_var($teamValue, FILTER_VALIDATE_INT);
    $memberRoles = [
        'researcher' => 'student',
        'reviewer' => 'panelist',
        'adviser' => 'adviser',
        'panelist' => 'panelist',
        'coordinator' => 'coordinator',
    ];
    if (!$targetId || $targetId < 1 || !isset($memberRoles[$role])) {
        send_json(['error' => 'Choose a valid user and team role.'], 422);
    }
    if ($teamValue !== '' && ($teamId === false || $teamId === null || $teamId < 1)) {
        send_json(['error' => 'Choose a valid team.'], 422);
    }
    if ($role !== 'researcher' && $teamId === null) {
        send_json(['error' => 'Choose a team before assigning an adviser, panelist, coordinator, or reviewer role.'], 422);
    }
    $targetQuery = $pdo->prepare('SELECT id, role FROM users WHERE id = ?');
    $targetQuery->execute([$targetId]);
    $target = $targetQuery->fetch();
    if (!$target) {
        send_json(['error' => 'That user could not be found.'], 404);
    }
    if ($target['role'] === 'admin') {
        send_json(['error' => 'Administrator accounts cannot be changed from this screen.'], 403);
    }
    if ($teamId !== null) {
        $teamQuery = $pdo->prepare('SELECT id FROM research_teams WHERE id = ?');
        $teamQuery->execute([$teamId]);
        if (!$teamQuery->fetch()) {
            send_json(['error' => 'That research team could not be found.'], 404);
        }
    }

    try {
        $pdo->beginTransaction();
        $updateRole = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $updateRole->execute([$role, $targetId]);
        $removeMemberships = $pdo->prepare('DELETE FROM team_members WHERE user_id = ?');
        $removeMemberships->execute([$targetId]);
        if ($teamId !== null) {
            $membership = $pdo->prepare(
                'INSERT INTO team_members (team_id, user_id, member_role) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE member_role = VALUES(member_role)'
            );
            $membership->execute([$teamId, $targetId, $memberRoles[$role]]);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('NEMSU team role assignment failed: ' . $exception->getMessage());
        send_json(['error' => 'The user role could not be updated. Please try again.'], 500);
    }
    send_json(['ok' => true]);
}

if ($action === 'admin-profile') {
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    if (strlen($name) < 2 || strlen($name) > 120) {
        send_json(['error' => 'Enter your name (2–120 characters).'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        send_json(['error' => 'Enter a valid email address.'], 422);
    }
    try {
        $statement = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $statement->execute([$name, $email, $_SESSION['user_id']]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            send_json(['error' => 'That email address is already used by another account.'], 409);
        }
        error_log('NEMSU profile update failed: ' . $exception->getMessage());
        send_json(['error' => 'We could not update your profile right now. Please try again.'], 500);
    }
    $statement = $pdo->prepare('SELECT id, name, email, role, created_at, profile_image FROM users WHERE id = ?');
    $statement->execute([$_SESSION['user_id']]);
    send_json(['profile' => $statement->fetch()]);
}

$email = strtolower(trim((string)($input['email'] ?? '')));
$password = (string)($input['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    send_json(['error' => 'Enter a valid email address.'], 422);
}

if ($action === 'login') {
    $user = UserModel::findForLogin($pdo, $email);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        send_json(['error' => 'That email and password combination was not recognized.'], 401);
    }
    if ($user['account_status'] === 'pending') {
        send_json(['error' => 'Your account is waiting for administrator approval. You can log in after it is approved.'], 403);
    }
    if ($user['account_status'] === 'suspended') {
        send_json(['error' => 'This account has been suspended. Contact an administrator for help.'], 403);
    }

    $loginEvent = $pdo->prepare('INSERT INTO login_events (user_id) VALUES (?)');
    $loginEvent->execute([$user['id']]);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    unset($user['password_hash']);
    unset($user['account_status']);
    send_json(['user' => $user, 'csrfToken' => $_SESSION['csrf_token']]);
}

$name = trim((string)($input['name'] ?? ''));
if (strlen($name) < 2 || strlen($name) > 120) {
    send_json(['error' => 'Enter your full name (2–120 characters).'], 422);
}
if (strlen($password) < 8 || strlen($password) > 200) {
    send_json(['error' => 'Use a password between 8 and 200 characters.'], 422);
}

try {
    $statement = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role, account_status)
         VALUES (?, ?, ?, 'researcher', 'pending')"
    );
    $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        send_json(['error' => 'An account with that email already exists. Try logging in instead.'], 409);
    }
    error_log('NEMSU account registration failed: ' . $exception->getMessage());
    send_json(['error' => 'We could not create your account right now. Please try again.'], 500);
}

$newUserId = (int)$pdo->lastInsertId();
$adminNotification = $pdo->prepare(
   'INSERT IGNORE INTO notifications (code, title, message, severity)
    VALUES (?, "Account approval required", ?, "attention")'
);
$adminNotification->execute([
   'account-pending-' . $newUserId,
   $name . ' (' . $email . ') created an account and is waiting for approval.',
]);
$welcome = $pdo->prepare(
   "INSERT IGNORE INTO user_notifications (user_id, code, title, message, severity)
    VALUES (?, 'account-pending', 'Account request received',
            'Your account is waiting for administrator approval. You can log in after it is approved.', 'info')"
);
$welcome->execute([$newUserId]);
send_json([
   'pendingApproval' => true,
   'message' => 'Your account request was received. An administrator must approve your account before you can log in.',
], 201);
    }
}
