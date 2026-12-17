<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Portal
{
    public const CENTER_LAT = 0.2835;
    public const CENTER_LNG = 32.6095;
    public const MIN_LAT = 0.272;
    public const MAX_LAT = 0.298;
    public const MIN_LNG = 32.594;
    public const MAX_LNG = 32.624;

    public const ROLES = [
        'Community Member', 'Local Council', 'Field Officer',
        'Supervisor', 'Page Moderator', 'Administrator',
    ];

    public static function privileges(): array
    {
        return [
            'Community Member' => [
                'report_fault', 'view_own_reports', 'view_community_feed', 'upvote_reports',
                'confirm_own_resolved', 'reopen_own_resolved', 'submit_feedback',
                'view_public_data', 'view_map', 'edit_own_profile',
            ],
            'Local Council' => [
                'report_fault', 'view_own_reports', 'view_parish_reports', 'view_community_feed',
                'upvote_reports', 'confirm_own_resolved', 'reopen_own_resolved', 'submit_feedback',
                'view_public_data', 'view_map', 'edit_own_profile',
                'post_official_comments', 'moderate_comments',
            ],
            'Field Officer' => [
                'report_fault', 'view_own_reports', 'view_community_feed', 'upvote_reports',
                'view_public_data', 'view_map', 'edit_own_profile',
                'update_work_orders', 'upload_after_photo', 'complete_maintenance',
                'view_assigned_tickets', 'post_official_comments', 'moderate_comments',
            ],
            'Supervisor' => [
                'view_community_feed', 'view_public_data', 'view_map', 'edit_own_profile',
                'update_work_orders', 'view_assigned_tickets',
                'manage_all_reports', 'assign_officers', 'escalate_reports', 'bulk_update_reports',
                'manage_maintenance', 'configure_sla', 'access_admin_dashboard', 'access_field_portal',
            ],
            'Page Moderator' => [
                'view_public_data', 'view_map', 'edit_own_profile',
                'moderate_comments', 'manage_notices', 'access_admin_dashboard',
            ],
            'Administrator' => [
                'view_community_feed', 'view_public_data', 'view_map', 'edit_own_profile',
                'update_work_orders', 'upload_after_photo', 'complete_maintenance',
                'view_assigned_tickets', 'post_official_comments', 'moderate_comments',
                'manage_all_reports', 'assign_officers', 'escalate_reports', 'bulk_update_reports',
                'delete_resolved_reports', 'manage_notices', 'manage_maintenance',
                'manage_staff', 'change_user_roles', 'block_users',
                'configure_sla', 'configure_support', 'view_audit_log', 'export_audit_csv',
                'access_admin_dashboard', 'access_field_portal',
            ],
        ];
    }

    public static function can(?array $user, string $privilege): bool
    {
        $role = $user['role'] ?? 'Community Member';
        return in_array($privilege, self::privileges()[$role] ?? [], true);
    }

    public static function home(string $role): string
    {
        return match ($role) {
            'Administrator' => '/admin',
            'Supervisor' => '/admin?tab=reports',
            'Page Moderator' => '/admin?tab=notices',
            'Local Council' => '/dashboard?scope=parish',
            'Field Officer' => '/field',
            default => '/dashboard',
        };
    }

    public static function tabs(string $role): array
    {
        return match ($role) {
            'Administrator' => ['dashboard', 'reports', 'notices', 'maintenance', 'workload', 'staff', 'sla', 'support', 'audit'],
            'Supervisor' => ['dashboard', 'reports', 'maintenance', 'workload', 'sla'],
            'Page Moderator' => ['notices'],
            default => [],
        };
    }

    public static function actionAllowed(string $role, string $action): bool
    {
        if ($role === 'Administrator') {
            return true;
        }
        $allowed = [
            'Supervisor' => ['update_report', 'bulk_update_reports', 'create_maintenance', 'update_maintenance_status', 'run_sla_sweep'],
            'Page Moderator' => ['create_notice', 'update_notice_expiry', 'toggle_notice_archive', 'delete_notice'],
        ];
        return in_array($action, $allowed[$role] ?? [], true);
    }

    public static function settings(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $defaults = [
            'sla_urgent_days' => '1',
            'sla_high_days' => '3',
            'sla_medium_days' => '7',
            'sla_low_days' => '14',
            'support_toll_free' => '0800 900 112',
            'support_city_line' => '+256 414 901 000',
            'support_dispatch_email' => 'works@roads.gov.ug',
            'luganda_enabled' => '0',
            'notify_email' => '0',
            'notify_sms' => '0',
        ];
        foreach (DB::table('settings')->get() as $row) {
            $defaults[$row->setting_key] = $row->setting_value;
        }
        $cache = $defaults;
        return $cache;
    }

    public static function saveSettings(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            DB::statement(
                'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                [$key, (string) $value]
            );
        }
    }

    public static function audit(string $name, string $role, string $action, ?string $target, string $details, string $category = 'report'): void
    {
        DB::table('audit_logs')->insert([
            'actor_name' => $name,
            'actor_role' => $role,
            'action' => $action,
            'target_id' => $target,
            'details' => $details,
            'category' => $category,
        ]);
    }

    public static function notify(string $title, string $message, string $type = 'info', string $targetRole = 'All', ?string $reportId = null): void
    {
        DB::table('notifications')->insert([
            'title' => $title,
            'message' => $message,
            'notif_type' => $type,
            'target_role' => $targetRole,
            'report_id' => $reportId,
        ]);
    }

    public static function zone(string $location): string
    {
        $text = strtolower($location);
        foreach ([
            'kiwafu' => 'Kiwafu',
            'nabutiti' => 'Nabutiti',
            'kampala international' => 'KIU / Kansanga',
            'kiu' => 'KIU / Kansanga',
            'junction' => 'Kansanga Junction',
            'konge' => 'Konge',
            'bunga' => 'Bunga edge',
            'ggaba' => 'Ggaba Road',
        ] as $needle => $zone) {
            if (str_contains($text, $needle)) {
                return $zone;
            }
        }
        return 'Other Kansanga';
    }

    public static function pinInside(?float $lat, ?float $lng): bool
    {
        return $lat !== null && $lng !== null
            && $lat >= self::MIN_LAT && $lat <= self::MAX_LAT
            && $lng >= self::MIN_LNG && $lng <= self::MAX_LNG;
    }

    public static function boundary(?float $lat, ?float $lng, string $location): array
    {
        if (!self::pinInside($lat, $lng)) {
            return ['valid' => false, 'reason' => 'Reports are limited to Kansanga, Makindye Division, Kampala. Place the pin inside the boundary on the map.'];
        }
        $loc = strtolower($location);
        foreach (['kololo', 'nakawa', 'ntinda', 'bugolobi', 'kawempe', 'makerere', 'mengo', 'rubaga', 'entebbe', 'wakiso', 'najjera', 'kira', 'bweyogerere'] as $kw) {
            if (str_contains($loc, $kw)) {
                return ['valid' => false, 'reason' => "Location \"$location\" is outside the Kansanga pilot."];
            }
        }
        return ['valid' => true];
    }

    public static function slaDeadline(string $priority): string
    {
        $settings = self::settings();
        $days = match ($priority) {
            'Urgent' => max(1, (int) ($settings['sla_urgent_days'] ?? 1)),
            'High' => max(1, (int) ($settings['sla_high_days'] ?? 3)),
            'Low' => max(1, (int) ($settings['sla_low_days'] ?? 14)),
            default => max(1, (int) ($settings['sla_medium_days'] ?? 7)),
        };
        return date('Y-m-d H:i', time() + $days * 86400);
    }

    public static function slaStatus(array $report): array
    {
        if (($report['status'] ?? '') === 'Resolved') {
            return ['overdue' => false, 'label' => 'Met / Closed'];
        }
        if (($report['status'] ?? '') === 'Rejected') {
            return ['overdue' => false, 'label' => 'Closed'];
        }
        $deadline = strtotime($report['sla_deadline'] ?? '') ?: (time() + 86400);
        $hours = ($deadline - time()) / 3600;
        if ($hours < 0) {
            return ['overdue' => true, 'label' => 'Overdue by '.abs((int) round($hours)).'h'];
        }
        if ($hours <= 24) {
            return ['overdue' => false, 'label' => max(1, (int) round($hours)).'h left'];
        }
        return ['overdue' => false, 'label' => (int) ceil($hours / 24).'d left'];
    }

    public static function hero(array $user): array
    {
        $email = strtolower(trim($user['email'] ?? ''));
        $name = strtolower(trim($user['name'] ?? ''));
        $authored = DB::select(
            'SELECT status, upvotes, feedback_rating FROM reports WHERE LOWER(reported_by_email) = ? OR LOWER(reported_by) = ?',
            [$email, $name]
        );
        $resolved = 0;
        $received = 0;
        $feedback = 0;
        foreach ($authored as $row) {
            $row = (array) $row;
            if ($row['status'] === 'Resolved') {
                $resolved++;
            }
            $received += max(0, ((int) $row['upvotes']) - 1);
            if (!empty($row['feedback_rating'])) {
                $feedback++;
            }
        }
        $given = (int) DB::table('report_upvotes')->where('user_id', $user['id'])->count();
        $points = (count($authored) * 10) + ($resolved * 50) + ($feedback * 15) + (($received + $given) * 2) + 15;
        $tiers = [
            ['name' => 'Road Watcher', 'min' => 0],
            ['name' => 'Street Guardian', 'min' => 50],
            ['name' => 'Drainage Defender', 'min' => 150],
            ['name' => 'Civic Steward', 'min' => 300],
            ['name' => 'Kampala Community Hero', 'min' => 500],
        ];
        $idx = 0;
        foreach ($tiers as $i => $tier) {
            if ($points >= $tier['min']) {
                $idx = $i;
            }
        }
        $next = $tiers[$idx + 1] ?? null;
        $pct = 100;
        if ($next) {
            $span = max(1, $next['min'] - $tiers[$idx]['min']);
            $pct = min(100, (int) round((($points - $tiers[$idx]['min']) / $span) * 100));
        }
        return [
            'points' => $points,
            'tier' => $tiers[$idx]['name'],
            'nextTier' => $next['name'] ?? null,
            'nextTierMin' => $next['min'] ?? $tiers[$idx]['min'],
            'progressPct' => $pct,
            'resolvedCount' => $resolved,
        ];
    }

    public static function liveNotices(): array
    {
        return array_map(fn ($row) => (array) $row, DB::select(
            "SELECT * FROM official_notices WHERE status = 'active' AND (expires_at IS NULL OR expires_at >= CURDATE()) ORDER BY FIELD(category, 'Emergency', 'Maintenance', 'General Announcement'), created_at DESC"
        ));
    }

    public static function nextId(string $table, string $prefix, int $pad = 3): string
    {
        $max = 0;
        foreach (DB::table($table)->pluck('id') as $id) {
            if (preg_match('/(\d+)/', (string) $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $prefix.str_pad((string) ($max + 1), $pad, '0', STR_PAD_LEFT);
    }

    public static function rows(string $sql, array $bindings = []): array
    {
        return array_map(fn ($row) => (array) $row, DB::select($sql, $bindings));
    }

    public static function protectedAccount(array $target, array $actor): bool
    {
        return $target['id'] === $actor['id']
            || $target['id'] === 'usr-3'
            || strtolower($target['email']) === 'admin@roads.gov.ug';
    }
}
