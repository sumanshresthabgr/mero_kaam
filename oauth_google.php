<?php
session_start();
require_once __DIR__ . '/db.php';

// Replace these with your Google Cloud Console Web OAuth client credentials
$clientId     = getenv('GOOGLE_CLIENT_ID') ?: 'YOUR_GOOGLE_CLIENT_ID';
$clientSecret = getenv('GOOGLE_CLIENT_SECRET') ?: 'YOUR_GOOGLE_CLIENT_SECRET';
$redirectUri  = 'http://localhost/mero_kaam/oauth_google.php';

function fail_oauth(string $message): void {
    $_SESSION['oauth_error'] = $message;
    header('Location: login.php');
    exit();
}

if ($clientId === 'YOUR_GOOGLE_CLIENT_ID' || $clientSecret === 'YOUR_GOOGLE_CLIENT_SECRET') {
    fail_oauth('Google OAuth is not configured yet. Add your Client ID and Secret in oauth_google.php.');
}

// Step 1: Redirect to Google consent screen
if (!isset($_GET['code'])) {
    $state = bin2hex(random_bytes(32));
    $_SESSION['google_oauth_state'] = $state;

    $params = http_build_query([
        'client_id'     => $clientId,
        'redirect_uri'  => $redirectUri,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
    ]);

    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    exit();
}

// Step 2: Verify CSRF state and provider errors
if (isset($_GET['error'])) {
    fail_oauth('Google sign-in was cancelled or denied.');
}

$state = $_GET['state'] ?? '';
$expectedState = $_SESSION['google_oauth_state'] ?? '';
unset($_SESSION['google_oauth_state']);

if ($expectedState === '' || !hash_equals($expectedState, $state)) {
    fail_oauth('Invalid OAuth state. Please try signing in again.');
}

// Step 3: Exchange authorization code for tokens via cURL
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $_GET['code'],
        'client_id'     => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri'  => $redirectUri,
        'grant_type'    => 'authorization_code',
    ]),
]);
$tokenRaw = curl_exec($ch);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($tokenRaw === false) {
    fail_oauth('Could not reach Google token server: ' . $curlErr);
}

$tokenData = json_decode($tokenRaw, true);
$accessToken = $tokenData['access_token'] ?? '';
if ($accessToken === '') {
    fail_oauth('Google token exchange failed.');
}

// Step 4: Fetch Google user profile
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $accessToken],
]);
$profileRaw = curl_exec($ch);
curl_close($ch);

$profile = json_decode((string)$profileRaw, true);
$googleSub = $profile['sub'] ?? '';
$email     = $profile['email'] ?? '';
$name      = $profile['name'] ?? ($email !== '' ? strstr($email, '@', true) : 'GoogleUser');

if ($googleSub === '') {
    fail_oauth('Could not read Google account details.');
}

// Step 5: Find or create user in `users`
$provider = 'google';
$stmt = $conn->prepare("SELECT id, username FROM users WHERE oauth_provider = ? AND oauth_sub = ? LIMIT 1");
$stmt->bind_param("ss", $provider, $googleSub);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user && $email !== '') {
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        $link = $conn->prepare("UPDATE users SET oauth_provider = ?, oauth_sub = ? WHERE id = ?");
        $uid = (int)$user['id'];
        $link->bind_param("ssi", $provider, $googleSub, $uid);
        $link->execute();
        $link->close();
    }
}

if (!$user) {
    $baseUser = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower((string)strstr($email ?: $name, '@', true) ?: $name));
    $baseUser = substr(trim($baseUser, '_') ?: 'user', 0, 30);
    $username = $baseUser . '_' . substr(bin2hex(random_bytes(2)), 0, 4);

    $ins = $conn->prepare("INSERT INTO users (username, email, password, oauth_provider, oauth_sub) VALUES (?, ?, NULL, ?, ?)");
    $ins->bind_param("ssss", $username, $email, $provider, $googleSub);
    $ins->execute();
    $newId = (int)$conn->insert_id;
    $ins->close();

    $user = ['id' => $newId, 'username' => $username];
}

session_regenerate_id(true);
$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['username']  = $user['username'];
$_SESSION['user_name'] = $name;

header('Location: index.php');
exit();