<?php
declare(strict_types=1);

session_start();

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: /index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    $username = trim((string)($_POST['username'] ?? ''));
    $remember = isset($_POST['remember']);

    if ($username === '') {
        $error = 'Bitte einen Namen eingeben.';
    } else {
        require_once __DIR__ . '/include/db.php';

        $stmt = $db->prepare('SELECT id FROM users WHERE name = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $insert = $db->prepare('INSERT INTO users (name) VALUES (?)');
            $insert->bind_param('s', $username);
            $insert->execute();
        }

        $_SESSION['user_name'] = $username;

        if ($remember) {
            setcookie(session_name(), session_id(), time() + 60 * 60 * 24 * 30, '/');
        }

        header('Location: /index.php');
        exit;
    }
}

$isLoggedIn = isset($_SESSION['user_name']);
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/styles/main.css">
    <title>Projektmanagement</title>
</head>
<body>

    <!-- LOGIN OVERLAY -->
    <div id="loginOverlay" class="overlay <?= $isLoggedIn ? '' : 'overlay-active' ?>">
        <div class="overlay-content login-form">
            <h2>Anmelden</h2>

            <form method="post">
                <?php if ($error !== null): ?>
                    <div class="form-error">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <fieldset>
                    <div class="form-group">
                        <label for="username">Name</label>
                        <input type="text" id="username" name="username" placeholder="Name" autocomplete="username" required>
                    </div>

                    <div class="form-group checkbox">
                        <input type="checkbox" id="stayLoggedIn" name="remember">
                        <label for="stayLoggedIn">Angemeldet bleiben</label>
                    </div>
                </fieldset>

                <button type="submit" name="login_submit" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>

    <!-- HAUPTSEITE -->
    <div id="mainContent" class="main-content" style="display: <?= $isLoggedIn ? 'block' : 'none' ?>;">

        <header class="header">
            <div class="header-left">
                <h1>Dashboard</h1>
            </div>
            <div class="header-right">
                <span class="user-name"><?= htmlspecialchars($_SESSION['user_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                <button class="btn btn-logout" onclick="logout()">Logout</button>
            </div>
        </header>

        <div class="container">
            <div id="dashboardView" class="dashboard-view">
                <div class="projects-header">
                    <h2>Meine Projekte</h2>
                    <button class="btn btn-primary btn-create" onclick="openCreateProjectOverlay()">+ Neues Projekt erstellen</button>
                </div>
                <div class="projects-grid" id="projectsGrid">
                </div>
            </div>
        </div>
    </div>

    <!-- CREATE PROJECT OVERLAY -->
    <div id="createProjectOverlay" class="overlay">
        <div class="overlay-content project-form large">
            <h2>Neues Projekt erstellen</h2>
            <form id="createProjectForm" class="form-create-project">
                <fieldset>
                    <div class="form-group">
                        <label for="projectName">Projektname</label>
                        <input type="text" id="projectName" name="name" placeholder="Projektname" autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="projectDescription">Beschreibung</label>
                        <input type="text" id="projectDescription" name="description" placeholder="Beschreibung" autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="projectDueDate">Fälligkeitsdatum</label>
                        <input type="date" id="projectDueDate" name="due_date" autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="personSearch">Personen zuweisen</label>
                        <div class="dropdown-container">
                            <div class="dropdown-input" onclick="toggleDropdown()">
                                <input type="text" id="personSearch" name="person_search" placeholder="Person hinzufügen" autocomplete="off" oninput="filterPersons()">
                                <span class="close-icon" onclick="clearPersonInput()">✕</span>
                            </div>
                            <div class="dropdown-list" id="personDropdown"></div>
                        </div>
                        <div class="selected-persons" id="selectedPersons"></div>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Projekt speichern</button>
                    <button type="button" class="btn btn-secondary" onclick="closeCreateProjectOverlay()">Abbrechen</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT PROJECT OVERLAY -->
    <div id="editProjectOverlay" class="overlay">
        <div class="overlay-content project-form">
            <h2>Projekt bearbeiten</h2>
            <form id="editProjectForm" class="form-edit-project">
                <fieldset>
                    <div class="form-group">
                        <label for="editProjectTitle">Projektname</label>
                        <input type="text" id="editProjectTitle" name="name" autocomplete="off" class="project-title-input">
                    </div>

                    <div class="form-group">
                        <label for="editProjectDesc">Beschreibung</label>
                        <input type="text" id="editProjectDesc" name="description" autocomplete="off" class="project-desc-input">
                    </div>

                    <div class="form-group">
                        <label for="editDueDate">Fälligkeitsdatum</label>
                        <input type="date" id="editDueDate" name="due_date" autocomplete="off" class="due-date-input">
                    </div>
                </fieldset>

                <fieldset>
                    <div class="form-group">
                        <label>Erinnerung einstellen</label>
                        <div class="reminder-options">
                            <button type="button" class="reminder-btn" data-days="1">1 Tag vorher</button>
                            <button type="button" class="reminder-btn" data-days="3">3 Tage vorher</button>
                            <button type="button" class="reminder-btn" data-days="7">1 Woche vorher</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Erinnerung per</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="reminderEmail" name="reminder_email">
                                <label for="reminderEmail">Email</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="reminderPush" name="reminder_push">
                                <label for="reminderPush">Push-Benachrichtigung</label>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Speichern</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditProjectOverlay()">Schliessen</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/form-vorlage/script.js"></script>
    <script>
        const LOGGED_IN_USER = <?= json_encode($_SESSION['user_name'] ?? null) ?>;
    </script>
</body>
</html>