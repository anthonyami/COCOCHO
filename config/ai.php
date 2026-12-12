<?php
return [
 'provider' => 'gemini',
 'gemini_key' => getenv('GEMINI_API_KEY') ?: '',
 'gemini_model' => getenv('GEMINI_MODEL') ?: 'gemini-3.1-flash-lite',
 'local_model' => getenv('OLLAMA_MODEL') ?: 'llama3.2:1b',
 'api_key' => getenv('OPENAI_API_KEY') ?: '',
 'model' => getenv('OPENAI_MODEL') ?: 'gpt-4.1-mini',
];

