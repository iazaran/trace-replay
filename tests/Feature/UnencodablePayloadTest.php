<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use TraceReplay\Facades\TraceReplay;
use TraceReplay\Http\Middleware\TraceMiddleware;
use TraceReplay\Models\Trace;
use TraceReplay\Models\TraceStep;
use TraceReplay\Services\NotificationService;

/*
 * Data that is not valid UTF-8 must not cost the trace its steps, status or
 * response, whichever way steps are persisted.
 */
dataset('persistence', [
    'direct' => [['trace-replay.batch_persistence' => false]],
    'batch' => [['trace-replay.batch_persistence' => true]],
    'queue' => [['trace-replay.queue.enabled' => true, 'trace-replay.queue.connection' => 'sync']],
]);

function traceResponse(Response $response): Trace
{
    $middleware = app(TraceMiddleware::class);
    $request = Request::create('/page', 'GET');

    $middleware->terminate($request, $middleware->handle($request, fn () => $response));

    return Trace::with('steps')->sole();
}

it('keeps the response of a large multibyte page cut at the size limit', function (array $config) {
    config($config);

    // 65536 is even, so the leading "a" puts the cut in the middle of an "é".
    $trace = traceResponse(response('a'.str_repeat('é', 40000)));
    $payload = $trace->steps->sole()->response_payload;

    expect($trace->http_status)->toBe(200)
        ->and($payload['status'])->toBe(200)
        ->and($payload['body'])->toStartWith('aé')
        ->and($payload['body'])->toEndWith("é\n\n[TraceReplay: Payload truncated for size]");
})->with('persistence');

it('records status and headers of a binary response', function (array $config) {
    config($config);

    $trace = traceResponse(response("\x89PNG\r\n\x1a\n\xff\xfe", 200, ['X-Name' => "caf\xe9"]));
    $payload = $trace->steps->sole()->response_payload;

    expect($trace->http_status)->toBe(200)
        ->and($trace->status)->toBe('success')
        ->and($payload['status'])->toBe(200)
        ->and($payload['headers']['x-name'][0])->toBe("caf\u{FFFD}")
        ->and($payload['body'])->toContain('streamed or binary response');
})->with('persistence');

it('keeps a step and trace whose exception message holds binary data', function (array $config) {
    config($config);

    TraceReplay::start('Import');

    try {
        TraceReplay::step('Insert row', fn () => throw new RuntimeException("Duplicate entry '\xff\xfe'"));
    } catch (RuntimeException $e) {
        TraceReplay::captureException($e);
    }

    TraceReplay::checkpoint('After', ['raw' => "\xff", 'kept' => 'yes']);
    TraceReplay::end('error');

    $trace = Trace::sole();

    expect($trace->status)->toBe('error')
        ->and($trace->error_reason['message'])->toBe("Duplicate entry '\u{FFFD}\u{FFFD}'")
        ->and(TraceStep::where('label', 'Insert row')->sole()->error_reason['message'])->toContain('Duplicate entry')
        ->and(TraceStep::where('label', 'After')->sole()->state_snapshot['kept'])->toBe('yes');
})->with('persistence');

it('sends the Slack alert for a long multibyte error', function () {
    Http::fake();

    config([
        'trace-replay.notifications.channels' => ['slack'],
        'trace-replay.notifications.slack.webhook_url' => 'https://hooks.example.test/x',
    ]);

    $trace = Trace::create(['name' => 'Import', 'status' => 'error', 'started_at' => now()]);
    TraceStep::create([
        'trace_id' => $trace->id,
        'label' => 'Insert row',
        'status' => 'error',
        'error_reason' => ['message' => 'a'.str_repeat('é', 400)],
    ]);

    app(NotificationService::class)->notifyFailure($trace);

    Http::assertSent(fn ($request) => str_ends_with($request['attachments'][0]['fields'][4]['value'], 'é'));
});
