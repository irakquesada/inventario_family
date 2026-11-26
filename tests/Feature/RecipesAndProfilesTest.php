<?php

namespace Tests\Feature;

use App\Livewire\Profile\Wall;
use App\Livewire\Recipes;
use App\Models\AppModule;
use App\Models\ProfilePost;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecipesAndProfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_recipe_is_visible_only_to_owner_until_shared(): void
    {
        $chef = User::factory()->create(['is_active' => true]);
        $colleague = User::factory()->create(['is_active' => true]);
        Livewire::actingAs($chef)->test(Recipes::class)
            ->call('edit')->set('title', 'Tortilla de prueba')
            ->set('ingredients', '<ul><li>Patatas</li></ul>')
            ->set('instructions', '<p onclick="alert(1)"><strong>Cocinar</strong></p><script>unexpected()</script>')
            ->set('contributorSearch', $colleague->name)->assertSee($colleague->name)
            ->call('addContributor', $colleague->id)->assertSet('contributors', [(string) $colleague->id])
            ->call('removeContributor', $colleague->id)->assertSet('contributors', [])
            ->call('addContributor', $colleague->id)->call('save')->assertHasNoErrors();
        $recipe = Recipe::query()->sole();
        $this->assertSame('<p><strong>Cocinar</strong></p>', $recipe->instructions);
        $this->assertTrue($recipe->collaborators->contains($colleague));

        Livewire::actingAs($colleague)->test(Recipes::class)->assertDontSee('Tortilla de prueba');
        Livewire::actingAs($chef)->test(Recipes::class)->call('edit', $recipe->id)->set('shared', true)->call('save')->assertHasNoErrors();
        Livewire::actingAs($colleague)->test(Recipes::class)->assertSee('Tortilla de prueba')->assertSeeHtml('<strong>Cocinar</strong>');
    }

    public function test_colleagues_can_comment_and_replace_a_reaction_with_recipes_disabled(): void
    {
        $author = User::factory()->create(['is_active' => true, 'phone' => '600123456']);
        $colleague = User::factory()->create(['is_active' => true, 'avatar_path' => 'avatars/reactor.jpg']);
        AppModule::query()->updateOrCreate(['key' => 'recipes'], ['enabled' => false]);
        $this->actingAs($author)->get(route('recipes.index'))->assertNotFound();
        Livewire::actingAs($author)->test(Wall::class, ['user' => $author])->set('body', '<h2>Servicio de hoy</h2>')->call('publish')->assertHasNoErrors();
        $post = ProfilePost::query()->sole();

        Livewire::actingAs($colleague)->test(Wall::class, ['user' => $author])
            ->assertSeeHtml('<h2>Servicio de hoy</h2>')->assertDontSee('600123456')
            ->call('openThread', $post->id)->set('comments.'.$post->id, 'Gracias por avisar')
            ->call('comment', $post->id)->assertHasNoErrors()->assertSee('Gracias por avisar')
            ->call('react', $post->id, true)->call('react', $post->id, false)->assertHasNoErrors()
            ->call('showReactions', $post->id)->assertSet('reactionPostId', $post->id)
            ->assertSeeHtml('id="reactions-title"')->assertSeeHtml('storage/avatars/reactor.jpg')
            ->call('closeReactions')->assertSet('reactionPostId', null);
        $this->assertDatabaseCount('profile_reactions', 1);
        $this->assertDatabaseHas('profile_reactions', ['profile_post_id' => $post->id, 'user_id' => $colleague->id, 'liked' => false]);
        Livewire::actingAs($colleague)->test(Wall::class, ['user' => $author])->call('removePost', $post->id)->assertForbidden();
    }
}
