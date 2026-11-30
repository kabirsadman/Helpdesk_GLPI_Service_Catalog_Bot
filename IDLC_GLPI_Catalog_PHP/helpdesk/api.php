<?php

declare(strict_types=1);

require __DIR__ . '/helpdesk_rules.php';

function env(string $name, string $default): string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

final class ClientError extends RuntimeException {}

function includesAny(string $text, array $words): bool
{
    foreach ($words as $word) {
        if (str_contains($text, $word)) {
            return true;
        }
    }
    return false;
}

function categorize(string $message, ?string $fallback): string
{
    $text = strtolower($message);
    foreach (KEYWORDS as $category => $words) {
        if (includesAny($text, $words)) {
            return $category;
        }
    }
    return $fallback ?? 'Software & Applications';
}

function urgent(string $message): bool
{
    $text = strtolower($message);
    return includesAny($text, SEVERE_WORDS)
        || (includesAny($text, BROAD_WORDS) && includesAny($text, OUTAGE_WORDS));
}

function scriptedReply(string $message, string $category, bool $urgent): string
{
    if (str_contains(strtolower($message), 'not listed in the available categories')) {
        return REPLIES['others'];
    }
    if ($urgent) {
        return REPLIES[$category === 'Security' ? 'security_urgent' : 'outage'];
    }
    return REPLIES[$category] ?? REPLIES['default'];
}

function requestJson(string $url, array $payload, int $timeout, string $authorization = ''): array
{
    $headers = ['Content-Type: application/json'];
    if ($authorization !== '') {
        $headers[] = 'Authorization: Bearer ' . $authorization;
    }
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => $headers,
        'content' => json_encode($payload, JSON_THROW_ON_ERROR),
        'timeout' => $timeout,
        'follow_location' => 0,
    ]]);
    $response = @file_get_contents($url, false, $context);
    if ($response === false) {
        throw new RuntimeException('Unable to reach the configured AI service or the service rejected the request.');
    }
    $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new RuntimeException('Invalid AI service response.');
    }
    return $data;
}

