<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\User;
use App\Services\RecipeImport\RelationResolver;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class RelationResolverDecisionsTest extends TestCase
{
    /**
     * @return array{key: string, type: string, value: string}
     */
    private function item(string $type, string $value): array
    {
        return ['key' => $type.':'.$value, 'type' => $type, 'value' => $value];
    }

    public function test_a_chosen_id_is_used(): void
    {
        $food = Food::factory()->create();
        $item = $this->item('food', 'Tomatos');

        $decisions = app(RelationResolver::class)->applyDecisions(
            [$item],
            [$item['key'] => ['id' => (string) $food->id, 'create' => false]],
            User::factory()->create(),
        );

        $this->assertSame([$item['key'] => $food->id], $decisions);
    }

    public function test_create_makes_a_new_row(): void
    {
        $item = $this->item('food', 'Dragon fruit');

        $decisions = app(RelationResolver::class)->applyDecisions(
            [$item],
            [$item['key'] => ['create' => true]],
            User::factory()->admin()->create(),
        );

        $food = Food::query()->where('name', 'Dragon fruit')->firstOrFail();
        $this->assertSame([$item['key'] => $food->id], $decisions);
    }

    public function test_an_optional_value_left_empty_becomes_null(): void
    {
        $item = $this->item('unit', 'handful');

        $decisions = app(RelationResolver::class)->applyDecisions(
            [$item],
            [$item['key'] => ['id' => null, 'create' => false]],
            User::factory()->create(),
        );

        $this->assertSame([$item['key'] => null], $decisions);
    }

    public function test_a_required_value_left_empty_is_a_validation_error(): void
    {
        $item = $this->item('food', 'Unknown thing');

        $this->expectException(ValidationException::class);

        app(RelationResolver::class)->applyDecisions([$item], [], User::factory()->create());
    }

    public function test_a_user_without_the_right_cannot_create(): void
    {
        $item = $this->item('food', 'Dragon fruit');

        try {
            app(RelationResolver::class)->applyDecisions(
                [$item],
                [$item['key'] => ['create' => true]],
                User::factory()->create(['admin' => false]),
            );
            $this->fail('Expected a 403.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseMissing('foods', ['name' => 'Dragon fruit']);
    }
}
