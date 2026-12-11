CREATE DATABASE IF NOT EXISTS nemsu_manuscript_review
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nemsu_manuscript_review;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    profile_image VARCHAR(80) NULL,
    role ENUM('admin', 'researcher', 'reviewer') NOT NULL DEFAULT 'researcher',
    account_status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB;

SET @account_status_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name = 'account_status'
);
SET @account_status_migration = IF(
    @account_status_exists = 0,
    'ALTER TABLE users ADD COLUMN account_status ENUM(''pending'', ''active'', ''suspended'') NOT NULL DEFAULT ''active''',
    'SELECT 1'
);
PREPARE account_status_statement FROM @account_status_migration;
EXECUTE account_status_statement;
DEALLOCATE PREPARE account_status_statement;

SET @profile_image_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name = 'profile_image'
);
SET @profile_image_migration = IF(
    @profile_image_exists = 0,
    'ALTER TABLE users ADD COLUMN profile_image VARCHAR(80) NULL AFTER password_hash',
    'SELECT 1'
);
PREPARE profile_image_statement FROM @profile_image_migration;
EXECUTE profile_image_statement;
DEALLOCATE PREPARE profile_image_statement;

ALTER TABLE users
    MODIFY COLUMN account_status ENUM('pending', 'active', 'suspended', 'deleted')
    NOT NULL DEFAULT 'pending';

SET @deleted_at_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'users'
      AND column_name = 'deleted_at'
);
SET @deleted_at_migration = IF(
    @deleted_at_exists = 0,
    'ALTER TABLE users ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER created_at',
    'SELECT 1'
);
PREPARE deleted_at_statement FROM @deleted_at_migration;
EXECUTE deleted_at_statement;
DEALLOCATE PREPARE deleted_at_statement;

