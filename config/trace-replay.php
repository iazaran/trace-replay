<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enable / Disable Trace-Replay
    |--------------------------------------------------------------------------
    | Set TRACE_REPLAY_ENABLED=false in production .env to completely disable
    | all tracing with zero overhead.
    */
    'enabled' => env('TRACE_REPLAY_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Max Capture Size (Bytes)
    |--------------------------------------------------------------------------
    | Prevent DB bloat by truncating payloads larger than this limit.
    | Default: 64 KB.
    */
    'max_payload_size' => env('TRACE_REPLAY_MAX_PAYLOAD_SIZE', 65536),

    /*
    |--------------------------------------------------------------------------
    | Sampling Rate
    |--------------------------------------------------------------------------
    | A float between 0.0 and 1.0 controlling what fraction of new traces are
    | recorded. 1.0 = trace every request/job, 0.1 = trace 10% at random.
    | Pass forceSample: true to TraceReplay::start() for traces that must always
    | be captured.
    */
    'sample_rate' => env('TRACE_REPLAY_SAMPLE_RATE', 1.0),

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenant / Project ID
    |--------------------------------------------------------------------------
    | Optionally set a static project UUID, or override determineProjectId()
    | in a custom TraceReplayManager binding for dynamic multi-tenancy.
    */
    'project_id' => env('TRACE_REPLAY_PROJECT_ID', null),

    /*
    |--------------------------------------------------------------------------
    | Batch Step Persistence
    |--------------------------------------------------------------------------
    | When true (default), all trace steps are buffered in memory and written
    | to the database in a single INSERT at the end of the request/job, which
    | is far more efficient than one INSERT per step.
    | Set to false to persist each step immediately (useful for long-running
    | processes where you want partial traces to survive a crash).
    | Ignored when queue.enabled is true.
    */
    'batch_persistence' => env('TRACE_REPLAY_BATCH_PERSISTENCE', true),

    /*
    |--------------------------------------------------------------------------
    | Storage & Queueing
    |--------------------------------------------------------------------------
    | When queue.enabled is true, step persistence is offloaded to a queue
    | worker to avoid adding latency to the request lifecycle.
    */
    'queue' => [
        'enabled' => env('TRACE_REPLAY_QUEUE_ENABLED', false),
        'connection' => env('TRACE_REPLAY_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'sync')),
        'queue' => env('TRACE_REPLAY_QUEUE_NAME', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | DB Query Tracking
    |--------------------------------------------------------------------------
    | When enabled, each step records the number and total time of DB queries
    | executed within the step closure.
    */
    'track_db_queries' => env('TRACE_REPLAY_TRACK_DB', true),

    /*
    |--------------------------------------------------------------------------
    | DB Query Binding Capture
    |--------------------------------------------------------------------------
    | Query bindings may contain PII or secrets. Keep this disabled in production
    | unless the extra detail is explicitly needed.
    */
    'track_db_query_bindings' => env('TRACE_REPLAY_TRACK_DB_BINDINGS', false),

    /*
    |--------------------------------------------------------------------------
    | Data Masking
    |--------------------------------------------------------------------------
    | Fields whose values will be replaced with '********' in all captured
    | payloads (request bodies, response bodies, state snapshots).
    */
    'mask_fields' => [
        'password',
        'password_confirmation',
        'token',
        'api_key',
        'authorization',
        'cookie',
        'secret',
        'client_secret',
        'credit_card',
        'cvv',
        'ssn',
        'private_key',
        'access_token',
        'refresh_token',
        'id_token',
        'x-api-key',
        'x-csrf-token',
        'x-xsrf-token',
        'set-cookie',
    ],

    /*
    |--------------------------------------------------------------------------
    | Replay Engine
    |--------------------------------------------------------------------------
    */
    'replay' => [
        'default_base_url' => env('TRACE_REPLAY_REPLAY_URL', env('APP_URL', 'http://localhost')),
        'timeout' => env('TRACE_REPLAY_REPLAY_TIMEOUT', 30),
        // Keep non-GET replays disabled unless you explicitly accept side effects.
        'allow_mutating_methods' => env('TRACE_REPLAY_REPLAY_MUTATING', false),
        // Comma-separated host allowlist for replay targets. When empty,
        // override_url may only target the originally recorded host.
        'allowed_hosts' => array_filter(explode(',', (string) env('TRACE_REPLAY_REPLAY_ALLOWED_HOSTS', ''))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention / Auto-Pruning
    |--------------------------------------------------------------------------
    | Traces older than `retention_days` will be deleted by the artisan command:
    |   php artisan trace-replay:prune
    | Set to null to make trace-replay:prune a no-op unless --days is passed.
    */
    'retention_days' => env('TRACE_REPLAY_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Dashboard Route Middleware
    |--------------------------------------------------------------------------
    | Protect the Trace-Replay dashboard. For production use, add 'auth' or a
    | custom gate middleware, e.g. ['web', 'auth', 'can:view-trace-replay'].
    */
    'middleware' => ['web', 'auth'],
    'route_prefix' => env('TRACE_REPLAY_ROUTE_PREFIX', 'trace-replay'),
    'api' => [
        'token' => env('TRACE_REPLAY_API_TOKEN'),
        'middleware' => ['api'],
        'route_prefix' => env('TRACE_REPLAY_API_ROUTE_PREFIX', 'api/trace-replay'),
        'max_steps' => env('TRACE_REPLAY_API_MAX_STEPS', 500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard IP Allowlist
    |--------------------------------------------------------------------------
    | When non-empty, only requests from these IP addresses can access the
    | dashboard. CIDR notation is not evaluated — exact match only.
    | Leave empty to allow all IPs (rely on middleware for auth instead).
    */
    'allowed_ips' => array_filter(explode(',', (string) env('TRACE_REPLAY_ALLOWED_IPS', ''))),

    /*
    |--------------------------------------------------------------------------
    | Failure Notifications
    |--------------------------------------------------------------------------
    | When on_failure is true and a trace ends with status=error, a queued
    | notification job is dispatched after the response via the configured
    | channels.
    */
    'notifications' => [
        'on_failure' => env('TRACE_REPLAY_NOTIFY_ON_FAILURE', false),
        'channels' => ['mail'],           // 'mail', 'slack'
        'mail' => [
            'to' => env('TRACE_REPLAY_NOTIFY_EMAIL', null),
        ],
        'slack' => [
            'webhook_url' => env('TRACE_REPLAY_SLACK_WEBHOOK', null),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI Integration (Optional)
    |--------------------------------------------------------------------------
    | When an API key is set (or the driver is ollama), the "AI Fix" button in
    | the dashboard calls the configured provider. Otherwise users receive a
    | copyable prompt instead (no external call is made).
    |
    | When model is empty, each driver uses its own default:
    | openai => gpt-6-luna, anthropic => claude-opus-5-5, ollama => llama3.
    */
    'ai' => [
        'driver' => env('TRACE_REPLAY_AI_DRIVER', 'openai'), // openai, anthropic, ollama
        'api_key' => env('TRACE_REPLAY_AI_KEY', env('TRACE_REPLAY_OPENAI_KEY')),
        'model' => env('TRACE_REPLAY_AI_MODEL'),
        'base_url' => env('TRACE_REPLAY_AI_BASE_URL'), // For Ollama or custom endpoints
        'timeout' => env('TRACE_REPLAY_AI_TIMEOUT', 60), // seconds
        'max_tokens' => env('TRACE_REPLAY_AI_MAX_TOKENS'), // Anthropic only; empty = driver default
    ],

    /*
    |--------------------------------------------------------------------------
    | Auto-Tracing: Jobs & Artisan Commands
    |--------------------------------------------------------------------------
    | When enabled, queued jobs and artisan commands are automatically wrapped
    | in traces without any manual instrumentation.
    */
    'auto_trace' => [
        'jobs' => env('TRACE_REPLAY_AUTO_TRACE_JOBS', true),
        'commands' => env('TRACE_REPLAY_AUTO_TRACE_COMMANDS', false),
        'livewire' => env('TRACE_REPLAY_AUTO_TRACE_LIVEWIRE', true),
        'capture_job_payload' => env('TRACE_REPLAY_CAPTURE_JOB_PAYLOAD', false),
        // Artisan commands to exclude from auto-tracing (exact names)
        'exclude_commands' => [
            'queue:work', 'queue:listen', 'horizon', 'schedule:run',
            'schedule:work', 'trace-replay:prune', 'trace-replay:export',
        ],
    ],
];
