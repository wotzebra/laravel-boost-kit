# DTOs for partial updates

In a PATCH request, or any request whose rules start with `sometimes`, a field can be in one of three states:

| State | Meaning | Value in the DTO |
|---|---|---|
| Sent with a value | Change it | The value |
| Sent as `null` | Clear it | `null` |
| Not sent | Leave it as it is | `Undefined` |

`null` can not stand for "not sent", because it already means "clear it". The DTO therefore uses a marker class.

## The marker class

Check whether `app/DTO/Support/Undefined.php` exists. Create it when it does not:

```php
namespace App\DTO\Support;

class Undefined
{
    public static function make(): self
    {
        return new static();
    }
}
```

## The DTO

Every property that may be left out has `Undefined` in its type. The factory method decides the state with `has()`.

```php
namespace App\DTO;

use App\DTO\Support\Undefined;
use App\Http\Requests\UpdateCurrentUserRequest;
use Illuminate\Support\Collection;

class UpdateUserData
{
    public function __construct(
        public string|null|Undefined $email,
        public LocationData|null|Undefined $location,
        public Collection|Undefined $subjectIds,
    ) {
    }

    public static function fromUpdateCurrentUserRequest(UpdateCurrentUserRequest $request): self
    {
        return new static(
            email: $request->has('email') ? $request->input('email') : Undefined::make(),
            location: $request->filled('location') ? new LocationData(
                name: $request->input('location.name'),
                latitude: $request->input('location.latitude'),
                longitude: $request->input('location.longitude'),
            ) : ($request->has('location') ? null : Undefined::make()),
            subjectIds: $request->has('subject_ids') ? $request->collect('subject_ids') : Undefined::make(),
        );
    }
}
```

- Use `has()` to see whether a field was sent, and `filled()` to tell a value from `null`.
- A property that can not be cleared has no `null` in its type: `Collection|Undefined`.
- Nested data is a nested DTO (`LocationData`), not an array.

## The action

The action handles each property on its own and skips the ones that are `Undefined`.

```php
#[DatabaseTransaction]
class UpdateUser extends Action
{
    public function execute(User $user, UpdateUserData $data): void
    {
        if (! $data->email instanceof Undefined) {
            $user->fill(['email' => $data->email]);
        }

        if ($data->location instanceof LocationData) {
            $user->location()->associate(
                tap(($user->location ?? Location::make())->fill([
                    'name' => $data->location->name,
                ]))->save()
            );
        }

        if ($data->location === null) {
            $user->location()->dissociate();
        }

        if ($data->subjectIds instanceof Collection) {
            $user->subjects()->sync($data->subjectIds);
        }

        $user->save();
    }
}
```

- Test with `instanceof`, never with `isset()` or a truthiness check: `null` and `false` are real values here.
- Do not fill the model with all properties at once. A field that was not sent must not be touched.

## Tests

For every field that may be left out, the endpoint test class has a test that sends a request without it and asserts through a fresh read that the stored value did not change, next to the tests that change it and (when allowed) clear it.
