<?php
declare(strict_types=1);

namespace Lib;

class Validator
{
    private array $errors = [];
    private array $data = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, ?string $message = null): self
    {
        if (!isset($this->data[$field]) || $this->data[$field] === '' || $this->data[$field] === null) {
            $this->errors[$field][] = $message ?? "{$field} is required";
        }
        return $this;
    }

    public function email(string $field, ?string $message = null): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message ?? "{$field} must be a valid email";
        }
        return $this;
    }

    public function min(string $field, int $min, ?string $message = null): self
    {
        if (isset($this->data[$field]) && is_string($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field][] = $message ?? "{$field} must be at least {$min} characters";
        }
        return $this;
    }

    public function max(string $field, int $max, ?string $message = null): self
    {
        if (isset($this->data[$field]) && is_string($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field][] = $message ?? "{$field} must not exceed {$max} characters";
        }
        return $this;
    }

    public function numeric(string $field, ?string $message = null): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !is_numeric($this->data[$field])) {
            $this->errors[$field][] = $message ?? "{$field} must be numeric";
        }
        return $this;
    }

    public function integer(string $field, ?string $message = null): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !filter_var($this->data[$field], FILTER_VALIDATE_INT)) {
            $this->errors[$field][] = $message ?? "{$field} must be an integer";
        }
        return $this;
    }

    public function inEnum(string $field, array $values, ?string $message = null): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '' && !in_array($this->data[$field], $values, true)) {
            $this->errors[$field][] = $message ?? "{$field} must be one of: " . implode(', ', $values);
        }
        return $this;
    }

    public function date(string $field, ?string $message = null): self
    {
        if (isset($this->data[$field]) && $this->data[$field] !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $this->data[$field]);
            if (!$d || $d->format('Y-m-d') !== $this->data[$field]) {
                $this->errors[$field][] = $message ?? "{$field} must be a valid date (Y-m-d)";
            }
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        if (empty($this->errors)) {
            return null;
        }
        $firstField = array_key_first($this->errors);
        return $this->errors[$firstField][0] ?? null;
    }

    public static function make(array $data): self
    {
        return new self($data);
    }
}

