<?php
declare(strict_types=1);

const DEFAULT_CALLER_ID = '+5511982403231';

function loadEnv(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function envValue(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? getenv($key);
    return $value === false || $value === '' ? $default : (string) $value;
}

function requireTwilioSdk(): void
{
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => 'Twilio SDK nao instalado. Execute: composer install',
        ]);
        exit;
    }

    require_once $autoload;
}

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function normalizePhoneNumber(string $raw): ?string
{
    $clean = preg_replace('/[^\d+]/', '', $raw) ?? '';
    $clean = preg_replace('/(?!^)\+/', '', $clean) ?? '';

    if ($clean === '') {
        return null;
    }

    if (!str_starts_with($clean, '+')) {
        $digits = preg_replace('/\D/', '', $clean) ?? '';
        $clean = strlen($digits) >= 10 && strlen($digits) <= 11 ? '+55' . $digits : '+' . $digits;
    }

    return preg_match('/^\+[1-9]\d{7,14}$/', $clean) ? $clean : null;
}

loadEnv(__DIR__ . '/.env');

$action = $_GET['action'] ?? null;

if ($action === 'token') {
    requireTwilioSdk();

    $accountSid = envValue('TWILIO_ACCOUNT_SID');
    $apiKey = envValue('TWILIO_API_KEY');
    $apiSecret = envValue('TWILIO_API_SECRET');
    $twimlAppSid = envValue('TWILIO_TWIML_APP_SID');

    if (!$accountSid || !$apiKey || !$apiSecret || !$twimlAppSid) {
        jsonResponse(['error' => 'Credenciais Twilio incompletas. Confira o arquivo .env.'], 500);
    }

    $identity = 'browser-user-' . bin2hex(random_bytes(6));
    $token = new Twilio\Jwt\AccessToken($accountSid, $apiKey, $apiSecret, 3600, $identity);

    $voiceGrant = new Twilio\Jwt\Grants\VoiceGrant();
    $voiceGrant->setOutgoingApplicationSid($twimlAppSid);
    $voiceGrant->setIncomingAllow(false);
    $token->addGrant($voiceGrant);

    jsonResponse([
        'identity' => $identity,
        'token' => $token->toJWT(),
    ]);
}

