---
title: "Form Classes and Form Types"
description: "Creating reusable form classes with Symfony Form component"
symfony_version: "6.4+"
related_topics:
  - form-validation.md
  - twig-best-practices.md
  - template-naming-conventions.md
sources:
  - https://symfony.com/doc/current/forms.html
  - https://symfony.com/doc/current/best_practices.html#forms
  - https://symfony.com/doc/current/form/create_custom_field_type.html
---

# Concept Overview

Symfony's Form component provides a structured way to build, render, and process HTML forms. Form classes (Form Types) define the structure and behavior of forms in a reusable, object-oriented manner.

Form Types separate form definition from controllers, making forms testable and reusable across your application. They handle rendering, data binding, validation, and CSRF protection automatically.

## Best Practices

### 1. Create Form Type Classes for Complex Forms

**Generate form types** using Symfony's maker bundle:

```bash
php bin/console make:form PostType Post
```

**Or create manually**:

```php
// src/Form/PostType.php
namespace App\Form;

use App\Entity\Post;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PostType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Post Title',
                'attr' => ['placeholder' => 'Enter a title'],
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Content',
                'attr' => ['rows' => 10],
            ])
            ->add('save', SubmitType::class, [
                'label' => 'Save Post',
                'attr' => ['class' => 'btn btn-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $options): void
    {
        $options->setDefaults([
            'data_class' => Post::class,
        ]);
    }
}
```

**Use in controller**:

```php
use App\Form\PostType;

#[Route('/post/new', name: 'post_new')]
public function new(Request $request, EntityManagerInterface $em): Response
{
    $post = new Post();
    $form = $this->createForm(PostType::class, $post);

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $em->persist($post);
        $em->flush();

        return $this->redirectToRoute('post_show', ['id' => $post->getId()]);
    }

    return $this->render('post/new.html.twig', [
        'form' => $form,
    ]);
}
```

### 2. Use Built-in Field Types

**Leverage Symfony's** extensive collection of field types:

```php
use Symfony\Component\Form\Extension\Core\Type\{
    TextType, EmailType, PasswordType, TextareaType,
    ChoiceType, EntityType, DateType, CheckboxType,
    FileType, IntegerType, MoneyType, UrlType
};
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

class UserProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class)
            ->add('email', EmailType::class)
            ->add('bio', TextareaType::class, ['required' => false])
            ->add('country', ChoiceType::class, [
                'choices' => [
                    'United States' => 'US',
                    'Canada' => 'CA',
                    'United Kingdom' => 'UK',
                ],
            ])
            ->add('birthDate', DateType::class, [
                'widget' => 'single_text',
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'mapped' => false,  // Not mapped to entity
                'required' => true,
            ])
            ->add('role', EntityType::class, [
                'class' => Role::class,
                'choice_label' => 'name',
            ]);
    }
}
```

### 3. Use Entity Type for Doctrine Relations

**Render select dropdowns** from database entities:

```php
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use App\Entity\Category;

$builder->add('category', EntityType::class, [
    'class' => Category::class,
    'choice_label' => 'name',  // Property to display
    'placeholder' => 'Choose a category',
    'required' => false,
]);

// Multiple selection
$builder->add('tags', EntityType::class, [
    'class' => Tag::class,
    'choice_label' => 'name',
    'multiple' => true,
    'expanded' => false,  // false = <select>, true = checkboxes
]);
```

**Custom query** for options:

```php
use App\Repository\CategoryRepository;

$builder->add('category', EntityType::class, [
    'class' => Category::class,
    'query_builder' => function (CategoryRepository $repo) {
        return $repo->createQueryBuilder('c')
            ->where('c.active = :active')
            ->setParameter('active', true)
            ->orderBy('c.name', 'ASC');
    },
    'choice_label' => 'name',
]);
```

### 4. Add Validation Constraints in Entity, Not Form

**Define validation** in entity classes:

```php
// src/Entity/Post.php
use Symfony\Component\Validator\Constraints as Assert;

class Post
{
    #[Assert\NotBlank(message: 'Title cannot be blank')]
    #[Assert\Length(
        min: 5,
        max: 100,
        minMessage: 'Title must be at least {{ limit }} characters',
        maxMessage: 'Title cannot exceed {{ limit }} characters'
    )]
    private string $title;

    #[Assert\NotBlank]
    #[Assert\Length(min: 50)]
    private string $content;

    #[Assert\Email]
    private string $authorEmail;
}
```

**Form automatically validates** based on entity constraints:

```php
$form->handleRequest($request);

if ($form->isSubmitted() && $form->isValid()) {
    // Form is valid according to entity constraints
    $em->persist($post);
    $em->flush();
}
```

### 5. Embed Forms for Nested Objects

**Embed child forms** for related entities:

```php
// Embedded AddressType
class AddressType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('street', TextType::class)
            ->add('city', TextType::class)
            ->add('zipCode', TextType::class);
    }

    public function configureOptions(OptionsResolver $options): void
    {
        $options->setDefaults(['data_class' => Address::class]);
    }
}

// Parent UserType embedding AddressType
class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('email', EmailType::class)
            ->add('address', AddressType::class);  // Embedded form
    }

    public function configureOptions(OptionsResolver $options): void
    {
        $options->setDefaults(['data_class' => User::class]);
    }
}
```

