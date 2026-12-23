<?php
/**
 * Amazona Jungle Resort: guest check-in (registration) form handler.
 *
 * amazona-jungle-resort-check-in.html posts here. This script checks the details, then forwards them
 * to a Zapier "Catch Hook", and the Zap creates or updates the guest in GoHighLevel.
 *
 * Setup, in api/config.php (never in the repo):
 *   'zapier_checkin_hook' => 'https://hooks.zapier.com/hooks/catch/...',   // its own Zap (recommended)
 * Without it, check-ins go to the same hook as the other forms ('zapier_hook'), marked form_type = guest_checkin.
 * The server's AMZ_ZAPIER_CHECKIN_HOOK environment variable works too.
 *
 * Guests at reception share the resort's Wi-Fi, so they share one IP address: the limit here is per
 * IP but much higher than the other forms ('checkin_rate_limit', 40 every 10 minutes).
 */
declare(strict_types=1);

$config = ['zapier_hook' => getenv('AMZ_ZAPIER_HOOK') ?: '', 'zapier_checkin_hook' => getenv('AMZ_ZAPIER_CHECKIN_HOOK') ?: '',
    'allowed_hosts' => [], 'checkin_rate_limit' => 40];
if (is_file(__DIR__ . '/config.php')) {
    $config = array_merge($config, (array) require __DIR__ . '/config.php');
}

function reply(bool $ok, int $status, string $message, array $errors = []): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => $ok, 'message' => $message, 'errors' => (object) $errors]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reply(false, 405, 'Method not allowed.');
}

// Only accept posts from our own pages.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $host = parse_url($origin, PHP_URL_HOST);
    $allowed = array_merge([$_SERVER['HTTP_HOST'] ?? ''], (array) $config['allowed_hosts']);
    $allowed = array_map(fn ($h) => preg_replace('/:\d+$/', '', strtolower((string) $h)), $allowed);
    if (!in_array(strtolower((string) $host), $allowed, true)) {
        reply(false, 403, 'Forbidden.');
    }
}

function field(string $key, int $max = 200): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) return '';
    $v = trim(strip_tags($v));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}
function oneLine(string $v): string
{
    return trim(preg_replace('/\s+/u', ' ', $v) ?? '');
}

// Spam traps: a hidden field people never fill, and forms sent faster than a person can fill this one.
// Bots get a normal "thank you" so they don't retry, but nothing is forwarded.
$elapsed = field('elapsed_ms', 12);
if (field('company_website') !== '' || ($elapsed !== '' && (int) $elapsed < 4000)) {
    reply(true, 200, 'Thank you.');
}

// Same wording as Coco's check-in, so both resorts group the same way in GoHighLevel. Add options, don't reword live ones.
const HEARD = ['Booking.com, AirBnB, Agoda', 'Google Maps', 'Instagram', 'Website', 'Outdoor Advertisement', 'Friends Recommendation', 'Other'];
const GENDERS = ['Female', 'Male', 'Other'];

$name      = oneLine(field('name', 160));
$email     = strtolower(field('email', 160));
$phone     = oneLine(field('phone', 40));
$country   = oneLine(field('country', 80));
$gender    = field('gender', 20);
$dob       = field('date_of_birth', 10);
$heard     = field('heard_about', 60);
$heardMore = oneLine(field('heard_about_other', 160));
$comments  = field('comments', 2000);
$property  = field('property_interest', 3) === 'yes' ? 'yes' : 'no';

/* ---------- check it (the page runs the same checks first) ---------- */
$errors = [];
if ($name === '') $errors['name'] = 'Please enter your name.';
elseif (mb_strlen($name) < 2) $errors['name'] = 'Please enter your full name.';

if ($email === '') $errors['email'] = 'Please enter your email.';
elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please check the email address.';

$digits = preg_replace('/\D/', '', $phone) ?? '';
if ($phone === '') $errors['phone'] = 'Please enter your phone number.';
elseif (strlen($digits) < 7 || strlen($digits) > 15) $errors['phone'] = 'Please check the number, including the country code.';

