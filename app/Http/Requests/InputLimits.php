<?php

namespace App\Http\Requests;

final class InputLimits
{
    public const NAME = 60;

    public const BIO = 160;

    public const YEARLY_GOAL_MIN = 1;

    public const YEARLY_GOAL_MAX = 999;

    public const DAILY_GOAL_MIN = 1;

    public const DAILY_GOAL_MAX = 2000;

    public const NOTE_BODY_MAX = 20000;

    public const NOTE_PAGE_MIN = 1;

    public const NOTE_PAGE_MAX = 100000;

    public const API_KEY_MIN = 20;

    public const API_KEY_MAX = 200;

    /** The local model has a 4096-token window: a longer message would crowd out the conversation. */
    public const CHAT_MESSAGE = 1000;

    public const SEARCH_QUERY = 100;
}