if ($action === 'voice') {
    requireTwilioSdk();

    $to = normalizePhoneNumber($_REQUEST['To'] ?? '');
    $callerId = envValue('TWILIO_CALLER_ID', DEFAULT_CALLER_ID);

    header('Content-Type: text/xml; charset=utf-8');

    $response = new Twilio\TwiML\VoiceResponse();

    if (!$to) {
        $response->say('Invalid phone number.');
        echo $response;
        exit;
    }

    $response->dial($to, [
        'callerId' => $callerId,
        'answerOnBridge' => 'true',
    ]);

    echo $response;
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Twilio Voice Dialer</title>
  <style>
    :root {
      color-scheme: light;
      --bg: #eef2f7;
      --panel: #ffffff;
      --ink: #172033;
      --muted: #667085;
      --line: #d9e1ec;
      --green: #128a54;
      --green-dark: #0b6b40;
      --red: #ca2b3d;
      --red-dark: #9f1f2e;
      --blue: #3157d5;
      --shadow: 0 20px 60px rgba(23, 32, 51, 0.14);
    }

    * {
      box-sizing: border-box;
    }

    body {
      min-height: 100vh;
      margin: 0;
      display: grid;
      place-items: center;
      background:
        radial-gradient(circle at top left, rgba(49, 87, 213, 0.14), transparent 36rem),
        linear-gradient(135deg, #f8fbff 0%, var(--bg) 100%);
      color: var(--ink);
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      padding: 24px;
    }

    .dialer {
      width: min(100%, 390px);
      background: var(--panel);
      border: 1px solid rgba(217, 225, 236, 0.9);
      border-radius: 8px;
      box-shadow: var(--shadow);
      padding: 24px;
    }

    .topline {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      margin-bottom: 20px;
    }

    h1 {
      margin: 0;
      font-size: 1.25rem;
      line-height: 1.2;
      letter-spacing: 0;
    }

    .status {
      min-width: 98px;
      border: 1px solid var(--line);
      border-radius: 999px;
      color: var(--muted);
      font-size: 0.78rem;
      font-weight: 700;
      padding: 6px 10px;
      text-align: center;
      white-space: nowrap;
    }

    .status.ready {
      color: var(--blue);
      border-color: rgba(49, 87, 213, 0.28);
      background: rgba(49, 87, 213, 0.07);
    }

    .status.active {
      color: var(--green);
      border-color: rgba(18, 138, 84, 0.28);
      background: rgba(18, 138, 84, 0.08);
    }

    .phone-input {
      width: 100%;
      min-height: 58px;
      border: 1px solid var(--line);
      border-radius: 8px;
      color: var(--ink);
      font-size: 1.45rem;
      font-weight: 700;
      letter-spacing: 0;
      text-align: center;
      padding: 12px 14px;
      outline: none;
      transition: border-color 160ms ease, box-shadow 160ms ease;
    }

    .phone-input:focus {
      border-color: var(--blue);
      box-shadow: 0 0 0 4px rgba(49, 87, 213, 0.12);
    }

    .keypad {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin: 18px 0;
    }

    button {
      border: 0;
      font: inherit;
      cursor: pointer;
      transition: transform 120ms ease, background 160ms ease, box-shadow 160ms ease;
    }

    button:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }

    .key {
      aspect-ratio: 1.6 / 1;
      border-radius: 8px;
      background: #f4f7fb;
      color: var(--ink);
      font-size: 1.25rem;
      font-weight: 800;
      border: 1px solid var(--line);
    }

    .key:hover:not(:disabled) {
      background: #e9eef7;
    }

    .key:active:not(:disabled),
    .call-button:active:not(:disabled) {
      transform: translateY(1px);
    }

    .actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .utility,
    .call-button {
      min-height: 52px;
      border-radius: 8px;
      font-weight: 800;
    }

    .utility {
      background: #edf1f7;
      color: var(--ink);
      border: 1px solid var(--line);
    }

    .call-button {
      background: var(--green);
      color: #fff;
      box-shadow: 0 10px 24px rgba(18, 138, 84, 0.22);
    }

    .call-button:hover:not(:disabled) {
      background: var(--green-dark);
    }

    .call-button.hangup {
      background: var(--red);
      box-shadow: 0 10px 24px rgba(202, 43, 61, 0.22);
    }

    .call-button.hangup:hover:not(:disabled) {
      background: var(--red-dark);
    }

    .message {
      min-height: 22px;
      margin: 14px 0 0;
      color: var(--muted);
      font-size: 0.9rem;
      text-align: center;
    }

    @media (max-width: 420px) {
      body {
        padding: 16px;
      }

      .dialer {
        padding: 18px;
      }

      .topline {
        align-items: flex-start;
        flex-direction: column;
      }

      .status {
        width: 100%;
      }
    }
  </style>
</head>
<body>
  <main class="dialer" aria-label="Discador telefonico">
    <div class="topline">
      <h1>Twilio Voice</h1>
      <span id="status" class="status">Offline</span>
    </div>

    <input
      id="phone"
      class="phone-input"
      type="tel"
      inputmode="tel"
      autocomplete="tel"
      placeholder="+5511999999999"
      aria-label="Numero de destino"
    >

    <section class="keypad" aria-label="Teclado numerico">
      <button class="key" type="button" data-key="1">1</button>
      <button class="key" type="button" data-key="2">2</button>
      <button class="key" type="button" data-key="3">3</button>
      <button class="key" type="button" data-key="4">4</button>
      <button class="key" type="button" data-key="5">5</button>
      <button class="key" type="button" data-key="6">6</button>
      <button class="key" type="button" data-key="7">7</button>
      <button class="key" type="button" data-key="8">8</button>
      <button class="key" type="button" data-key="9">9</button>
      <button class="key" type="button" data-key="+">+</button>
      <button class="key" type="button" data-key="0">0</button>
      <button class="key" type="button" id="backspace" aria-label="Apagar">Del</button>
    </section>

    <div class="actions">
      <button id="clear" class="utility" type="button">Limpar</button>
      <button id="call" class="call-button" type="button" disabled>Ligar</button>
    </div>

    <p id="message" class="message">Inicializando SDK...</p>
  </main>

  <script type="module">
    import { Device } from 'https://esm.sh/@twilio/voice-sdk@2.18.2?bundle';

    const phoneInput = document.getElementById('phone');
    const statusEl = document.getElementById('status');
    const messageEl = document.getElementById('message');
    const callButton = document.getElementById('call');
    const clearButton = document.getElementById('clear');
    const backspaceButton = document.getElementById('backspace');

    let device = null;
    let activeCall = null;
    let isConnecting = false;

    const setStatus = (text, className = '') => {
      statusEl.textContent = text;
      statusEl.className = `status ${className}`.trim();
    };

    const setMessage = (text) => {
      messageEl.textContent = text;
    };

    const sanitizeClientNumber = (value) => value.replace(/[^\d+]/g, '').replace(/(?!^)\+/g, '');

    const setCallUi = (state) => {
      const inCall = state === 'active' || state === 'connecting';
      callButton.disabled = !device || (!phoneInput.value.trim() && !activeCall && !isConnecting);
      callButton.textContent = inCall ? 'Desligar' : 'Ligar';
      callButton.classList.toggle('hangup', inCall);
    };

    const fetchVoiceToken = async () => {
      const response = await fetch('?action=token', { cache: 'no-store' });
      const data = await response.json();

      if (!response.ok) {
        throw new Error(data.error || 'Falha ao gerar token.');
      }

      return data.token;
    };

    const initializeDevice = async () => {
      try {
        if (!Device.isSupported) {
          throw new Error('Este navegador nao suporta o Twilio Voice SDK.');
        }

        const token = await fetchVoiceToken();

        device = new Device(token, {
          logLevel: 1,
          codecPreferences: ['opus', 'pcmu'],
        });

        device.on('error', (error) => {
          console.error(error);
          setStatus('Erro');
          setMessage(error.message || 'Erro no SDK de voz.');
          setCallUi('ready');
        });

        device.on('tokenWillExpire', async () => {
          try {
            device.updateToken(await fetchVoiceToken());
          } catch (error) {
            console.error(error);
            setMessage(error.message || 'Falha ao renovar token.');
          }
        });

        setStatus('Pronto', 'ready');
        setMessage('Digite o numero de destino.');
        setCallUi('ready');
      } catch (error) {
        console.error(error);
        setStatus('Erro');
        setMessage(error.message || 'Nao foi possivel inicializar.');
      }
    };

    const startCall = async () => {
      const to = sanitizeClientNumber(phoneInput.value);
      phoneInput.value = to;

      if (!device || !to || isConnecting) {
        return;
      }

      isConnecting = true;
      setStatus('Ligando', 'active');
      setMessage('Solicitando permissao e conectando...');
      setCallUi('connecting');

      try {
        activeCall = await device.connect({ params: { To: to } });

        activeCall.on('accept', () => {
          isConnecting = false;
          setStatus('Em chamada', 'active');
          setMessage('Microfone conectado pelo navegador.');
          setCallUi('active');
        });

        activeCall.on('disconnect', () => {
          activeCall = null;
          isConnecting = false;
          setStatus('Pronto', 'ready');
          setMessage('Chamada encerrada.');
          setCallUi('ready');
        });

        activeCall.on('cancel', () => {
          activeCall = null;
          isConnecting = false;
          setStatus('Pronto', 'ready');
          setMessage('Chamada cancelada.');
          setCallUi('ready');
        });

        activeCall.on('error', (error) => {
          console.error(error);
          activeCall = null;
          isConnecting = false;
          setStatus('Erro');
          setMessage(error.message || 'Falha durante a chamada.');
          setCallUi('ready');
        });
      } catch (error) {
        console.error(error);
        activeCall = null;
        isConnecting = false;
        setStatus('Erro');
        setMessage(error.message || 'Nao foi possivel ligar.');
        setCallUi('ready');
      }
    };

    const hangupCall = () => {
      if (activeCall) {
        activeCall.disconnect();
      } else if (device) {
        device.disconnectAll();
      }
    };

    document.querySelectorAll('[data-key]').forEach((button) => {
      button.addEventListener('click', () => {
        const value = button.dataset.key;
        if (value === '+' && phoneInput.value.includes('+')) {
          return;
        }
        phoneInput.value = sanitizeClientNumber(phoneInput.value + value);
        setCallUi(activeCall || isConnecting ? 'active' : 'ready');
        phoneInput.focus();
      });
    });

    backspaceButton.addEventListener('click', () => {
      phoneInput.value = phoneInput.value.slice(0, -1);
      setCallUi(activeCall || isConnecting ? 'active' : 'ready');
      phoneInput.focus();
    });

    clearButton.addEventListener('click', () => {
      phoneInput.value = '';
      setCallUi(activeCall || isConnecting ? 'active' : 'ready');
      phoneInput.focus();
    });

    phoneInput.addEventListener('input', () => {
      phoneInput.value = sanitizeClientNumber(phoneInput.value);
      setCallUi(activeCall || isConnecting ? 'active' : 'ready');
    });

    callButton.addEventListener('click', () => {
      if (activeCall || isConnecting) {
        hangupCall();
      } else {
        startCall();
      }
    });

    initializeDevice();
  </script>
</body>
</html>
