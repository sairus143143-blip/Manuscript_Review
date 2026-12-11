const authDialog = document.querySelector("#auth-dialog");
const loginForm = document.querySelector("#login-form");
const registerForm = document.querySelector("#register-form");
const forgotPasswordForm = document.querySelector("#forgot-password-form");
const resetPasswordForm = document.querySelector("#reset-password-form");
const formMessage = document.querySelector("#form-message");
const signedIn = document.querySelector("#signed-in");
const signedInName = document.querySelector("#signed-in-name");
const publicSite = document.querySelector("#public-site");
const adminApp = document.querySelector("#admin-app");
const adminContent = document.querySelector("#admin-content");
const researcherApp = document.querySelector("#researcher-app");
const researcherContent = document.querySelector("#researcher-content");
const studentAssistant = document.querySelector("#student-assistant");
const assistantPanel = document.querySelector("#assistant-panel");
const assistantToggle = document.querySelector("#assistant-toggle");
const assistantChatBody = document.querySelector("#assistant-chat-body");
const assistantMessages = document.querySelector("#assistant-messages");
const assistantForm = document.querySelector("#assistant-form");
const assistantInput = document.querySelector("#assistant-input");
const assistantGuideToggle = document.querySelector("#assistant-guide-toggle");
const assistantGuide = document.querySelector("#assistant-guide");
const syncLabel = document.querySelector("#sync-label");
const assetBase = new URL("../", document.querySelector("[data-app-script]").src).toString();
let csrfToken = "";
let currentUser = null;
let currentAdminView = "dashboard";
let currentResearcherView = "dashboard";
let currentResearcherTeams = [];
let currentManuscript = null;
let currentManuscriptSelection = null;
let pdfJsModulePromise = null;
let assistantUserId = null;
let assistantRequestPending = false;
const resetToken = new URLSearchParams(window.location.search).get("reset_token") || "";
const scrollIndicatorTimers = new WeakMap();

const appEntryPath = new URL("index.php", window.location.href).pathname;
if (window.location.pathname !== appEntryPath || window.location.search || window.location.hash) {
    window.history.replaceState(window.history.state, "", appEntryPath);
}

document.querySelector("#current-year").textContent = new Date().getFullYear();
document.querySelector("#admin-current-date").textContent = new Intl.DateTimeFormat(undefined, {
    weekday: "short",
    month: "long",
    day: "numeric",
}).format(new Date());
document.querySelector("#researcher-current-date").textContent = document.querySelector("#admin-current-date").textContent;

function showMessage(message, isError = true) {
    formMessage.textContent = message;
    formMessage.hidden = !message;
    formMessage.classList.toggle("is-success", !isError);
}

function readableError(error) {
    if (error instanceof TypeError && error.message.toLowerCase().includes("fetch")) {
        return "We couldn’t reach the app server. Make sure Laragon is running, then try again.";
    }
    return error.message || "Something went wrong. Please try again.";
}

function capturePageScroll() {
    return { left: window.scrollX, top: window.scrollY };
}

function restorePageScroll(position) {
    requestAnimationFrame(() => requestAnimationFrame(() => {
        window.scrollTo({ ...position, behavior: "instant" });
    }));
}

function showScrollIndicator(element) {
    element.classList.add("is-scrolling");
    const previousTimer = scrollIndicatorTimers.get(element);
    if (previousTimer !== undefined) window.clearTimeout(previousTimer);
    scrollIndicatorTimers.set(element, window.setTimeout(() => {
        element.classList.remove("is-scrolling");
        scrollIndicatorTimers.delete(element);
    }, 850));
}

window.addEventListener("scroll", () => showScrollIndicator(document.documentElement), { passive: true });
document.addEventListener("scroll", (event) => {
    const target = event.target;
    if (target instanceof HTMLElement && target.matches(".auto-hide-scrollbar, .comment-quote-scroll")) {
        showScrollIndicator(target);
    }
}, true);

function setAuthMode(mode) {
    const isRegister = mode === "register";
    const isForgot = mode === "forgot";
    const isReset = mode === "reset";
    loginForm.hidden = isRegister || isForgot || isReset;
    registerForm.hidden = !isRegister;
    forgotPasswordForm.hidden = !isForgot;
    resetPasswordForm.hidden = !isReset;
    document.querySelector(".auth-tabs").hidden = isForgot || isReset;
    document.querySelectorAll("[data-auth-tab]").forEach((tab) => {
        const selected = tab.dataset.authTab === mode;
        tab.classList.toggle("is-active", selected);
        tab.setAttribute("aria-selected", String(selected));
    });
    document.querySelector("#dialog-eyebrow").textContent = isRegister
        ? "JOIN YOUR RESEARCH TEAM"
        : isForgot
            ? "ACCOUNT RECOVERY"
            : isReset
                ? "CREATE A NEW PASSWORD"
                : "WELCOME BACK";
    document.querySelector("#dialog-title").textContent = isRegister
        ? "Create your account"
        : isForgot
            ? "Reset your password"
            : isReset
                ? "Create new password"
                : "Log in to your workspace";
    document.querySelector("#dialog-description").textContent = isRegister
        ? "New accounts must be approved by an administrator before signing in."
        : isForgot
            ? "Enter your email and we will send you a secure reset link."
            : isReset
                ? "Choose a strong password to replace the old one."
                : "Pick up where your research team left off.";
    showMessage("");
}

function setBusy(form, busy) {
    const button = form.querySelector('button[type="submit"]');
    button.disabled = busy;
    const label = button.querySelector("span");
    if (label) {
        label.textContent = busy
            ? "Please wait…"
            : form === loginForm
                ? "Log in"
                : form === registerForm
                    ? "Create account"
                    : form === forgotPasswordForm
                        ? "Send reset link"
                        : "Create new password";
    }
}

async function requestApi(action, options = {}) {
    const query = options.query ? `&${new URLSearchParams(options.query).toString()}` : "";
    const isFormData = options.body instanceof FormData;
    const { query: ignoredQuery, ...fetchOptions } = options;
    const response = await fetch(`api.php?action=${encodeURIComponent(action)}${query}`, {
        credentials: "same-origin",
        headers: {
            ...(isFormData ? {} : { "Content-Type": "application/json" }),
            ...(options.body ? { "X-CSRF-Token": csrfToken } : {}),
        },
        ...fetchOptions,
    });
    const result = await response.json();
    if (!response.ok) {
        throw new Error(result.error || "Something went wrong. Please try again.");
    }
    return result;
}

async function extractDocumentText(fileName, data) {
    const extension = String(fileName).split(".").pop().toLowerCase();
    const arrayBuffer = data instanceof ArrayBuffer ? data : await data.arrayBuffer();
    let text = "";

    if (extension === "docx") {
        if (!window.mammoth?.extractRawText) {
            throw new Error("The Word preview library could not be loaded. Refresh the page and try again.");
        }
        const result = await window.mammoth.extractRawText({ arrayBuffer });
        text = String(result.value || "").trim();
    } else if (extension === "pdf") {
        try {
            pdfJsModulePromise ||= import(new URL("vendor/pdfjs/pdf.min.js", assetBase).href);
        } catch {
            pdfJsModulePromise = null;
            throw new Error("The PDF text reader could not be loaded. Refresh the page and try again.");
        }
        let pdfjs;
        try {
            pdfjs = await pdfJsModulePromise;
        } catch {
            pdfJsModulePromise = null;
            throw new Error("The PDF text reader could not be loaded. Refresh the page and try again.");
        }
        const pdfAssetBase = new URL("vendor/pdfjs/", assetBase).toString();
        pdfjs.GlobalWorkerOptions.workerSrc = `${pdfAssetBase}pdf.worker.min.js`;
        const loadingTask = pdfjs.getDocument({
            data: new Uint8Array(arrayBuffer),
            cMapUrl: `${pdfAssetBase}cmaps/`,
            cMapPacked: true,
            standardFontDataUrl: `${pdfAssetBase}standard_fonts/`,
        });
        const pdf = await loadingTask.promise;
        const pages = [];
        let extractedLength = 0;
        try {
            for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
                const page = await pdf.getPage(pageNumber);
                const content = await page.getTextContent();
                const pageText = content.items
                    .filter((item) => typeof item.str === "string")
                    .map((item) => `${item.str}${item.hasEOL ? "\n" : " "}`)
                    .join("")
                    .replace(/[ \t]+\n/g, "\n")
                    .replace(/[ \t]{2,}/g, " ")
                    .trim();
                if (pageText) {
                    const section = `Page ${pageNumber}\n${pageText}`;
                    extractedLength += section.length + (pages.length ? 2 : 0);
                    if (extractedLength > 250000) {
                        throw new Error("This paper has more than 250,000 characters of selectable text. Paste a shorter review excerpt instead.");
                    }
                    pages.push(section);
                }
            }
        } finally {
            await pdf.destroy();
        }
        text = pages.join("\n\n").trim();
    } else if (extension === "doc") {
        return "";
    } else {
        throw new Error("In-app review supports PDF and DOCX text. For older DOC files, convert to PDF/DOCX or paste the paper text.");
    }

    if (!text) {
        throw new Error("No selectable text was found in this file. It may be a scanned PDF; paste the paper text to enable comments and highlights.");
    }
    if (text.length > 250000) {
        throw new Error("This paper has more than 250,000 characters. Paste a shorter review excerpt instead.");
    }
    return text;
}

async function fetchDocumentText(file) {
    const response = await fetch(`api.php?action=download-file&file_id=${encodeURIComponent(file.id)}`, {
        credentials: "same-origin",
    });
    if (!response.ok) {
        let errorMessage = "The uploaded file could not be opened for review.";
        try {
            const result = await response.json();
            errorMessage = result.error || errorMessage;
        } catch {
            // Keep the readable file-access error when the server does not return JSON.
        }
        throw new Error(errorMessage);
    }
    return extractDocumentText(file.original_name, await response.arrayBuffer());
}

function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, (character) => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
    })[character]);
}

function formatDate(value) {
    if (!value) return "—";
    const date = new Date(String(value).replace(" ", "T"));
    return Number.isNaN(date.getTime())
        ? String(value)
        : new Intl.DateTimeFormat(undefined, { dateStyle: "medium", timeStyle: "short" }).format(date);
}

function tableMarkup(headers, rows, emptyMessage) {
    if (!rows.length) return `<div class="admin-empty">${escapeHtml(emptyMessage)}</div>`;
    return `<div class="admin-table-wrap"><table class="admin-table"><thead><tr>${headers.map((header) => `<th scope="col">${escapeHtml(header)}</th>`).join("")}</tr></thead><tbody>${rows.join("")}</tbody></table></div>`;
}

function renderDashboard(data) {
    const stats = data.stats;
    document.querySelector("#users-nav-count").textContent = stats.total_users;
    document.querySelector("#users-nav-count").hidden = false;
    document.querySelector("#manuscripts-nav-count").textContent = stats.total_manuscripts;
    document.querySelector("#manuscripts-nav-count").hidden = Number(stats.total_manuscripts) === 0;
    document.querySelector("#notifications-nav-count").textContent = stats.unread_notifications;
    document.querySelector("#notifications-nav-count").hidden = Number(stats.unread_notifications) === 0;
    const recentUsers = data.recentUsers.map((user) => `
        <tr><td><strong>${escapeHtml(user.name)}</strong></td><td>${escapeHtml(user.email)}</td>
        <td><span class="role-badge">${escapeHtml(user.role)}</span></td><td>${escapeHtml(formatDate(user.created_at))}</td></tr>`);
    const recentLogins = data.recentLogins.map((event) => `
        <tr><td><strong>${escapeHtml(event.name)}</strong></td><td>${escapeHtml(event.email)}</td>
        <td>${escapeHtml(formatDate(event.logged_at))}</td></tr>`);

    adminContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">OVERVIEW</p><h1>Welcome back, ${escapeHtml(currentUser.name.split(" ")[0])}</h1><p>Here’s what’s happening across your research review system.</p></div></div>
        <div class="stat-grid">
            <article class="stat-card"><span class="stat-icon stat-icon-green">♙</span><span class="stat-label">Total users</span><strong>${escapeHtml(stats.total_users)}</strong><span class="stat-note">${escapeHtml(stats.pending_accounts)} awaiting account approval</span></article>
            <article class="stat-card"><span class="stat-icon stat-icon-blue">↗</span><span class="stat-label">System total logins</span><strong>${escapeHtml(stats.total_logins)}</strong><span class="stat-note">Successful sign-ins recorded</span></article>
            <article class="stat-card"><span class="stat-icon stat-icon-gold">▤</span><span class="stat-label">Manuscripts</span><strong>${escapeHtml(stats.total_manuscripts)}</strong><span class="stat-note">Across all review stages</span></article>
            <article class="stat-card"><span class="stat-icon stat-icon-lilac">♧</span><span class="stat-label">Notifications</span><strong>${escapeHtml(stats.unread_notifications)}</strong><span class="stat-note">Unread system updates</span></article>
        </div>
        <div class="admin-panel-grid">
            <section class="admin-panel"><div class="panel-heading"><div><h2>Recent users</h2><p>Latest accounts in the system</p></div><button class="panel-link" type="button" data-admin-view="users">View all <span aria-hidden="true">→</span></button></div>
                ${tableMarkup(["Name", "Email", "Role", "Joined"], recentUsers, "No user accounts yet.")}</section>
            <section class="admin-panel"><div class="panel-heading"><div><h2>Recent logins</h2><p>Latest successful sign-ins</p></div><button class="panel-link" type="button" data-admin-view="logins">View activity <span aria-hidden="true">→</span></button></div>
                ${tableMarkup(["Name", "Email", "Time"], recentLogins, "No sign-ins have been recorded yet.")}</section>
        </div>`;
}

function renderAdminManuscripts(data) {
    const manuscripts = data.manuscripts;
    const count = document.querySelector("#manuscripts-nav-count");
    count.textContent = manuscripts.length;
    count.hidden = manuscripts.length === 0;
    const coordinatorDecisions = {
        pending: "Awaiting coordinator",
        approved: "Approved for panel",
        returned: "Returned for revision",
    };
    const rows = manuscripts.map((manuscript) => {
        const [statusLabel, statusClass] = statusDetails(manuscript.status);
        const decision = coordinatorDecisions[manuscript.coordinator_decision] || "Not submitted";
        return `
            <tr>
                <td><div class="manuscript-monitor-title"><strong>${escapeHtml(manuscript.title)}</strong><small>${escapeHtml(manuscript.department)}</small></div></td>
                <td><div class="manuscript-monitor-title"><strong>${escapeHtml(manuscript.researcher_name)}</strong><small>${escapeHtml(manuscript.researcher_email)}</small></div></td>
                <td>${escapeHtml(manuscript.team_name || "No team")}</td>
                <td><span class="status-pill ${statusClass}">${statusLabel}</span></td>
                <td>${escapeHtml(decision)}</td>
                <td>${escapeHtml(manuscript.panelist_names || "Not assigned")}</td>
                <td>${escapeHtml(manuscript.panel_scheduled_at ? formatDate(manuscript.panel_scheduled_at) : "Not scheduled")}</td>
                <td>${escapeHtml(formatDate(manuscript.updated_at))}</td>
            </tr>`;
    });
    adminContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">RESEARCH OVERSIGHT</p><h1>Manuscripts</h1><p>Monitor submissions, coordinator decisions, panelist assignments, and review schedules across the system.</p></div></div>
        <section class="admin-panel full-panel"><div class="panel-heading"><div><h2>All manuscripts <span class="subtle-count">${manuscripts.length}</span></h2><p>Current status and panel-review progress for each manuscript.</p></div></div>
            ${tableMarkup(["Manuscript", "Researcher", "Team", "Status", "Coordinator decision", "Assigned panelists", "Panel schedule", "Last updated"], rows, "No manuscripts have been added yet.")}</section>`;
}

