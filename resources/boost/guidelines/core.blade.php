# Project Coding Guidelines

## Code linting

- Run `{{ $assist->composerCommand('lint') }}` to lint all code in the project. `PHP-CS-Fixer` and `PHP_CodeSniffer` are used to lint PHP code. `Prettier` is used to lint Blade / Javascript / CSS code.

## PHP

### Type Declarations

- Typehint everything: properties, parameters, return types.

### Property and Method Visibility

- Only use `public` and `protected` visibility for properties and methods. Never use `private`.

### Enums

- Enum case names should be PascalCase
- Enum case values should be snake_case.

### Traits

- One `use` statement per trait.
- Trait names should be adjective-like or use `Has`/`InteractsWith` prefix (e.g. `Translatable`, `Notifiable`, `HasRoles`, `InteractsWithMedia`)
- Put traits in a `Concerns` folder alongside the domain (e.g. `Models/Concerns` when Trait is used on models).

### Interfaces

- Put interfaces in a `Contracts` folder alongside the domain (e.g. `Models/Contracts` when interface is used on models).

### String concatenation

- Use single quotes by default. Prefer interpolation over concatenation.

```php
$password = 'secret';
$greeting = "Hello {$name}";
```

### If statements

- Put the unhappy path first (early returns), happy path last.

```php
if (! $user->hasPermission($permission)) {
    return;
}

// happy path ...
```

- Split complex combined conditions into separate `if` blocks:

```php
if (! $conditionA) {
    return;
}

if (! $conditionB) {
    return;
}

// do stuff
```

- If splitting is not possible and the condition does not fit on one line, place each condition on its own line with the operator at the **end** of the new line:

```php
if ($conditionA &&
    $conditionB &&
    $conditionC
) {
    // do stuff
}
```

- Avoid `else` when it can be written without one.

### Whitespace

- Add blank lines between statement groups. Tightly related statements can stay grouped. Give the code some room to breathe.

### Comments

- Redundant comments are not allowed. Never write a comment or docblock that restates what the code already says. The code must explain itself: use descriptive names, small methods and early returns instead of a comment.
- Only write a comment when the reason for the code cannot be read from the code itself (a business rule, a workaround, a non-obvious consequence). Such a comment explains why, never what.
- Since PHP 8.0, do not use docblocks when type hints communicate intent. Only use docblocks to add meaningful explanation or indicate thrown exceptions (`@throws`).

```php
// BAD: restates the code.

// Update the name of the selected user.
$user->update(['name' => $name]);

// GOOD: explains a reason that the code can not show.

// If a validation exception is thrown while validating the entry data, then we will add
// the field id to this list of unsaved field ids. That way all the valid entries can
// be saved and the user can be informed which field entries could not be saved.
$unsavedFieldIds[] = $field->id;
```

### Constants

- Do not create a class constant for a value that is used in one place. Write the value where it is used.

## Laravel

### Packages

- Before building a feature yourself, check whether a good, widely used and actively maintained package already provides it (e.g. `spatie/laravel-medialibrary` for file uploads, `maatwebsite/excel` for exports, `propaganistas/laravel-phone` for phone numbers).
- When such a package exists and is not installed in the project, stop and ask the user whether it should be used. Name the package and say what it would replace. Do not build the feature yourself in the meantime, and do not install the package without approval.
- When the package is already installed in the project, use it instead of writing custom code for the same thing.

### Config files

- External service credentials should be defined in `config/services.php`. Do not create new config files for external services.
- When a new env variable is added to a config file, then ask the user if they want to add the env variable to the `.env.example` file as well. If so, add it.

### Controllers

- Controller names should be singular, even if the route is plural, and should try to closely match the route (e.g. `ChatMessageController` for `/chat/{chat}/messages` route).
- Controller methods should be named after the HTTP verb they handle or based on what they return. Only these methods are allowed, in this order:
    - `index` for listing resources (e.g. `GET /books`)
    - `store` for creating a resource (e.g. `POST /book`)
    - `show` for showing a single resource (e.g. `GET /book/{book}`)
    - `update` for updating a resource (e.g. `PUT /book/{book}` or `PATCH /book/{book}`)
    - `destroy` for deleting a resource (e.g. `DELETE /book/{book}`)
