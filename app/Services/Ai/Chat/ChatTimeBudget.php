<?php

namespace App\Services\Ai\Chat;

/**
 * The time limits of one assistant turn. Each limit sits above the worst case of the one inside it:
 * a round starts before AGENT_SECONDS and can then take the model timeout (services.ollama.timeout, 60 s)
 * plus TOOL_SECONDS, so the worst case is 45 + 60 + 15 = 120 s.
 */
final class ChatTimeBudget
{
    /** No new model round starts after this; the round in progress may still run to its worst case. */
    public const AGENT_SECONDS = 45;

    /** The slowest tool is the Estante Virtual price lookup, whose HTTP timeout is 15 s. */
    public const TOOL_SECONDS = 15;

    /** Worst case plus a margin, so a turn that ends on time is never killed by its own job timeout. */
    public const JOB_SECONDS = 130;

    /** Above the job timeout, so the worker never kills a job before the job's own timeout fires. */
    public const WORKER_SECONDS = 140;

    /** Above the worker timeout: a job still running is never handed to a second worker. */
    public const RETRY_AFTER_SECONDS = 150;
}
