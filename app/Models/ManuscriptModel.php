<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class ManuscriptModel
{
    public static function listVisibility(array $user): array
    {
        $userId = (int)$user['id'];
        if ($user['role'] === 'admin') {
            return ['1 = 1', []];
        }
        if ($user['role'] === 'researcher') {
            return ['(manuscripts.owner_id = ? OR shares.user_id = ?)', [$userId, $userId]];
        }
        if ($user['role'] === 'adviser') {
            return ['team_members.user_id = ? AND team_members.member_role = "adviser" AND manuscripts.status <> "draft"', [$userId]];
        }
        if ($user['role'] === 'coordinator') {
            return ['team_members.user_id = ? AND team_members.member_role = "coordinator" AND manuscripts.status <> "draft"', [$userId]];
        }
        if (in_array($user['role'], ['panelist', 'reviewer'], true)) {
            return [
                'assigned_panelists.user_id = ? AND team_members.member_role = "panelist"
                 AND manuscripts.status NOT IN ("draft", "revision")
                 AND (manuscripts.status <> "submitted"
                      OR EXISTS (SELECT 1 FROM panel_schedules WHERE panel_schedules.manuscript_id = manuscripts.id))',
                [$userId],
            ];
        }

        return ['1 = 0', []];
    }

    public static function findWithOwnerAndTeam(PDO $pdo, int $manuscriptId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT manuscripts.*, users.name AS owner_name,
                    (SELECT research_teams.id
                     FROM team_manuscripts
                     JOIN research_teams ON research_teams.id = team_manuscripts.team_id
                     WHERE team_manuscripts.manuscript_id = manuscripts.id LIMIT 1) AS team_id,
                    (SELECT research_teams.name
                     FROM team_manuscripts
                     JOIN research_teams ON research_teams.id = team_manuscripts.team_id
                     WHERE team_manuscripts.manuscript_id = manuscripts.id LIMIT 1) AS team_name
             FROM manuscripts JOIN users ON users.id = manuscripts.owner_id
             WHERE manuscripts.id = ?'
        );
        $statement->execute([$manuscriptId]);

        return $statement->fetch() ?: null;
    }

    public static function collaboratorPermission(PDO $pdo, int $manuscriptId, int $userId): ?string
    {
        $statement = $pdo->prepare(
            'SELECT permission FROM manuscript_collaborators
             WHERE manuscript_id = ? AND user_id = ? AND revoked_at IS NULL LIMIT 1'
        );
        $statement->execute([$manuscriptId, $userId]);
        $permission = $statement->fetchColumn();

        return $permission === false ? null : (string)$permission;
    }

    public static function hasTeamRole(PDO $pdo, int $manuscriptId, int $userId, string $role): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM team_manuscripts
             JOIN team_members ON team_members.team_id = team_manuscripts.team_id
             WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
               AND team_members.member_role = ? LIMIT 1'
        );
        $statement->execute([$manuscriptId, $userId, $role]);

        return (bool)$statement->fetchColumn();
    }

    public static function hasPanelAccess(PDO $pdo, int $manuscriptId, int $userId): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM team_manuscripts
             JOIN manuscripts ON manuscripts.id = team_manuscripts.manuscript_id
             JOIN team_members ON team_members.team_id = team_manuscripts.team_id
             JOIN manuscript_panelists ON manuscript_panelists.manuscript_id = team_manuscripts.manuscript_id
                AND manuscript_panelists.user_id = team_members.user_id
             WHERE team_manuscripts.manuscript_id = ? AND team_members.user_id = ?
               AND team_members.member_role = "panelist"
               AND manuscripts.status <> "revision"
               AND (manuscripts.status <> "submitted"
                    OR EXISTS (SELECT 1 FROM panel_schedules WHERE panel_schedules.manuscript_id = manuscripts.id))
             LIMIT 1'
        );
        $statement->execute([$manuscriptId, $userId]);

        return (bool)$statement->fetchColumn();
    }
}
