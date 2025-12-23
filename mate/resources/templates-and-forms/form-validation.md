---
title: "Form Validation"
description: "Validation constraints and error handling in Symfony forms"
symfony_version: "6.4+"
related_topics:
  - form-classes.md
  - twig-best-practices.md
sources:
  - https://symfony.com/doc/current/validation.html
  - https://symfony.com/doc/current/forms.html#validating-forms
---

# Concept Overview

Symfony validation uses constraints defined on entity properties to validate form data. Constraints ensure data integrity before persisting to the database.

Validation is automatic when using Symfony forms - constraints are checked during `$form->isValid()`.

## Best Practices

### 1. Define Constraints on Entities

**Use PHP attributes** for validation:

```php
// src/Entity/User.php
namespace App\Entity;

use Symfony\Component\Validator\Constraints as Assert;

class User
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 50)]
    private string $username;

    #[Assert\NotBlank]
    #[Assert\Email]
    private string $email;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8)]
    #[Assert\Regex(
        pattern: '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)/',
        message: 'Password must contain uppercase, lowercase, and number'
    )]
    private string $password;

    #[Assert\Range(min: 18, max: 120)]
    private ?int $age = null;

    #[Assert\Url]
    private ?string $website = null;
}
```

### 2. Common Validation Constraints

**Built-in constraints**:

```php
// String constraints
#[Assert\NotBlank]
#[Assert\Length(min: 5, max: 100)]
#[Assert\Email]
#[Assert\Url]
#[Assert\Regex(pattern: '/^[a-z]+$/')]

// Number constraints
#[Assert\Positive]
#[Assert\PositiveOrZero]
#[Assert\Range(min: 0, max: 100)]
#[Assert\DivisibleBy(2)]

// Date/Time
#[Assert\Date]
#[Assert\DateTime]
#[Assert\GreaterThan('today')]

// Choice
#[Assert\Choice(['draft', 'published', 'archived'])]

// File
#[Assert\File(
    maxSize: '5M',
    mimeTypes: ['image/jpeg', 'image/png']
)]

// Collection
#[Assert\Count(min: 1, max: 10)]
#[Assert\Unique]

// Custom
#[Assert\Callback([self::class, 'validate'])]
```

### 3. Display Validation Errors in Templates

**Render form errors**:

```twig
{{ form_start(form) }}
    {{ form_errors(form) }}  {# Display form-level errors #}

    {{ form_row(form.username) }}  {# Includes field errors automatically #}

    {# Or manual rendering #}
    <div>
        {{ form_label(form.email) }}
        {{ form_widget(form.email) }}
        {{ form_errors(form.email) }}  {# Display field-specific errors #}
    </div>

    <button type="submit">Register</button>
{{ form_end(form) }}
```

### 4. Custom Validation Logic

**Create custom constraint**:

```php
// src/Validator/UniqueEmail.php
namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]
class UniqueEmail extends Constraint
{
    public string $message = 'The email "{{ value }}" is already used.';
}
```

**Validator**:

```php
// src/Validator/UniqueEmailValidator.php
namespace App\Validator;

use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class UniqueEmailValidator extends ConstraintValidator
{
    public function __construct(private UserRepository $userRepository) {}

    public function validate($value, Constraint $constraint): void
    {
        if ($this->userRepository->findOneBy(['email' => $value])) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }
}
```

**Use on entity**:

```php
use App\Validator\UniqueEmail;

class User
{
    #[UniqueEmail]
    private string $email;
}
```

## Common Pitfalls

### ⚠️ Don't Validate in Forms

Validation belongs in **entities**, not form types:

```php
// ❌ Bad - validation in form
class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('email', EmailType::class, [
            'constraints' => [new Assert\Email()], // Redundant!
        ]);
    }
}
```

```php
// ✅ Good - validation in entity
class User
{
    #[Assert\Email]
    private string $email;
}
```

## Further Reading

- [Validation Documentation](https://symfony.com/doc/current/validation.html)
- [Form Validation](https://symfony.com/doc/current/forms.html#validating-forms)
- [Form Classes](form-classes.md)
