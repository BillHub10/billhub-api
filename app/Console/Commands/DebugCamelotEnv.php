<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DebugCamelotEnv extends Command
{
    protected $signature = 'debug:camelot';
    protected $description = 'Debug environment used by Camelot';

    public function handle()
    {
        $this->info("USER:");
        dump(shell_exec('whoami'));

        $this->info("PHP USER:");
        dump(get_current_user());

        $this->info("PATH:");
        dump(shell_exec('echo $PATH'));

        $this->info("PYTHON VERSION:");
        dump(shell_exec('/opt/camelot-venv/bin/python -V'));

        $this->info("CRYPTography VERSION:");
        dump(shell_exec('/opt/camelot-venv/bin/python -c "import cryptography; print(cryptography.__version__)"'));

        $this->info("CAMEL0T VERSION:");
        dump(shell_exec('/opt/camelot-venv/bin/camelot --version'));

        $this->info("TMP PERMISSIONS:");
        dump(shell_exec('ls -ld /tmp'));

        $this->info("ENV:");
        dump($_ENV);
    }
}
