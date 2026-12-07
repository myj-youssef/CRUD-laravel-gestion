<?php

$provider = env('PERSONNES_AI_PROVIDER', 'openai');

return [
    'provider' => $provider,
    'model' => env('PERSONNES_AI_MODEL') ?: ($provider === 'openai' ? 'gpt-4.1-mini' : null),
    'transcription_model' => env('PERSONNES_AI_TRANSCRIPTION_MODEL') ?: ($provider === 'openai' ? 'gpt-4o-mini-transcribe' : null),
    'audit_enabled' => env('PERSONNES_AI_AUDIT_ENABLED', false),
    'birthdays_enabled' => env('PERSONNES_AI_BIRTHDAYS_ENABLED', false),
    'birthday_language' => env('PERSONNES_AI_BIRTHDAY_LANGUAGE', 'français'),
];
