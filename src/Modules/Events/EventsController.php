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
    public function index(Request $request): void
    {
        if (!$this->auth->check()) {
            Response::redirect('/login');
        }

        $stmt = $this->db->query("
            SELECT id, ulid, title, event_start, status, max_attendees 
            FROM events 
            ORDER BY created_at DESC
        ");
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

        View::render('events/index', [
            'title' => 'Event Management — CyberKavach',
            'events' => $events
        ]);
    }
    // 3. Show a Single Event Dashboard
    public function show(Request $request, string $ulid): void
    {
        if (!$this->auth->check()) {
            Response::redirect('/login');
        }

        // Fetch the specific event using the secure ULID
        $stmt = $this->db->prepare("SELECT * FROM events WHERE ulid = :ulid LIMIT 1");
        $stmt->execute([':ulid' => $ulid]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$event) {
            // If someone types a fake URL, send them back to the list
            Response::redirect('/events');
        }

        // Generate the full public registration link (Module 3.3 requirement)
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
        $domain = $_SERVER['HTTP_HOST'];
        $publicLink = $protocol . $domain . '/register/event/' . $event['ulid'];

        View::render('events/show', [
            'title' => $event['title'] . ' — CyberKavach',
            'event' => $event,
            'publicLink' => $publicLink
        ]);
    }

    // 4. Approve and Publish an Event
    public function publish(Request $request, string $ulid): void
    {
        if (!$this->auth->check()) {
            Response::redirect('/login');
        }

        // Update the event status to published and assign the publishing admin ID
        $stmt = $this->db->prepare("
            UPDATE events 
            SET status = 'published',
                updated_at = CURRENT_TIMESTAMP 
            WHERE ulid = :ulid
        ");

        $stmt->execute([
            ':ulid' => $ulid
        ]);

        // Refresh the page to show the updated status, metrics, and registration link
        Response::redirect('/events/' . $ulid);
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
// 5. Public Registration Landing Page
    public function publicRegistrationPage(Request $request, string $ulid): void
    {
        // Fetch the event ONLY if it is published
        $stmt = $this->db->prepare("
            SELECT * FROM events 
            WHERE ulid = :ulid AND status = 'published' 
            LIMIT 1
        ");
        
        $stmt->execute([':ulid' => $ulid]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        // If the event doesn't exist, or is still a draft/pending, kick them out
        if (!$event) {
            die("Error 404: Event not found or not yet open for registration.");
        }

        View::render('events/public', [
            'title' => 'Register: ' . $event['title'] . ' — CyberKavach',
            'event' => $event
        ]);
    }
    // 6. Process the Student Registration
    public function submitRegistration(Request $request, string $ulid): void
    {
        // 1. Kick out anyone who isn't logged in
        if (!$this->auth->check()) {
            Response::redirect('/login');
        }

        // Get the current logged-in user's ID
        $user = $this->auth->user();
        $userId = $user['id'];

        // 2. Fetch the actual database ID of the published event
        $stmt = $this->db->prepare("SELECT id, title FROM events WHERE ulid = :ulid AND status = 'published' LIMIT 1");
        $stmt->execute([':ulid' => $ulid]);
        $event = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$event) {
            die("Error: Event not found or registration is closed.");
        }

        // 3. Prevent Duplicate Registrations
        $checkStmt = $this->db->prepare("SELECT id FROM registrations WHERE event_id = :event_id AND user_id = :user_id");
        $checkStmt->execute([':event_id' => $event['id'], ':user_id' => $userId]);
        
        if ($checkStmt->fetch()) {
            // In a real app, we'd use nice Flash messages, but we'll use a simple die() for testing
            die("You are already registered for " . htmlspecialchars($event['title']) . "!");
        }

        // 4. Secure the spot! Insert into the database
        $insertStmt = $this->db->prepare("
            INSERT INTO registrations (event_id, user_id, status) 
            VALUES (:event_id, :user_id, 'registered')
        ");
        
        $insertStmt->execute([
            ':event_id' => $event['id'],
            ':user_id' => $userId
        ]);

        // 5. Send them to a success screen (or back to the dashboard)
        echo "<div style='background: #111; color: #10b981; padding: 3rem; text-align: center; font-family: sans-serif;'>
                <h1>🎉 Registration Successful!</h1>
                <p>You have successfully registered for <strong>" . htmlspecialchars($event['title']) . "</strong>.</p>
                <br>
                <a href='/dashboard' style='color: #60a5fa; text-decoration: none;'>Return to Dashboard</a>
              </div>";
        exit;
    }

    }
