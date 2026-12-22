<?php

declare(strict_types=1);

/**
 * Drives the running site and its API over HTTP. Needs a fresh database with
 * schema.sql and seed.sql imported, and a server:
 *
 *   php -S 127.0.0.1:8099 router.php &
 *   php tests/end-to-end.php
 */

require __DIR__ . '/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(__DIR__ . '/..')->load();

$base = getenv('BASE_URL') ?: 'http://127.0.0.1:8099';
$db = new PDO("mysql:host={$_ENV['DB_HOST']};dbname={$_ENV['DB_NAME']}", $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$failures = 0;

function check(string $what, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  ok    ' : '  FAIL  ') . $what . ($ok || $detail === '' ? '' : " ({$detail})") . "\n";
    $failures += $ok ? 0 : 1;
}

final class Client
{
    private CurlHandle $curl;
    public int $status = 0;
    public string $body = '';
    public string $url = '';

    public function __construct(private string $base)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_COOKIEFILE => '', CURLOPT_PROXY => '']);
    }

    private function run(string $url, array $options): self
    {
        curl_setopt_array($this->curl, [CURLOPT_CUSTOMREQUEST => null, CURLOPT_HTTPHEADER => [], CURLOPT_HTTPGET => true, CURLOPT_URL => $this->base . $url]);
        curl_setopt_array($this->curl, $options);
        $this->body = (string) curl_exec($this->curl);
        $this->status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->url = curl_getinfo($this->curl, CURLINFO_EFFECTIVE_URL);

        return $this;
    }

    public function get(string $route): self
    {
        return $this->run("/index.php?route={$route}", []);
    }

    public function raw(string $path): self
    {
        return $this->run($path, []);
    }

    /** Submits a form, taking the token from any page the visitor can open. */
    public function post(string $route, array $fields = [], bool $token = true, string $tokenPage = 'login'): self
    {
        if ($token) {
            preg_match('/name="csrf_token"\s+value="(\w+)"/', $this->get($tokenPage)->body, $match);
            $fields['csrf_token'] = $match[1] ?? 'missing';
        }

        return $this->run("/index.php?route={$route}", [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields)]);
    }

    public function api(string $method, string $api, array $body = []): self
    {
        return $this->run("/api.php?api={$api}", [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => json_encode($body ?: new stdClass()),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        ]);
    }

    public function broken(): bool
    {
        return $this->status >= 500 || preg_match('/(Fatal error|Warning|Notice|Deprecated)<\/b>:|(Fatal error|Warning|Deprecated): /', $this->body) === 1;
    }
}

function signIn(string $base, string $email): Client
{
    $client = new Client($base);
    $client->post('login', ['email' => $email, 'password' => 'Demo@2026']);

    return $client;
}

$one = static fn (string $sql): mixed => $db->query($sql)->fetchColumn();
$guest = new Client($base);
$admin = signIn($base, 'admin@example.com');
$hr = signIn($base, 'hr@example.com');
$manager = signIn($base, 'manager@example.com');
$anjali = signIn($base, 'anjali@example.com');

echo "Pages\n";
check('signing in works', str_contains($admin->url, 'route=users'), $admin->url);
foreach ([
    'admin' => [$admin, ['users', 'users/create', 'users/edit&id=4', 'users/profile&id=4', 'users/reset-password&id=4', 'users/deleted', 'users/dashboard-data', 'assets', 'assets/show&id=1', 'assets/history&id=1', 'assets/create', 'assets/edit&id=1', 'assets/requests', 'departments', 'departments/create', 'designations', 'designations/create', 'notices', 'notices/create', 'notices/create-custom', 'assets/invoice&id=1', 'assets/csv']],
    'employee' => [$anjali, ['users', 'users/edit&id=4', 'assets', 'assets/show&id=1', 'assets/request&id=1', 'assets/requests', 'notices']],
    'guest' => [$guest, ['login', 'fp-mail', 'assets', 'users']],
] as $who => [$client, $pages]) {
    foreach ($pages as $page) {
        check("{$who} opens {$page}", !$client->get($page)->broken() && $client->status === 200, "status {$client->status} " . substr(strip_tags($client->body), 0, 160));
    }
}

