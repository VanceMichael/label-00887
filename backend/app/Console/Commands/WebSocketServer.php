<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use App\WebSocket\ChatServer;

class WebSocketServer extends Command
{
    protected $signature = 'websocket:serve {--port=8080}';
    protected $description = 'Start WebSocket server';

    public function handle()
    {
        $port = $this->option('port');
        $this->info("WebSocket server starting on port {$port}...");

        $server = IoServer::factory(
            new HttpServer(
                new WsServer(
                    new ChatServer()
                )
            ),
            $port
        );

        $server->run();
    }
}
