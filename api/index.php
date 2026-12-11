<?php

/**
 * Entry point Vercel (runtime vercel-php): seluruh request diteruskan ke Laravel.
 * Filesystem Vercel bersifat read-only kecuali /tmp, jadi folder view terkompilasi dibuat di sana.
 */
$compiledViews = getenv('VIEW_COMPILED_PATH') ?: '/tmp/storage/framework/views';

if (! is_dir($compiledViews)) {
    mkdir($compiledViews, 0755, true);
}

require __DIR__.'/../public/index.php';
