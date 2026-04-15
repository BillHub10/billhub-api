<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates an initial user';

    /**
     * Validation rules.
     *
     * @var string[]
     */
    protected $rules = [
        'name' => 'required|string|max:255',
        'lastname' => 'nullable|string|max:255',
        'email' => 'required|email|unique:users,email',
        'mobile' => 'nullable|min:8|max:13',
        'password' => 'required|string|min:8',
    ];

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(): void
    {
        $name = $this->ask('Name');
        $lastname = $this->ask('Lastname');
        $email = $this->ask('E-mail');
        $mobile = $this->ask('Mobile');
        $password = $this->secret('Password');
        $role = $this->choice(
            'Choose a role',
            Role::all()->pluck('name')->toArray(),
            0,
        );

        $data = [
            'name' => $name,
            'lastname' => $lastname,
            'email' => $email,
            'mobile' => $mobile,
            'password' => $password,
        ];

        $this->createUser($data, $role);

        $this->info('User created successfully!');
    }

    /**
     * Validate user.
     *
     * @param $data
     * @return void
     */
    protected function validate($data): void
    {
        $validator = Validator::make([
            'name' => $data['name'],
            'lastname' => $data['lastname'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'password' => $data['password'],
        ], $this->rules);

        if ($validator->fails()) {
            $this->error('Validation failed:');
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return;
        }
    }

    /**
     * Creates user.
     *
     * @param array $data
     * @param string $role
     * @return void
     */
    protected function createUser(array $data, string $role): void
    {
        $this->validate($data);
        $user = User::create($data);
        $user->syncRoles($role);
    }
}
