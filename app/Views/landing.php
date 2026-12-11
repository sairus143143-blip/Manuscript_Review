<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en" class="landing-scrollbar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f8f6">
    <meta name="description" content="<?= htmlspecialchars($page['description'], ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars($page['assetBase'], ENT_QUOTES, 'UTF-8') ?>/css/styles.css?v=<?= htmlspecialchars($page['assetVersion'], ENT_QUOTES, 'UTF-8') ?>">
    <script src="<?= htmlspecialchars($page['assetBase'], ENT_QUOTES, 'UTF-8') ?>/vendor/mammoth/mammoth.browser.min.js?v=1.9.0" defer></script>
    <script data-app-script src="<?= htmlspecialchars($page['assetBase'], ENT_QUOTES, 'UTF-8') ?>/js/app.js?v=<?= htmlspecialchars($page['assetVersion'], ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
    <div id="public-site">
        <header class="site-header">
            <a class="brand" href="index.php" aria-label="NEMSU Manuscript Review home">
                <span class="brand-mark" aria-hidden="true">N</span>
                <span class="brand-copy"><strong>NEMSU</strong><span>RESEARCH REVIEW</span></span>
            </a>
            <nav class="header-nav" aria-label="Main navigation">
                <a href="index.php" data-scroll-target="how-it-works">How it works</a>
                <a href="index.php" data-scroll-target="workspace">Workspace</a>
            </nav>
            <div class="header-actions">
                <button class="button button-quiet" type="button" data-open-auth="login">Log in</button>
                <button class="button button-dark" type="button" data-open-auth="register">Create account</button>
                <div class="signed-in" id="signed-in" hidden>
                    <span class="signed-in-name" id="signed-in-name"></span>
                    <button class="button button-quiet" id="logout-button" type="button">Log out</button>
                </div>
            </div>
        </header>

        <main>
            <section class="hero" id="workspace">
            <div class="hero-copy">
                <div class="eyebrow"><span class="eyebrow-dot"></span> NORTHEASTERN MINDANAO STATE UNIVERSITY</div>
                <h1>Better research,<br><span>one revision at a time.</span></h1>
                <p class="hero-description">A shared space to review research manuscripts, give clear feedback, and keep every revision moving forward.</p>
                <div class="hero-actions">
                    <button class="button button-dark button-large" type="button" data-open-auth="register">Get started <span aria-hidden="true">↗</span></button>
                    <a class="text-link" href="index.php" data-scroll-target="how-it-works">Explore the workspace <span aria-hidden="true">↓</span></a>
                </div>
                <div class="hero-note"><span class="note-check" aria-hidden="true">✓</span> Built for NEMSU researchers, advisers, and reviewers</div>
            </div>

            <div class="preview-wrap">
                <div class="hero-illustration" role="img" aria-label="A floating manuscript page with highlighted panel feedback and revision tracking">
                    <div class="illustration-orbit" aria-hidden="true"></div>
                    <div class="illustration-paper illustration-paper-back" aria-hidden="true">
                        <span class="paper-back-mark"></span>
                        <span class="paper-back-line"></span>
                        <span class="paper-back-line paper-back-line-short"></span>
                        <span class="paper-back-line"></span>
                    </div>
                    <div class="illustration-paper illustration-paper-main" aria-hidden="true">
                        <div class="paper-brand"><span>N</span><strong>RESEARCH MANUSCRIPT</strong></div>
                        <div class="paper-title-lines"><span></span><span></span></div>
                        <div class="paper-meta-lines"><span></span><span></span></div>
                        <div class="paper-copy-lines">
                            <span></span><span></span><span></span>
                            <span class="paper-highlight"></span>
                            <span></span><span></span><span class="paper-copy-short"></span>
                        </div>
                        <div class="paper-review-mark"><span>✓</span> Feedback saved</div>
                    </div>
                    <div class="illustration-comment-card" aria-hidden="true">
                        <span class="comment-card-icon">✎</span>
                        <span class="comment-card-copy"><small>PANEL FEEDBACK</small><strong>Clarify this finding</strong><span>Linked to highlighted text</span></span>
                    </div>
                    <div class="illustration-status-card" aria-hidden="true">
                        <span class="status-card-icon">↗</span>
                        <span><small>REVISION TRACKING</small><strong>Progress saved</strong></span>
                    </div>
                    <span class="illustration-spark illustration-spark-one" aria-hidden="true">✦</span>
                    <span class="illustration-spark illustration-spark-two" aria-hidden="true">✳</span>
                </div>
                <div class="preview-caption"><span class="caption-icon" aria-hidden="true">✳</span> Everything in one clear view</div>
            </div>
            </section>

            <section class="trust-strip" aria-label="Platform benefits">
            <span>DESIGNED FOR RESEARCH TEAMS</span>
            <div><span class="trust-icon" aria-hidden="true">◎</span> One organized workspace</div>
            <div><span class="trust-icon" aria-hidden="true">↗</span> Clear review progress</div>
            <div><span class="trust-icon" aria-hidden="true">⌁</span> Feedback that stays together</div>
            </section>

            <section class="how-section" id="how-it-works">
            <div class="section-intro">
                <div class="eyebrow">A SIMPLER REVIEW PROCESS</div>
                <h2>From first draft to final approval.</h2>
                <p>Keep the work organized and the next step easy to find.</p>
            </div>
            <div class="steps-grid">
                <article class="step-card">
                    <span class="step-number">01</span>
                    <span class="step-icon" aria-hidden="true">↥</span>
                    <h3>Submit your manuscript</h3>
                    <p>Get adviser instructions, make revisions, then submit the paper for coordinator validation.</p>
                </article>
                <article class="step-card">
                    <span class="step-number">02</span>
                    <span class="step-icon" aria-hidden="true">✎</span>
                    <h3>Receive focused feedback</h3>
                    <p>The coordinator validates the paper and schedules panel review before panelists get access.</p>
                </article>
                <article class="step-card">
                    <span class="step-number">03</span>
                    <span class="step-icon" aria-hidden="true">✓</span>
                    <h3>Track every revision</h3>
                    <p>Follow adviser tasks, coordinator decisions, and your scheduled panel review.</p>
                </article>
            </div>
            </section>
        </main>

        <span class="visually-hidden" id="sync-label" role="status" aria-live="polite"></span>

        <footer class="site-footer">
            <a class="brand footer-brand" href="index.php" aria-label="NEMSU Manuscript Review home">
                <span class="brand-mark" aria-hidden="true">N</span>
                <span class="brand-copy"><strong>NEMSU</strong><span>RESEARCH REVIEW</span></span>
            </a>
            <span>A clearer path for every research manuscript.</span>
            <span>© <span id="current-year"></span> NEMSU Research Review</span>
        </footer>
    </div>

    <section class="admin-app" id="admin-app" aria-label="Administrator workspace" hidden>
        <aside class="admin-sidebar auto-hide-scrollbar" id="admin-sidebar">
            <button class="sidebar-close-toggle" id="admin-sidebar-close" type="button" aria-label="Close navigation" aria-controls="admin-sidebar">×</button>
            <a class="brand admin-brand" href="index.php" aria-label="NEMSU administrator dashboard">
                <span class="brand-mark" aria-hidden="true">N</span>
                <span class="brand-copy"><strong>NEMSU</strong><span>ADMIN WORKSPACE</span></span>
            </a>
            <div class="sidebar-section-label">WORKSPACE</div>
            <nav class="admin-nav" aria-label="Administrator navigation">
                <button class="admin-nav-item is-active" type="button" data-admin-view="dashboard">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><rect x="2.5" y="2.5" width="6" height="6" rx="1"></rect><rect x="11.5" y="2.5" width="6" height="6" rx="1"></rect><rect x="2.5" y="11.5" width="6" height="6" rx="1"></rect><rect x="11.5" y="11.5" width="6" height="6" rx="1"></rect></svg><span>Dashboard</span>
                </button>
                <button class="admin-nav-item" type="button" data-admin-view="manuscripts">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5h7l4 4v11H5z"></path><path d="M12 2.5v4h4M8 11h5M8 14h5"></path></svg><span>Manuscripts</span>
                    <span class="nav-count" id="manuscripts-nav-count" hidden>0</span>
                </button>
                <button class="admin-nav-item" type="button" data-admin-view="users">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="7" cy="6" r="3"></circle><path d="M1.8 17v-1.2A4.8 4.8 0 0 1 6.6 11h.8a4.8 4.8 0 0 1 4.8 4.8V17"></path><path d="M13 3.4a3 3 0 0 1 0 5.2M14 11.2a4.8 4.8 0 0 1 4.2 4.7V17"></path></svg><span>Users</span>
                    <span class="nav-count" id="users-nav-count" hidden>0</span>
                </button>
                <button class="admin-nav-item" type="button" data-admin-view="logins">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M2.5 16.5h15"></path><path d="M5 14V9"></path><path d="M10 14V5"></path><path d="M15 14V7"></path><path d="m12.2 4.2 2.8 2.8 2.3-2.3"></path></svg><span>System logins</span>
                </button>
                <button class="admin-nav-item" type="button" data-admin-view="notifications">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M15.5 7.8a5.5 5.5 0 0 0-11 0c0 6-2 6-2 7.5h15c0-1.5-2-1.5-2-7.5Z"></path><path d="M8 17.2a2.1 2.1 0 0 0 4 0"></path></svg><span>Notifications</span>
                    <span class="nav-count" id="notifications-nav-count" hidden>0</span>
                </button>
            </nav>
            <div class="sidebar-section-label sidebar-account-label">ACCOUNT</div>
            <nav class="admin-nav" aria-label="Account navigation">
                <button class="admin-nav-item" type="button" data-admin-view="profile">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="7.5"></circle><circle cx="10" cy="7.5" r="2.4"></circle><path d="M5.7 15.7a4.7 4.7 0 0 1 8.6 0"></path></svg><span>My profile</span>
                </button>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-user">
                    <span class="sidebar-avatar" id="admin-avatar">N</span>
                    <span class="sidebar-user-copy"><strong id="sidebar-user-name">Administrator</strong><span id="sidebar-user-email"></span></span>
                </div>
                <button class="sidebar-logout" type="button" id="admin-logout">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M8 3H4.5A1.5 1.5 0 0 0 3 4.5v11A1.5 1.5 0 0 0 4.5 17H8"></path><path d="M11 6l4 4-4 4M15 10H7"></path></svg> Log out
                </button>
            </div>
        </aside>
        <button class="sidebar-backdrop" id="sidebar-backdrop" type="button" aria-label="Close navigation" hidden></button>
        <div class="admin-main">
            <header class="admin-topbar">
                <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false">☰</button>
                <div><span class="admin-topbar-kicker">NEMSU RESEARCH REVIEW</span><span class="admin-topbar-title" id="admin-page-title">Dashboard</span></div>
                <span class="admin-topbar-date" id="admin-current-date"></span>
            </header>
            <main class="admin-content" id="admin-content" aria-live="polite"></main>
        </div>
    </section>

    <section class="admin-app" id="researcher-app" aria-label="Research workspace" hidden>
        <aside class="admin-sidebar auto-hide-scrollbar" id="researcher-sidebar">
            <button class="sidebar-close-toggle" id="researcher-sidebar-close" type="button" aria-label="Close navigation" aria-controls="researcher-sidebar">×</button>
            <a class="brand admin-brand" href="index.php" aria-label="NEMSU research workspace">
                <span class="brand-mark" aria-hidden="true">N</span>
                <span class="brand-copy"><strong>NEMSU</strong><span>RESEARCH WORKSPACE</span></span>
            </a>
            <div class="sidebar-section-label">MY WORKSPACE</div>
            <nav class="admin-nav" aria-label="Research workspace navigation">
                <button class="admin-nav-item is-active" type="button" data-researcher-view="dashboard">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><rect x="2.5" y="2.5" width="6" height="6" rx="1"></rect><rect x="11.5" y="2.5" width="6" height="6" rx="1"></rect><rect x="2.5" y="11.5" width="6" height="6" rx="1"></rect><rect x="11.5" y="11.5" width="6" height="6" rx="1"></rect></svg><span>Dashboard</span>
                </button>
                <button class="admin-nav-item" type="button" data-researcher-view="manuscripts">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5h7l4 4v11H5z"></path><path d="M12 2.5v4h4M8 11h5M8 14h5"></path></svg><span id="researcher-manuscripts-label">Manuscripts</span>
                </button>
                <button class="admin-nav-item" type="button" data-researcher-view="notifications">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M15.5 7.8a5.5 5.5 0 0 0-11 0c0 6-2 6-2 7.5h15c0-1.5-2-1.5-2-7.5Z"></path><path d="M8 17.2a2.1 2.1 0 0 0 4 0"></path></svg><span>Notifications</span>
                    <span class="nav-count" id="researcher-notification-count" hidden>0</span>
                </button>
            </nav>
            <div class="sidebar-section-label" id="researcher-support-label" hidden>MY RESEARCH TEAM</div>
            <nav class="admin-nav" id="researcher-support-navigation" aria-label="Research support and teammates" hidden>
                <button class="admin-nav-item" type="button" data-researcher-view="adviser">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="6" r="3"></circle><path d="M3.5 17v-1.4A5.1 5.1 0 0 1 8.6 10.5h2.8a5.1 5.1 0 0 1 5.1 5.1V17"></path></svg><span>Your Adviser</span>
                </button>
                <button class="admin-nav-item" type="button" data-researcher-view="panelist">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><path d="M4 3.5h12v13H4z"></path><path d="M7 7h6M7 10h6M7 13h3"></path><path d="m13.5 14 1.3 1.3 2.7-3"></path></svg><span>Your Panelists</span>
                </button>
                <button class="admin-nav-item" type="button" data-researcher-view="coordinator">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="6" r="3"></circle><path d="M3.5 17v-1.4A5.1 5.1 0 0 1 8.6 10.5h2.8a5.1 5.1 0 0 1 5.1 5.1V17"></path><path d="M15 3h3v3"></path></svg><span>Your Research Coordinator</span>
                </button>
                <button class="admin-nav-item" type="button" data-researcher-view="team">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="7" cy="6" r="3"></circle><path d="M1.8 17v-1.2A4.8 4.8 0 0 1 6.6 11h.8a4.8 4.8 0 0 1 4.8 4.8V17"></path><path d="M13 3.4a3 3 0 0 1 0 5.2M14 11.2a4.8 4.8 0 0 1 4.2 4.7V17"></path></svg><span>Your Team</span>
                </button>
            </nav>
            <div class="sidebar-section-label" id="researcher-review-teams-label" hidden>MY REVIEW TEAMS</div>
            <nav class="admin-nav" id="researcher-review-teams-navigation" aria-label="Assigned review teams" hidden>
                <button class="admin-nav-item researcher-review-teams-link" type="button" data-researcher-view="teams">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="7" cy="6" r="3"></circle><path d="M1.8 17v-1.2A4.8 4.8 0 0 1 6.6 11h.8a4.8 4.8 0 0 1 4.8 4.8V17"></path><path d="M13 3.4a3 3 0 0 1 0 5.2M14 11.2a4.8 4.8 0 0 1 4.2 4.7V17"></path></svg><span>My assigned teams</span>
                </button>
            </nav>
            <div class="sidebar-section-label sidebar-account-label">ACCOUNT</div>
            <nav class="admin-nav" aria-label="Research account navigation">
                <button class="admin-nav-item" type="button" data-researcher-view="profile">
                    <svg class="admin-nav-icon" viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="7.5"></circle><circle cx="10" cy="7.5" r="2.4"></circle><path d="M5.7 15.7a4.7 4.7 0 0 1 8.6 0"></path></svg><span>My profile</span>
                </button>
            </nav>
            <div class="sidebar-bottom">
                <div class="sidebar-user">
                    <span class="sidebar-avatar" id="researcher-avatar">C</span>
                    <span class="sidebar-user-copy"><strong id="researcher-user-name">Researcher</strong><span id="researcher-user-email"></span></span>
                </div>
                <button class="sidebar-logout" type="button" id="researcher-logout">
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M8 3H4.5A1.5 1.5 0 0 0 3 4.5v11A1.5 1.5 0 0 0 4.5 17H8"></path><path d="M11 6l4 4-4 4M15 10H7"></path></svg> Log out
                </button>
            </div>
        </aside>
        <button class="sidebar-backdrop" id="researcher-sidebar-backdrop" type="button" aria-label="Close navigation" hidden></button>
        <div class="admin-main">
            <header class="admin-topbar">
                <button class="sidebar-toggle" id="researcher-sidebar-toggle" type="button" aria-label="Open navigation" aria-controls="researcher-sidebar" aria-expanded="false">☰</button>
                <div><span class="admin-topbar-kicker">NEMSU RESEARCH REVIEW</span><span class="admin-topbar-title" id="researcher-page-title">Dashboard</span></div>
                <span class="admin-topbar-date" id="researcher-current-date"></span>
            </header>
            <main class="admin-content" id="researcher-content" aria-live="polite"></main>
        </div>
        <div class="student-assistant" id="student-assistant" hidden>
            <section class="assistant-panel" id="assistant-panel" aria-labelledby="assistant-title" hidden>
                <header class="assistant-header">
                    <span class="assistant-avatar" aria-hidden="true">✦</span>
                    <div><h2 id="assistant-title">AI research assistant</h2><p>Workspace help and comment explanations</p></div>
                    <button class="assistant-close" type="button" aria-label="Close AI research assistant">×</button>
                </header>
                <div class="assistant-chat-body" id="assistant-chat-body">
                    <div class="assistant-messages" id="assistant-messages" role="log" aria-live="polite" aria-relevant="additions">
                        <div class="assistant-message assistant-message-bot">Hi! I can check your workspace, explain adviser comments and research terms, and suggest practical corrections with local Ollama.</div>
                    </div>
                    <div class="assistant-suggestions" aria-label="Suggested questions">
                        <button type="button" data-assistant-prompt="What should I do next?">What’s next?</button>
                        <button type="button" data-assistant-prompt="Do I have any updates or notifications?">My updates</button>
                        <button type="button" data-assistant-prompt="Who is my adviser?">My adviser</button>
                        <button type="button" data-assistant-prompt="What needs revision or feedback?">Revisions</button>
                        <button type="button" data-assistant-prompt="Explain my adviser's latest feedback in plain language and suggest practical next steps.">Explain feedback</button>
                        <button type="button" data-assistant-template="Explain this research term in plain language and give a brief example: ">Explain a term</button>
                        <button type="button" data-assistant-prompt="Who are my panelists?">My panelists</button>
                        <button type="button" data-assistant-prompt="Do I have an upcoming panel schedule?">Panel schedule</button>
                    </div>
                    <button class="assistant-guide-toggle" id="assistant-guide-toggle" type="button" aria-controls="assistant-guide" aria-expanded="false">Research Help Guide</button>
                    <aside class="assistant-guide" id="assistant-guide" aria-labelledby="assistant-guide-title" hidden>
                        <h3 id="assistant-guide-title">Research Help Guide</h3>
                        <p>Use this guide if Ollama is unavailable, or as a checklist before asking your adviser for clarification.</p>
                        <ol>
                            <li><strong>Find the action.</strong> Look for words such as clarify, justify, compare, define, or cite. They describe what to change.</li>
                            <li><strong>Locate the issue.</strong> Identify the sentence, section, claim, or evidence the comment refers to.</li>
                            <li><strong>Check unfamiliar terms.</strong> Use the meaning that fits your subject and the comment’s context; ask your adviser if more than one meaning is possible.</li>
                            <li><strong>Plan a correction.</strong> Make the requested change, support claims with evidence and sources, then check that the revision answers the comment.</li>
                            <li><strong>Confirm uncertainty.</strong> If a comment is unclear or conflicts with another instruction, ask your adviser what outcome they expect before making a major change.</li>
                        </ol>
                        <p>AI suggestions are a starting point, not an adviser’s decision. Verify facts, citations, and department requirements yourself.</p>
                    </aside>
                    <form class="assistant-form" id="assistant-form">
                        <label class="visually-hidden" for="assistant-input">Ask about your research workspace</label>
                        <input id="assistant-input" name="message" type="text" maxlength="500" placeholder="Ask about your research…" autocomplete="off" required>
                        <button type="submit" aria-label="Send message">Send</button>
                    </form>
                    <p class="assistant-disclaimer">Your question and relevant workspace records may be processed by Ollama on this computer; nothing is sent to an external AI provider.</p>
                </div>
            </section>
            <button class="assistant-toggle" id="assistant-toggle" type="button" aria-controls="assistant-panel" aria-expanded="false" aria-label="Open AI research assistant">
                <span aria-hidden="true">✦</span><span>AI assistant</span>
            </button>
        </div>
    </section>

    <dialog class="auth-dialog" id="auth-dialog" aria-labelledby="dialog-title">
        <div class="dialog-shell">
            <button class="dialog-close" type="button" aria-label="Close dialog" data-close-auth>×</button>
            <div class="dialog-brand">
                <span class="brand-mark" aria-hidden="true">N</span>
                <span>NEMSU RESEARCH REVIEW</span>
            </div>
            <div class="auth-heading">
                <div class="eyebrow" id="dialog-eyebrow">WELCOME BACK</div>
                <h2 id="dialog-title">Log in to your workspace</h2>
                <p id="dialog-description">Pick up where your research team left off.</p>
            </div>
            <div class="auth-tabs" role="tablist" aria-label="Account options">
                <button type="button" class="auth-tab is-active" role="tab" aria-selected="true" data-auth-tab="login">Log in</button>
                <button type="button" class="auth-tab" role="tab" aria-selected="false" data-auth-tab="register">Create account</button>
            </div>
            <div class="form-message" id="form-message" role="alert" hidden></div>
            <form id="login-form" class="auth-form" autocomplete="on">
                <label for="login-email">Email address</label>
                <input id="login-email" name="email" type="email" autocomplete="username" placeholder="you@university.edu" required>
                <label for="login-password">Password</label>
                <input id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                <button class="forgot-password-link" id="forgot-password-button" type="button">Forgot password?</button>
                <button class="button button-dark button-submit" type="submit"><span>Log in</span><span aria-hidden="true">→</span></button>
            </form>
            <form id="register-form" class="auth-form" autocomplete="on" hidden>
                <label for="register-name">Full name</label>
                <input id="register-name" name="name" type="text" autocomplete="name" placeholder="Your full name" minlength="2" maxlength="120" required>
                <label for="register-email">Email address</label>
                <input id="register-email" name="email" type="email" autocomplete="email" placeholder="you@university.edu" required>
                <label for="register-password">Password <span class="label-hint">At least 8 characters</span></label>
                <input id="register-password" name="password" type="password" autocomplete="new-password" placeholder="Create a password" minlength="8" required>
                <button class="button button-dark button-submit" type="submit"><span>Create account</span><span aria-hidden="true">→</span></button>
            </form>
            <form id="forgot-password-form" class="auth-form" autocomplete="on" hidden>
                <label for="forgot-password-email">Email address</label>
                <input id="forgot-password-email" name="email" type="email" autocomplete="email" placeholder="you@university.edu" required>
                <button class="forgot-password-link" id="back-to-login-button" type="button">Back to log in</button>
                <button class="button button-dark button-submit" type="submit"><span>Send reset link</span><span aria-hidden="true">→</span></button>
            </form>
            <form id="reset-password-form" class="auth-form" autocomplete="off" hidden>
                <label for="reset-password-new">New password <span class="label-hint">At least 8 characters</span></label>
                <input id="reset-password-new" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="200" required>
                <label for="reset-password-confirm">Confirm password</label>
                <input id="reset-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="200" required>
                <button class="button button-dark button-submit" type="submit"><span>Create new password</span><span aria-hidden="true">→</span></button>
            </form>
            <p class="privacy-note"><span aria-hidden="true">◈</span> Your account information is kept private and secure.</p>
        </div>
    </dialog>
</body>
</html>