function renderUsers(data) {
    const { users, teams } = data;
    const pendingAccounts = users.filter((user) => user.account_status === "pending").length;
    document.querySelector("#users-nav-count").textContent = users.length;
    document.querySelector("#users-nav-count").hidden = false;
    const roleOptions = [
        ["researcher", "Researcher / student"],
        ["adviser", "Research adviser"],
        ["panelist", "Panelist"],
        ["coordinator", "Coordinator"],
        ["reviewer", "Reviewer"],
    ];
    const rows = users.map((user) => `
        <tr data-user-search="${escapeHtml(`${user.name} ${user.email} ${user.role} ${user.account_status}`.toLowerCase())}">
            <td><div class="table-person"><span class="table-avatar">${escapeHtml(user.name.slice(0, 1).toUpperCase())}</span><strong>${escapeHtml(user.name)}</strong></div></td>
            <td>${escapeHtml(user.email)}</td><td><span class="role-badge role-${escapeHtml(user.role)}">${escapeHtml(roleTitle(user.role))}</span></td>
            <td>${escapeHtml(formatDate(user.created_at))}</td>
            <td><span class="account-status-badge account-status-${escapeHtml(user.account_status)}">${user.account_status === "pending" ? "Awaiting approval" : user.account_status === "suspended" ? "Suspended" : user.account_status === "deleted" ? "Deleted" : "Active"}</span></td>
            <td>${user.role === "admin" ? '<span class="protected-user">Protected admin</span>' : `
                <form class="user-assignment-form" data-user-assignment>
                    <input type="hidden" name="user_id" value="${escapeHtml(user.id)}">
                    <select name="role" aria-label="Role for ${escapeHtml(user.name)}">${roleOptions.map(([value, label]) => `<option value="${value}" ${user.role === value ? "selected" : ""}>${label}</option>`).join("")}</select>
                    <select name="team_id" aria-label="Team for ${escapeHtml(user.name)}"><option value="">No team</option>${teams.map((team) => `<option value="${escapeHtml(team.id)}" ${String(user.team_id) === String(team.id) ? "selected" : ""}>${escapeHtml(team.name)}</option>`).join("")}</select>
                    <button class="button button-dark" type="submit">Save</button>
                </form>`}</td>
            <td>${user.role === "admin" ? '<span class="protected-user">Protected admin</span>' : user.account_status === "deleted" ? `
                <button class="button button-dark account-status-action" type="button" data-restore-user="${escapeHtml(user.id)}">Restore account</button>` : user.account_status === "pending" ? `
                <div class="account-action-group"><button class="button button-dark account-status-action" type="button" data-account-user="${escapeHtml(user.id)}" data-account-status="active">Approve account</button><button class="button button-quiet account-status-action" type="button" data-account-user="${escapeHtml(user.id)}" data-account-status="suspended">Suspend</button><button class="button button-danger account-status-action" type="button" data-delete-user="${escapeHtml(user.id)}">Soft delete</button></div>` : user.account_status === "suspended" ? `
                <div class="account-action-group"><button class="button button-dark account-status-action" type="button" data-account-user="${escapeHtml(user.id)}" data-account-status="active">Reactivate account</button><button class="button button-danger account-status-action" type="button" data-delete-user="${escapeHtml(user.id)}">Soft delete</button></div>` : `
                <div class="account-action-group"><button class="button button-quiet account-status-action" type="button" data-account-user="${escapeHtml(user.id)}" data-account-status="suspended">Suspend account</button><button class="button button-danger account-status-action" type="button" data-delete-user="${escapeHtml(user.id)}">Soft delete</button></div>`}</td></tr>`);
    adminContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">ADMINISTRATION</p><h1>Users</h1><p>View all accounts registered in the manuscript review system.</p></div></div>
        ${pendingAccounts ? `<section class="account-approval-notice"><strong>${pendingAccounts} ${pendingAccounts === 1 ? "account is" : "accounts are"} waiting for approval</strong><p>Pending accounts cannot log in. Verify the person’s identity and NEMSU affiliation before approving.</p></section>` : ""}
        <section class="admin-panel full-panel"><div class="panel-heading"><div><h2>All user accounts <span class="subtle-count">${users.length}</span></h2><p>Approve new accounts, suspend or reactivate access, and manage roles and teams.</p></div><label class="table-search"><span aria-hidden="true">⌕</span><input id="user-search" type="search" placeholder="Search accounts" aria-label="Search accounts"></label></div>
            <div id="users-table">${tableMarkup(["User", "Email", "Role", "Joined", "Account status", "Role and team", "Account access"], rows, "No accounts match your search.")}</div></section>`;
}

function renderLogins(data) {
    const rows = data.events.map((event) => `
        <tr><td><div class="table-person"><span class="table-avatar">${escapeHtml(event.name.slice(0, 1).toUpperCase())}</span><strong>${escapeHtml(event.name)}</strong></div></td>
            <td>${escapeHtml(event.email)}</td><td><span class="role-badge role-${escapeHtml(event.role)}">${escapeHtml(event.role)}</span></td>
            <td>${escapeHtml(formatDate(event.logged_at))}</td></tr>`);
    adminContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">SYSTEM ACTIVITY</p><h1>System logins</h1><p>Successful sign-ins recorded since login tracking was enabled.</p></div></div>
        <article class="login-total-card"><div><span class="stat-label">System total logins</span><strong>${escapeHtml(data.total)}</strong><span class="stat-note">Every successful account sign-in</span></div><span class="stat-icon stat-icon-blue">↗</span></article>
        <section class="admin-panel full-panel"><div class="panel-heading"><div><h2>Login activity</h2><p>Most recent sign-ins (up to 50)</p></div></div>
            ${tableMarkup(["User", "Email", "Role", "Date and time"], rows, "No sign-ins have been recorded yet.")}</section>`;
}