- If an endpoint does not fit one of these methods, create a separate controller for it instead of adding a custom method (e.g. `MessageFlagController@store` for `POST /message/{message}/flag`).
- Keep controllers thin. Controllers should only be responsible for handling the request and returning a response. Move any business logic to actions, models, or other classes.
- Use `#[CurrentUser] User $user` to inject the currently authenticated user into controller methods instead of using `auth()->user()`.

### Validation

- Always use array notation; never pipe notation. Each rule on its own line.
- Write out the rules of every field in the `rules()` method. Do not generate rules from a list of field names, and do not share rules between form requests through a trait.
- Use rule objects that reference the class instead of strings with table names (e.g. `Rule::exists(User::class, 'id')` instead of `'exists:users,id'`).
- Use the `propaganistas/laravel-phone` package for phone numbers: validate with its `phone` rule and store the number with its `E164PhoneNumberCast` instead of a custom accessor. Ask the user before adding the package when it is not installed.

### Form Requests

- Use form requests for validating input, never put validation logic in the controller.
- Name the form request based on the controller and method (e.g. `StoreChatMessageRequest` for `ChatMessageController@store`, `UpdateMessageRequest` for `MessageController@update`, `DestroyBookFavoriteRequest` for `BookFavoriteController@destroy`).
- If the route has a form request and needs authorization, use the `authorize` method of the form request. If the route needs no authorization, remove the `authorize` method.
- Do not create a form request that only authorizes. If a route needs authorization but no validation, authorize in the controller instead (see Authorization).
- Never pass `$request->validated()`, `$request->all()` or `$request->safe()` to `create()`, `update()`, `fill()` or an action. Set every field explicitly, so a rule that is added later can not change what is written to the database.
- Do not add methods to a form request that return an array of attributes (e.g. `addressAttributes()`). Use typed methods per field, or a DTO.
- When the data of a form request needs to be used by an action class, then create a DTO for the form request data. Add a static `from{FormRequestName}()` method to the DTO that builds it from the form request (e.g. `CreateChatMessageData::fromStoreChatMessageRequest($request)`), and add a `DTO()` method to the form request that calls it, so the controller can pass `$request->DTO()` to the action.

### Authorization

- Authorization rules should be placed in policies. Never write the rule itself (ownership checks, permission checks, ...) in a controller, form request or action. Use gates for simple authorization checks that are not related to a specific model.
- Invoke the policy in the `authorize` method of the form request. Only when the route has no form request, invoke it with `$this->authorize()` as the first statement of the controller method.
- Do not invoke a policy with `->can()` on a route. Use `->can()` on a route only for gates that are not related to a model.
- A rule that depends on the state of a model (it has linked records, it already exists, it has the wrong type) is an authorization rule. Put it in the policy with its own reason, not in the `after()` or `authorize()` method of a form request.

### DTOs

- DTO classes should be created in the `app\DTO` directory and always have the `Data` suffix.
- Use DTO classes to avoid long parameter lists. Avoid nested arrays; use nested DTOs instead.
- The properties on a DTO class should all be public and have type declarations.

### Actions

- Use Action classes for complex flows or when a flow is used in multiple places. For simple flows that are only used in one place, keep the logic in the controller. Do not create an action for a few lines that are used once.
- Do not create a second action that does almost the same as an existing one. Extend the existing action with an argument instead.
- Use the `wotz/laravel-enhanced-actions` package to create action classes. An action class extends `Wotz\EnhancedActions\Action`, has a single public method named `execute` and is executed with the static `run()` method (e.g. `CreateChatMessage::run($data)`).
- Actions must only use provided data. Never access `auth()->user()` inside an action, pass the user as argument instead. Never access the request inside an action, pass the request data as argument(s) instead (or create a DTO for the request data).

### Migrations

- Never use Eloquent models inside migrations — models may change or be deleted in the future.
- Do not add a column (virtual, generated or regular) that only repeats data of another column, for example to search on it. Query the existing column in a method of the custom Eloquent builder.
- Ensure colums in every table stays in a consistent order:
    1. ID and other identifiers
    2. Data columns (identifying columns like `type`/`title` first)
    3. Foreign key columns
    4. Datetime columns with `_at` suffix (`completed_at`, `status_updated_at`)

