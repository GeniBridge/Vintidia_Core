<?php

namespace App\Modules;

/**
 * Scans a file with the ClamAV daemon (clamd, docker/clamav) through its INSTREAM command.
 * ClamAV looks inside .zip files too, so the uploaded archive is scanned as a whole.
 */
class VirusScanner
{
    public function available(): bool { return (string) config('core.clamav.host') !== ''; }

    /**
     * @return string|null null when clean, otherwise the name of what was found
     * @throws \RuntimeException when the scanner cannot be reached or answers with an error
     */
    public function scan(string $file): ?string
    {
        if (! $this->available()) throw new \RuntimeException('The virus scanner is not set up (CLAMAV_HOST).');
        $sock = @stream_socket_client('tcp://'.config('core.clamav.host').':'.config('core.clamav.port'), $errno, $error, 5);
        if (! $sock) throw new \RuntimeException("The virus scanner cannot be reached ($error).");
        stream_set_timeout($sock, 120);
        try {
            fwrite($sock, "zINSTREAM\0");
            $in = fopen($file, 'rb');
            while (! feof($in)) {
                $chunk = fread($in, 65536);
                if ($chunk === '' || $chunk === false) break;
                fwrite($sock, pack('N', strlen($chunk)).$chunk);
            }
            fclose($in);
            fwrite($sock, pack('N', 0));
            $answer = trim((string) stream_get_contents($sock), "\0\r\n ");
        } finally {
            fclose($sock);
        }
        // "stream: OK" | "stream: Eicar-Signature FOUND" | "INSTREAM size limit exceeded. ERROR"
        if (str_ends_with($answer, 'OK')) return null;
        if (preg_match('/:\s*(.+)\s+FOUND$/', $answer, $m)) return $m[1];
        throw new \RuntimeException('The virus scanner answered: '.($answer ?: 'nothing'));
    }
}
