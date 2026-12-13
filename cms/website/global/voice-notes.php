<?php
// Called only after the sender's conversation/group permissions have been checked.
function mobileStoreVoiceNote(string $message, string $directory): string
{
    if (!str_starts_with($message, '[audio:upload:')) return $message;
    if (strlen($message) > 2800000 || !preg_match('/^\[audio:upload:([1-9][0-9]?):([A-Za-z0-9+\/=]+)\]$/D', $message, $parts)) {
        throw new RuntimeException('Nota de voz inválida o demasiado grande.');
    }
    $seconds = (int)$parts[1];
    $binary = base64_decode($parts[2], true);
    if ($seconds > 60 || $binary === false || strlen($binary) < 32 || strlen($binary) > 2097152
        || substr($binary, 4, 4) !== 'ftyp'
        || !in_array((new finfo(FILEINFO_MIME_TYPE))->buffer($binary), ['audio/mp4', 'video/mp4', 'audio/x-m4a', 'application/mp4'], true)) {
        throw new RuntimeException('La nota debe ser audio M4A de hasta 60 segundos y 2 MB.');
    }
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('No se pudo guardar el audio.');
    }
    $token = bin2hex(random_bytes(24));
    if (file_put_contents($directory . '/' . $token . '.m4a', $binary, LOCK_EX) !== strlen($binary)) {
        throw new RuntimeException('No se pudo guardar el audio completo.');
    }
    return '[audio:file:' . $token . ':' . $seconds . ']';
}