function renderNotifications(data) {
    document.querySelector("#notifications-nav-count").textContent = data.unread;
    document.querySelector("#notifications-nav-count").hidden = Number(data.unread) === 0;
    const notifications = data.notifications.map((notification) => `
        <article class="notification-card ${notification.read_at ? "is-read" : "is-unread"}">
            <span class="notification-indicator notification-${escapeHtml(notification.severity)}" aria-hidden="true"></span>
            <div class="notification-copy"><div class="notification-title-row"><h2>${escapeHtml(notification.title)}</h2><span class="notification-time">${escapeHtml(formatDate(notification.created_at))}</span></div>
                <p>${escapeHtml(notification.message)}</p>
                ${notification.read_at ? '<span class="read-label">Read</span>' : `<button class="notification-action" type="button" data-mark-read="${escapeHtml(notification.id)}">Mark as read</button>`}
            </div>
        </article>`).join("");
    adminContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">UPDATES</p><h1>Notifications</h1><p>System messages and important workspace updates.</p></div></div>
        <section class="notification-list">${notifications || '<div class="admin-panel admin-empty">You’re all caught up. No notifications yet.</div>'}</section>`;
}

function profileImageUrl(profile) {
    return `api.php?action=my-profile-image&v=${encodeURIComponent(profile.profile_image)}`;
}

function teamProfileImageUrl(member) {
    return `api.php?action=team-profile-image&user_id=${encodeURIComponent(member.id)}&v=${encodeURIComponent(member.profile_image)}`;
}

function profileAvatarMarkup(profile) {
    if (profile.profile_image) {
        return `<img class="profile-avatar profile-avatar-photo" src="${escapeHtml(profileImageUrl(profile))}" alt="">`;
    }
    return `<span class="profile-avatar">${escapeHtml(profile.name.slice(0, 1).toUpperCase())}</span>`;
}

function teamProfileAvatarMarkup(member) {
    const initial = escapeHtml(member.name.slice(0, 1).toUpperCase());
    const image = member.profile_image
        ? `<img src="${escapeHtml(teamProfileImageUrl(member))}" alt="" loading="lazy">`
        : `<span aria-hidden="true">${initial}</span>`;
    return `<div class="team-profile-avatar">${image}</div>`;
}

function profileImageFormMarkup(formId, inputId, messageId) {
    return `
        <form id="${formId}" class="profile-image-form" enctype="multipart/form-data">
            <label for="${inputId}">Change profile picture</label>
            <input id="${inputId}" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="${inputId}-help">
            <p class="profile-image-help" id="${inputId}-help">Choose a JPG, PNG, or WebP, then select Upload picture to save it to your profile and sidebar. Maximum file size: 2 MB.</p>
            <div class="profile-form-message" id="${messageId}" role="alert" hidden></div>
            <button class="button button-quiet profile-photo-save" type="submit">Upload picture</button>
        </form>`;
}

function setSidebarAvatar(element, profile) {
    if (profile.profile_image) {
        const image = document.createElement("img");
        image.src = profileImageUrl(profile);
        image.alt = "";
        image.setAttribute("aria-hidden", "true");
        element.replaceChildren(image);
        return;
    }
    element.textContent = profile.name.slice(0, 1).toUpperCase();
}

async function uploadProfileImage(form, message, onSaved) {
    const fileInput = form.querySelector('input[name="profile_image"]');
    if (!fileInput.files.length) {
        message.textContent = "Choose a profile picture before uploading.";
        message.hidden = false;
        fileInput.focus();
        return;
    }

    const submitButton = form.querySelector('button[type="submit"]');
    const scrollPosition = capturePageScroll();
    submitButton.disabled = true;
    submitButton.textContent = "Uploading…";
    message.hidden = true;
    try {
        const result = await requestApi("upload-profile-image", {
            method: "POST",
            body: new FormData(form),
        });
        onSaved(result.profile);
        requestAnimationFrame(() => restorePageScroll(scrollPosition));
    } catch (error) {
        message.textContent = readableError(error);
        message.hidden = false;
        submitButton.disabled = false;
        submitButton.textContent = "Upload picture";
    }
}

async function saveProfileChanges(form, imageForm, action) {
    const result = await requestApi(action, {
        method: "POST",
        body: JSON.stringify(Object.fromEntries(new FormData(form).entries())),
    });
    let profile = result.profile;
    const imageInput = imageForm.querySelector('input[name="profile_image"]');
    if (!imageInput.files.length) {
        return { profile, pictureError: null, pictureSaved: false };
    }

    try {
        const imageResult = await requestApi("upload-profile-image", {
            method: "POST",
            body: new FormData(imageForm),
        });
        profile = imageResult.profile;
        return { profile, pictureError: null, pictureSaved: true };
    } catch (error) {
        return { profile, pictureError: error, pictureSaved: false };
    }
}

function renderProfile(profile, message = "", messageIsError = false) {
    adminContent.innerHTML = `
        <div class="admin-page-intro profile-page-intro"><div><p class="admin-eyebrow">ACCOUNT</p><h1>My profile</h1><p>Keep your administrator contact details up to date.</p></div></div>
        <section class="admin-panel profile-panel"><div class="profile-heading">${profileAvatarMarkup(profile)}<div><h2>${escapeHtml(profile.name)}</h2><span class="role-badge role-admin">Administrator</span></div></div>
            ${profileImageFormMarkup("profile-image-form", "profile-image-file", "profile-image-message")}
            ${message ? `<div class="profile-message${messageIsError ? " profile-message-error" : ""}" role="${messageIsError ? "alert" : "status"}">${escapeHtml(message)}</div>` : ""}
            <form id="profile-form" class="profile-form"><label for="profile-name">Full name</label><input id="profile-name" name="name" type="text" value="${escapeHtml(profile.name)}" minlength="2" maxlength="120" required>
                <label for="profile-email">Email address</label><input id="profile-email" name="email" type="email" value="${escapeHtml(profile.email)}" maxlength="190" required>
                <div class="profile-meta"><span>Account role</span><strong>Administrator</strong></div>
                <div class="profile-meta"><span>Member since</span><strong>${escapeHtml(formatDate(profile.created_at))}</strong></div>
                <div class="profile-form-message" id="profile-form-message" role="alert" hidden></div>
                <button class="button button-dark profile-save" type="submit">Save changes</button></form></section>`;
}

function statusDetails(status) {
    return {
        draft: ["Draft", "status-draft"],
        submitted: ["Submitted", "status-submitted"],
        in_review: ["In review", "status-review"],
        revision: ["Needs revision", "status-revision"],
        completed: ["Completed", "status-completed"],
    }[status] || ["In review", "status-review"];
}

function roleTitle(role) {
    return {
        researcher: "Researcher / student",
        student: "Researcher / student",
        adviser: "Research adviser",
        panelist: "Panelist",
        coordinator: "Coordinator",
        reviewer: "Reviewer",
        admin: "Administrator",
    }[role] || "Team member";
}

function renderResearcherDashboard(data) {
    const stats = data.stats;
    const isAdviser = currentUser.role === "adviser";
    const isCoordinator = currentUser.role === "coordinator";
    const isPanelist = ["panelist", "reviewer"].includes(currentUser.role);
    const isReviewerWorkspace = isAdviser || isCoordinator || isPanelist;
    const primaryCountLabel = isCoordinator ? "Awaiting panelist routing" : isReviewerWorkspace ? "Assigned manuscripts" : "My manuscripts";
    const primaryCount = isCoordinator ? stats.submitted : stats.total;
    const workspaceDescription = isCoordinator
        ? "Validate submitted papers, return any that need work, and schedule approved panel reviews."
        : isAdviser
            ? "Review your assigned team’s papers, leave clear guidance, and track revision status."
            : isPanelist
                ? "Open manuscripts assigned to you by a coordinator and leave focused feedback."
                : "Keep your research, feedback, and next steps together.";
    const manuscriptHeading = isCoordinator ? "Submission queue" : isAdviser ? "Papers to review" : isPanelist ? "Assigned papers" : "Recent manuscripts";
    const manuscriptDescription = isCoordinator
        ? "Approve papers for panel scheduling or return them with revision notes."
        : isReviewerWorkspace
            ? "Open an assigned manuscript to read it and add detailed feedback."
            : "Open a paper to read feedback and comments.";
    const emptyMessage = isCoordinator
        ? "No submissions are waiting for panelist routing."
        : isReviewerWorkspace
            ? "No papers are assigned to your teams yet. Ask an administrator to check your team access."
            : "No manuscripts yet. Upload your first paper to get started.";
    document.querySelector("#researcher-notification-count").textContent = stats.unread_notifications;
    document.querySelector("#researcher-notification-count").hidden = Number(stats.unread_notifications) === 0;
    const rows = data.recentManuscripts.map((manuscript) => {
        const [label, statusClass] = statusDetails(manuscript.status);
        return `<tr><td><strong>${escapeHtml(manuscript.title)}</strong></td><td>${escapeHtml(manuscript.team_name || "My workspace")}</td><td><span class="status-pill ${statusClass}">${label}</span></td><td>${escapeHtml(formatDate(manuscript.updated_at))}</td><td><button class="panel-link" type="button" data-open-manuscript="${escapeHtml(manuscript.id)}">Open <span aria-hidden="true">→</span></button></td></tr>`;
    });
    researcherContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">${isCoordinator ? "COORDINATOR WORKSPACE" : isAdviser ? "ADVISER WORKSPACE" : isPanelist ? "PANELIST WORKSPACE" : "MY RESEARCH"}</p><h1>Welcome back, ${escapeHtml(currentUser.name.split(" ")[0])}</h1><p>${workspaceDescription}</p></div>${isReviewerWorkspace ? '<button class="button button-dark" type="button" data-researcher-view="manuscripts">Open review queue</button>' : '<button class="button button-dark" type="button" data-researcher-view="manuscripts">＋ New manuscript</button>'}</div>
        <div class="stat-grid">
            <article class="stat-card"><span class="stat-icon stat-icon-green"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5h7l4 4v11H5z"></path><path d="M12 2.5v4h4"></path></svg></span><span class="stat-label">${primaryCountLabel}</span><strong>${escapeHtml(primaryCount)}</strong><span class="stat-note">${isCoordinator ? "Waiting for coordinator routing" : isReviewerWorkspace ? "Papers available for your review" : "Your research workspace"}</span></article>
            <article class="stat-card"><span class="stat-icon stat-icon-blue"><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="7"></circle><path d="M10 5.5V10l3 2"></path></svg></span><span class="stat-label">In review</span><strong>${escapeHtml(stats.in_review)}</strong><span class="stat-note">Currently with your review team</span></article>
            <article class="stat-card"><span class="stat-icon stat-icon-gold"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 3h12v14H4z"></path><path d="M7 7h6M7 10h6M7 13h3"></path></svg></span><span class="stat-label">Needs revision</span><strong>${escapeHtml(stats.revision)}</strong><span class="stat-note">Feedback is ready to address</span></article>
            <article class="stat-card"><span class="stat-icon stat-icon-lilac"><svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="7" cy="6" r="3"></circle><path d="M1.8 17v-1.2A4.8 4.8 0 0 1 6.6 11h.8a4.8 4.8 0 0 1 4.8 4.8V17"></path><path d="M13 4h5M15.5 1.5v5"></path></svg></span><span class="stat-label">Research teams</span><strong>${escapeHtml(stats.teams)}</strong><span class="stat-note">Advisers and collaborators</span></article>
        </div>
        <section class="admin-panel full-panel researcher-recent"><div class="panel-heading"><div><h2>${manuscriptHeading}</h2><p>${manuscriptDescription}</p></div><button class="panel-link" type="button" data-researcher-view="manuscripts">${isReviewerWorkspace ? "Open review queue" : "All manuscripts"} <span aria-hidden="true">→</span></button></div>
            ${tableMarkup(["Manuscript", "Team", "Status", "Last updated", ""], rows, emptyMessage)}</section>`;
}

function addAssistantMessage(message, type, extraClass = "") {
    const bubble = document.createElement("div");
    bubble.className = `assistant-message assistant-message-${type} ${extraClass}`.trim();
    bubble.textContent = message;
    assistantMessages.append(bubble);
    assistantMessages.scrollTop = assistantMessages.scrollHeight;
    return bubble;
}

function setAssistantGuideOpen(isOpen) {
    assistantGuide.hidden = !isOpen;
    assistantGuideToggle.setAttribute("aria-expanded", String(isOpen));
}

async function sendAssistantMessage(message) {
    const question = String(message || "").trim();
    if (!question || assistantRequestPending || assistantChatBody.hidden) return;

    assistantRequestPending = true;
    assistantInput.value = "";
    assistantInput.disabled = true;
    const sendButton = assistantForm.querySelector('button[type="submit"]');
    sendButton.disabled = true;
    studentAssistant.querySelectorAll("[data-assistant-prompt], [data-assistant-template]").forEach((button) => {
        button.disabled = true;
    });
    addAssistantMessage(question, "user");
    const pendingMessage = addAssistantMessage("Thinking…", "bot", "assistant-message-pending");
    try {
        const result = await requestApi("student-assistant", {
            method: "POST",
            body: JSON.stringify({ message: question }),
        });
        pendingMessage.remove();
        addAssistantMessage(result.response, "bot");
    } catch (error) {
        pendingMessage.remove();
        setAssistantGuideOpen(true);
        addAssistantMessage(`I couldn’t get an answer: ${readableError(error)} The Research Help Guide is open below as a backup.`, "bot");
    } finally {
        assistantRequestPending = false;
        assistantInput.disabled = false;
        sendButton.disabled = false;
        studentAssistant.querySelectorAll("[data-assistant-prompt], [data-assistant-template]").forEach((button) => {
            button.disabled = false;
        });
        assistantInput.focus();
    }
}

function renderResearcherManuscripts(data) {
    currentResearcherTeams = data.teams;
    const rows = data.manuscripts.map((manuscript) => {
        const [label, statusClass] = statusDetails(manuscript.status);
        return `<tr><td><div class="table-person"><span class="table-avatar">M</span><span class="manuscript-table-title"><strong>${escapeHtml(manuscript.title)}</strong><small>${escapeHtml(manuscript.department)}${manuscript.panel_scheduled_at ? ` · Panel review ${escapeHtml(formatDate(manuscript.panel_scheduled_at))}` : ""}</small></span></div></td><td>${escapeHtml(manuscript.team_name || "My workspace")}</td><td><span class="status-pill ${statusClass}">${label}</span></td><td>${escapeHtml(manuscript.file_name || "Text only")}</td><td><button class="panel-link" type="button" data-open-manuscript="${escapeHtml(manuscript.id)}">Open <span aria-hidden="true">→</span></button></td></tr>`;
    });
    const canUpload = currentUser.role === "researcher";
    const isAdviser = currentUser.role === "adviser";
    const isCoordinator = currentUser.role === "coordinator";
    const isPanelist = ["panelist", "reviewer"].includes(currentUser.role);
    const isReviewRole = isAdviser || isCoordinator || isPanelist;
    const pageTitle = isCoordinator ? "Submission queue" : isAdviser ? "Review manuscripts" : isPanelist ? "Assigned manuscripts" : "Manuscripts";
    const pageDescription = isCoordinator
        ? "Validate submitted papers, then schedule approved reviews and assign panelists."
        : isAdviser
            ? "Read papers submitted by your assigned teams, leave anchored comments, and set the next revision step."
            : isPanelist
                ? "Only manuscripts assigned to you by the coordinator appear in this list."
                : "Manage your papers. New uploads stay private as drafts until you submit them for review.";
    const emptyMessage = isCoordinator
        ? "No submitted manuscripts are waiting for coordinator review."
        : isAdviser
            ? "No manuscripts have been submitted by your assigned teams yet."
            : isPanelist
                ? "No manuscripts have been assigned to you yet."
                : "No manuscripts found. Upload a PDF, DOC, or DOCX to begin.";
    const teamOptions = data.teams.map((team, index) => `<option value="${escapeHtml(team.id)}" ${index === 0 ? "selected" : ""}>${escapeHtml(team.name)}</option>`).join("");
    const uploadForm = canUpload ? `
        <details class="upload-panel" id="upload-panel"><summary><span class="upload-summary-icon" aria-hidden="true">＋</span><span><strong>Upload a manuscript</strong><small>PDF, DOC, or DOCX · up to 20 MB</small></span><span class="upload-summary-arrow" aria-hidden="true">⌄</span></summary>
            <form id="upload-manuscript-form" class="upload-form">
                <div class="upload-field-grid"><label>Manuscript title<input name="title" type="text" minlength="3" maxlength="255" placeholder="Enter the research title" required></label><label>Department<input name="department" type="text" maxlength="160" placeholder="Your college or department" required></label></div>
                <label>Research team <span class="optional-label">Choose a team or keep this draft private</span><select name="team_id"><option value="">Private draft — choose a team when submitting</option>${teamOptions}</select><small>Saving the draft does not share it. The team adviser and coordinator only see it after you submit it for review.</small></label>
                <label class="file-picker-label">Research paper file<input name="document" type="file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required><small>Only you and invited collaborators can access this file while it is a draft.</small></label>
                <label>Paper text <span class="optional-label">PDF/DOCX text is extracted automatically</span><textarea name="manuscript_text" rows="5" maxlength="250000" placeholder="Leave blank to extract text from your PDF or DOCX. You can paste text here for scanned PDFs or older DOC files."></textarea></label>
                <div class="upload-message" id="upload-message" role="alert" hidden></div>
                <button class="button button-dark" type="submit">Save draft</button>
            </form>
        </details>` : "";
    researcherContent.innerHTML = `
        <div class="admin-page-intro researcher-manuscript-intro"><div><p class="admin-eyebrow">${isCoordinator ? "COORDINATOR REVIEW" : isAdviser ? "TEAM REVIEW" : isPanelist ? "PANEL REVIEW" : "YOUR RESEARCH"}</p><h1>${pageTitle}</h1><p>${pageDescription}</p></div></div>
        ${uploadForm}
        <section class="admin-panel full-panel"><div class="panel-heading"><div><h2>${isReviewRole ? pageTitle : "My manuscripts"} <span class="subtle-count">${data.manuscripts.length}</span></h2><p>${isCoordinator ? "Panelists cannot see these papers until you assign them." : isReviewRole ? "Only manuscripts available to your assigned review role are shown." : "Drafts are private. Submitted papers become available to your adviser and coordinator."}</p></div></div>
            ${tableMarkup(["Manuscript", "Team", "Status", "File", ""], rows, emptyMessage)}</section>`;
}