echo "API permissions\n";
check('guests are refused', $guest->api('GET', 'users')->status === 401);
check('user lists never contain password hashes', $anjali->api('GET', 'users')->status === 200 && !str_contains($anjali->body, '"password"') && !str_contains($anjali->body, 'remember_token'));
check('nor do single users', !str_contains($anjali->api('GET', 'users&id=1')->body, '$2y$'));
check('an employee can\'t make themselves an admin', $anjali->api('PATCH', 'users&id=4', ['role' => 'ADMIN'])->status === 403 && $one('SELECT role FROM users WHERE id = 4') === 'EMPLOYEE');
check('or create an admin', $anjali->api('POST', 'users', ['name' => 'X', 'role' => 'ADMIN'])->status === 403);
check('or delete a user', $anjali->api('DELETE', 'users&id=5')->status === 403);
check('or change an asset', $anjali->api('PATCH', 'assets&id=1', ['cost' => 1])->status === 403);
check('or post a notice', $anjali->api('POST', 'notices', ['title_id' => 5, 'message' => 'Hello all'])->status === 403);
check('or add a department', $anjali->api('POST', 'departments', ['name' => 'Fake'])->status === 403);
check('HR can\'t manage users through the API', $hr->api('PATCH', 'users&id=2', ['role' => 'ADMIN'])->status === 403);
check('an admin can update a user', $admin->api('PATCH', 'users&id=5', ['name' => 'Rohan D'])->status === 200 && $one('SELECT name FROM users WHERE id = 5') === 'Rohan D', $admin->body);
check('but not their password', $admin->api('PATCH', 'users&id=5', ['name' => 'Rohan Desai', 'password' => 'Hacked@2026'])->status === 200 && password_verify('Demo@2026', $one('SELECT password FROM users WHERE id = 5')));
check('invalid users are refused', $admin->api('POST', 'users', ['name' => 'No Email'])->status === 422);
check('a manager can update an asset', $manager->api('PATCH', 'assets&id=1', ['cost' => 97000])->status === 200 && (float) $one('SELECT cost FROM assets WHERE id = 1') === 97000.0, $manager->body);
check('but can\'t assign it directly', $manager->api('PATCH', 'assets&id=1', ['status' => 'ASSIGNED'])->status === 422);

check('or change anything through a made-up action', $anjali->api('PATCH', 'users/x&id=4', ['role' => 'ADMIN'])->status !== 200 && $anjali->api('DELETE', 'assets/x&id=3')->status === 403 && $one('SELECT role FROM users WHERE id = 4') === 'EMPLOYEE');
check('an admin can edit a notice', (static function () use ($admin, $one): bool {
    $id = json_decode($admin->api('POST', 'notices', ['title_id' => 5, 'message' => 'First version'])->body, true)['data']['id'] ?? 0;

    return $admin->api('PATCH', "notices&id={$id}", ['message' => 'Second version'])->status === 200
        && $one("SELECT message FROM notices WHERE id = {$id}") === 'Second version';
})(), $admin->body);

