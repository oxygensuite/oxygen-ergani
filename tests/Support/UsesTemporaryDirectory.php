<?php

namespace Tests\Support;

trait UsesTemporaryDirectory
{
    private function createTemporaryDirectory(): string
    {
        $directory = sys_get_temp_dir() . '/oxygen-ergani-test-' . bin2hex(random_bytes(8));
        mkdir($directory, 0700, true);

        return $directory;
    }

    private function removeDirectory(string $directory): void
    {
        foreach ($this->filesIn($directory) as $file) {
            $path = $directory . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }

    /**
     * @return array<int, string>
     */
    private function filesIn(string $directory): array
    {
        return array_values(array_diff(scandir($directory), ['.', '..']));
    }
}