function renderTeams(data, view = "teams") {
    const isAdviser = currentUser.role === "adviser";
    const hasAssignedReviewRole = ["adviser", "coordinator", "panelist", "reviewer"].includes(currentUser.role);
    const isResearcher = currentUser.role === "researcher";
    const contactViews = {
        adviser: {
            title: "Your Adviser",
            role: "adviser",
            description: "Your adviser can review submitted work and guide your revisions.",
            empty: "An adviser has not been assigned to your team yet.",
        },
        panelist: {
            title: "Your Panelists",
            role: "panelist",
            description: "Meet the panelists on your team who may be assigned to your manuscript for review.",
            empty: "No panelists have been assigned to your team yet.",
        },
        coordinator: {
            title: "Your Research Coordinator",
            role: "coordinator",
            description: "Your coordinator manages submissions and routes manuscripts for panel review.",
            empty: "A research coordinator has not been assigned to your team yet.",
        },
    };

    if (isResearcher && contactViews[view]) {
        const contact = contactViews[view];
        const members = data.teams.flatMap((team) => team.members
            .filter((member) => member.member_role === contact.role)
            .map((member) => ({ ...member, team_name: team.name })));
        const hasProfileCards = ["adviser", "panelist", "coordinator"].includes(contact.role);
        const cards = members.map((member) => hasProfileCards
            ? `<article class="team-card team-contact-card team-profile-card">
                ${teamProfileAvatarMarkup(member)}
                <h2>${escapeHtml(member.name)}</h2>
                <span class="team-profile-role">${escapeHtml(roleTitle(contact.role))}</span>
                <a class="team-profile-email" href="mailto:${escapeHtml(member.email)}">${escapeHtml(member.email)}</a>
                <div class="team-profile-team"><span>Research team</span><strong>${escapeHtml(member.team_name)}</strong></div>
            </article>`
            : `<article class="team-card team-contact-card">
                <div class="team-contact"><span class="table-avatar">${escapeHtml(member.name.slice(0, 1).toUpperCase())}</span>
                    <div><strong>${escapeHtml(member.name)}</strong><span>${escapeHtml(member.email)}</span><small>${escapeHtml(member.team_name)}</small></div>
                </div>
            </article>`).join("");
        researcherContent.innerHTML = `
            <div class="admin-page-intro team-page-intro"><div><p class="admin-eyebrow">YOUR RESEARCH SUPPORT</p><h1>${contact.title}</h1><p>${contact.description}</p></div></div>
            <section class="team-grid team-contact-grid${hasProfileCards ? " team-profile-grid" : ""}${contact.role === "panelist" ? " team-panelist-grid" : ""}">${cards || `<div class="admin-panel admin-empty team-empty-state">${contact.empty}</div>`}</section>`;
        return;
    }

    if (isResearcher && ["team", "teams"].includes(view)) {
        if (!data.teams.length) {
            researcherContent.innerHTML = `
                <div class="admin-page-intro team-page-intro"><div><p class="admin-eyebrow">COLLABORATION</p><h1>Your Team</h1><p>Meet the students working with you on your research.</p></div></div>
                <section class="admin-panel admin-empty team-empty-panel">You are not part of a research team yet. Your coordinator can add you when your team is ready.</section>`;
            return;
        }
        const cards = data.teams.map((team) => {
            const teammates = team.members.filter((member) =>
                member.member_role === "student" && Number(member.id) !== Number(currentUser.id));
            const members = teammates.map((member) => `
                <div class="team-member"><span class="table-avatar">${escapeHtml(member.name.slice(0, 1).toUpperCase())}</span>
                    <div><strong>${escapeHtml(member.name)}</strong><span>${escapeHtml(member.email)}</span></div>
                </div>`).join("");
            return `<article class="team-card"><div class="team-card-heading"><span class="team-card-icon" aria-hidden="true"><svg viewBox="0 0 20 20"><path d="M2.5 17V6l7.5-3 7.5 3v11"></path><path d="M6 17v-4h8v4M7 8h.1M10 8h.1M13 8h.1"></path></svg></span><div><h2>${escapeHtml(team.name)}</h2><p>${escapeHtml(team.department)}</p></div></div>
                <div class="team-members-heading">GROUP TEAMMATES <span>${teammates.length}</span></div>
                <div class="team-member-list">${members || '<p class="team-empty-note">No other student teammates have been added yet.</p>'}</div></article>`;
        }).join("");
        researcherContent.innerHTML = `
            <div class="admin-page-intro team-page-intro"><div><p class="admin-eyebrow">COLLABORATION</p><h1>Your Team</h1><p>Your adviser, panelist, and coordinator are listed separately from your group teammates.</p></div></div>
            <div class="team-grid team-overview-grid">${cards}</div>`;
        return;
    }

    const teamPageTitle = hasAssignedReviewRole ? "My assigned teams" : "Your Team";
    if (!data.teams.length) {
        researcherContent.innerHTML = `
            <div class="admin-page-intro team-page-intro"><div><p class="admin-eyebrow">COLLABORATION</p><h1>${teamPageTitle}</h1><p>${hasAssignedReviewRole ? "See the research teams connected to your review role." : "See who is supporting your research."}</p></div></div>
            <section class="admin-panel admin-empty team-empty-panel">${hasAssignedReviewRole ? "You are not assigned to a research team yet. Ask an administrator to add you to a team." : "You are not part of a research team yet. Your coordinator can add you to a team."}</section>`;
        return;
    }
    const cards = data.teams.map((team) => {
        const advisers = team.members.filter((member) => member.member_role === "adviser");
        const members = team.members.map((member) => `
            <div class="team-member"><span class="table-avatar">${escapeHtml(member.name.slice(0, 1).toUpperCase())}</span><div><strong>${escapeHtml(member.name)}${Number(member.id) === Number(currentUser.id) ? " (you)" : ""}</strong><span>${escapeHtml(roleTitle(member.member_role))} · ${escapeHtml(member.email)}</span></div></div>`).join("");
        return `<article class="team-card"><div class="team-card-heading"><span class="team-card-icon" aria-hidden="true"><svg viewBox="0 0 20 20"><path d="M2.5 17V6l7.5-3 7.5 3v11"></path><path d="M6 17v-4h8v4M7 8h.1M10 8h.1M13 8h.1"></path></svg></span><div><h2>${escapeHtml(team.name)}</h2><p>${escapeHtml(team.department)}</p></div></div>
            <div class="adviser-highlight"><span>YOUR ADVISER</span>${advisers.length ? advisers.map((adviser) => `<strong>${escapeHtml(adviser.name)}</strong><small>${escapeHtml(adviser.email)}</small>`).join("") : '<strong>Not assigned yet</strong><small>Your coordinator can add your adviser to this team.</small>'}</div>
            <div class="team-members-heading">TEAM MEMBERS <span>${team.members.length}</span></div><div class="team-member-list">${members}</div></article>`;
    }).join("");
    researcherContent.innerHTML = `
        <div class="admin-page-intro team-page-intro"><div><p class="admin-eyebrow">COLLABORATION</p><h1>${teamPageTitle}</h1><p>${isAdviser ? "Open any team manuscript to review and guide its researchers." : "Review the members of your assigned research teams."}</p></div></div>
        <div class="team-grid team-overview-grid">${cards}</div>`;
}

function renderResearcherNotifications(data) {
    document.querySelector("#researcher-notification-count").textContent = data.unread;
    document.querySelector("#researcher-notification-count").hidden = Number(data.unread) === 0;
    const cards = data.notifications.map((notification) => `
        <article class="notification-card ${notification.read_at ? "is-read" : "is-unread"}"><span class="notification-indicator notification-${escapeHtml(notification.severity)}" aria-hidden="true"></span>
            <div class="notification-copy"><div class="notification-title-row"><h2>${escapeHtml(notification.title)}</h2><span class="notification-time">${escapeHtml(formatDate(notification.created_at))}</span></div>
                <p>${escapeHtml(notification.message)}</p>${notification.read_at ? '<span class="read-label">Read</span>' : `<button class="notification-action" type="button" data-researcher-mark-read="${escapeHtml(notification.id)}">Mark as read</button>`}</div></article>`).join("");
    researcherContent.innerHTML = `
        <div class="admin-page-intro"><div><p class="admin-eyebrow">UPDATES</p><h1>Notifications</h1><p>Feedback and updates from your research workspace.</p></div></div>
        <section class="notification-list">${cards || '<div class="admin-panel admin-empty">You’re all caught up. No notifications yet.</div>'}</section>`;
}

function renderResearcherProfile(profile, message = "", messageIsError = false) {
    researcherContent.innerHTML = `
        <div class="admin-page-intro profile-page-intro"><div><p class="admin-eyebrow">ACCOUNT</p><h1>My profile</h1><p>Manage the contact information used by your research team.</p></div></div>
        <section class="admin-panel profile-panel"><div class="profile-heading">${profileAvatarMarkup(profile)}<div><h2>${escapeHtml(profile.name)}</h2><span class="role-badge">${escapeHtml(roleTitle(profile.role))}</span></div></div>
            ${profileImageFormMarkup("researcher-profile-image-form", "researcher-profile-image-file", "researcher-profile-image-message")}
            ${message ? `<div class="profile-message${messageIsError ? " profile-message-error" : ""}" role="${messageIsError ? "alert" : "status"}">${escapeHtml(message)}</div>` : ""}
            <form id="researcher-profile-form" class="profile-form"><label for="researcher-profile-name">Full name</label><input id="researcher-profile-name" name="name" type="text" value="${escapeHtml(profile.name)}" minlength="2" maxlength="120" required>
                <label for="researcher-profile-email">Email address</label><input id="researcher-profile-email" name="email" type="email" value="${escapeHtml(profile.email)}" maxlength="190" required>
                <div class="profile-meta"><span>Account type</span><strong>${escapeHtml(roleTitle(profile.role))}</strong></div>
                <div class="profile-meta"><span>Member since</span><strong>${escapeHtml(formatDate(profile.created_at))}</strong></div>
                <div class="profile-form-message" id="researcher-profile-message" role="alert" hidden></div>
                <button class="button button-dark profile-save" type="submit">Save changes</button></form></section>`;
}

function renderDocumentText(container, text, comments) {
    container.replaceChildren();
    const validComments = comments.map((comment) => ({
        ...comment,
        start: Number(comment.selection_start),
        end: Number(comment.selection_end),
    })).filter((comment) =>
        comment.excerpt && Number.isInteger(comment.start) && Number.isInteger(comment.end)
        && comment.start >= 0 && comment.end > comment.start && comment.end <= text.length
    );
    const boundaries = [...new Set([0, text.length, ...validComments.flatMap((comment) => [comment.start, comment.end])])]
        .sort((left, right) => left - right);
    for (let index = 0; index < boundaries.length - 1; index += 1) {
        const start = boundaries[index];
        const end = boundaries[index + 1];
        if (start === end) continue;
        const overlapping = validComments.filter((comment) => comment.start < end && comment.end > start);
        const content = text.slice(start, end);
        if (overlapping.length) {
            const mark = document.createElement("mark");
            mark.className = "document-highlight";
            mark.dataset.commentIds = overlapping.map((comment) => comment.id).join(",");
            mark.textContent = content;
            container.append(mark);
        } else {
            container.append(document.createTextNode(content));
        }
    }
}

function alignAnchoredComments() {
    const documentBody = researcherContent.querySelector("#document-body");
    const commentLayer = researcherContent.querySelector("#anchored-comment-list");
    if (!documentBody || !commentLayer || commentLayer.hidden) return;

    const documentBottom = documentBody.getBoundingClientRect().bottom;
    const layerTop = commentLayer.getBoundingClientRect().top;
    let previousBottom = 0;
    commentLayer.querySelectorAll("[data-anchor-comment]").forEach((card) => {
        const commentId = card.dataset.anchorComment;
        const anchor = [...documentBody.querySelectorAll(".document-highlight")]
            .find((mark) => mark.dataset.commentIds.split(",").includes(commentId));
        if (!anchor) {
            card.hidden = true;
            return;
        }

        card.hidden = false;
        const anchorTop = Math.max(0, anchor.getBoundingClientRect().top - layerTop);
        const top = Math.max(anchorTop, previousBottom ? previousBottom + 9 : 0);
        card.style.top = `${top}px`;
        previousBottom = top + card.offsetHeight;
    });

    const documentHeight = Math.max(0, documentBottom - layerTop);
    commentLayer.style.minHeight = `${Math.max(documentHeight, previousBottom)}px`;
}