**Collection of embedded forms**:

```php
use Symfony\Component\Form\Extension\Core\Type\CollectionType;

$builder->add('phoneNumbers', CollectionType::class, [
    'entry_type' => PhoneNumberType::class,
    'entry_options' => ['label' => false],
    'allow_add' => true,
    'allow_delete' => true,
    'by_reference' => false,
]);
```

## Common Pitfalls

### ⚠️ Don't Create Forms in Controllers

**Avoid inline form building**:

```php
// ❌ Bad - form logic in controller
public function new(Request $request): Response
{
    $form = $this->createFormBuilder($post)
        ->add('title', TextType::class)
        ->add('content', TextareaType::class)
        ->add('save', SubmitType::class)
        ->getForm();
    // ...
}
```

```php
// ✅ Good - dedicated form type class
public function new(Request $request): Response
{
    $form = $this->createForm(PostType::class, $post);
    // ...
}
```

**Benefits** of form classes:
- Reusable across controllers
- Testable in isolation
- Easier to maintain and extend

### ⚠️ Don't Forget CSRF Protection

**CSRF is enabled by default** - don't disable it:

```php
// ❌ Bad - CSRF disabled
$builder->setDefaults([
    'csrf_protection' => false,  // Vulnerable to CSRF attacks!
]);
```

```php
// ✅ Good - CSRF enabled (default)
$builder->setDefaults([
    'csrf_protection' => true,  // Default behavior
]);
```

**Twig renders CSRF** automatically with `form_*` functions.

### ⚠️ Avoid Mapping All Fields to Entity

**Use `mapped: false`** for non-entity fields:

```php
$builder
    ->add('agreeTerms', CheckboxType::class, [
        'mapped' => false,  // Not saved to database
        'required' => true,
        'constraints' => [
            new Assert\IsTrue(message: 'You must agree to the terms'),
        ],
    ])
    ->add('currentPassword', PasswordType::class, [
        'mapped' => false,  // Not saved to User entity
    ]);
```

## Version-Specific Notes

### Symfony 6.4+
- PHP 8 attribute-based constraints in entities
- Improved form theming with Bootstrap 5
- Enhanced error messages for form validation

### Symfony 8.0+
- Better integration with Symfony UX Live Components
- Enhanced form performance
- Improved autocomplete for form types in IDEs

**Example - using PHP 8 attributes**:

```php
use Symfony\Component\Validator\Constraints as Assert;

class Post
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 5, max: 100)]
    private string $title;

    #[Assert\Positive]
    private int $views = 0;
}
```

## Further Reading

- [Symfony Forms Documentation](https://symfony.com/doc/current/forms.html)
- [Form Types Reference](https://symfony.com/doc/current/reference/forms/types.html)
- [Form Validation](form-validation.md)
- [Creating Custom Form Field Types](https://symfony.com/doc/current/form/create_custom_field_type.html)

## FAQ/Examples

**Q: How do I render a form in Twig?**

**A:** Use Twig's `form_*` functions:

```twig
{# Render entire form at once #}
{{ form(form) }}

{# Or render individual parts #}
{{ form_start(form) }}
    {{ form_row(form.title) }}
    {{ form_row(form.content) }}
    {{ form_row(form.save) }}
{{ form_end(form) }}

{# Full control #}
{{ form_start(form) }}
    <div class="form-group">
        {{ form_label(form.title) }}
        {{ form_widget(form.title, {'attr': {'class': 'form-control'}}) }}
        {{ form_errors(form.title) }}
    </div>
    <button type="submit">Save</button>
{{ form_end(form) }}
```

**Q: How do I handle file uploads?**

**A:** Use `FileType` field:

```php
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;

$builder->add('attachment', FileType::class, [
    'label' => 'Upload Document (PDF)',
    'mapped' => false,
    'required' => false,
    'constraints' => [
        new File([
            'maxSize' => '5M',
            'mimeTypes' => ['application/pdf'],
            'mimeTypesMessage' => 'Please upload a valid PDF',
        ]),
    ],
]);
```

**Handle in controller**:

```php
if ($form->isSubmitted() && $form->isValid()) {
    $file = $form->get('attachment')->getData();

    if ($file) {
        $filename = uniqid() . '.' . $file->guessExtension();
        $file->move($this->getParameter('upload_directory'), $filename);
        $post->setAttachment($filename);
    }
}
```

**Q: How do I customize form rendering?**

**A:** Create a form theme in `config/packages/twig.yaml`:

```yaml
twig:
    form_themes:
        - 'bootstrap_5_layout.html.twig'  # Built-in Bootstrap 5 theme
        - 'form/custom_theme.html.twig'   # Your custom theme
```

Or per-form in Twig:

```twig
{% form_theme form 'form/custom_theme.html.twig' %}
{{ form(form) }}
```
