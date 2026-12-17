<?php

declare(strict_types=1);

/*
 * The workload of the lane sanitizer-sanitize, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application sanitizes the input of
 * the requests it serves. Devkit passes the number of passes in $argv[1] and
 * counts the instructions of one steady pass. A pass sanitizes the README's
 * input 1,000 times with its rule map: an e-mail address, whitespace and
 * capitals, HTML with an encoded script, a CNPJ, an integer and a nested CEP.
 * It reads every result (E-094), and a run whose count of sanitized fields
 * differs from the expected one fails (ADR-010).
 */

use KaririCode\Sanitizer\Core\SanitizerEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// sanitizer, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_SANITIZATIONS = 1_000;

$engine = new SanitizerEngine();
$map = [
    'email' => ['email_filter'],
    'name' => ['normalize_whitespace', 'capitalize'],
    'bio' => ['html_purify', ['truncate', ['max' => 140]]],
    'cnpj' => ['format_cnpj'],
    'age' => ['to_int'],
    'address.cep' => ['format_cep'],
    'phone' => ['digits_only'],
];
$input = [
    'email' => '  Ana.Silva@Example.COM ',
    'name' => "  ana   maria\tsilva ",
    'bio' => '<p>Dev &lt;script&gt;alert(1)&lt;/script&gt;no Cariri</p>',
    'cnpj' => '12abc34501de35',
    'age' => '42',
    'address' => ['cep' => '63100000'],
];

$passes = (int) ($argv[1] ?? 1);
$sanitized = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($i = 0; $i < LANE_SANITIZATIONS; ++$i) {
        $clean = $engine->sanitize($input, $map)->sanitized;
        $sanitized += $clean['age'] === 42 && $clean['bio'] === 'Dev no Cariri' ? count($clean) : 0;
    }
}

if ($sanitized !== $passes * LANE_SANITIZATIONS * 6) {
    fwrite(STDERR, sprintf("The lane sanitized %d of %d fields.\n", $sanitized, $passes * LANE_SANITIZATIONS * 6));
    exit(1);
}