function renderManuscriptDetail(data) {
    currentManuscript = data;
    currentManuscriptSelection = null;
    const manuscript = data.manuscript;
    const body = data.text?.body || "";
    const canEditText = data.permissions.canEditText;
    const file = data.file;
    const fileLink = file
        ? `<a class="document-file-link" href="api.php?action=download-file&amp;file_id=${encodeURIComponent(file.id)}" target="_blank" rel="noopener"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 2.5h7l4 4v11H5z"></path><path d="M12 2.5v4h4M10 9v5M8 12l2 2 2-2"></path></svg><span><strong>${escapeHtml(file.original_name)}</strong><small>${escapeHtml((Number(file.size_bytes) / (1024 * 1024)).toFixed(2))} MB · Open or download original</small></span><span aria-hidden="true">↗</span></a>`
        : '<div class="document-file-empty">No original file attached to this sample manuscript.</div>';
    const isPdf = file?.original_name.toLowerCase().endsWith(".pdf");
    const isDocx = file?.original_name.toLowerCase().endsWith(".docx");
    const filePreview = isPdf
        ? `<details class="pdf-preview" open><summary>Uploaded PDF · page preview</summary><iframe title="PDF manuscript preview" src="api.php?action=download-file&amp;file_id=${encodeURIComponent(file.id)}"></iframe></details>`
        : isDocx
            ? '<div class="document-source-note">Word document text is shown below for reading, highlighting, and comments. Download the original file above to view its formatting.</div>'
            : "";
    const editor = canEditText ? `
        <details class="text-editor"><summary>${body ? "Edit manuscript text" : "Add manuscript text for anchored feedback"}</summary>
            <form id="manuscript-text-form"><textarea name="body" rows="9" maxlength="250000" placeholder="Paste the text of your research paper here. This lets your adviser and panelists highlight words and leave comments on specific passages.">${escapeHtml(body)}</textarea>
                <div class="text-editor-footer"><span>Up to 250,000 characters · Draft and revision text can be edited</span><button class="button button-dark" type="submit">Save text</button></div><div class="text-save-message" id="text-save-message" role="status" hidden></div></form></details>` : "";
    const sharePanel = data.permissions.canManageCollaborators ? `
        <section class="admin-panel manuscript-share-panel"><div class="panel-heading"><div><h2>Student collaboration</h2><p>Share with a registered student by email. Editor access allows them to update text and comment.</p></div></div>
            <form id="share-manuscript-form" class="share-form"><label>Student email<input name="email" type="email" maxlength="190" placeholder="student@nemsu.edu.ph" required></label><label>Access<select name="permission"><option value="editor">Editor — can edit text and comment</option><option value="commenter">Commenter — can add feedback only</option></select></label><button class="button button-dark" type="submit">Add collaborator</button><div class="share-message" id="share-form-message" role="alert" hidden></div></form>
            <div class="collaborator-list">${data.collaborators.length ? data.collaborators.map((collaborator) => `<div class="collaborator-row"><div><strong>${escapeHtml(collaborator.name)}</strong><small>${escapeHtml(collaborator.email)} · ${collaborator.permission === "editor" ? "Editor" : "Commenter"}</small></div><button class="panel-link collaborator-remove" type="button" data-remove-collaborator="${escapeHtml(collaborator.id)}">Remove</button></div>`).join("") : '<p class="collaborator-empty">No student collaborators yet.</p>'}</div></section>` : "";
    const statusControl = data.permissions.canSetStatus ? `
        <form id="manuscript-status-form" class="review-status-form"><label for="review-status">Review status</label><select id="review-status" name="status"><option value="revision" ${manuscript.status === "revision" ? "selected" : ""}>Needs revision</option><option value="completed" ${manuscript.status === "completed" ? "selected" : ""}>Completed</option></select><button class="button button-dark" type="submit">Update status</button><span id="status-save-message" role="status"></span></form>` : "";
    const submissionTeams = data.submissionTeams || [];
    const teamSelection = !manuscript.team_id
        ? submissionTeams.length
            ? `<label class="submission-team-field">Research team<select name="team_id" required>${submissionTeams.map((team) => `<option value="${escapeHtml(team.id)}">${escapeHtml(team.name)}</option>`).join("")}</select></label>`
            : '<p class="submission-help is-warning">You are not assigned to a research team yet. Ask an administrator to add you to one before submitting.</p>'
        : `<p class="submission-help">This manuscript will be submitted to <strong>${escapeHtml(manuscript.team_name)}</strong>.</p>`;
    const submissionPanel = data.permissions.canSubmit ? `
        <section class="submission-panel"><div><strong>Ready to send this paper for coordinator validation?</strong><p>${currentUser.role === "adviser" ? "You are submitting on the researcher’s behalf." : "Your adviser can also submit this paper."} The coordinator must approve it before panelists can be scheduled or access the paper.</p></div>
            <form id="submit-manuscript-form">${teamSelection}<div class="submission-message" id="submission-message" role="alert" hidden></div><button class="button button-dark" type="submit" ${!manuscript.team_id && !submissionTeams.length ? "disabled" : ""}>Submit to coordinator</button></form></section>` : "";
    const instructions = (data.instructions || []).map((instruction) => {
        const statusLabels = { open: "To do", addressed: "Student addressed", closed: "Confirmed by adviser" };
        const studentAction = data.permissions.canAddressInstructions && instruction.status === "open"
            ? `<form class="instruction-response-form" data-instruction-id="${escapeHtml(instruction.id)}"><label>Your response<textarea name="student_response" rows="2" minlength="2" maxlength="2000" placeholder="Briefly explain how you addressed this instruction" required></textarea></label><div class="submission-message" role="alert" hidden></div><button class="button button-dark" type="submit">Mark addressed</button></form>`
            : "";
        const adviserAction = data.permissions.canPostInstructions && instruction.status === "addressed"
            ? `<button class="button button-quiet" type="button" data-close-instruction="${escapeHtml(instruction.id)}">Confirm instruction</button>`
            : "";
        return `<article class="instruction-card instruction-${escapeHtml(instruction.status)}">
            <div class="instruction-heading"><div><strong>${escapeHtml(instruction.title)}</strong><small>Posted by ${escapeHtml(instruction.author_name)} · ${escapeHtml(formatDate(instruction.created_at))}${instruction.due_at ? ` · Due ${escapeHtml(formatDate(instruction.due_at))}` : ""}</small></div><span class="instruction-status">${escapeHtml(statusLabels[instruction.status] || instruction.status)}</span></div>
            <p>${escapeHtml(instruction.body)}</p>
            ${instruction.student_response ? `<div class="instruction-response"><strong>Student response</strong><p>${escapeHtml(instruction.student_response)}</p></div>` : ""}
            ${studentAction}${adviserAction}
        </article>`;
    }).join("");
    const instructionPanel = data.permissions.canPostInstructions
        || data.permissions.canAddressInstructions
        || instructions.length > 0
        ? `<section class="admin-panel workflow-panel"><div class="panel-heading"><div><h2>Adviser instructions</h2><p>Instructions stay with this manuscript so the student can track and respond to each one.</p></div></div>
            ${data.permissions.canPostInstructions ? `<form id="adviser-instruction-form" class="workflow-form"><label>Instruction title<input name="title" type="text" minlength="3" maxlength="180" required placeholder="e.g. Clarify the study objectives"></label><label>What should the student do?<textarea name="body" rows="3" minlength="5" maxlength="3000" required placeholder="Describe the requested change clearly"></textarea></label><label>Due date <span class="optional-label">Optional</span><input name="due_at" type="date"></label><div class="submission-message" role="alert" hidden></div><button class="button button-dark" type="submit">Post instruction</button></form>` : ""}
            <div class="instruction-list">${instructions || '<p class="collaborator-empty">No adviser instructions have been posted yet.</p>'}</div></section>`
        : "";
    const validation = data.coordinatorValidation;
    const validationPanel = data.permissions.canValidate
        ? `<section class="admin-panel workflow-panel"><div class="panel-heading"><div><h2>Coordinator validation</h2><p>Check that the manuscript is ready for panel review, or return it with required corrections.</p></div></div>
            <form id="coordinator-validation-form" class="workflow-form"><label>Decision<select name="decision"><option value="approved">Approve for panel scheduling</option><option value="returned">Return for revisions</option></select></label><label>Notes <span class="optional-label">Required when returning</span><textarea name="notes" rows="3" maxlength="3000" placeholder="Add validation notes or explain what must be corrected"></textarea></label><div class="submission-message" role="alert" hidden></div><button class="button button-dark" type="submit">Save validation</button></form></section>`
        : validation
            ? `<section class="admin-panel workflow-panel"><div class="panel-heading"><div><h2>Coordinator validation</h2><p>Status: <strong>${escapeHtml(validation.decision === "pending" ? "Awaiting coordinator validation" : validation.decision === "approved" ? "Approved for panel scheduling" : "Returned for revision")}</strong>${validation.coordinator_name ? ` · ${escapeHtml(validation.coordinator_name)}` : ""}</p></div></div>${validation.notes ? `<p class="workflow-notes">${escapeHtml(validation.notes)}</p>` : ""}</section>`
            : "";
    const schedule = data.panelSchedule;
    const schedulePanel = data.permissions.canSchedule
        ? `<section class="admin-panel workflow-panel"><div class="panel-heading"><div><h2>Panel review schedule</h2><p>Schedule the approved paper and assign panelists. Assigned panelists can then open the paper and its proposal/problem details.</p></div></div>
            <form id="panel-schedule-form" class="workflow-form"><label>Date and time<input name="scheduled_at" type="datetime-local" value="${schedule ? escapeHtml(schedule.scheduled_at.replace(" ", "T").slice(0, 16)) : ""}" required></label><label>Venue or meeting link<input name="venue_or_link" type="text" maxlength="500" value="${schedule ? escapeHtml(schedule.venue_or_link) : ""}" required placeholder="Room number or online meeting link"></label><label>Proposal / problems for discussion<textarea name="agenda" rows="3" minlength="5" maxlength="3000" required placeholder="Describe the proposed paper or research problems for the panel to review">${schedule ? escapeHtml(schedule.agenda) : ""}</textarea></label>
            ${data.availablePanelists.length ? `<label>Panelists<select name="panelist_ids" multiple size="${Math.min(Math.max(data.availablePanelists.length, 2), 5)}" required>${data.availablePanelists.map((panelist) => `<option value="${escapeHtml(panelist.id)}" ${data.assignedPanelists.some((assigned) => Number(assigned.id) === Number(panelist.id)) ? "selected" : ""}>${escapeHtml(panelist.name)} · ${escapeHtml(panelist.email)}</option>`).join("")}</select><small>Hold Ctrl (Windows) or Command (Mac) to select more than one.</small></label>` : '<p class="submission-help is-warning">No panelists are assigned to this team yet. Ask an administrator to assign panelists before scheduling.</p>'}
            <div class="submission-message" role="alert" hidden></div><button class="button button-dark" type="submit" ${data.availablePanelists.length ? "" : "disabled"}>${schedule ? "Update panel schedule" : "Schedule panel review"}</button></form></section>`
        : "";
    const scheduleDetails = schedule
        ? `<section class="admin-panel workflow-panel schedule-summary"><div class="panel-heading"><div><h2>Panel review schedule</h2><p>${escapeHtml(formatDate(schedule.scheduled_at))}</p></div></div><p><strong>Venue / link:</strong> ${escapeHtml(schedule.venue_or_link)}</p><p><strong>Proposal / problems:</strong> ${escapeHtml(schedule.agenda)}</p><p><strong>Panelists:</strong> ${data.assignedPanelists.length ? data.assignedPanelists.map((panelist) => escapeHtml(panelist.name)).join(", ") : "No panelists assigned"}</p></section>`
        : "";
    const workflowNote = manuscript.status === "submitted" && validation?.decision === "pending"
        ? '<div class="workflow-note">Submitted to the coordinator. Panelists cannot access this paper until it is approved and scheduled.</div>'
        : manuscript.status === "submitted" && validation?.decision === "approved"
            ? '<div class="workflow-note">Coordinator validation is complete. The coordinator can now schedule panel review.</div>'
            : data.permissions.canManageCollaborators && manuscript.status === "in_review"
                ? '<div class="workflow-note">Panel review is scheduled. Assigned panelists can view this paper and the schedule.</div>'
                : "";
    const isAnchoredComment = (comment) => {
        const start = Number(comment.selection_start);
        const end = Number(comment.selection_end);
        return Boolean(comment.excerpt) && Number.isInteger(start) && Number.isInteger(end)
            && start >= 0 && end > start && end <= body.length;
    };
    const renderComment = (comment, anchored) => `
        <article class="comment-card${anchored ? " anchored-comment-card" : ""}" id="comment-${escapeHtml(comment.id)}"${anchored ? ` data-anchor-comment="${escapeHtml(comment.id)}"` : ""}><div class="comment-author"><span class="table-avatar">${escapeHtml(comment.author_name.slice(0, 1).toUpperCase())}</span><div><strong>${escapeHtml(comment.author_name)}</strong><small>${escapeHtml(roleTitle(comment.author_role))} · ${escapeHtml(formatDate(comment.created_at))}</small></div></div>
            ${comment.excerpt ? `<blockquote class="comment-quote-scroll" tabindex="0" aria-label="Comment excerpt">“${escapeHtml(comment.excerpt)}”</blockquote>` : ""}
            <p>${escapeHtml(comment.body)}</p>${anchored ? `<button class="panel-link" type="button" data-focus-comment="${escapeHtml(comment.id)}">View highlighted text <span aria-hidden="true">↗</span></button>` : ""}</article>`;
    const anchoredComments = data.comments.filter(isAnchoredComment);
    const generalComments = data.comments.filter((comment) => !isAnchoredComment(comment));
    const anchoredCommentCards = anchoredComments.map((comment) => renderComment(comment, true)).join("");
    const generalCommentCards = generalComments.map((comment) => renderComment(comment, false)).join("");
    const [statusLabel, statusClass] = statusDetails(manuscript.status);
    const extractionNotice = data.text?.body && data.extractionError
        ? `<div class="document-source-note is-warning">${escapeHtml(data.extractionError)}</div>`
        : "";
    researcherContent.innerHTML = `
        <div class="document-back-row"><button class="panel-link" type="button" data-researcher-view="manuscripts">← Back to manuscripts</button><span class="status-pill ${statusClass}">${statusLabel}</span></div>
        <div class="admin-page-intro document-intro"><div><p class="admin-eyebrow">${escapeHtml(manuscript.department)}</p><h1>${escapeHtml(manuscript.title)}</h1><p>Submitted by ${escapeHtml(manuscript.owner_name)}${manuscript.team_name ? ` · ${escapeHtml(manuscript.team_name)}` : ""}</p></div></div>
        ${workflowNote}
        ${submissionPanel}
        ${instructionPanel}
        ${validationPanel}
        ${schedulePanel}
        ${scheduleDetails}
        ${statusControl}
        ${sharePanel}
        <div class="document-layout"><section class="document-main-panel"><div class="document-section-heading"><div><h2>Manuscript</h2><p>Select a passage to anchor a comment to those words.</p></div></div>
            ${fileLink}
            ${filePreview}
            ${extractionNotice}
            ${editor}
            <div class="document-comment-toolbar"><span>REVIEW TEXT <small>Select words in the uploaded paper text to highlight and comment</small></span><button class="panel-link" type="button" id="general-comment-button">＋ General comment</button></div>
            ${body ? '<div class="document-body" id="document-body" tabindex="0" aria-label="Selectable manuscript text"></div>' : `<div class="document-no-text">${escapeHtml(data.extractionError || "The paper text could not be read automatically. The researcher can paste its text here to enable word-level comments and highlights.")}</div>`}
        </section><aside class="comments-panel"><div class="document-section-heading"><div><h2>Comments</h2><p>${data.comments.length} ${data.comments.length === 1 ? "comment" : "comments"} from your team</p></div></div>
            <div class="comment-composer" id="comment-composer" hidden><div class="composer-heading"><strong id="composer-title">Add a comment</strong><button type="button" id="cancel-comment" aria-label="Cancel comment">×</button></div><blockquote class="comment-quote-scroll" id="composer-excerpt" tabindex="0" aria-label="Selected passage" hidden></blockquote><form id="add-comment-form"><label for="new-comment">Your comment</label><textarea id="new-comment" name="body" rows="3" maxlength="3000" placeholder="Share clear, helpful feedback…" required></textarea><div class="composer-footer"><span id="comment-form-message" role="alert"></span><button class="button button-dark" type="submit">Post comment</button></div></form></div>
            <div class="comment-list"><div class="anchored-comment-list" id="anchored-comment-list"${anchoredComments.length ? "" : " hidden"}>${anchoredCommentCards}</div>${generalComments.length ? `<div class="general-comment-list"><h3>General comments</h3>${generalCommentCards}</div>` : ""}${data.comments.length ? "" : '<div class="admin-empty">No feedback yet. Select a passage or add a general comment to start the conversation.</div>'}</div></aside></div>`;
    if (body) renderDocumentText(document.querySelector("#document-body"), body, data.comments);
    requestAnimationFrame(alignAnchoredComments);
}

