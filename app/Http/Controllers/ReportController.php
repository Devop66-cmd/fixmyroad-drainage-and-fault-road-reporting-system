<?php

namespace App\Http\Controllers;

use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function create(Request $request)
    {
        $user = $request->user()->toArray();
        if (!Portal::can($user, 'report_fault')) {
            return redirect(Portal::home($user['role']))->with('error', 'Your role manages existing tickets. It does not file new fault reports.');
        }
        return view('report', ['user' => $user, 'error' => null]);
    }

    public function store(Request $request)
    {
        $user = $request->user()->toArray();
        if (!Portal::can($user, 'report_fault')) {
            return redirect(Portal::home($user['role']))->with('error', 'Your role does not file new fault reports.');
        }
        $title = trim((string) $request->input('title'));
        $category = (string) $request->input('category', 'Pothole');
        $priority = (string) $request->input('priority', 'Medium');
        $location = trim((string) $request->input('location'));
        $description = trim((string) $request->input('description'));
        $lat = is_numeric($request->input('lat')) ? (float) $request->input('lat') : null;
        $lng = is_numeric($request->input('lng')) ? (float) $request->input('lng') : null;
        if (!in_array($category, ['Pothole', 'Blocked Drainage', 'Flooding', 'Damaged Road', 'Broken Streetlight', 'Other'], true)) {
            $category = 'Pothole';
        }
        if (!in_array($priority, ['Urgent', 'High', 'Medium', 'Low'], true)) {
            $priority = 'Medium';
        }
        if (strlen($title) < 4 || strlen($description) < 8 || strlen($location) < 4) {
            return back()->withInput()->with('error', 'Please fill in a clear title, a Kansanga location, and a description.');
        }
        $geo = Portal::boundary($lat, $lng, $location);
        if (!$geo['valid']) {
            return back()->withInput()->with('error', $geo['reason']);
        }
        $photo = $this->photo($request);
        if ($request->hasFile('photo') && $photo === null) {
            return back()->withInput()->with('error', 'Photo could not be saved. Use JPG, PNG, or WebP under 5MB.');
        }
        $id = Portal::nextId('reports', '#RPT-', 5);
        $now = date('Y-m-d H:i');
        DB::table('reports')->insert([
            'id' => $id,
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'location' => $location,
            'area' => 'Kansanga (Makindye)',
            'lat' => $lat ?? Portal::CENTER_LAT,
            'lng' => $lng ?? Portal::CENTER_LNG,
            'priority' => $priority,
            'status' => 'Pending',
            'reported_by' => $user['name'],
            'reported_by_email' => $user['email'],
            'report_date' => $now,
            'sla_deadline' => Portal::slaDeadline($priority),
            'upvotes' => 1,
            'before_photo' => $photo,
        ]);
        DB::table('report_upvotes')->insert(['report_id' => $id, 'user_id' => $user['id']]);
        DB::table('report_updates')->insert([
            'report_id' => $id,
            'timestamp_label' => $now,
            'text' => 'Fault report submitted and verified within the Kansanga pilot boundary.',
            'author' => $user['name'],
            'update_type' => 'verification',
        ]);
        Portal::notify("New Fault Reported ($id)", "$category reported at $location.", 'info', 'Administrator', $id);
        Portal::audit($user['name'], $user['role'], 'Submitted Fault Report', $id, "$category at $location.", 'report');
        return redirect('/track?id='.urlencode($id))->with('status', "Fault report $id submitted.");
    }

    public function show(Request $request)
    {
        $id = trim((string) $request->query('id', $request->input('report_id', '')));
        $report = DB::table('reports')->where('id', $id)->first();
        if (!$report) {
            abort(404);
        }
        $report = (array) $report;
        $user = $request->user()?->toArray();
        if ($request->isMethod('post')) {
            return $this->act($request, $report, $user);
        }
        $canModerate = $user && Portal::can($user, 'moderate_comments');
        $comments = Portal::rows(
            'SELECT * FROM report_comments WHERE report_id = ? AND (hidden = 0 OR ? = 1) ORDER BY id ASC',
            [$id, $canModerate ? 1 : 0]
        );
        $updates = Portal::rows('SELECT * FROM report_updates WHERE report_id = ? ORDER BY id ASC', [$id]);
        return view('track', [
            'report' => $report,
            'user' => $user,
            'comments' => $comments,
            'updates' => $updates,
            'sla' => Portal::slaStatus($report),
            'isOwner' => $user && strtolower($user['email']) === strtolower($report['reported_by_email']),
            'canModerate' => $canModerate,
        ]);
    }

    private function act(Request $request, array $report, ?array $user)
    {
        if (!$user) {
            return redirect('/login')->with('error', 'Please sign in.');
        }
        $action = (string) $request->input('action');
        $id = $report['id'];
        $isOwner = strtolower($user['email']) === strtolower($report['reported_by_email']);
        $open = $report['status'] === 'Resolved'
            && $report['confirmation_state'] === 'awaiting_confirmation'
            && !empty($report['confirmation_expires_at'])
            && strtotime($report['confirmation_expires_at']) > time();

        if (in_array($action, ['confirm_fix', 'reopen_fix'], true) && (!$isOwner || !$open)) {
            return back()->with('error', 'Only the report owner can confirm or reopen during the 48-hour window.');
        }
        if ($action === 'confirm_fix') {
            DB::table('reports')->where('id', $id)->update([
                'confirmation_state' => 'confirmed',
                'confirmed_by' => $user['name'],
            ]);
            return back()->with('status', 'Done. Repair verified and the ticket is closed.');
        }
        if ($action === 'reopen_fix') {
            $reason = trim((string) $request->input('reopen_reason'));
            if (strlen($reason) < 5) {
                return back()->with('error', 'Please explain briefly why the repair needs follow-up.');
            }
            DB::table('reports')->where('id', $id)->update([
                'status' => 'In Progress',
                'confirmation_state' => 'reopened',
                'reopen_reason' => $reason,
            ]);
            Portal::notify("Ticket Reopened ($id)", $reason, 'escalation', 'Field Officer', $id);
            return back()->with('status', "Ticket $id reopened.");
        }
        if ($action === 'add_comment') {
            $text = trim((string) $request->input('comment_text'));
            if (strlen($text) >= 2) {
                DB::table('report_comments')->insert([
                    'report_id' => $id,
                    'author_id' => $user['id'],
                    'author_name' => $user['name'],
                    'author_role' => $user['role'],
                    'text' => $text,
                    'is_official_question' => Portal::can($user, 'post_official_comments') && $request->boolean('is_official_question') ? 1 : 0,
                ]);
            }
            return back()->with('status', 'Comment posted.');
        }
        if ($action === 'hide_comment' && Portal::can($user, 'moderate_comments')) {
            DB::table('report_comments')->where('id', (int) $request->input('comment_id'))->where('report_id', $id)->update(['hidden' => 1]);
            return back()->with('status', 'Comment hidden from the public thread.');
        }
        if ($action === 'restore_comment' && Portal::can($user, 'moderate_comments')) {
            DB::table('report_comments')->where('id', (int) $request->input('comment_id'))->where('report_id', $id)->update(['hidden' => 0]);
            return back()->with('status', 'Comment restored to the public thread.');
        }
        if ($action === 'submit_feedback' && $isOwner && Portal::can($user, 'submit_feedback') && $report['status'] === 'Resolved') {
            DB::table('reports')->where('id', $id)->update([
                'feedback_rating' => max(1, min(5, (int) $request->input('rating', 5))),
                'feedback_comment' => trim((string) $request->input('feedback_comment')),
                'feedback_author' => $user['name'],
            ]);
            return back()->with('status', 'Saved. Thank you for rating the repair.');
        }
        return back()->with('error', 'That action is not available.');
    }

    private function photo(Request $request): ?string
    {
        if (!$request->hasFile('photo') || !$request->file('photo')->isValid()) {
            return null;
        }
        $file = $request->file('photo');
        if ($file->getSize() > 5 * 1024 * 1024) {
            return null;
        }
        $mime = $file->getMimeType();
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }
        $baseName = 'fault_'.date('Ymd_His').'_'.bin2hex(random_bytes(3));
        $uploadDirectory = public_path('uploads');
        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0775, true);
        }

        $canReencode = function_exists('imagejpeg') && function_exists('imagedestroy');
        $src = $canReencode ? match ($mime) {
            'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($file->getRealPath()) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
            default => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($file->getRealPath()) : false,
        } : false;

        if ($src) {
            $name = $baseName.'.jpg';
            $dest = $uploadDirectory.DIRECTORY_SEPARATOR.$name;
            $saved = @imagejpeg($src, $dest, 75);
            imagedestroy($src);
            if ($saved) {
                return 'uploads/'.$name;
            }
        }

        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $name = $baseName.'.'.$extension;
        $file->move(public_path('uploads'), $name);
        return 'uploads/'.$name;
    }
}