echo "Requests\n";
$due = date('Y-m-d', strtotime('+7 days')) . 'T12:00';
$anjali->post('assets/request&id=1', ['reason' => 'Needed for a client project', 'due_date' => $due], true, 'assets/request&id=1');
$request = (int) $one('SELECT id FROM asset_requests WHERE user_id = 4');
check('an employee can request an asset', $request > 0, substr(strip_tags($anjali->body), 0, 200));
$anjali->post("assets/requests/manage&id={$request}", ['status' => 'APPROVED'], true, 'assets/requests/show&id=' . $request);
check('but can\'t approve their own request', $one("SELECT status FROM asset_requests WHERE id = {$request}") === 'PENDING');
check('other employees can\'t read it', signIn($base, 'rohan@example.com')->api('GET', "assets/requests&id={$request}")->status === 404);
foreach (['APPROVED' => 'ASSIGNED', 'ISSUED' => 'ASSIGNED', 'RETURNED' => 'AVAILABLE'] as $status => $assetStatus) {
    $manager->post("assets/requests/manage&id={$request}", ['status' => $status], true, "assets/requests/manage&id={$request}");
    check("a manager can mark it {$status}", $one("SELECT status FROM asset_requests WHERE id = {$request}") === $status && $one('SELECT status FROM assets WHERE id = 1') === $assetStatus, substr(strip_tags($manager->body), 0, 200));
}
$anjali->post('assets/request&id=2', ['reason' => 'Second screen for testing', 'due_date' => $due], true, 'assets/request&id=2');
$second = (int) $one('SELECT MAX(id) FROM asset_requests');
$anjali->get("assets/requests/cancel&id={$second}");
check('a link can\'t cancel a request', $one("SELECT status FROM asset_requests WHERE id = {$second}") === 'PENDING');
$anjali->post("assets/requests/cancel&id={$second}", [], true, "assets/requests/show&id={$second}");
check('its button can', $one("SELECT status FROM asset_requests WHERE id = {$second}") === 'CANCELLED');

echo "Users and notices\n";
$guest->post('users/restore&id=5');
$db->exec('UPDATE users SET deleted_at = NOW() WHERE id = 5');
$guest->post('users/restore&id=5');
check('guests can\'t restore users', $one('SELECT deleted_at FROM users WHERE id = 5') !== null);
$hr->post('users/restore&id=5', [], true, 'users/profile&id=5');
check('HR can', $one('SELECT deleted_at FROM users WHERE id = 5') === null, substr(strip_tags($hr->body), 0, 150));
$admin->get('users/delete&id=5');
check('a link can\'t delete a user', $one('SELECT deleted_at FROM users WHERE id = 5') === null);
$admin->post('users/delete&id=5', [], true, 'users/profile&id=5');
check('the button can', $one('SELECT deleted_at FROM users WHERE id = 5') !== null);
$notices = (int) $one('SELECT COUNT(*) FROM notices');
$guest->post('notices/create', ['title_id' => 5, 'message' => 'Everyone go home']);
$anjali->post('notices/create', ['title_id' => 5, 'message' => 'Everyone go home'], true, 'users/edit&id=4');
check('only HR and admins can broadcast notices', (int) $one('SELECT COUNT(*) FROM notices') === $notices);
$hr->post('notices/create', ['title_id' => 5, 'message' => 'Office closed Friday'], true, 'notices/create');
check('HR can broadcast', (int) $one('SELECT COUNT(*) FROM notices') === $notices + 1);

echo "Accounts and files\n";
$code = bin2hex(random_bytes(32));
$insert = $db->prepare('INSERT INTO forgot_password (user_id, hash, expires_at) VALUES (4, ?, ?)');
$insert->execute([password_hash($code, PASSWORD_DEFAULT), date('Y-m-d H:i:s', time() + 300)]);
$reset = 'reset-password&id=' . $db->lastInsertId() . '&code=';
check('a wrong reset code is refused', !str_contains($guest->get($reset . 'nope')->body, 'confirm_password'));
$guest->post($reset . $code, ['password' => 'Fresh@2026', 'confirm_password' => 'Fresh@2026'], true, $reset . $code);
check('a reset link changes the password once', password_verify('Fresh@2026', $one('SELECT password FROM users WHERE id = 4')) && !str_contains($guest->get($reset . $code)->body, 'confirm_password'), substr(strip_tags($guest->body), 0, 200));
foreach (['/.env', '/database/seed.sql', '/composer.json', '/app/Config/Database.php', '/logs/errors.log'] as $path) {
    check("{$path} isn't public", $guest->raw($path)->status === 404);
}
for ($i = 0; $i < 6; $i++) {
    $guest->api('POST', 'auth/login', ['email' => 'admin@example.com', 'password' => 'wrong']);
}
check('the API limits sign-in attempts', str_contains($guest->body, 'Too many attempts'), $guest->body);

echo $failures ? "\n{$failures} checks failed\n" : "\nAll checks passed\n";
exit($failures ? 1 : 0);