async function loadResearcherView(view, manuscriptId = null) {
    const preserveScroll = currentResearcherView === view;
    const scrollPosition = preserveScroll ? capturePageScroll() : null;
    currentResearcherView = view;
    document.querySelectorAll("[data-researcher-view]").forEach((button) => {
        button.classList.toggle("is-active", button.dataset.researcherView === view);
    });
    const titles = {
        dashboard: "Dashboard",
        manuscripts: currentUser.role === "coordinator"
            ? "Submission queue"
            : currentUser.role === "adviser"
                ? "Review manuscripts"
                : ["panelist", "reviewer"].includes(currentUser.role)
                    ? "Assigned manuscripts"
                    : "Manuscripts",
        teams: ["adviser", "coordinator", "panelist", "reviewer"].includes(currentUser.role) ? "My assigned teams" : "Adviser & teams",
        adviser: "Your Adviser",
        panelist: "Your Panelists",
        coordinator: "Your Research Coordinator",
        team: "Your Team",
        notifications: "Notifications",
        profile: "My profile",
        document: "Manuscript review",
    };
    document.querySelector("#researcher-page-title").textContent = titles[view] || titles.document;
    if (window.matchMedia("(max-width: 720px)").matches) closeResearcherSidebar();
    researcherContent.innerHTML = '<div class="admin-loading"><span class="loading-spinner" aria-hidden="true"></span>Loading your workspace…</div>';
    try {
        if (view === "document") {
            const data = await requestApi("manuscript", { query: { id: String(manuscriptId) } });
            if (!data.text?.body && data.file) {
                if (data.file.original_name.toLowerCase().endsWith(".doc")) {
                    data.extractionError = "This older DOC file can be downloaded, but automatic text extraction is unavailable. Convert it to PDF/DOCX or paste its text to enable anchored feedback.";
                } else {
                    try {
                        const body = await fetchDocumentText(data.file);
                        data.text = { body };
                        if (data.permissions.canEditText) {
                            try {
                                await requestApi("save-manuscript-text", {
                                    method: "POST",
                                    body: JSON.stringify({ manuscript_id: data.manuscript.id, body }),
                                });
                            } catch (error) {
                                data.extractionError = `Text was extracted for this review but could not be saved: ${readableError(error)}`;
                            }
                        }
                    } catch (error) {
                        data.extractionError = readableError(error);
                    }
                }
            }
            renderManuscriptDetail(data);
            return;
        }
        const actions = {
            dashboard: "researcher-dashboard",
            manuscripts: "researcher-manuscripts",
            teams: "researcher-teams",
            adviser: "researcher-teams",
            panelist: "researcher-teams",
            coordinator: "researcher-teams",
            team: "researcher-teams",
            notifications: "researcher-notifications",
            profile: "my-profile",
        };
        const data = await requestApi(actions[view]);
        if (view === "dashboard") renderResearcherDashboard(data);
        if (view === "manuscripts") renderResearcherManuscripts(data);
        if (["teams", "adviser", "panelist", "coordinator", "team"].includes(view)) renderTeams(data, view);
        if (view === "notifications") renderResearcherNotifications(data);
        if (view === "profile") renderResearcherProfile(data.profile);
    } catch (error) {
        researcherContent.innerHTML = `<div class="admin-panel admin-error"><strong>We couldn’t load this section.</strong><p>${escapeHtml(readableError(error))}</p><button class="button button-dark" type="button" data-researcher-retry="${escapeHtml(view)}">Try again</button></div>`;
    } finally {
        if (scrollPosition) restorePageScroll(scrollPosition);
    }
}

function updateResearcherUser(user) {
    const isStudentResearcher = user.role === "researcher";
    studentAssistant.hidden = !isStudentResearcher;
    if (!isStudentResearcher) {
        assistantPanel.hidden = true;
        assistantToggle.setAttribute("aria-expanded", "false");
        assistantToggle.setAttribute("aria-label", "Open AI research assistant");
        assistantUserId = null;
        assistantChatBody.hidden = true;
    } else if (String(user.id) !== assistantUserId) {
        assistantUserId = String(user.id);
        assistantMessages.replaceChildren();
        addAssistantMessage("Hi! I can look up your adviser, team, manuscripts, revisions, panelists, schedules, and notifications, or answer general research questions with local Ollama.", "bot");
        assistantChatBody.hidden = false;
    }
    const manuscriptLabel = user.role === "coordinator"
        ? "Submission queue"
        : user.role === "adviser"
            ? "Review manuscripts"
            : ["panelist", "reviewer"].includes(user.role)
                ? "Assigned manuscripts"
                : "Manuscripts";
    const workspaceLabel = user.role === "adviser"
        ? "ADVISER WORKSPACE"
        : user.role === "coordinator"
            ? "COORDINATOR WORKSPACE"
            : ["panelist", "reviewer"].includes(user.role)
                ? "PANELIST WORKSPACE"
                : "RESEARCH WORKSPACE";
    document.querySelector("#researcher-manuscripts-label").textContent = manuscriptLabel;
    const isResearcher = user.role === "researcher";
    document.querySelector("#researcher-support-label").hidden = !isResearcher;
    document.querySelector("#researcher-support-navigation").hidden = !isResearcher;
    document.querySelector("#researcher-review-teams-label").hidden = isResearcher;
    document.querySelector("#researcher-review-teams-navigation").hidden = isResearcher;
    document.querySelector("#researcher-sidebar .brand-copy span").textContent = workspaceLabel;
    document.querySelector("#researcher-user-name").textContent = user.name;
    document.querySelector("#researcher-user-email").textContent = user.email;
    setSidebarAvatar(document.querySelector("#researcher-avatar"), user);
}

function setSidebarOpen(sidebarId, backdropId, toggleId, isOpen, restoreFocus = true) {
    const sidebar = document.querySelector(sidebarId);
    const backdrop = document.querySelector(backdropId);
    const toggle = document.querySelector(toggleId);
    const app = sidebar.closest(".admin-app");
    const wasOpen = sidebar.classList.contains("is-open");
    const shouldReturnFocus = wasOpen && (sidebar.contains(document.activeElement) || document.activeElement === backdrop);

    if (isOpen) backdrop.hidden = false;
    sidebar.classList.toggle("is-open", isOpen);
    app.classList.toggle("sidebar-closed", !isOpen);
    sidebar.inert = !isOpen;
    toggle.setAttribute("aria-expanded", String(isOpen));
    toggle.setAttribute("aria-label", isOpen ? "Close navigation" : "Open navigation");
    toggle.textContent = isOpen ? "×" : "☰";
    if (!isOpen) backdrop.hidden = true;

    const hasOpenWorkspaceSidebar = (!adminApp.hidden && document.querySelector("#admin-sidebar").classList.contains("is-open"))
        || (!researcherApp.hidden && document.querySelector("#researcher-sidebar").classList.contains("is-open"));
    document.body.classList.toggle("sidebar-open", hasOpenWorkspaceSidebar);

    if (!isOpen && restoreFocus && shouldReturnFocus) {
        toggle.focus({ preventScroll: true });
    }
}

function closeResearcherSidebar(restoreFocus = true) {
    setSidebarOpen("#researcher-sidebar", "#researcher-sidebar-backdrop", "#researcher-sidebar-toggle", false, restoreFocus);
}

function openCommentComposer(selection = null, anchorRect = null) {
    const composer = document.querySelector("#comment-composer");
    const excerpt = document.querySelector("#composer-excerpt");
    const message = document.querySelector("#comment-form-message");
    currentManuscriptSelection = selection;
    message.textContent = "";
    const panel = composer.closest(".comments-panel");
    const panelTop = panel.getBoundingClientRect().top;
    const heading = panel.querySelector(".document-section-heading");
    const minTop = heading.offsetTop + heading.offsetHeight + 8;
    composer.style.top = `${Math.max(minTop, anchorRect ? anchorRect.top - panelTop : minTop)}px`;
    if (selection && selection.text.length > 1000) {
        message.textContent = "Select a shorter passage (up to 1,000 characters) to anchor your comment.";
        composer.hidden = false;
        excerpt.hidden = true;
        document.querySelector("#composer-title").textContent = "Passage is too long";
        return;
    }
    document.querySelector("#composer-title").textContent = selection ? "Comment on selected passage" : "Add a general comment";
    excerpt.textContent = selection ? `“${selection.text}”` : "";
    excerpt.hidden = !selection;
    composer.hidden = false;
    composer.querySelector("textarea").focus();
}

async function loadAdminView(view) {
    const preserveScroll = currentAdminView === view;
    const scrollPosition = preserveScroll ? capturePageScroll() : null;
    currentAdminView = view;
    document.querySelectorAll("[data-admin-view]").forEach((button) => {
        button.classList.toggle("is-active", button.dataset.adminView === view);
    });
    const titles = { dashboard: "Dashboard", manuscripts: "Manuscripts", users: "Users", logins: "System logins", notifications: "Notifications", profile: "My profile" };
    document.querySelector("#admin-page-title").textContent = titles[view] || "Dashboard";
    if (window.matchMedia("(max-width: 720px)").matches) closeAdminSidebar();
    adminContent.innerHTML = '<div class="admin-loading"><span class="loading-spinner" aria-hidden="true"></span>Loading your workspace…</div>';
    try {
        const data = await requestApi(`admin-${view}`);
        if (view === "dashboard") renderDashboard(data);
        if (view === "manuscripts") renderAdminManuscripts(data);
        if (view === "users") renderUsers(data);
        if (view === "logins") renderLogins(data);
        if (view === "notifications") renderNotifications(data);
        if (view === "profile") renderProfile(data.profile);
    } catch (error) {
        adminContent.innerHTML = `<div class="admin-panel admin-error"><strong>We couldn’t load this section.</strong><p>${escapeHtml(readableError(error))}</p><button class="button button-dark" type="button" data-retry-view="${escapeHtml(view)}">Try again</button></div>`;
    } finally {
        if (scrollPosition) restorePageScroll(scrollPosition);
    }
}

function updateAdminUser(user) {
    currentUser = user;
    document.querySelector("#sidebar-user-name").textContent = user.name;
    document.querySelector("#sidebar-user-email").textContent = user.email;
    setSidebarAvatar(document.querySelector("#admin-avatar"), user);
}