function generateReply(array $history, string $category, bool $urgent): array
{
    $provider = strtolower(trim(env('AI_PROVIDER', 'demo')));
    if ($provider === 'demo') {
        $message = $history[array_key_last($history)]['content'];
        return [scriptedReply($message, $category, $urgent), 'Scripted preview (not AI)'];
    }

    $urgency = $urgent ? 'True' : 'False';
    $messages = array_merge([[
        'role' => 'system',
        'content' => SYSTEM_PROMPT . "\nRouting hint: $category. Potential urgent issue: $urgency.",
    ]], array_slice($history, -12));

    if ($provider === 'ollama') {
        $base = rtrim(env('OLLAMA_URL', 'http://127.0.0.1:11434'), '/');
        $model = env('OLLAMA_MODEL', 'llama3.2');
        $data = requestJson("$base/api/chat", [
            'model' => $model, 'messages' => $messages, 'stream' => false,
            'options' => ['temperature' => 0.3],
        ], 90);
        $reply = $data['message']['content'] ?? '';
        $mode = "AI · Ollama / $model";
    } elseif ($provider === 'openai') {
        $key = env('OPENAI_API_KEY', '');
        if ($key === '') {
            throw new RuntimeException('OPENAI_API_KEY is missing. Set the key, or use AI_PROVIDER=demo or ollama.');
        }
        $base = rtrim(env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/');
        $model = env('OPENAI_MODEL', 'gpt-4o-mini');
        $data = requestJson("$base/chat/completions", [
            'model' => $model, 'messages' => $messages, 'temperature' => 0.3,
        ], 55, $key);
        $reply = $data['choices'][0]['message']['content'] ?? null;
        $mode = "AI · API / $model";
    } else {
        throw new RuntimeException('Unsupported AI_PROVIDER. Choose demo, ollama or openai.');
    }

    if (!is_string($reply)) {
        throw new RuntimeException('Invalid AI service response.');
    }
    $reply = trim($reply);
    return [$reply === '' ? 'The model returned an empty reply.' : $reply, $mode];
}

function newSessionId(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
    $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function body(): object
{
    $data = json_decode(file_get_contents('php://input'));
    if (!is_object($data)) {
        throw new ClientError('Expected a JSON object.', 422);
    }
    return $data;
}

function field(object $body, string $name, int $max = PHP_INT_MAX, bool $required = false): string
{
    $value = property_exists($body, $name) ? $body->$name : ($required ? null : '');
    if (!is_string($value) || ($required && $value === '') || preg_match_all('/./us', $value) > $max) {
        throw new ClientError("Invalid $name.", 422);
    }
    return $value;
}

function clean(string $value): string
{
    return preg_replace('/^\s+|\s+$/u', '', $value);
}

function chat(array &$session, string $sid, string $message): array
{
    $category = categorize($message, $session['last_category']);
    $urgent = urgent($message);
    $session['messages'][] = ['role' => 'user', 'content' => $message];
    $session['last_category'] = $category;
    $session['last_issue'] = $message;
    $error = null;
    try {
        [$reply, $mode] = generateReply($session['messages'], $category, $urgent);
    } catch (RuntimeException | JsonException $exception) {
        $reply = scriptedReply($message, $category, $urgent);
        $mode = 'Scripted fallback · AI unavailable';
        $error = substr($exception->getMessage(), 0, 220);
    }
    $session['messages'][] = ['role' => 'assistant', 'content' => $reply];
    $session['messages'] = array_slice($session['messages'], -24);

    return ['session_id' => $sid, 'reply' => $reply, 'category' => $category,
        'team' => CATEGORIES[$category], 'urgent' => $urgent, 'mode' => $mode, 'error' => $error];
}

function createTicket(array &$state, array $session, string $sid, string $category, string $issue): array
{
    if ($issue === '') {
        $issue = $session['last_issue'];
    }
    if ($issue === '') {
        throw new ClientError('Describe an issue in chat before creating a demo ticket.', 400);
    }
    if (!isset(CATEGORIES[$category])) {
        $category = categorize($issue, $session['last_category']);
    }
    [$words, $matching, $default] = SUBCATEGORY_RULES[$category];
    preg_match('/^.{0,450}/us', $issue, $summary);
    $team = CATEGORIES[$category];
    $ticket = [
        'id' => 'DEMO-' . (count($state['tickets']) + 1001),
        'session_id' => $sid,
        'category' => $category,
        'subcategory' => includesAny(strtolower($issue), $words) ? $matching : $default,
        'team' => $team,
        'summary' => $summary[0],
        'priority' => 'Needs human triage',
        'urgency_flag' => urgent($issue) ? 'Review promptly' : 'Standard review',
        'status' => 'Awaiting technician (simulated)',
        'created_at' => (new DateTimeImmutable())->format('Y-m-d H:i'),
        'notification' => "Simulated alert queued for $team — no real message sent",
    ];
    $state['tickets'][] = $ticket;
    return ['ticket' => $ticket, 'disclaimer' => 'DEMO ONLY — ticket and notification exist only inside this app.'];
}

function statefulRequest(string $path, array &$state): array
{
    if ($path === '/api/reset') {
        $state = ['sessions' => [], 'tickets' => []];
        return ['ok' => true];
    }
    if ($path === '/api/tickets') {
        $sid = $_GET['session_id'] ?? '';
        if (!is_string($sid)) {
            throw new ClientError('Invalid session_id.', 422);
        }
        return ['tickets' => array_values(array_filter(
            $state['tickets'],
            static fn (array $ticket): bool => $ticket['session_id'] === $sid
        ))];
    }

    $input = body();
    $sid = field($input, 'session_id', 80);
    if (!preg_match('/^[A-Za-z0-9_-]{8,80}$/D', $sid)) {
        $sid = newSessionId();
    }
    $state['sessions'][$sid] ??= ['messages' => [], 'last_category' => null, 'last_issue' => ''];
    $session =& $state['sessions'][$sid];
    if ($path === '/api/chat') {
        $message = clean(field($input, 'message', 2400, true));
        if ($message === '') {
            throw new ClientError('Message cannot be empty', 400);
        }
        return chat($session, $sid, $message);
    }
    return createTicket($state, $session, $sid, field($input, 'category'), clean(field($input, 'issue_summary', 900)));
}

function dispatch(string $path, string $method): array
{
    $routes = [
        '/api/config' => 'GET', '/api/tickets' => 'GET', '/api/chat' => 'POST',
        '/api/ticket' => 'POST', '/api/reset' => 'POST',
    ];
    if (!isset($routes[$path])) {
        throw new ClientError('Not Found', 404);
    }
    if ($routes[$path] !== $method) {
        header('Allow: ' . $routes[$path]);
        throw new ClientError('Method Not Allowed', 405);
    }
    if ($path === '/api/config') {
        $provider = strtolower(env('AI_PROVIDER', 'demo'));
        return ['provider' => $provider, 'real_ai' => in_array($provider, ['ollama', 'openai'], true),
            'categories' => array_keys(CATEGORIES), 'mock_only' => true];
    }

    ini_set('session.use_strict_mode', '1');
    session_start();
    $_SESSION['helpdesk_demo'] ??= ['sessions' => [], 'tickets' => []];

    return statefulRequest($path, $_SESSION['helpdesk_demo']);
}

$action = $_GET['action'] ?? '';
$path = is_string($action) ? '/api/' . $action : '';
$method = $_SERVER['REQUEST_METHOD'];

header('Content-Type: application/json; charset=utf-8');
try {
    $result = dispatch($path, $method);
} catch (ClientError $exception) {
    http_response_code($exception->getCode());
    $result = ['detail' => $exception->getMessage()];
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $result = ['detail' => 'Demo server error.'];
}
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
