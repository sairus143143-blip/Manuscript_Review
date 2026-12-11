<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class NotificationModel
{
    public static function notifyManuscriptParticipants(
        PDO $pdo,
        int $manuscriptId,
        int $actorId,
        string $code,
        string $title,
        string $message,
        string $severity
    ): void {
        $recipients = $pdo->prepare(
            'SELECT owner_id AS user_id FROM manuscripts WHERE id = ?
             UNION
             SELECT team_members.user_id
             FROM manuscripts
             JOIN team_manuscripts ON team_manuscripts.manuscript_id = manuscripts.id
             JOIN team_members ON team_members.team_id = team_manuscripts.team_id
             WHERE manuscripts.id = ? AND manuscripts.status <> "draft"
               AND team_members.member_role IN ("adviser", "coordinator")
             UNION
             SELECT manuscript_panelists.user_id
             FROM manuscript_panelists
             JOIN manuscripts ON manuscripts.id = manuscript_panelists.manuscript_id
             JOIN team_manuscripts ON team_manuscripts.manuscript_id = manuscript_panelists.manuscript_id
             JOIN team_members ON team_members.team_id = team_manuscripts.team_id
                AND team_members.user_id = manuscript_panelists.user_id
             JOIN users ON users.id = manuscript_panelists.user_id
             WHERE manuscript_panelists.manuscript_id = ? AND manuscripts.status <> "draft"
               AND team_members.member_role = "panelist"
               AND users.role IN ("panelist", "reviewer")
             UNION
             SELECT user_id FROM manuscript_collaborators
             WHERE manuscript_id = ? AND revoked_at IS NULL'
        );
        $recipients->execute([$manuscriptId, $manuscriptId, $manuscriptId, $manuscriptId]);
        $insert = $pdo->prepare(
            'INSERT IGNORE INTO user_notifications (user_id, code, title, message, severity)
             VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($recipients->fetchAll(PDO::FETCH_COLUMN) as $recipientId) {
            $recipientId = (int)$recipientId;
            if ($recipientId !== $actorId) {
                $insert->execute([$recipientId, $code . '-' . $recipientId, $title, $message, $severity]);
            }
        }
    }
}