function closeAdminSidebar(restoreFocus = true) {
    setSidebarOpen("#admin-sidebar", "#sidebar-backdrop", "#sidebar-toggle", false, restoreFocus);
}

function updateSignedInUser(user) {
    closeAdminSidebar(false);
    closeResearcherSidebar(false);
    currentUser = user;
    document.documentElement.classList.toggle("landing-scrollbar", !user);
    document.querySelectorAll("[data-open-auth]").forEach((button) => {
        button.hidden = Boolean(user);
    });
    signedIn.hidden = !user;
    if (user) {
        signedInName.textContent = user.name;
        syncLabel.textContent = "Your workspace is up to date";
    }
    const isAdmin = user?.role === "admin";
    publicSite.hidden = Boolean(user);
    adminApp.hidden = !isAdmin;
    researcherApp.hidden = !user || isAdmin;
    const openDesktopSidebar = !window.matchMedia("(max-width: 720px)").matches;
    if (isAdmin) {
        setSidebarOpen("#admin-sidebar", "#sidebar-backdrop", "#sidebar-toggle", openDesktopSidebar, false);
        updateAdminUser(user);
        loadAdminView("dashboard");
    } else if (user) {
        setSidebarOpen("#researcher-sidebar", "#researcher-sidebar-backdrop", "#researcher-sidebar-toggle", openDesktopSidebar, false);
        updateResearcherUser(user);
        loadResearcherView("dashboard");
    }
}

async function refreshWorkspace() {
    try {
        const session = await requestApi("session");
        csrfToken = session.csrfToken;
        updateSignedInUser(session.user);
        if (!session.user) {
            syncLabel.textContent = "Log in to sync your workspace";
        }
    } catch (error) {
        syncLabel.textContent = "Workspace unavailable";
        console.error("Could not load NEMSU workspace:", error);
    }
}

document.querySelectorAll("[data-open-auth]").forEach((button) => {
    button.addEventListener("click", () => {
        setAuthMode(button.dataset.openAuth);
        authDialog.showModal();
    });
});

document.querySelectorAll("[data-scroll-target]").forEach((link) => {
    link.addEventListener("click", (event) => {
        const target = document.getElementById(link.dataset.scrollTarget);
        if (!target) return;
        event.preventDefault();
        const entryPath = new URL("index.php", window.location.href).pathname;
        window.history.replaceState(window.history.state, "", entryPath);
        target.scrollIntoView({
            behavior: window.matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth",
        });
    });
});

document.querySelectorAll("[data-auth-tab]").forEach((tab) => {
    tab.addEventListener("click", () => setAuthMode(tab.dataset.authTab));
});

document.querySelectorAll("[data-close-auth]").forEach((button) => {
    button.addEventListener("click", () => authDialog.close());
});

authDialog.addEventListener("click", (event) => {
    if (event.target === authDialog) authDialog.close();
});

async function submitAuth(event, action, form) {
    event.preventDefault();
    showMessage("");
    setBusy(form, true);
    try {
        const payload = Object.fromEntries(new FormData(form).entries());
        const result = await requestApi(action, {
            method: "POST",
            body: JSON.stringify(payload),
        });
        if (result.pendingApproval) {
            form.reset();
            showMessage(result.message, false);
            return;
        }
        csrfToken = result.csrfToken;
        authDialog.close();
        form.reset();
        await refreshWorkspace();
    } catch (error) {
        showMessage(error.message);
    } finally {
        setBusy(form, false);
    }
}

loginForm.addEventListener("submit", (event) => submitAuth(event, "login", loginForm));
registerForm.addEventListener("submit", (event) => submitAuth(event, "register", registerForm));

document.querySelector("#forgot-password-button").addEventListener("click", () => setAuthMode("forgot"));
document.querySelector("#back-to-login-button").addEventListener("click", () => setAuthMode("login"));

forgotPasswordForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    showMessage("");
    setBusy(forgotPasswordForm, true);
    try {
        const payload = Object.fromEntries(new FormData(forgotPasswordForm).entries());
        const result = await requestApi("request-password-reset", {
            method: "POST",
            body: JSON.stringify(payload),
        });
        forgotPasswordForm.reset();
        showMessage(result.message, false);
    } catch (error) {
        showMessage(readableError(error));
    } finally {
        setBusy(forgotPasswordForm, false);
    }
});

resetPasswordForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    showMessage("");
    const payload = Object.fromEntries(new FormData(resetPasswordForm).entries());
    if (payload.password !== payload.password_confirmation) {
        showMessage("The passwords do not match.");
        return;
    }
    setBusy(resetPasswordForm, true);
    try {
        const result = await requestApi("reset-password", {
            method: "POST",
            body: JSON.stringify({ token: resetToken, password: payload.password }),
        });
        resetPasswordForm.reset();
        window.history.replaceState(window.history.state, "", new URL("index.php", window.location.href).pathname);
        setAuthMode("login");
        showMessage(result.message, false);
    } catch (error) {
        showMessage(readableError(error));
    } finally {
        setBusy(resetPasswordForm, false);
    }
});

if (resetToken) {
    setAuthMode("reset");
    authDialog.showModal();
}

document.querySelector("#logout-button").addEventListener("click", async () => {
    try {
        await requestApi("logout", { method: "POST", body: JSON.stringify({}) });
        await refreshWorkspace();
    } catch (error) {
        syncLabel.textContent = error.message;
    }
});

document.querySelector("#admin-logout").addEventListener("click", async () => {
    try {
        await requestApi("logout", { method: "POST", body: JSON.stringify({}) });
        await refreshWorkspace();
    } catch (error) {
        adminContent.innerHTML = `<div class="admin-panel admin-error"><strong>Could not log out.</strong><p>${escapeHtml(readableError(error))}</p></div>`;
    }
});

document.querySelectorAll("[data-admin-view]").forEach((button) => {
    button.addEventListener("click", () => loadAdminView(button.dataset.adminView));
});

document.querySelector("#sidebar-toggle").addEventListener("click", () => {
    const sidebar = document.querySelector("#admin-sidebar");
    setSidebarOpen("#admin-sidebar", "#sidebar-backdrop", "#sidebar-toggle", !sidebar.classList.contains("is-open"));
});

document.querySelector("#sidebar-backdrop").addEventListener("click", closeAdminSidebar);
document.querySelector("#admin-sidebar-close").addEventListener("click", closeAdminSidebar);

document.querySelectorAll("[data-researcher-view]").forEach((button) => {
    button.addEventListener("click", () => loadResearcherView(button.dataset.researcherView));
});

assistantToggle.addEventListener("click", () => {
    const isOpening = assistantPanel.hidden;
    assistantPanel.hidden = !isOpening;
    assistantToggle.setAttribute("aria-expanded", String(isOpening));
    assistantToggle.setAttribute("aria-label", isOpening ? "Close AI research assistant" : "Open AI research assistant");
    if (isOpening) assistantInput.focus();
});

document.querySelector(".assistant-close").addEventListener("click", () => {
    assistantPanel.hidden = true;
    assistantToggle.setAttribute("aria-expanded", "false");
    assistantToggle.setAttribute("aria-label", "Open AI research assistant");
    assistantToggle.focus();
});

assistantForm.addEventListener("submit", (event) => {
    event.preventDefault();
    sendAssistantMessage(assistantInput.value);
});

studentAssistant.addEventListener("click", (event) => {
    const templateButton = event.target.closest("[data-assistant-template]");
    if (templateButton) {
        assistantInput.value = templateButton.dataset.assistantTemplate;
        assistantInput.focus();
        return;
    }
    const promptButton = event.target.closest("[data-assistant-prompt]");
    if (promptButton) sendAssistantMessage(promptButton.dataset.assistantPrompt);
});

assistantGuideToggle.addEventListener("click", () => {
    setAssistantGuideOpen(assistantGuide.hidden);
});

document.querySelector("#researcher-sidebar-toggle").addEventListener("click", () => {
    const sidebar = document.querySelector("#researcher-sidebar");
    setSidebarOpen("#researcher-sidebar", "#researcher-sidebar-backdrop", "#researcher-sidebar-toggle", !sidebar.classList.contains("is-open"));
});

document.querySelector("#researcher-sidebar-backdrop").addEventListener("click", closeResearcherSidebar);
document.querySelector("#researcher-sidebar-close").addEventListener("click", closeResearcherSidebar);

document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    if (!adminApp.hidden && document.querySelector("#admin-sidebar").classList.contains("is-open")) {
        closeAdminSidebar();
    } else if (!researcherApp.hidden && document.querySelector("#researcher-sidebar").classList.contains("is-open")) {
        closeResearcherSidebar();
    }
});

document.querySelector("#researcher-logout").addEventListener("click", async () => {
    try {
        await requestApi("logout", { method: "POST", body: JSON.stringify({}) });
        await refreshWorkspace();
    } catch (error) {
        researcherContent.innerHTML = `<div class="admin-panel admin-error"><strong>Could not log out.</strong><p>${escapeHtml(readableError(error))}</p></div>`;
    }
});

adminContent.addEventListener("click", async (event) => {
    const viewButton = event.target.closest("[data-admin-view]");
    if (viewButton) {
        await loadAdminView(viewButton.dataset.adminView);
        return;
    }
    const retryButton = event.target.closest("[data-retry-view]");
    if (retryButton) {
        await loadAdminView(retryButton.dataset.retryView);
        return;
    }
    const readButton = event.target.closest("[data-mark-read]");
    if (readButton) {
        readButton.disabled = true;
        try {
            await requestApi("admin-notifications-read", {
                method: "POST",
                body: JSON.stringify({ id: readButton.dataset.markRead }),
            });
            await loadAdminView("notifications");
        } catch (error) {
            readButton.disabled = false;
            const message = adminContent.querySelector(".profile-form-message");
            if (message) {
                message.textContent = error.message;
                message.hidden = false;
            } else {
                readButton.textContent = error.message;
            }
        }
        return;
    }

    const deleteButton = event.target.closest("[data-delete-user]");
    if (deleteButton) {
        if (!window.confirm("Soft delete this account? The account will stop being able to log in, but its records will remain.")) return;
        deleteButton.disabled = true;
        try {
            await requestApi("admin-soft-delete-user", {
                method: "POST",
                body: JSON.stringify({ user_id: deleteButton.dataset.deleteUser }),
            });
            await loadAdminView("users");
        } catch (error) {
            deleteButton.disabled = false;
            deleteButton.textContent = readableError(error);
        }
        return;
    }

    const restoreButton = event.target.closest("[data-restore-user]");
    if (restoreButton) {
        if (!window.confirm("Restore this account and allow it to log in as active?")) return;
        restoreButton.disabled = true;
        try {
            await requestApi("admin-restore-user", {
                method: "POST",
                body: JSON.stringify({ user_id: restoreButton.dataset.restoreUser }),
            });
            await loadAdminView("users");
        } catch (error) {
            restoreButton.disabled = false;
            restoreButton.textContent = readableError(error);
        }
        return;
    }

    const accountButton = event.target.closest("[data-account-user]");
    if (accountButton) {
        const nextStatus = accountButton.dataset.accountStatus;
        const isSuspending = nextStatus === "suspended";
        const confirmation = isSuspending
            ? "Suspend this account? The user will be signed out and will not be able to log in."
            : "Approve or reactivate this account so the user can log in?";
        if (!window.confirm(confirmation)) return;
        accountButton.disabled = true;
        try {
            await requestApi("admin-update-account-status", {
                method: "POST",
                body: JSON.stringify({
                    user_id: accountButton.dataset.accountUser,
                    account_status: nextStatus,
                }),
            });
            await loadAdminView("users");
        } catch (error) {
            accountButton.disabled = false;
            accountButton.textContent = readableError(error);
        }
    }
});

