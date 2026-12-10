<?php
/**
 * Replaces one site address with another in every table of a WordPress database,
 * safely for the values WordPress stores as serialized PHP (theme settings, widgets,
 * plugin options…): each stored text is changed and its length counter rewritten,
 * and a value is only saved if it still reads back correctly.
 * Plain, JSON-escaped (http:\/\/…) and URL-encoded (http%3A%2F%2F…) copies of the
 * address are all replaced.
 *
 * Used by package.ps1 on a temporary copy of the database. By hand:
 *   php search-replace.php --db=NAME --from=OLD --to=NEW [--host=127.0.0.1 --port=3306 --user=root --pass=] [--dry-run]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** Is this text a serialized PHP value? */
function ph_is_serialized(string $s): bool
{
    if ($s === 'N;' || $s === 'b:0;') {
        return true;
    }
    if (!preg_match('/^(?:a:\d+:\{|s:\d+:"|i:-?\d+;|d:-?[\d.E+-]+;|b:[01];|O:\d+:")/', $s)) {
        return false;
    }
    return @unserialize($s, ['allowed_classes' => false]) !== false;
}

/**
 * Walk a serialized value and apply the replacements to every stored string,
 * rewriting each length prefix. Returns null if the value can't be handled safely.
 */
function ph_sr_serialized(string $s, array $pairs): ?string
{
    if (preg_match('/(?:^|[;{}])C:\d+:"/', $s)) {
        return null; // custom-serialized objects hold opaque data
    }
    $out = '';
    $i = 0;
    $n = strlen($s);
    while ($i < $n) {
        $c = $s[$i];
        if ($c === 's' && ($i === 0 || strpos('{;}', $s[$i - 1]) !== false)
            && preg_match('/\Gs:(\d+):"/', $s, $m, 0, $i)) {
            $len   = (int) $m[1];
            $start = $i + strlen($m[0]);
            if ($start + $len + 2 > $n || substr($s, $start + $len, 2) !== '";') {
                return null;
            }
            $str = substr($s, $start, $len);
            if (ph_is_serialized($str)) {
                $inner = ph_sr_serialized($str, $pairs);
                $str = $inner ?? $str;
            } else {
                $str = strtr($str, $pairs);
            }
            $out .= 's:' . strlen($str) . ':"' . $str . '";';
            $i = $start + $len + 2;
            continue;
        }
        $out .= $c;
        $i++;
    }
    return $out;
}

/** Replace the address in one database value. */
function ph_replace(string $value, array $pairs): string
{
    if (ph_is_serialized($value)) {
        $new = ph_sr_serialized($value, $pairs);
        if ($new !== null && ($new === $value || @unserialize($new, ['allowed_classes' => false]) !== false)) {
            return $new;
        }
        return $value; // leave anything that couldn't be changed safely
    }
    return strtr($value, $pairs);
}

/** Every spelling of the address that WordPress and plugins store. */
function ph_pairs(string $from, string $to): array
{
    return [
        $from                          => $to,
        str_replace('/', '\\/', $from) => str_replace('/', '\\/', $to), // JSON-escaped
        rawurlencode($from)            => rawurlencode($to),            // URL-encoded
    ];
}

/* Tests load the functions above without touching a database. */
if (getenv('PH_SR_TEST')) {
    return;
}

$opt = getopt('', ['host::', 'port::', 'user::', 'pass::', 'db:', 'from:', 'to:', 'dry-run']);
foreach (['db', 'from', 'to'] as $k) {
    if (empty($opt[$k])) {
        fwrite(STDERR, "Missing --$k\n");
        exit(2);
    }
}
$from = rtrim($opt['from'], '/');
$to   = rtrim($opt['to'], '/');
if ($from === $to) {
    echo "Nothing to replace: both addresses are the same.\n";
    exit(0);
}
$dry   = isset($opt['dry-run']);
$pairs = ph_pairs($from, $to);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($opt['host'] ?? '127.0.0.1', $opt['user'] ?? 'root', $opt['pass'] ?? '', $opt['db'], (int) ($opt['port'] ?? 3306));
$db->set_charset('utf8mb4');

// Rows are pre-selected by the host name, which every spelling of the address contains.
$needle = parse_url($from, PHP_URL_HOST) ?: $from;
$like   = "'%" . $db->real_escape_string(addcslashes($needle, '%_\\')) . "%'";
$total  = 0;
$failed = 0;

foreach ($db->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetch_all() as [$table]) {
    $cols = $db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    $pk   = array_column(array_filter($cols, fn($c) => $c['Key'] === 'PRI'), 'Field');
    // guid is a permanent ID, not a link: WordPress says never to change it (and it's limited to 255 characters).
    $text = array_column(array_filter($cols, fn($c) => preg_match('/char|text|json/i', $c['Type']) && $c['Field'] !== 'guid'), 'Field');
    if (!$text) {
        continue;
    }
    $changed = 0;

    if (!$pk) {
        // Without a primary key rows can't be addressed one by one: plain text replacement only.
        foreach ($text as $col) {
            foreach ($pairs as $a => $b) {
                if ($dry) {
                    continue;
                }
                $db->query(sprintf("UPDATE `%s` SET `%s` = REPLACE(`%s`, '%s', '%s')",
                    $table, $col, $col, $db->real_escape_string($a), $db->real_escape_string($b)));
                $changed += $db->affected_rows;
            }
        }
    } else {
        $where  = implode(' OR ', array_map(fn($c) => "`$c` LIKE $like", $text));
        $select = implode(', ', array_map(fn($c) => "`$c`", array_unique(array_merge($pk, $text))));
        $rows   = $db->query("SELECT $select FROM `$table` WHERE $where")->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $row) {
            $set = [];
            foreach ($text as $col) {
                if ($row[$col] === null) {
                    continue;
                }
                $new = ph_replace($row[$col], $pairs);
                if ($new !== $row[$col]) {
                    $set[] = sprintf("`%s` = '%s'", $col, $db->real_escape_string($new));
                }
            }
            if (!$set) {
                continue;
            }
            $cond = implode(' AND ', array_map(fn($c) => sprintf("`%s` = '%s'", $c, $db->real_escape_string((string) $row[$c])), $pk));
            if (!$dry) {
                try {
                    $db->query(sprintf('UPDATE `%s` SET %s WHERE %s', $table, implode(', ', $set), $cond));
                } catch (mysqli_sql_exception $e) {
                    fwrite(STDERR, "  ! skipped a row in $table ($cond): " . $e->getMessage() . "\n");
                    $failed++;
                    continue;
                }
            }
            $changed++;
        }
    }
    if ($changed) {
        printf("  %-40s %d row(s)\n", $table, $changed);
        $total += $changed;
    }
}
printf("%s %d row(s): %s -> %s\n", $dry ? 'Would change' : 'Changed', $total, $from, $to);
if ($failed) {
    fwrite(STDERR, "$failed row(s) could not be changed, see above.\n");
    exit(1);
}