### Eloquent Models

#### Logic

- A model holds attributes, casts, relations and accessors. Do not add methods to a model that change its state or contain business logic (e.g. `cancel()`, `syncMentions()`). Put that logic in an action when it is complex or reused, and in the controller when it is small and used once.
- Do not add a method to a model that only formats a value for output (e.g. `isEdited()` for an API field). Compute it in the API resource.
- A query that is used in more than one place becomes a method of the custom Eloquent builder.

#### Fillable

- Always list every non-relation attributes explicitly, but never foreign keys in the fillable array. Relations should be set using Eloquent relationship methods, not by setting foreign key attributes directly.

#### Casts

- Add casts for all attributes (including foreign keys) that are not strings/texts.
- Store custom cast classes in the `Models/Casts` folder.
- Cast a JSON column to a typed value object instead of an array. Value objects extend `Spatie\LaravelData\Data` and are stored in the `Models/Values` folder.

#### Eloquent Builders

- Custom Eloquent builders should be created in the `Models/Builders` folder and always have the suffix `Builder`.
- Never use model scopes for complex queries. Always create a custom Eloquent builder for a model and add methods to the builder for complex queries. This keeps the model clean and allows for better reusability and testability of query logic.
- Register a model's custom Eloquent builder using the `#[UseEloquentBuilder]` attribute.

#### Integrations with external services

- Use `saloonphp/saloon` package to integrate with external services.

#### Service classes

- Do not create a class with only static methods. Create a regular class, bind it in the container and expose it through a facade.

## Tests

### Structure

- Do not separate unit from feature tests. Group by domain/concern.
- Create one test file per endpoint, not one per controller.

### Test data

- Build test data with model factories and faker, in the setup of the test class. Do not hard-code names, texts or numbers.
- Build the payload of a request from a model that is made, not created, by its factory (e.g. `$this->newArtist = Artist::factory()->make();`) and send its fields explicitly.
- Only use a fixed value when the value decides the outcome of the test (a boundary, a type that selects a code path) or when a random value would make the test fail now and then.
- Compare a translated text with its translation key (e.g. `__('tasks.comment_added')`), not with the literal text.

@if (!isset(app(\Laravel\Boost\Support\Composer::class)->packages()['pestphp/pest']))
### PHPUnit

- Avoid `$this->assertEquals()`; Prefer `$this->assertSame()`.
- Use `$response->assertEqualsCanonicalizing()` when asserting against arrays where the order of items does not matter.
- Use `$response->assertOnlyJsonValidationErrors()` instead of `$response->assertJsonValidationErrors()` to ensure that only the expected validation errors are returned.
- Every test method requires a `#[Test]` attribute.
- Test methods do not have a return type.
- Test method name should be descriptive, use snake_case, and start with `it_`.
- Use fluent response assertions when testing API endpoints (e.g. `$this->getJson('/api/users')->assertStatus(200)->assertJson(...)`). Only define a variable for the response when you really need to.
- When a model needs to be asserted against in a test, always retrieve a fresh instance of the model from the database instead of using the instance that was created during the test setup. Also name that variable `$dbModel` to make it clear that it is a fresh instance from the database and so you can easily compare it with the `$model` instance that was created during the test setup.
- When testing sorting, make sure the data is created in a way that the test will not be accidentally passing due to the default order of the data.

```php
#[Test]
public function it_can_assert_that_user_can_update_its_name()
{
    $user = User::factory()->create();

    $user->update(['name' => 'Taylor Otwell']);

    $dbUser = User::find($user->id);

    $this->assertSame('Taylor Otwell', $dbUser->name);
}
```
@endif

# API Development

- IMPORTANT: Activate `api-development` every time you need to implement a new API endpoint or update an existing API endpoint in the Laravel application.

# Actions

- IMPORTANT: Activate `writing-actions` every time you need to create, change or test an action class or a DTO in the Laravel application.

# Authorization

- IMPORTANT: Activate `authorization-policies` every time you need to create, change, invoke or test a policy or gate in the Laravel application.
