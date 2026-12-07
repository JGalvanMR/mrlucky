<?php

namespace App\Mail\Transport;

use Illuminate\Mail\Transport\Transport;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Swift_Attachment;
use Swift_Mime_SimpleMessage;

/**
 * Transporte de correo vía Microsoft Graph (OAuth2 client_credentials).
 * Requiere el permiso de aplicación Mail.Send en la app registrada en Azure.
 * Las credenciales se leen de config('services.graph') (variables MS_GRAPH_* del .env).
 */
class GraphTransport extends Transport
{
    public function __construct(protected array $config)
    {
    }

    public function send(Swift_Mime_SimpleMessage $message, &$failedRecipients = null)
    {
        $this->beforeSendPerformed($message);

        $from = array_key_first($message->getFrom() ?? []);
        $sender = $this->config['sender'] ?: $from;

        if (empty($sender)) {
            throw new RuntimeException('Graph: no hay remitente configurado (MS_GRAPH_SENDER / MAIL_FROM_ADDRESS).');
        }

        $respuesta = Http::withToken($this->token())
            ->acceptJson()
            ->timeout(30)
            ->post(
                'https://graph.microsoft.com/v1.0/users/' . rawurlencode($sender) . '/sendMail',
                ['message' => $this->payload($message, $from, $sender), 'saveToSentItems' => true]
            );

        if ($respuesta->status() !== 202) {
            throw new RuntimeException(
                'Graph sendMail falló (' . $respuesta->status() . '): '
                . ($respuesta->json('error.code') ?? '') . ' ' . ($respuesta->json('error.message') ?? $respuesta->body())
            );
        }

        $this->sendPerformed($message);

        return $this->numberOfRecipients($message);
    }

    protected function token(): string
    {
        return Cache::remember('graph_mail_token', 3000, function () {
            $r = Http::asForm()->timeout(20)->post(
                "https://login.microsoftonline.com/{$this->config['tenant_id']}/oauth2/v2.0/token",
                [
                    'client_id'     => $this->config['client_id'],
                    'client_secret' => $this->config['client_secret'],
                    'scope'         => 'https://graph.microsoft.com/.default',
                    'grant_type'    => 'client_credentials',
                ]
            );

            if (!$r->successful() || !$r->json('access_token')) {
                throw new RuntimeException('Graph: no se pudo obtener token (' . $r->json('error') . '): ' . $r->json('error_description'));
            }

            return $r->json('access_token');
        });
    }

    protected function payload(Swift_Mime_SimpleMessage $m, ?string $from, string $sender): array
    {
        $recipients = fn (?array $list) => collect($list ?? [])->map(fn ($name, $addr) => [
            'emailAddress' => array_filter(['address' => $addr, 'name' => $name]),
        ])->values()->all();

        $esHtml = str_contains((string) $m->getContentType(), 'html');
        $cuerpo = $m->getBody();

        // multipart/alternative: preferir la parte HTML
        foreach ($m->getChildren() as $hijo) {
            if (!($hijo instanceof Swift_Attachment) && str_contains((string) $hijo->getContentType(), 'html')) {
                $esHtml = true;
                $cuerpo = $hijo->getBody();
            }
        }

        $data = [
            'subject'      => $m->getSubject(),
            'body'         => ['contentType' => $esHtml ? 'HTML' : 'Text', 'content' => $cuerpo],
            'toRecipients' => $recipients($m->getTo()),
            'ccRecipients' => $recipients($m->getCc()),
            'bccRecipients' => $recipients($m->getBcc()),
            'replyTo'      => $recipients($m->getReplyTo()),
        ];

        // Si el "from" del mensaje es distinto del buzón emisor, se conserva como reply-to implícito no; Graph envía como $sender.
        $adjuntos = [];
        foreach ($m->getChildren() as $hijo) {
            if ($hijo instanceof Swift_Attachment) {
                $adjuntos[] = [
                    '@odata.type'  => '#microsoft.graph.fileAttachment',
                    'name'         => $hijo->getFilename(),
                    'contentType'  => $hijo->getContentType(),
                    'contentBytes' => base64_encode($hijo->getBody()),
                ];
            }
        }
        if ($adjuntos) {
            $data['attachments'] = $adjuntos;
        }

        return $data;
    }
}