$countries = require __DIR__ . '/countries.php';
if ($country === '') $errors['country'] = 'Please choose your country of residence.';
elseif (!in_array($country, $countries, true)) $errors['country'] = 'Please choose your country from the list.';

if ($gender !== '' && !in_array($gender, GENDERS, true)) $errors['gender'] = 'Please choose one of the options.';

// Checked field by field: PHP's own parser would turn 31 February into 3 March without a word.
$todayBali = gmdate('Y-m-d', time() + 8 * 3600);
if ($dob === '') {
    $errors['date_of_birth'] = 'Please enter your date of birth.';
} elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dob, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
    $errors['date_of_birth'] = 'That date doesn\'t exist. Please check it.';
} elseif ($dob > $todayBali) {
    $errors['date_of_birth'] = 'That date is in the future.';
} elseif ($dob < '1900-01-01') {
    $errors['date_of_birth'] = 'Please check the year.';
}

if (!in_array($heard, HEARD, true)) $errors['heard_about'] = 'Please let us know how you found us.';
if ($heard === 'Other' && $heardMore === '') $errors['heard_about_other'] = 'Please tell us where you heard about us.';
if ($heard !== 'Other') $heardMore = '';

if ($errors) {
    reply(false, 422, 'Please check the highlighted fields.', $errors);
}

/* ---------- rate limit, per IP (shared by everyone on the resort Wi-Fi, so it is generous) ---------- */
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$bucket = sys_get_temp_dir() . '/amz_checkin_' . hash('sha256', $ip . '|amazona');
$now = time();
$hits = is_file($bucket) ? array_filter(array_map('intval', explode(',', (string) file_get_contents($bucket))), fn ($t) => $t > $now - 600) : [];
if (count($hits) >= (int) $config['checkin_rate_limit']) {
    reply(false, 429, 'Too many registrations from this connection. Please try again in a few minutes.');
}
$hits[] = $now;
@file_put_contents($bucket, implode(',', $hits), LOCK_EX);

/* ---------- forward to Zapier ---------- */
// GoHighLevel keeps first and last name apart: everything after the first word is the last name.
$parts = preg_split('/\s+/u', $name) ?: [$name];
$first = array_shift($parts);
$last = implode(' ', $parts);

$tags = 'Amazona website, Guest check-in' . ($property === 'yes' ? ', Property interest' : '');
$payload = [
    'form_type'         => 'guest_checkin',
    'full_name'         => $name,
    'first_name'        => $first,
    'last_name'         => $last,
    'email'             => $email,
    'phone'             => $phone,
    'phone_e164'        => '+' . $digits,
    'country'           => $country,
    'gender'            => $gender,
    'date_of_birth'     => $dob,
    'heard_about'       => $heard,
    'heard_about_other' => $heardMore,
    'comments'          => $comments,
    'property_interest' => $property,
    'source'            => 'Amazona guest check-in',
    'tags'              => $tags,
    'checked_in_on'     => $todayBali,
    'received_at'       => gmdate('c'),
    'page_url'          => field('page_url', 500),
    'ip'                => $ip,
    'user_agent'        => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
];

$hook = trim((string) ($config['zapier_checkin_hook'] ?: $config['zapier_hook']));
if ($hook === '' || !preg_match('#^https://hooks\.zapier\.com/#', $hook) && !getenv('AMZ_ALLOW_ANY_HOOK')) {
    error_log('Amazona check-in: Zapier hook URL is not configured. Check-in not forwarded: ' . json_encode($payload, JSON_UNESCAPED_UNICODE));
    reply(false, 503, 'The form is not connected yet.');
}

$ch = curl_init($hook);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
]);
curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
$err = curl_error($ch);
curl_close($ch);

if ($code < 200 || $code >= 300) {
    // Keep it in the server's error log so the registration isn't lost.
    error_log("Amazona check-in: Zapier returned $code $err. Check-in: " . json_encode($payload, JSON_UNESCAPED_UNICODE));
    reply(false, 502, 'We could not send your details just now.');
}

reply(true, 200, 'Thank you.');
