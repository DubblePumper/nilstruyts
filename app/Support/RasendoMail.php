<?php

namespace App\Support;

use App\Models\ContactMessage;
use Illuminate\Support\Str;
use SensitiveParameter;

class RasendoMail
{
    public const string REPLY_TO = '/\A[a-zA-Z0-9.!#$%&\x27*+\/=?^_\x60{|}~-]+@[a-zA-Z0-9.-]+\z/';

    private const string RECIPIENT = 'nils.truyts@gmail.com';

    private const int TIMEOUT = 32;

    public static function configured(): bool
    {
        $path = config('services.rasendo.socket');

        return is_string($path) && filled($path);
    }

    public function send(#[SensitiveParameter] ContactMessage $inquiry): ContactMailStatus
    {
        $email = $inquiry->email;
        if (! Str::isUuid($inquiry->mail_id, 4)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! preg_match(self::REPLY_TO, $email)
            || strlen($email) > 254
            || mb_strlen($inquiry->name) > 200
            || mb_strlen($inquiry->message) > 6000) {
            return ContactMailStatus::Failed;
        }

        return $this->exchange([
            'id' => $inquiry->mail_id,
            'recipient' => self::RECIPIENT,
            'reply_to' => $email,
            'name' => $inquiry->name,
            'message' => $inquiry->message,
        ]);
    }

    public function sendTest(): ContactMailStatus
    {
        return $this->exchange([
            'test' => true,
            'id' => (string) Str::uuid(),
            'recipient' => self::RECIPIENT,
        ]);
    }

    /** @param array<string, string|bool> $payload */
    private function exchange(#[SensitiveParameter] array $payload): ContactMailStatus
    {
        $path = config('services.rasendo.socket');
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($path) || ! str_starts_with($path, '/') || str_contains($path, "\0")
            || strlen($path) > 107 || $json === false || strlen($json) >= 65536) {
            return ContactMailStatus::Failed;
        }

        $stream = $this->connect('unix://'.$path);
        if ($stream === false) {
            return ContactMailStatus::Retry;
        }

        try {
            if (! stream_set_timeout($stream, self::TIMEOUT)) {
                return ContactMailStatus::Failed;
            }

            // After a write, only an explicit retry can rule out a previous delivery.
            $line = $json."\n";
            if (@fwrite($stream, $line) !== strlen($line) || ! @stream_socket_shutdown($stream, STREAM_SHUT_WR)) {
                return ContactMailStatus::Unknown;
            }

            return match (@fgets($stream, 10)) {
                "accepted\n" => ContactMailStatus::Accepted,
                "retry\n" => ContactMailStatus::Retry,
                "failed\n" => ContactMailStatus::Failed,
                default => ContactMailStatus::Unknown,
            };
        } finally {
            fclose($stream);
        }
    }

    /** @return resource|false */
    protected function connect(string $address)
    {
        return @stream_socket_client($address, timeout: self::TIMEOUT);
    }
}
