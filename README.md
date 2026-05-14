# Prototipo Twilio Voice

Aplicacao minima em PHP puro para fazer chamadas do navegador para telefones usando Twilio Voice WebRTC.

## Arquivos

- `index.php`: UI, endpoint de token e endpoint TwiML.
- `composer.json`: dependencia `twilio/sdk`.
- `.env.example`: variaveis necessarias.

## Variaveis

Copie `.env.example` para `.env` e preencha:

```dotenv
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_API_KEY=SKxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_API_SECRET=xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_TWIML_APP_SID=APxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_CALLER_ID=+5511982403231
```

O `TWILIO_CALLER_ID` deve ser um numero Twilio ou um caller ID verificado na conta.

## Como rodar

```bash
composer install
php -S 127.0.0.1:8081 index.php
```

Abra `http://127.0.0.1:8081`.

## Ngrok

O ngrok 3 exige uma conta verificada e authtoken. Depois de copiar seu token em `https://dashboard.ngrok.com/get-started/your-authtoken`, rode:

```bash
ngrok config add-authtoken SEU_NGROK_AUTHTOKEN
ngrok http 8081
```

Use a URL HTTPS exibida pelo ngrok para configurar a Twilio.

## Configuracao na Twilio

No TwiML App usado em `TWILIO_TWIML_APP_SID`, configure a Voice Request URL para:

```text
https://SEU-DOMINIO-PUBLICO/index.php?action=voice
```

Com ngrok, ficara parecido com:

```text
https://abc123.ngrok-free.app/index.php?action=voice
```

O navegador pode abrir `localhost`, mas a Twilio precisa acessar publicamente o endpoint TwiML.

Chamadas de retorno para `+5511982403231` nao passam por este prototipo. Se esse numero for o chip fisico do celular, o retorno cai direto no aparelho.
