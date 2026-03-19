<?php
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Projektmanagement</title>
    <link rel="stylesheet" href="assets/styles/main.css">
</head>
<body>
    <!-- LOGIN OVERLAY -->
    <div id="loginOverlay" class="overlay overlay-active">
        <div class="overlay-content login-form">
            <h2>Anmelden</h2>
            <form id="loginForm">
                <div class="form-group">
                    <input type="text" id="loginName" placeholder="Name" required>
                </div>
                <div class="form-group">
                    <input type="password" id="loginPassword" placeholder="Password" required>
                </div>
                <div class="form-group checkbox">
                    <input type="checkbox" id="stayLoggedIn">
                    <label for="stayLoggedIn">Angemeldet bleiben</label>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
                <a href="#" class="forgot-password">Passwort vergessen?</a>
            </form>
        </div>
    </div>

    <!-- HAUPTSEITE (versteckt bis Login) -->
    <div id="mainContent" class="main-content" style="display: none;">
        <!-- HEADER -->
        <header class="header">
            <div class="header-left">
                <h1>Dashboard</h1>
            </div>
            <div class="header-right">
                <span class="user-name">Aurora Chiera</span>
                <button class="btn btn-logout" onclick="logout()">Logout</button>
            </div>
        </header>

        <!-- DASHBOARD CONTENT -->
        <div class="container">
            <!-- PROJEKT CARDS GRID -->
            <div id="dashboardView" class="dashboard-view">
                <div class="projects-header">
                    <h2>Meine Projekte</h2>
                    <button class="btn btn-primary btn-create" onclick="openCreateProjectOverlay()">+ Neues Projekt erstellen</button>
                </div>
                <div class="projects-grid" id="projectsGrid">
                    <!-- Projects werden hier eingefügt -->
                </div>
            </div>
        </div>
    </div>

    <!-- CREATE PROJECT OVERLAY -->
    <div id="createProjectOverlay" class="overlay">
        <div class="overlay-content project-form large">
            <h2>Neues Projekt erstellen</h2>
            <form id="createProjectForm" class="form-create-project">
                <div class="form-group">
                    <input type="text" placeholder="Projektname" id="projectName" required>
                </div>
                <div class="form-group">
                    <input type="text" placeholder="Beschreibung" id="projectDescription" required>
                </div>
                <div class="form-group">
                <label>Fälligkeitsdatum</label>
                <input type="date" id="projectDueDate" required>
                </div>
                <div class="form-group">
                    <label>Personen zuweisen</label>
                    <div class="dropdown-container">
                        <div class="dropdown-input" onclick="toggleDropdown()">
                            <input type="text" placeholder="Person hinzufügen" id="personSearch" oninput="filterPersons()">
                            <span class="close-icon" onclick="clearPersonInput()">✕</span>
                        </div>
                        <div class="dropdown-list" id="personDropdown">
                            <!-- Wird dynamisch gefüllt -->
                        </div>
                    </div>
                    <div class="selected-persons" id="selectedPersons"></div>
                </div>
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
            <h2>Projektbearbeiten</h2>
            <form id="editProjectForm" class="form-edit-project">
                <div class="form-group">
                    <input type="text" placeholder="Website Relaunch" id="editProjectTitle" class="project-title-input">
                </div>
                <div class="form-group">
                    <input type="text" placeholder="Neue Version der Website entwickeln und veröffentlichen." id="editProjectDesc" class="project-desc-input">
                </div>

                <div class="form-section">
                    <label>Fälligkeitsdatum:</label>
                    <input type="date" id="editDueDate" class="due-date-input">
                </div>

                <div class="form-section">
                    <label>Erinnerung einstellen:</label>
                    <div class="reminder-options">
                        <button type="button" class="reminder-btn" data-days="1">1 Tag vorher</button>
                        <button type="button" class="reminder-btn" data-days="3">3 Tage vorher</button>
                        <button type="button" class="reminder-btn" data-days="7">1 Woche vorher</button>
                    </div>
                </div>

                <div class="form-section">
                    <label>Erinnerung per:</label>
                    <div class="checkbox-group">
                        <div class="checkbox-item">
                            <input type="checkbox" id="reminderEmail" checked>
                            <label for="reminderEmail">Email</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="reminderPush" checked>
                            <label for="reminderPush">Push-Benachrichtigung</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" id="reminderBoth" checked>
                            <label for="reminderBoth">Beides</label>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Speichern</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditProjectOverlay()">Schliessen</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/form-vorlage/script.js"></script>
</body>
</html>