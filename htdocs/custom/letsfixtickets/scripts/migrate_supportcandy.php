#!/usr/bin/env php
<?php

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This migration script must run from the CLI.\n");
    exit(1);
}

$options = getopt('', array('mode:', 'input:', 'resume:'));
$mode = $options['mode'] ?? 'dry-run';
$input = $options['input'] ?? '';
$resume = $options['resume'] ?? null;

if (! in_array($mode, array('dry-run', 'run'), true)) {
    fwrite(STDERR, "Invalid mode. Use --mode=dry-run or --mode=run.\n");
    exit(2);
}

if ($input === '' || ! is_file($input)) {
    fwrite(STDERR, "A valid --input JSON file is required.\n");
    exit(3);
}

$data = json_decode(file_get_contents($input), true);
if (! is_array($data)) {
    fwrite(STDERR, "Input must contain a valid JSON array or export object.\n");
    exit(4);
}

if ($resume !== null && (! ctype_digit((string) $resume) || (int) $resume < 0)) {
    fwrite(STDERR, "Resume offset must be a non-negative integer.\n");
    exit(5);
}

if ($mode === 'run') {
    fwrite(STDERR, "Run mode is blocked until an approved Dolibarr staging database and mapping catalog are supplied.\n");
    exit(10);
}

printf("Dry-run preview: %d records. No database writes performed.\n", count($data));
