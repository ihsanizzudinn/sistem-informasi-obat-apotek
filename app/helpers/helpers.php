<?php
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

function e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function oid($id): ?ObjectId {
    $id = (string)$id;
    return preg_match('/^[a-f0-9]{24}$/i', $id) ? new ObjectId($id) : null;
}
function nowUtc(): UTCDateTime { return new UTCDateTime(); }
function dateToUtc(string $ymd): ?UTCDateTime {
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $ymd, new DateTimeZone('Asia/Jakarta'));
    return $d ? new UTCDateTime($d->setTimezone(new DateTimeZone('UTC'))->getTimestamp() * 1000) : null;
}
function fmtDate($v, string $format = 'd-m-Y'): string {
    if ($v instanceof UTCDateTime) {
        return $v->toDateTime()->setTimezone(new DateTimeZone('Asia/Jakarta'))->format($format);
    }
    return $v ? (string)$v : '-';
}
function daysUntil($v): ?int {
    if (!$v instanceof UTCDateTime) return null;
    $target = $v->toDateTime()->setTimezone(new DateTimeZone('Asia/Jakarta'))->setTime(0,0);
    $today  = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->setTime(0,0);
    return (int)$today->diff($target)->format('%r%a');
}
function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function takeFlashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrfField(): string { return '<input type="hidden" name="_token" value="' . csrfToken() . '">'; }
function csrfCheck(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_token'] ?? '')) {
        http_response_code(419); exit('Token keamanan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}
// Method HTTP yang sesuai untuk form HTML: POST + _method=PUT/PATCH/DELETE
function requestMethod(): string {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !empty($_POST['_method'])) {
        return strtoupper($_POST['_method']);
    }
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}
function jsonResponse($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function aktif(): array { return ['deleted_at' => null]; } // cocok untuk null maupun field tidak ada
