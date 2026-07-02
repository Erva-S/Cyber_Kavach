<?php
namespace CyberKavach\Modules\Events;

use CyberKavach\Core\Request;
use CyberKavach\Core\Response;
use CyberKavach\Core\Auth;
use CyberKavach\Core\Database;
use CyberKavach\Core\Audit;
use CyberKavach\Core\View;
use PDO;

class EventsController
{
    private Auth $auth;
    private PDO $db;

    public function __construct()
    {
        $this->auth = new Auth();
        $this->db = Database::getConnection();
    }

    // 1. Show the HTML Form
    public function createForm(Request $request): void
    {
        // Security check: Only logged-in users can see this page
        if (!$this->auth->check()) {
            Response::redirect('/login');
        }

        View::render('events/create', [
            'title' => 'Create Event — CyberKavach',
        ]);
    }

    // 2. Process the Form Submission
    public function create(Request $request): void
    {
        // Security check
        if (!$this->auth->check()) {
            Response::json(['error' => 'Unauthorized'], 401);
        }

        $user = $this->auth->user();
        $data = $request->all();

        // Validate required fields
        if (empty($data['title']) || empty($data['event_start']) || empty($data['event_end'])) {
            // In a real app, you'd redirect back with an error message
            Response::json(['error' => 'Title, Start Date, and End Date are required.'], 400);
        }

        // Handle the workflow status based on which button they clicked
        $status = ($data['action'] ?? 'draft') === 'request_approval' ? 'pending_approval' : 'draft';

        // Format nullable integers and dates (convert empty strings to NULL for the database)
        $categoryId = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        $maxAttendees = !empty($data['max_attendees']) ? (int)$data['max_attendees'] : null;
        $regDeadline = !empty($data['registration_deadline']) ? $data['registration_deadline'] : null;
        
        // Format booleans (Checkboxes only send data if checked)
        $isTeamEvent = isset($data['is_team_event']) ? 1 : 0;
        $allowLate = isset($data['allow_late_arrival']) ? 1 : 0;
        $allowEarly = isset($data['allow_early_exit']) ? 1 : 0;

        // Process Image Upload (The Poster)
        $posterPath = null;
        if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
            $posterPath = $this->handleFileUpload($_FILES['poster']);
        }

        $ulid = $this->generateUlid();

        // The exact SQL matching your new Problem Statement schema
        $sql = "INSERT INTO events (
                    ulid, title, description, category_id, 
                    event_start, event_end, location, registration_deadline, 
                    poster_path, is_team_event, min_team_size, max_team_size, 
                    max_attendees, allow_late_arrival, allow_early_exit, 
                    points_reward, status, created_by, created_at, updated_at
                ) VALUES (
                    :ulid, :title, :description, :category_id, 
                    :event_start, :event_end, :location, :registration_deadline, 
                    :poster_path, :is_team_event, :min_team_size, :max_team_size, 
                    :max_attendees, :allow_late_arrival, :allow_early_exit, 
                    :points_reward, :status, :created_by, NOW(), NOW()
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':ulid' => $ulid,
            ':title' => trim($data['title']),
            ':description' => trim($data['description'] ?? ''),
            ':category_id' => $categoryId,
            ':event_start' => $data['event_start'],
            ':event_end' => $data['event_end'],
            ':location' => trim($data['location'] ?? ''),
            ':registration_deadline' => $regDeadline,
            ':poster_path' => $posterPath,
            ':is_team_event' => $isTeamEvent,
            ':min_team_size' => $isTeamEvent ? (int)($data['min_team_size'] ?? 1) : 1,
            ':max_team_size' => $isTeamEvent ? (int)($data['max_team_size'] ?? 1) : 1,
            ':max_attendees' => $maxAttendees,
            ':allow_late_arrival' => $allowLate,
            ':allow_early_exit' => $allowEarly,
            ':points_reward' => (int)($data['points_reward'] ?? 0),
            ':status' => $status,
            ':created_by' => $user['id']
        ]);

        $eventId = (int)$this->db->lastInsertId();

        // Leave an audit trail
        Audit::log('event.created', 'events', 'events', (string)$eventId, null, ['title' => $data['title'], 'status' => $status], $user['id']);

        // Success! Send them back to the dashboard (or event list)
        Response::redirect('/dashboard');
    }

    // --- Helper Methods --- //

    private function handleFileUpload(array $file): ?string
    {
        // 1. Define where the file goes (e.g., public/uploads/events/)
        $uploadDir = __DIR__ . '/../../../public/uploads/events/';
        
        // Create the folder if it doesn't exist yet
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // 2. Validate the file type for security
        $allowedTypes = ['image/jpeg', 'image/png'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            return null; // Invalid file type
        }

        // 3. Generate a safe, random file name so users don't overwrite each other's images
        $extension = $mimeType === 'image/png' ? '.png' : '.jpg';
        $safeFileName = uniqid('poster_') . $extension;
        
        // 4. Move the file from the temp folder to your public folder
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $safeFileName)) {
            // Return the web path to save in the database
            return '/uploads/events/' . $safeFileName;
        }

        return null;
    }

    private function generateUlid(): string
    {
        $time = microtime(true);
        $rand = bin2hex(random_bytes(10));
        $base = sprintf('%0.0f', $time * 1000) . $rand;
        return substr($base, 0, 26);
    }
}