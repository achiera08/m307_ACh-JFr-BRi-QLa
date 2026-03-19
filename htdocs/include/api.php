<?php
require_once 'db.php';
require_once 'functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ===== ALLE PROJEKTE ABRUFEN =====
if ($action === 'projects' && $method === 'GET') {
    $stmt = $db->prepare("
        SELECT 
            p.id,
            p.name,
            p.description,
            p.due_date,
            GROUP_CONCAT(u.name ORDER BY u.name SEPARATOR ', ') AS assigned_to
        FROM projects p
        LEFT JOIN project_assignments pa ON p.id = pa.project_id
        LEFT JOIN users u ON pa.user_id = u.id
        GROUP BY p.id, p.name, p.description, p.due_date
        ORDER BY p.due_date ASC
    ");

    $stmt->execute();
    $result = $stmt->get_result();
    $projects = $result->fetch_all(MYSQLI_ASSOC);

    successResponse($projects, 'Projekte geladen');
}

// ===== PROJEKT ERSTELLEN =====
if ($action === 'project-create' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $name           = sanitize($data['name'] ?? '');
    $description    = sanitize($data['description'] ?? '');
    $due_date       = $data['due_date'] ?? '';
    $assigned_users = $data['assigned_users'] ?? [];

    if (empty($name) || empty($description) || empty($due_date)) {
        errorResponse('Alle Felder sind erforderlich.');
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date) || !strtotime($due_date)) {
        errorResponse('Ungültiges Datumsformat.');
    }

    $check = $db->prepare('SELECT id FROM projects WHERE name = ?');
    $check->bind_param('s', $name);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        errorResponse('Ein Projekt mit diesem Namen existiert bereits.');
    }

    $stmt = $db->prepare('INSERT INTO projects (name, description, due_date) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $name, $description, $due_date);

    if (!$stmt->execute()) {
        errorResponse('Fehler beim Erstellen des Projekts.');
    }

    $project_id = $stmt->insert_id;

    if (!empty($assigned_users)) {
        $assign_stmt = $db->prepare('INSERT INTO project_assignments (project_id, user_id) VALUES (?, ?)');

        foreach ($assigned_users as $user_id) {
            $user_id = intval($user_id);
            $assign_stmt->bind_param('ii', $project_id, $user_id);
            $assign_stmt->execute();
        }
    }

    successResponse(['id' => $project_id], 'Projekt erstellt');
}

// ===== PROJEKT AKTUALISIEREN =====
if ($action === 'project-update' && $method === 'PUT') {
    parse_str(file_get_contents('php://input'), $_PUT);

    $id = intval($_PUT['id'] ?? 0);
    $name = sanitize($_PUT['name'] ?? '');
    $description = sanitize($_PUT['description'] ?? '');
    $due_date = $_PUT['due_date'] ?? '';

    if (empty($id) || empty($name) || empty($due_date)) {
        errorResponse('Projekt-ID, Name und Fälligkeitsdatum erforderlich');
    }

    $stmt = $db->prepare("UPDATE projects SET name = ?, description = ?, due_date = ? WHERE id = ?");
    $stmt->bind_param("sssi", $name, $description, $due_date, $id);

    if (!$stmt->execute()) {
        errorResponse('Fehler beim Aktualisieren');
    }

    successResponse([], 'Projekt aktualisiert');
}

// ===== ERINNERUNGEN SPEICHERN =====
if ($action === 'reminder-save' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $project_id = intval($data['project_id'] ?? 0);
    $reminder_type = sanitize($data['reminder_type'] ?? '');
    $reminder_timing = sanitize($data['reminder_timing'] ?? '');

    if (empty($project_id) || empty($reminder_type) || empty($reminder_timing)) {
        errorResponse('Alle Felder erforderlich');
    }

    $stmt = $db->prepare("INSERT INTO reminders (project_id, reminder_type, reminder_timing) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $project_id, $reminder_type, $reminder_timing);

    if (!$stmt->execute()) {
        errorResponse('Fehler beim Speichern der Erinnerung');
    }

    successResponse([], 'Erinnerung gespeichert');
}

// ===== ALLE BENUTZER ABRUFEN =====
if ($action === 'users' && $method === 'GET') {
    $stmt = $db->prepare("SELECT id, name FROM users ORDER BY name ASC");
    $stmt->execute();
    $result = $stmt->get_result();
    $users = $result->fetch_all(MYSQLI_ASSOC);

    successResponse($users, 'Benutzer geladen');
}

// ===== PROJEKT LÖSCHEN =====
if ($action === 'project-delete' && $method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $_DELETE);

    $id = intval($_DELETE['id'] ?? 0);

    if ($id <= 0) {
        errorResponse('Projekt-ID fehlt');
    }

    $stmt = $db->prepare("DELETE FROM project_assignments WHERE project_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $stmt = $db->prepare("DELETE FROM reminders WHERE project_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $stmt = $db->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        errorResponse('Projekt konnte nicht gelöscht werden');
    }

    successResponse([], 'Projekt gelöscht');
}

// Fallback
errorResponse('Aktion nicht gefunden', 404);
?>