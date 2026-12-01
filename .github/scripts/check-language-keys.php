<?php
// CI: every translation must hold every en-GB key (Joomla shows the raw
// constant for a missing key; it doesn't fall back to English per key).
$err = 0;

foreach (glob('language/en-GB/*.ini') as $enFile) {
    $name = basename($enFile);
    $en   = parse_ini_file($enFile, false, INI_SCANNER_RAW);

    if ($en === false) {
        echo "::error file=$enFile::cannot parse\n";
        exit(1);
    }

    foreach (glob('language/*/' . $name) as $file) {
        $tr = parse_ini_file($file, false, INI_SCANNER_RAW);

        if ($tr === false) {
            echo "::error file=$file::cannot parse\n";
            $err = 1;
            continue;
        }

        foreach (array_keys(array_diff_key($en, $tr)) as $key) {
            echo "::error file=$file::missing $key\n";
            $err = 1;
        }

        foreach (array_keys(array_diff_key($tr, $en)) as $key) {
            echo "::warning file=$file::extra key $key (not in en-GB)\n";
        }
    }
}

echo $err ? "Language key check FAILED\n" : "Language key check passed\n";
exit($err);
