<?php

namespace App\Console\Commands;

use Google\Client;
use Illuminate\Console\Command;

class GoogleDriveAuth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'drive:auth';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Google OAuth2 authentication for Drive';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $client = new Client();

        $client->setAuthConfig(config('services.google.gcp.oauth.file'));

        $client->setScopes([
            \Google\Service\Drive::DRIVE
        ]);

        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');

        $authUrl = $client->createAuthUrl();

        $this->info("Open this URL in your browser:");
        $this->line($authUrl);

        $code = $this->ask('Paste the authorization code');

        $token = $client->fetchAccessTokenWithAuthCode($code);

        $this->info("\nREFRESH TOKEN:\n");
        $this->line($token['refresh_token']);
    }
}
