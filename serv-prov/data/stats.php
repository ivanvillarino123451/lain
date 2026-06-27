<?php
// serv-prov/data/stats.php
// Runs role-specific DB queries and returns a $stats array.
// Requires: $conn (db), $role, $uid.

function safeQuery($conn, $sql, $params = []) {
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

$stats = [];

switch ($role) {
    case 'repair':
        $stats['active_jobs']       = safeQuery($conn, "SELECT COUNT(*) FROM jobs      WHERE provider_id=:id AND status='active'",                          [':id' => $uid]);
        $stats['pending_requests']  = safeQuery($conn, "SELECT COUNT(*) FROM jobs      WHERE provider_id=:id AND status='pending'",                         [':id' => $uid]);
        $stats['mechanics_on_duty'] = safeQuery($conn, "SELECT COUNT(*) FROM mechanics WHERE shop_id=:id    AND on_duty=1",                                 [':id' => $uid]);
        $stats['avg_rating']        = safeQuery($conn, "SELECT ROUND(AVG(rating),1)    FROM reviews         WHERE provider_id=:id",                         [':id' => $uid]) ?: '—';
        break;

    case 'garage':
        $stats['vehicles_stored']   = safeQuery($conn, "SELECT COUNT(*) FROM garage_slots WHERE garage_id=:id   AND occupied=1",                           [':id' => $uid]);
        $stats['bays_available']    = safeQuery($conn, "SELECT COUNT(*) FROM garage_slots WHERE garage_id=:id   AND occupied=0",                           [':id' => $uid]);
        $stats['todays_bookings']   = safeQuery($conn, "SELECT COUNT(*) FROM bookings     WHERE provider_id=:id AND DATE(created_at)=CURDATE()",           [':id' => $uid]);
        $stats['avg_rating']        = safeQuery($conn, "SELECT ROUND(AVG(rating),1)       FROM reviews          WHERE provider_id=:id",                     [':id' => $uid]) ?: '—';
        break;

    case 'towing':
        $stats['dispatch_requests'] = safeQuery($conn, "SELECT COUNT(*) FROM tow_requests WHERE provider_id=:id AND status='pending'",                     [':id' => $uid]);
        $stats['trucks_en_route']   = safeQuery($conn, "SELECT COUNT(*) FROM tow_requests WHERE provider_id=:id AND status='en_route'",                    [':id' => $uid]);
        $stats['completed_today']   = safeQuery($conn, "SELECT COUNT(*) FROM tow_requests WHERE provider_id=:id AND status='done' AND DATE(updated_at)=CURDATE()", [':id' => $uid]);
        $stats['avg_rating']        = safeQuery($conn, "SELECT ROUND(AVG(rating),1)       FROM reviews          WHERE provider_id=:id",                     [':id' => $uid]) ?: '—';
        break;

    case 'mechanic':
        $stats['assigned_jobs']     = safeQuery($conn, "SELECT COUNT(*) FROM jobs WHERE mechanic_id=:id AND status='assigned'",                            [':id' => $uid]);
        $stats['in_progress']       = safeQuery($conn, "SELECT COUNT(*) FROM jobs WHERE mechanic_id=:id AND status='in_progress'",                         [':id' => $uid]);
        $stats['done_today']        = safeQuery($conn, "SELECT COUNT(*) FROM jobs WHERE mechanic_id=:id AND status='done' AND DATE(updated_at)=CURDATE()", [':id' => $uid]);
        $stats['avg_rating']        = safeQuery($conn, "SELECT ROUND(AVG(rating),1) FROM reviews WHERE mechanic_id=:id",                                   [':id' => $uid]) ?: '—';
        break;
}
