# Contributing to serial-warranty-core

1. Maintain strict typing (`declare(strict_types=1);`) across all PHP 8.3 modules.
2. Verify all changes pass `php -l` and `php -d zend.assertions=1 tests/SerialEngineTest.php`.
3. Never weaken constant-time signature comparison (`hash_equals`) or file locking (`LOCK_EX`).
