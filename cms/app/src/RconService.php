<?php
class RconService
{
    protected Socket|null $socket = null;
    public bool $isConnected = false;
    protected array $config = [];

    public function __construct()
    {
        $this->config = [
            'ip'   => '127.0.0.1',
            'port' => getenv('HITTY_WEB_RCON_PORT') ?: '3001',
        ];

        $this->initialize();
    }

    private function initialize(): void
    {
        $this->socket = @socket_create(AF_INET, SOCK_STREAM, SOL_TCP);

        if (!$this->socket) {
            $error = socket_strerror(socket_last_error());
            die('Erreur.');

            $this->closeConnection();
            return;
        }

        if (!@socket_connect($this->socket, $this->config['ip'], $this->config['port'])) {
            $error = socket_strerror(socket_last_error());
            die('Erreur.');

            $this->closeConnection();
            return;
        }

        $this->isConnected = true;
    }

    private function closeConnection(): void
    {
        if ($this->socket) {
            socket_close($this->socket);
        }

        $this->socket = null;
        $this->isConnected = false;
    }

    public function isConnected(): bool
    {
        return $this->isConnected;
    }

    public function sendCommand(string $command, ?array $data = null)
    {
        if (!$this->isConnected) {
            $error = "RCON command failed: Not connected";
            die('Erreur.');

            $this->closeConnection();

            return $this->isConnected;
        }

        $payload = json_encode(['key' => $command, 'data' => $data], JSON_THROW_ON_ERROR);

        if (!@socket_write($this->socket, $payload, strlen($payload))) {
            $error = socket_strerror(socket_last_error($this->socket));
            die('Erreur.');

            $this->closeConnection();

            return $this->isConnected;
        }

        return $this->isConnected;
    }


    public function givepoints($user, $type, int $amount): void
    {
        $this->sendCommand('givepoints', [
            'username' => $user,
            'amount' => $amount,
            'type' => $type,
        ]);
    }
}
