<?php

namespace App\Support\Transaction\Types;

use App\Models\Transaction;
use App\Support\Transaction\TransactionContext;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Validation\ValidationException;

abstract class TransactionType
{
    /**
     * Transaction context.
     *
     * - Tracking ID
     *
     * @var TransactionContext
     */
    protected TransactionContext $context;

    /**
     * Transaction data.
     *
     * @var array
     */
    protected array $data;

    /**
     * Validation flag.
     *
     * @var bool
     */
    protected bool $validate;

    /**
     * Validation rules for the transaction type.
     * This property is private and can only be accessed via the getter.
     *
     * @var array
     */
    private static array $rules = [];

    /**
     * Get validation rules for the transaction type.
     * This method must be implemented in child classes.
     *
     * @return array
     */
    abstract public static function rules(): array;

    /**
     * Get the validation rules (public static getter with caching).
     *
     * @return array
     */
    public static function getRules(): array
    {
        $class = static::class;

        if (!isset(self::$rules[$class])) {
            self::$rules[$class] = static::rules();
        }

        return self::$rules[$class];
    }

    /**
     * Constructor.
     *
     * @param TransactionContext $context
     * @param array $data
     * @param bool $validate
     */
    public function __construct(TransactionContext $context, array $data, bool $validate = false)
    {
        $this->context = $context;
        $this->data = $data;
        $this->validate = $validate;
    }

    /**
     * Magic getter for safe data access.
     * Returns null if property doesn't exist instead of throwing error.
     *
     * @param string $name
     * @return mixed|null
     */
    public function __get(string $name)
    {
        return $this->data[$name] ?? null;
    }

    /**
     * Safe data access method.
     * Returns null if key doesn't exist instead of throwing error.
     *
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    protected function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->data, $key, $default);
    }

    /**
     * Check if a data key exists.
     *
     * @param array|string $keys
     * @return bool
     */
    protected function has(array|string $keys): bool
    {
        return Arr::has($this->data, $keys);
    }

    /**
     * Validate transaction data using Laravel validator.
     * Updates $this->data with validated values.
     *
     * @throws ValidationException
     */
    protected function validate(): void
    {
        $validator = Validator::make($this->data, static::getRules());

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Update data with validated values only
        $this->data = $validator->validated();
    }

    /**
     * Run validation + persist logic.
     *
     * @return Transaction
     * @throws ValidationException
     */
    final public function process(): Transaction
    {
        if ($this->validate) {
            $this->validate();
        }

        return $this->handle();
    }

    /**
     * Set fixed values.
     *
     * @return array
     */
    protected function fixedValues(): array
    {
        return [];
    }

    /**
     * Transaction-specific persistence logic.
     *
     * @return Transaction
     */
    abstract protected function handle(): Transaction;
}
