<?php

namespace TraceReplay\Models\Concerns;

/**
 * Keep trace data that is not cleanly JSON-encodable.
 *
 * Exception messages, log context and headers can hold bytes that are not
 * valid UTF-8 (binary UUIDs in SQL errors, for example). Eloquent throws on
 * those, which used to drop the whole step or leave the trace "processing".
 */
trait EncodesJsonSafely
{
    protected function asJson($value, $flags = 0)
    {
        $json = parent::asJson($value, $flags);

        // Only values that failed to encode take this path: invalid bytes
        // become U+FFFD and unsupported values become null.
        return $json === false
            ? json_encode($value, $flags | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR)
            : $json;
    }
}
