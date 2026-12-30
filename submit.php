<?php
header('Content-Type: application/json; charset=utf-8');

function loadEnvironmentFile(): void {
    $path = __DIR__ . '/.env';
    if (!is_readable($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) putenv($key . '=' . $value);
    }
}

function respond(int $code, array $body): void {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

loadEnvironmentFile();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['message' => 'Use POST.']);
}

$fields = [
    'name' => 'Full name',
    'email' => 'Email',
    'phone' => 'Mobile number',
    'dob' => 'Date of birth',
    'gender' => 'Gender',
    'course' => 'Exam / course',
    'qualification' => 'Highest qualification',
    'address' => 'Permanent address',
];
$limits = ['name' => 60, 'email' => 100, 'phone' => 15, 'qualification' => 80, 'address' => 250];

$input = [];
$errors = [];
foreach ($fields as $key => $label) {
    $value = $_POST[$key] ?? '';
    $input[$key] = is_string($value) ? trim($value) : '';
    if ($input[$key] === '') {
        $errors[$key] = 'This field is required.';
    } elseif (isset($limits[$key]) && mb_strlen($input[$key]) > $limits[$key]) {
        $errors[$key] = "Use {$limits[$key]} characters or fewer.";
    }
}

if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Enter a valid email address.';
}
if ($input['phone'] !== '' && !preg_match('/^\+?\d{10,14}$/', $input['phone'])) {
    $errors['phone'] = 'Enter 10 to 14 digits, with no spaces.';
}
$date = DateTime::createFromFormat('!Y-m-d', $input['dob']);
if ($input['dob'] !== '' && (!$date || $date->format('Y-m-d') !== $input['dob'] || $date >= new DateTime('today'))) {
    $errors['dob'] = 'Enter a date in the past.';
}
if ($input['gender'] !== '' && !in_array($input['gender'], ['Female', 'Male', 'Other', 'Prefer not to say'], true)) {
    $errors['gender'] = 'Choose an option from the list.';
}
if ($input['course'] !== '' && !in_array($input['course'], ['Web Development', 'Data Science', 'Cloud Computing', 'Cyber Security'], true)) {
    $errors['course'] = 'Choose an option from the list.';
}
if (($_POST['consent'] ?? '') !== 'yes') {
    $errors['consent'] = 'Please confirm before continuing.';
}
if ($errors) respond(422, ['errors' => $errors]);

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
$reference = 'REG-' . strtoupper(bin2hex(random_bytes(4)));
$displayData = [];
foreach ($fields as $key => $label) {
    $displayData[$label] = $input[$key];
}

$webhook = getenv('GOOGLE_SHEETS_WEBHOOK_URL');
if (!$webhook) {
    respond(503, ['message' => 'Google Sheets is not configured. Set GOOGLE_SHEETS_WEBHOOK_URL.']);
}

$payload = [
    'reference' => $reference,
    'submittedAt' => $now->format('Y-m-d H:i:s'),
    'fullName' => $input['name'],
    'email' => $input['email'],
    'phone' => $input['phone'],
    'dob' => $input['dob'],
    'gender' => $input['gender'],
    'course' => $input['course'],
    'qualification' => $input['qualification'],
    'address' => $input['address'],
];

$ch = curl_init($webhook);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_FOLLOWLOCATION => true,
]);
$responseBody = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

$decoded = json_decode((string) $responseBody, true);
$saved = $httpCode >= 200 && $httpCode < 300 && (!is_array($decoded) || ($decoded['ok'] ?? true) === true);
if (!$saved) {
    error_log('Google Sheets save failed: HTTP ' . $httpCode . ' ' . $curlError);
    respond(503, ['message' => 'Could not confirm your registration. Please try again later.']);
}

respond(200, [
    'reference' => $reference,
    'submittedAt' => $now->format('d M Y, h:i A') . ' IST',
    'data' => $displayData,
]);
