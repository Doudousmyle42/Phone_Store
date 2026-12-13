<?php
/** Mini-framework de test (sans dépendance). */
declare(strict_types=1);

final class SkipException extends \Exception {}

final class T
{
    public static int $pass = 0;
    public static int $fail = 0;
    public static int $skip = 0;
    /** @var list<string> */
    public static array $failures = [];
}

function skip(string $raison): never
{
    throw new SkipException($raison);
}

function test(string $nom, callable $fn): void
{
    try {
        $fn();
        T::$pass++;
        echo "  \033[32mOK\033[0m   $nom\n";
    } catch (SkipException $s) {
        T::$skip++;
        echo "  \033[33mSKIP\033[0m $nom (" . $s->getMessage() . ")\n";
    } catch (\Throwable $e) {
        T::$fail++;
        $msg = get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
        T::$failures[] = "$nom -> $msg";
        echo "  \033[31mFAIL\033[0m $nom\n       $msg\n";
    }
}

function assert_true(mixed $cond, string $msg = 'attendu true'): void
{
    if ($cond !== true) {
        throw new \AssertionError($msg);
    }
}

function assert_same(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new \AssertionError(($msg !== '' ? $msg . ' : ' : '') . 'attendu ' . var_export($expected, true) . ', obtenu ' . var_export($actual, true));
    }
}

function assert_throws(string $class, callable $fn): \Throwable
{
    try {
        $fn();
    } catch (\Throwable $e) {
        if ($e instanceof $class) {
            return $e;
        }
        throw new \AssertionError("attendu $class, obtenu " . get_class($e) . ': ' . $e->getMessage());
    }
    throw new \AssertionError("attendu $class, aucune exception");
}

/** Ignore le test si une classe est absente. */
function require_class(string $class): void
{
    if (!class_exists($class)) {
        skip("classe absente : $class");
    }
}

function summary(): int
{
    echo "\n" . T::$pass . ' réussis, ' . T::$fail . ' échoués, ' . T::$skip . " ignorés\n";
    return T::$fail > 0 ? 1 : 0;
}