ALTER TABLE users
    MODIFY COLUMN role ENUM('admin', 'researcher', 'reviewer', 'adviser', 'panelist', 'coordinator')
    NOT NULL DEFAULT 'researcher';

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY password_reset_tokens_token_hash_unique (token_hash),
    KEY password_reset_tokens_user_id_index (user_id),
    CONSTRAINT password_reset_tokens_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manuscripts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    department VARCHAR(160) NOT NULL,
    status ENUM('draft', 'submitted', 'in_review', 'revision', 'completed') NOT NULL DEFAULT 'draft',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY manuscripts_owner_id_index (owner_id),
    KEY manuscripts_status_index (status),
    CONSTRAINT manuscripts_owner_id_foreign
        FOREIGN KEY (owner_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE manuscripts
    MODIFY COLUMN status ENUM('draft', 'submitted', 'in_review', 'revision', 'completed')
    NOT NULL DEFAULT 'draft';

CREATE TABLE IF NOT EXISTS research_teams (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(180) NOT NULL,
    department VARCHAR(160) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY research_teams_name_unique (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS team_members (
    team_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    member_role ENUM('student', 'adviser', 'panelist', 'coordinator') NOT NULL,
    joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (team_id, user_id),
    KEY team_members_user_id_index (user_id),
    CONSTRAINT team_members_team_id_foreign
        FOREIGN KEY (team_id) REFERENCES research_teams (id)
        ON DELETE CASCADE,
    CONSTRAINT team_members_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS team_manuscripts (
    team_id BIGINT UNSIGNED NOT NULL,
    manuscript_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (team_id, manuscript_id),
    CONSTRAINT team_manuscripts_team_id_foreign
        FOREIGN KEY (team_id) REFERENCES research_teams (id)
        ON DELETE CASCADE,
    CONSTRAINT team_manuscripts_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manuscript_panelists (
    manuscript_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (manuscript_id, user_id),
    KEY manuscript_panelists_user_id_index (user_id),
    CONSTRAINT manuscript_panelists_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_panelists_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_panelists_assigned_by_foreign
        FOREIGN KEY (assigned_by) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manuscript_collaborators (
    manuscript_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    invited_by BIGINT UNSIGNED NOT NULL,
    permission ENUM('editor', 'commenter') NOT NULL DEFAULT 'editor',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (manuscript_id, user_id),
    KEY manuscript_collaborators_user_id_index (user_id),
    CONSTRAINT manuscript_collaborators_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_collaborators_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_collaborators_invited_by_foreign
        FOREIGN KEY (invited_by) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

SET @collaborator_revoked_at_exists = (
    SELECT COUNT(*)
    FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'manuscript_collaborators'
      AND column_name = 'revoked_at'
);
SET @collaborator_revoked_at_migration = IF(
    @collaborator_revoked_at_exists = 0,
    'ALTER TABLE manuscript_collaborators ADD COLUMN revoked_at TIMESTAMP NULL DEFAULT NULL AFTER created_at',
    'SELECT 1'
);
PREPARE collaborator_revoked_at_statement FROM @collaborator_revoked_at_migration;
EXECUTE collaborator_revoked_at_statement;
DEALLOCATE PREPARE collaborator_revoked_at_statement;

CREATE TABLE IF NOT EXISTS login_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    logged_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY login_events_user_id_index (user_id),
    KEY login_events_logged_at_index (logged_at),
    CONSTRAINT login_events_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manuscript_files (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    manuscript_id BIGINT UNSIGNED NOT NULL,
    uploader_id BIGINT UNSIGNED NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(80) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    size_bytes BIGINT UNSIGNED NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY manuscript_files_stored_name_unique (stored_name),
    KEY manuscript_files_manuscript_id_index (manuscript_id),
    CONSTRAINT manuscript_files_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_files_uploader_id_foreign
        FOREIGN KEY (uploader_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manuscript_text (
    manuscript_id BIGINT UNSIGNED NOT NULL,
    body LONGTEXT NOT NULL,
    updated_by BIGINT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (manuscript_id),
    CONSTRAINT manuscript_text_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_text_updated_by_foreign
        FOREIGN KEY (updated_by) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manuscript_comments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    manuscript_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(3000) NOT NULL,
    excerpt VARCHAR(2000) NULL,
    selection_start INT UNSIGNED NULL,
    selection_end INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY manuscript_comments_manuscript_id_index (manuscript_id),
    CONSTRAINT manuscript_comments_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT manuscript_comments_author_id_foreign
        FOREIGN KEY (author_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS adviser_instructions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    manuscript_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    body VARCHAR(3000) NOT NULL,
    due_at DATE NULL,
    student_response VARCHAR(2000) NULL,
    status ENUM('open', 'addressed', 'closed') NOT NULL DEFAULT 'open',
    addressed_at TIMESTAMP NULL DEFAULT NULL,
    closed_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY adviser_instructions_manuscript_id_index (manuscript_id),
    CONSTRAINT adviser_instructions_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT adviser_instructions_author_id_foreign
        FOREIGN KEY (author_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS coordinator_validations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    manuscript_id BIGINT UNSIGNED NOT NULL,
    submitted_by BIGINT UNSIGNED NOT NULL,
    coordinator_id BIGINT UNSIGNED NULL,
    decision ENUM('pending', 'approved', 'returned') NOT NULL DEFAULT 'pending',
    notes VARCHAR(3000) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY coordinator_validations_manuscript_id_index (manuscript_id),
    CONSTRAINT coordinator_validations_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT coordinator_validations_submitted_by_foreign
        FOREIGN KEY (submitted_by) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT coordinator_validations_coordinator_id_foreign
        FOREIGN KEY (coordinator_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS panel_schedules (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    manuscript_id BIGINT UNSIGNED NOT NULL,
    scheduled_at DATETIME NOT NULL,
    venue_or_link VARCHAR(500) NOT NULL,
    agenda VARCHAR(3000) NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY panel_schedules_manuscript_id_unique (manuscript_id),
    CONSTRAINT panel_schedules_manuscript_id_foreign
        FOREIGN KEY (manuscript_id) REFERENCES manuscripts (id)
        ON DELETE CASCADE,
    CONSTRAINT panel_schedules_created_by_foreign
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO coordinator_validations (manuscript_id, submitted_by, decision, created_at)
SELECT manuscripts.id, manuscripts.owner_id, 'pending', manuscripts.updated_at
FROM manuscripts
WHERE manuscripts.status = 'submitted'
  AND NOT EXISTS (
      SELECT 1 FROM coordinator_validations
      WHERE coordinator_validations.manuscript_id = manuscripts.id
  );

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(80) NOT NULL,
    title VARCHAR(180) NOT NULL,
    message VARCHAR(500) NOT NULL,
    severity ENUM('info', 'success', 'attention') NOT NULL DEFAULT 'info',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY notifications_code_unique (code),
    KEY notifications_read_at_index (read_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(100) NOT NULL,
    title VARCHAR(180) NOT NULL,
    message VARCHAR(500) NOT NULL,
    severity ENUM('info', 'success', 'attention') NOT NULL DEFAULT 'info',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY user_notifications_user_code_unique (user_id, code),
    KEY user_notifications_read_at_index (user_id, read_at),
    CONSTRAINT user_notifications_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (name, email, password_hash, role, account_status)
VALUES (
    'NEMSU Administrator',
    'admin@gmail.com',
    '$2y$10$pBxQE2evMnM4AV/tAfpSuukcLjTKQnIuSHY00OzPcZFAhY5EibM6m',
    'admin',
    'active'
)
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO users (name, email, password_hash, role, account_status)
VALUES (
    'Cyrus',
    'cyrus@gmail.com',
    '$2y$10$CGez3bJudCGcHpiJTOSyO./J1GJuhj4vOH50SAgGGMqhGp2P3eqka',
    'researcher',
    'active'
)
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO users (name, email, password_hash, role, account_status)
VALUES (
    'Mark',
    'mark@gmail.com',
    '$2y$10$pF8aXhjRfOt1ta7AzlSvpOkMFRj/hBCVtyliP41gnOT5oWTtAjwXK',
    'adviser',
    'active'
)
ON DUPLICATE KEY UPDATE role = 'adviser';

UPDATE users
SET email = 'John@gmail.com',
    password_hash = '$2y$10$jTQpTOleNdous8iIXEy3feKDAesBzWRkiTTcPYQ4uxzsDCD7c5wh6',
    role = 'coordinator',
    account_status = 'active'
WHERE email = 'Coordinator@gmail.com';

INSERT INTO users (name, email, password_hash, role, account_status)
VALUES (
    'NEMSU Coordinator',
    'John@gmail.com',
    '$2y$10$jTQpTOleNdous8iIXEy3feKDAesBzWRkiTTcPYQ4uxzsDCD7c5wh6',
    'coordinator',
    'active'
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = 'coordinator',
    account_status = 'active';

UPDATE users
SET email = 'Miya@gmail.com',
    password_hash = '$2y$10$XiQ7Qw0E5IN6Xxv/UqgJ4uQ1/GrR4Sxn2.RpILge/1A.WI3HV8S7e',
    role = 'panelist',
    account_status = 'active'
WHERE email = 'Panelist@gmail.com';

INSERT INTO users (name, email, password_hash, role, account_status)
VALUES (
    'NEMSU Panelist',
    'Miya@gmail.com',
    '$2y$10$XiQ7Qw0E5IN6Xxv/UqgJ4uQ1/GrR4Sxn2.RpILge/1A.WI3HV8S7e',
    'panelist',
    'active'
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = 'panelist',
    account_status = 'active';

INSERT INTO users (name, email, password_hash, role, account_status)
VALUES
    ('JohnMik', 'JohnMik@gmail.com', '$2y$10$Z7h6fs4SMErVsR7j0z7KaepdjzflZDohCEJYykNyetjA324a5PY.e', 'panelist', 'active'),
    ('Lusey', 'lusey@gmail.com', '$2y$10$sP/McTIwvjDjMj84DWpYGOwQKC1n6n0cGdWFrzQIDX0mJebnVlXB2', 'panelist', 'active')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role = 'panelist',
    account_status = 'active';

INSERT INTO research_teams (name, department)
VALUES ('NEMSU Research Team Alpha', 'College of Science and Mathematics')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT IGNORE INTO team_members (team_id, user_id, member_role)
SELECT research_teams.id, users.id, 'student'
FROM research_teams
JOIN users ON users.email = 'cyrus@gmail.com'
WHERE research_teams.name = 'NEMSU Research Team Alpha';

INSERT INTO team_members (team_id, user_id, member_role)
SELECT research_teams.id, users.id, 'adviser'
FROM research_teams
JOIN users ON users.email = 'mark@gmail.com'
WHERE research_teams.name = 'NEMSU Research Team Alpha'
ON DUPLICATE KEY UPDATE member_role = VALUES(member_role);

INSERT INTO team_members (team_id, user_id, member_role)
SELECT research_teams.id, users.id, 'coordinator'
FROM research_teams
JOIN users ON users.email = 'coordinator@gmail.com'
WHERE research_teams.name = 'NEMSU Research Team Alpha'
ON DUPLICATE KEY UPDATE member_role = VALUES(member_role);

INSERT INTO team_members (team_id, user_id, member_role)
SELECT research_teams.id, users.id, 'panelist'
FROM research_teams
JOIN users ON users.email = 'panelist@gmail.com'
WHERE research_teams.name = 'NEMSU Research Team Alpha'
ON DUPLICATE KEY UPDATE member_role = VALUES(member_role);

INSERT INTO team_members (team_id, user_id, member_role)
SELECT research_teams.id, users.id, 'panelist'
FROM research_teams
JOIN users ON users.email IN ('Miya@gmail.com', 'JohnMik@gmail.com', 'lusey@gmail.com')
WHERE research_teams.name = 'NEMSU Research Team Alpha'
ON DUPLICATE KEY UPDATE member_role = VALUES(member_role);

INSERT IGNORE INTO notifications (code, title, message, severity)
VALUES
    ('welcome-admin', 'Welcome to your admin workspace', 'Your dashboard is ready. Manage researcher accounts and monitor activity from the sidebar.', 'success'),
    ('sample-records-ready', 'Sample manuscripts are ready', 'Three sample manuscript records have been added to help you explore the review workspace.', 'info');

INSERT INTO manuscripts (owner_id, title, department, status)
SELECT id, 'Community-Based Coastal Resource Management', 'College of Science and Mathematics', 'in_review'
FROM users WHERE email = 'admin@gmail.com'
AND NOT EXISTS (SELECT 1 FROM manuscripts WHERE title = 'Community-Based Coastal Resource Management');

INSERT INTO manuscripts (owner_id, title, department, status)
SELECT id, 'Digital Learning Readiness in Rural Communities', 'College of Teacher Education', 'revision'
FROM users WHERE email = 'admin@gmail.com'
AND NOT EXISTS (SELECT 1 FROM manuscripts WHERE title = 'Digital Learning Readiness in Rural Communities');

INSERT INTO manuscripts (owner_id, title, department, status)
SELECT id, 'Sustainable Livelihoods and Local Enterprise', 'College of Business and Management', 'completed'
FROM users WHERE email = 'admin@gmail.com'
AND NOT EXISTS (SELECT 1 FROM manuscripts WHERE title = 'Sustainable Livelihoods and Local Enterprise');

INSERT INTO manuscripts (owner_id, title, department, status)
SELECT users.id, 'Coastal Resource Management and Community Livelihoods', 'College of Science and Mathematics', 'in_review'
FROM users
WHERE users.email = 'cyrus@gmail.com'
AND NOT EXISTS (
    SELECT 1 FROM manuscripts
    WHERE owner_id = users.id AND title = 'Coastal Resource Management and Community Livelihoods'
);

INSERT IGNORE INTO team_manuscripts (team_id, manuscript_id)
SELECT research_teams.id, manuscripts.id
FROM research_teams
JOIN manuscripts ON manuscripts.title = 'Coastal Resource Management and Community Livelihoods'
JOIN users ON users.id = manuscripts.owner_id AND users.email = 'cyrus@gmail.com'
WHERE research_teams.name = 'NEMSU Research Team Alpha';

INSERT INTO manuscript_text (manuscript_id, body, updated_by)
SELECT manuscripts.id,
       'Coastal communities depend on healthy marine ecosystems for food security and livelihoods. This study examines how community-based resource management can strengthen local stewardship while supporting sustainable income. Findings highlight the importance of inclusive decision-making, accessible training, and consistent support for local organizations.',
       users.id
FROM manuscripts
JOIN users ON users.id = manuscripts.owner_id
WHERE users.email = 'cyrus@gmail.com'
  AND manuscripts.title = 'Coastal Resource Management and Community Livelihoods'
  AND NOT EXISTS (
      SELECT 1 FROM manuscript_text WHERE manuscript_id = manuscripts.id
  );

INSERT IGNORE INTO user_notifications (user_id, code, title, message, severity)
SELECT users.id, 'researcher-welcome', 'Welcome to your research workspace',
       'Your team workspace is ready. Upload a manuscript, add its text for anchored feedback, and invite your review team.',
       'success'
FROM users
WHERE users.email = 'cyrus@gmail.com';

INSERT IGNORE INTO user_notifications (user_id, code, title, message, severity)
SELECT users.id, 'adviser-welcome', 'Welcome to your adviser workspace',
       'You are assigned to NEMSU Research Team Alpha. Open Review manuscripts to read papers and give revision feedback.',
       'success'
FROM users
WHERE users.email = 'mark@gmail.com';