researcherContent.addEventListener("click", async (event) => {
    const viewButton = event.target.closest("[data-researcher-view]");
    if (viewButton) {
        await loadResearcherView(viewButton.dataset.researcherView);
        return;
    }
    const manuscriptButton = event.target.closest("[data-open-manuscript]");
    if (manuscriptButton) {
        await loadResearcherView("document", manuscriptButton.dataset.openManuscript);
        return;
    }
    const removeCollaboratorButton = event.target.closest("[data-remove-collaborator]");
    if (removeCollaboratorButton) {
        if (!window.confirm("Remove this student's access to the manuscript? Their share record will remain stored.")) return;
        removeCollaboratorButton.disabled = true;
        try {
            await requestApi("revoke-manuscript-share", {
                method: "POST",
                body: JSON.stringify({
                    manuscript_id: currentManuscript.manuscript.id,
                    user_id: removeCollaboratorButton.dataset.removeCollaborator,
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            removeCollaboratorButton.disabled = false;
            removeCollaboratorButton.textContent = readableError(error);
        }
        return;
    }
    const closeInstructionButton = event.target.closest("[data-close-instruction]");
    if (closeInstructionButton) {
        closeInstructionButton.disabled = true;
        try {
            await requestApi("update-adviser-instruction", {
                method: "POST",
                body: JSON.stringify({
                    instruction_id: closeInstructionButton.dataset.closeInstruction,
                    status: "closed",
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            closeInstructionButton.disabled = false;
            closeInstructionButton.textContent = readableError(error);
        }
        return;
    }
    const retryButton = event.target.closest("[data-researcher-retry]");
    if (retryButton) {
        await loadResearcherView(retryButton.dataset.researcherRetry);
        return;
    }
    if (event.target.closest("#general-comment-button")) {
        openCommentComposer();
        return;
    }
    if (event.target.closest("#cancel-comment")) {
        document.querySelector("#comment-composer").hidden = true;
        currentManuscriptSelection = null;
        return;
    }
    const focusButton = event.target.closest("[data-focus-comment]");
    if (focusButton) {
        const selectedId = String(focusButton.dataset.focusComment);
        researcherContent.querySelectorAll(".document-highlight").forEach((mark) => {
            const matches = mark.dataset.commentIds.split(",").includes(selectedId);
            mark.classList.toggle("is-selected", matches);
            if (matches) mark.scrollIntoView({ behavior: "smooth", block: "center" });
        });
        researcherContent.querySelectorAll(".comment-card").forEach((card) => {
            card.classList.toggle("is-selected", card.id === `comment-${selectedId}`);
        });
        return;
    }
    const notificationButton = event.target.closest("[data-researcher-mark-read]");
    if (notificationButton) {
        notificationButton.disabled = true;
        try {
            await requestApi("mark-notification-read", {
                method: "POST",
                body: JSON.stringify({ id: notificationButton.dataset.researcherMarkRead }),
            });
            await loadResearcherView("notifications");
        } catch (error) {
            notificationButton.disabled = false;
            notificationButton.textContent = readableError(error);
        }
    }
});

researcherContent.addEventListener("mouseup", (event) => {
    const documentBody = event.target.closest("#document-body");
    if (!documentBody) return;
    const selection = window.getSelection();
    if (!selection || selection.isCollapsed || !selection.toString().trim()) return;
    const range = selection.getRangeAt(0);
    if (!documentBody.contains(range.commonAncestorContainer)) return;
    const preceding = range.cloneRange();
    preceding.selectNodeContents(documentBody);
    preceding.setEnd(range.startContainer, range.startOffset);
    const start = preceding.toString().length;
    openCommentComposer({
        start,
        end: start + selection.toString().length,
        text: selection.toString(),
    }, range.getBoundingClientRect());
});

window.addEventListener("resize", () => requestAnimationFrame(alignAnchoredComments));

researcherContent.addEventListener("submit", async (event) => {
    if (event.target.id === "adviser-instruction-form") {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = form.querySelector('[role="alert"]');
        button.disabled = true;
        button.textContent = "Posting…";
        message.hidden = true;
        try {
            await requestApi("post-adviser-instruction", {
                method: "POST",
                body: JSON.stringify({
                    ...Object.fromEntries(new FormData(form).entries()),
                    manuscript_id: currentManuscript.manuscript.id,
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            button.disabled = false;
            button.textContent = "Post instruction";
        }
        return;
    }

    if (event.target.matches(".instruction-response-form")) {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = form.querySelector('[role="alert"]');
        button.disabled = true;
        button.textContent = "Saving…";
        message.hidden = true;
        try {
            await requestApi("update-adviser-instruction", {
                method: "POST",
                body: JSON.stringify({
                    instruction_id: form.dataset.instructionId,
                    status: "addressed",
                    student_response: new FormData(form).get("student_response"),
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            button.disabled = false;
            button.textContent = "Mark addressed";
        }
        return;
    }

    if (event.target.id === "coordinator-validation-form") {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = form.querySelector('[role="alert"]');
        const values = Object.fromEntries(new FormData(form).entries());
        button.disabled = true;
        button.textContent = "Saving…";
        message.hidden = true;
        try {
            await requestApi("coordinator-validate-manuscript", {
                method: "POST",
                body: JSON.stringify({
                    ...values,
                    manuscript_id: currentManuscript.manuscript.id,
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            button.disabled = false;
            button.textContent = "Save validation";
        }
        return;
    }

    if (event.target.id === "panel-schedule-form") {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = form.querySelector('[role="alert"]');
        const values = Object.fromEntries(new FormData(form).entries());
        values.panelist_ids = new FormData(form).getAll("panelist_ids");
        button.disabled = true;
        button.textContent = "Saving schedule…";
        message.hidden = true;
        try {
            await requestApi("schedule-panel-review", {
                method: "POST",
                body: JSON.stringify({
                    ...values,
                    manuscript_id: currentManuscript.manuscript.id,
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            button.disabled = false;
            button.textContent = currentManuscript.panelSchedule ? "Update panel schedule" : "Schedule panel review";
        }
        return;
    }

    if (event.target.id === "share-manuscript-form") {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = document.querySelector("#share-form-message");
        button.disabled = true;
        button.textContent = "Adding…";
        message.hidden = true;
        try {
            await requestApi("share-manuscript", {
                method: "POST",
                body: JSON.stringify({
                    ...Object.fromEntries(new FormData(form).entries()),
                    manuscript_id: currentManuscript.manuscript.id,
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            button.disabled = false;
            button.textContent = "Add collaborator";
        }
        return;
    }

    if (event.target.id === "submit-manuscript-form") {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = document.querySelector("#submission-message");
        button.disabled = true;
        button.textContent = "Submitting…";
        message.hidden = true;
        try {
            const textForm = document.querySelector("#manuscript-text-form");
            if (textForm) {
                const body = String(new FormData(textForm).get("body") || "");
                if (body !== (currentManuscript.text?.body || "")) {
                    await requestApi("save-manuscript-text", {
                        method: "POST",
                        body: JSON.stringify({ manuscript_id: currentManuscript.manuscript.id, body }),
                    });
                }
            }
            const submission = {
                manuscript_id: currentManuscript.manuscript.id,
            };
            const teamId = new FormData(form).get("team_id");
            if (teamId) submission.team_id = teamId;
            await requestApi("submit-manuscript", {
                method: "POST",
                body: JSON.stringify(submission),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            button.disabled = false;
            button.textContent = "Submit to coordinator";
        }
        return;
    }

    if (event.target.id === "manuscript-status-form") {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        const message = document.querySelector("#status-save-message");
        button.disabled = true;
        button.textContent = "Updating…";
        message.textContent = "";
        try {
            await requestApi("update-manuscript-status", {
                method: "POST",
                body: JSON.stringify({
                    manuscript_id: currentManuscript.manuscript.id,
                    status: new FormData(form).get("status"),
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            button.disabled = false;
            button.textContent = "Update status";
        }
        return;
    }

    if (event.target.id === "upload-manuscript-form") {
        event.preventDefault();
        const form = event.target;
        const message = document.querySelector("#upload-message");
        const submit = form.querySelector('button[type="submit"]');
        submit.disabled = true;
        submit.textContent = "Preparing paper…";
        message.hidden = true;
        message.classList.remove("is-info");
        try {
            const file = form.querySelector('input[name="document"]').files[0];
            let paperText = String(new FormData(form).get("manuscript_text") || "").trim();
            const extension = file.name.split(".").pop().toLowerCase();
            if (!paperText && ["pdf", "docx"].includes(extension)) {
                submit.textContent = "Reading paper text…";
                try {
                    paperText = await extractDocumentText(file.name, file);
                    form.querySelector('textarea[name="manuscript_text"]').value = paperText;
                } catch (error) {
                    if (!error.message.startsWith("No selectable text was found")) throw error;
                    message.textContent = `${error.message} The file will still upload; the researcher can add review text later.`;
                    message.classList.add("is-info");
                    message.hidden = false;
                }
            } else if (!paperText && extension === "doc") {
                message.textContent = "This older DOC file will upload and remain downloadable, but comments need pasted text. Convert it to PDF/DOCX or paste its text above for in-app review.";
                message.classList.add("is-info");
                message.hidden = false;
            }
            const uploadData = new FormData(form);
            uploadData.set("manuscript_text", paperText);
            submit.textContent = "Uploading…";
            const result = await requestApi("upload-manuscript", {
                method: "POST",
                body: uploadData,
            });
            await loadResearcherView("document", result.manuscriptId);
        } catch (error) {
            message.textContent = readableError(error);
            message.classList.remove("is-info");
            message.hidden = false;
            submit.disabled = false;
            submit.textContent = "Save draft";
        }
        return;
    }

    if (event.target.id === "manuscript-text-form") {
        event.preventDefault();
        const form = event.target;
        const submit = form.querySelector('button[type="submit"]');
        const message = document.querySelector("#text-save-message");
        submit.disabled = true;
        submit.textContent = "Saving…";
        message.hidden = true;
        try {
            await requestApi("save-manuscript-text", {
                method: "POST",
                body: JSON.stringify({
                    manuscript_id: currentManuscript.manuscript.id,
                    body: new FormData(form).get("body"),
                }),
            });
            message.textContent = "Manuscript text saved. Your team can now comment on selected passages.";
            message.hidden = false;
            const body = String(new FormData(form).get("body") || "");
            currentManuscript.text = { body };
            const documentBody = researcherContent.querySelector("#document-body");
            if (body && !documentBody) {
                await loadResearcherView("document", currentManuscript.manuscript.id);
            } else if (documentBody) {
                renderDocumentText(documentBody, body, currentManuscript.comments);
                requestAnimationFrame(alignAnchoredComments);
            }
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
        } finally {
            submit.disabled = false;
            submit.textContent = "Save text";
        }
        return;
    }

    if (event.target.id === "add-comment-form") {
        event.preventDefault();
        const form = event.target;
        const submit = form.querySelector('button[type="submit"]');
        const message = document.querySelector("#comment-form-message");
        const commentBody = String(new FormData(form).get("body") || "").trim();
        submit.disabled = true;
        submit.textContent = "Posting…";
        message.textContent = "";
        try {
            await requestApi("add-comment", {
                method: "POST",
                body: JSON.stringify({
                    manuscript_id: currentManuscript.manuscript.id,
                    body: commentBody,
                    excerpt: currentManuscriptSelection?.text || "",
                    selection_start: currentManuscriptSelection?.start ?? null,
                    selection_end: currentManuscriptSelection?.end ?? null,
                }),
            });
            await loadResearcherView("document", currentManuscript.manuscript.id);
        } catch (error) {
            message.textContent = readableError(error);
            submit.disabled = false;
            submit.textContent = "Post comment";
        }
        return;
    }

    if (event.target.id === "researcher-profile-form") {
        event.preventDefault();
        const form = event.target;
        const submit = form.querySelector('button[type="submit"]');
        const message = document.querySelector("#researcher-profile-message");
        submit.disabled = true;
        submit.textContent = "Saving…";
        message.hidden = true;
        try {
            const imageForm = document.querySelector("#researcher-profile-image-form");
            const result = await saveProfileChanges(form, imageForm, "my-profile");
            currentUser = result.profile;
            updateResearcherUser(currentUser);
            const statusMessage = result.pictureError
                ? `Your profile details were saved, but the picture was not: ${readableError(result.pictureError)}`
                : result.pictureSaved
                    ? "Your profile details and picture have been saved."
                    : "Your profile details have been saved.";
            renderResearcherProfile(currentUser, statusMessage, Boolean(result.pictureError));
        } catch (error) {
            message.textContent = readableError(error);
            message.hidden = false;
            submit.disabled = false;
            submit.textContent = "Save changes";
        }
    }

    if (event.target.id === "researcher-profile-image-form") {
        event.preventDefault();
        await uploadProfileImage(
            event.target,
            event.target.querySelector("#researcher-profile-image-message"),
            (profile) => {
                currentUser = profile;
                updateResearcherUser(profile);
                renderResearcherProfile(profile, "Your profile picture has been saved.");
            },
        );
    }
});

adminContent.addEventListener("input", (event) => {
    if (event.target.id !== "user-search") return;
    const query = event.target.value.trim().toLowerCase();
    adminContent.querySelectorAll("[data-user-search]").forEach((row) => {
        row.hidden = !row.dataset.userSearch.includes(query);
    });
});

adminContent.addEventListener("submit", async (event) => {
    if (event.target.matches("[data-user-assignment]")) {
        event.preventDefault();
        const form = event.target;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = "Saving…";
        try {
            await requestApi("admin-assign-user", {
                method: "POST",
                body: JSON.stringify(Object.fromEntries(new FormData(form).entries())),
            });
            await loadAdminView("users");
        } catch (error) {
            button.disabled = false;
            button.textContent = readableError(error);
        }
        return;
    }

    if (event.target.id === "profile-image-form") {
        event.preventDefault();
        await uploadProfileImage(
            event.target,
            event.target.querySelector("#profile-image-message"),
            (profile) => {
                updateAdminUser(profile);
                renderProfile(profile, "Your profile picture has been saved.");
            },
        );
        return;
    }

    if (event.target.id !== "profile-form") return;
    event.preventDefault();
    const submitButton = event.target.querySelector('button[type="submit"]');
    const message = document.querySelector("#profile-form-message");
    submitButton.disabled = true;
    submitButton.textContent = "Saving…";
    message.hidden = true;
    try {
        const imageForm = document.querySelector("#profile-image-form");
        const result = await saveProfileChanges(event.target, imageForm, "admin-profile");
        updateAdminUser(result.profile);
        const statusMessage = result.pictureError
            ? `Your profile details were saved, but the picture was not: ${readableError(result.pictureError)}`
            : result.pictureSaved
                ? "Your profile details and picture have been saved."
                : "Your profile details have been saved.";
        renderProfile(result.profile, statusMessage, Boolean(result.pictureError));
    } catch (error) {
        message.textContent = error.message;
        message.hidden = false;
        submitButton.disabled = false;
        submitButton.textContent = "Save changes";
    }
});

refreshWorkspace();
