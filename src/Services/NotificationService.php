<?php

namespace TraceReplay\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use TraceReplay\Models\Trace;

class NotificationService
{
    public function notifyFailure(Trace $trace): void
    {
        $channels = config('trace-replay.notifications.channels', []);

        foreach ($channels as $channel) {
            match ($channel) {
                'mail' => $this->sendMail($trace),
                'slack' => $this->sendSlack($trace),
                default => null,
            };
        }
    }

    protected function sendMail(Trace $trace): void
    {
        $to = config('trace-replay.notifications.mail.to');
        if (! $to) {
            return;
        }

        $errorStep = $trace->error_step;
        $dashboardUrl = $this->dashboardUrl($trace);

        $subject = "[TraceReplay] Trace Failed: {$trace->name}";
        $body = $this->buildEmailBody($trace, $errorStep, $dashboardUrl);

        Mail::raw($body, function ($message) use ($to, $subject) {
            $message->to($to)->subject($subject);
        });
    }

    protected function sendSlack(Trace $trace): void
    {
        $webhookUrl = config('trace-replay.notifications.slack.webhook_url');
        if (! $webhookUrl) {
            return;
        }

        $errorStep = $trace->error_step;
        $dashboardUrl = $this->dashboardUrl($trace);

        $errorText = is_array($errorStep?->error_reason)
            ? ($errorStep->error_reason['message'] ?? json_encode($errorStep->error_reason))
            : ($errorStep?->error_reason ?? 'Unknown');

        $payload = [
            'text' => ':red_circle: *TraceReplay — Trace Failed*',
            'attachments' => [
                [
                    'color' => 'danger',
                    'fields' => [
                        ['title' => 'Trace',    'value' => $trace->name,               'short' => true],
                        ['title' => 'Status',   'value' => 'Failed',                   'short' => true],
                        ['title' => 'Duration', 'value' => ($trace->duration_ms ?? 0).' ms', 'short' => true],
                        ['title' => 'Failed At', 'value' => $errorStep?->label ?? 'N/A', 'short' => true],
                        ['title' => 'Error',    'value' => mb_strcut($errorText, 0, 300, 'UTF-8')],
                        ['title' => 'Dashboard', 'value' => $dashboardUrl],
                    ],
                    'footer' => 'TraceReplay | '.config('app.name'),
                    'ts' => time(),
                ],
            ],
        ];

        Http::post($webhookUrl, $payload);
    }

    /**
     * Link to the trace in the dashboard, honouring a custom route_prefix.
     */
    protected function dashboardUrl(Trace $trace): string
    {
        $prefix = trim((string) config('trace-replay.route_prefix', 'trace-replay'), '/');

        return rtrim((string) config('app.url', ''), '/')
            .($prefix === '' ? '' : '/'.$prefix)
            .'/traces/'.$trace->id;
    }

    private function buildEmailBody(Trace $trace, $errorStep, string $dashboardUrl): string
    {
        $lines = [
            'TraceReplay has detected a failed trace in your Laravel application.',
            '',
            "Trace:    {$trace->name}",
            "ID:       {$trace->id}",
            'Duration: '.($trace->duration_ms ?? 0).' ms',
            'Failed At: '.($errorStep?->label ?? 'Unknown'),
            '',
            'Error:',
            is_array($errorStep?->error_reason)
                ? ($errorStep->error_reason['message'] ?? json_encode($errorStep->error_reason, JSON_PRETTY_PRINT))
                : ($errorStep?->error_reason ?? 'No error details captured.'),
            '',
            'View in Dashboard:',
            $dashboardUrl,
        ];

        return implode("\n", $lines);
    }
}
