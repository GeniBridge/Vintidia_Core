<?php

namespace Tests\Feature;

use App\Models\AdminLog;
use App\Models\Role;
use App\Models\User;
use App\Modules\Manager;
use App\Support\Languages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class LanguagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        File::deleteDirectory(config('core.lang_path'));
        $this->withoutVite();
        $this->seed();
        app(Manager::class)->install('projects');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('core.lang_path'));
        parent::tearDown();
    }

    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $this->flushSession();
        return parent::actingAs($user, $guard);
    }

    private function user(string|array $roles = 'Super admin'): User
    {
        static $n = 0;
        $u = User::create(['name' => 'L'.++$n, 'email' => "l$n@example.com", 'password' => 'long-password-1', 'is_active' => true]);
        $u->roles()->sync(Role::whereIn('name', (array) $roles)->pluck('id'));
        return $u->fresh();
    }

    public function test_texts_of_core_and_plugins_are_the_source(): void
    {
        $keys = Languages::sourceKeys();
        $this->assertContains('Dashboard', $keys);
        $this->assertContains('Projects by status', $keys); // from the Projects plugin
        $this->assertSame(count($keys), count(array_unique($keys)));
    }

    public function test_add_translate_by_hand_and_switch_on(): void
    {
        $this->actingAs($this->user());
        $this->get('/languages')->assertOk()->assertSee('Français')->assertDontSee('automatic');
        $this->post('/languages', ['code' => 'xx'])->assertSessionHasErrors('code');
        $this->post('/languages', ['code' => 'fr'])->assertRedirect('/languages/fr');

        // off: nobody can choose it yet
        $this->post('/language', ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->get('/languages/fr')->assertOk()->assertSee('Dashboard')->assertSee('0 of');

        $this->put('/languages/fr/texts', ['k' => ['Dashboard', ':name updated.'], 't' => ['Tableau de bord', 'mis à jour']])->assertSessionHasErrors('t.1');
        $this->assertSame(['Dashboard' => 'Tableau de bord'], Languages::texts('fr'));
        $this->put('/languages/fr/texts', ['k' => ['Nope, not a text'], 't' => ['x']])->assertSessionHasErrors('k.0');

        $this->put('/languages/fr', ['on' => 1]);
        $this->post('/language', ['locale' => 'fr'])->assertSessionHasNoErrors();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('lang="fr" dir="ltr"', $html);
        $this->assertStringContainsString('Tableau de bord', $html);
        $this->assertStringContainsString('Invite user', $html); // not translated yet: English
        $this->assertSame(['Added language', 'Changed translations', 'Switched on language'], AdminLog::where('action', 'like', '%language%')->orWhere('action', 'Changed translations')->orderBy('id')->pluck('action')->all());

        // removed: people using it go back to English
        $this->delete('/languages/fr')->assertRedirect('/languages');
        $this->assertFileDoesNotExist(Languages::file('fr'));
        $this->assertSame('en', auth()->user()->fresh()->locale);
        $this->get('/languages/fr')->assertNotFound();
    }

    public function test_right_to_left_languages(): void
    {
        $this->actingAs($this->user());
        $this->post('/language', ['locale' => 'ar']);
        $this->assertStringContainsString('lang="ar" dir="rtl"', $this->get('/')->assertOk()->getContent());
    }

    public function test_no_automatic_translation(): void
    {
        $this->actingAs($this->user());
        $this->post('/languages', ['code' => 'de'])->assertRedirect('/languages/de');
        $this->assertSame([], Languages::texts('de')); // nothing is translated for the person
        $this->post('/languages/de/translate')->assertNotFound(); // the automatic translation action is gone
        $this->assertSame(['on' => false], Languages::added()['de']);
    }

    public function test_built_in_languages_can_be_switched_off_but_one_default_stays(): void
    {
        $me = $this->user(); $me->forceFill(['locale' => 'it'])->save();
        $other = $this->user(); $other->forceFill(['locale' => 'ar'])->save();
        $this->actingAs($me->fresh());

        // Italian off: gone from the menu, its users go to the default (English)
        $this->put('/languages/it', ['on' => 0])->assertRedirect();
        $this->assertSame(['en', 'ar'], array_keys(Languages::all()));
        $this->assertSame('en', $me->fresh()->locale);
        $this->post('/language', ['locale' => 'it'])->assertSessionHasErrors('locale');
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('lang="en"', $html);
        $this->assertStringNotContainsString('value="it"', $html); // not in the language menu

        // the default cannot be switched off
        $this->put('/languages/en', ['on' => 0])->assertSessionHas('bad');
        $this->assertTrue(Languages::isOn('en'));

        // Arabic becomes the default; English can then be switched off
        $this->put('/languages/ar/default')->assertSessionHas('ok');
        $this->assertSame('ar', Languages::default());
        $this->put('/languages/en', ['on' => 0]);
        $this->assertSame(['ar'], array_keys(Languages::all()));
        $this->assertSame('ar', $me->fresh()->locale);
        $this->assertStringContainsString('lang="ar" dir="rtl"', $this->get('/')->getContent());

        // signed out: the default language
        auth()->logout(); $this->flushSession();
        $this->assertStringContainsString('lang="ar"', $this->get('/login')->getContent());
    }

    public function test_an_added_language_as_default(): void
    {
        $this->actingAs($this->user());
        $this->post('/languages', ['code' => 'fr']);
        $this->put('/languages/fr/default'); // switched on with it
        $this->assertSame(['fr', 'en', 'ar', 'it'], array_keys(Languages::all()));
        $this->delete('/languages/fr')->assertSessionHas('bad');
        $this->assertFileDoesNotExist(Languages::file('xx'));
        $this->assertArrayHasKey('fr', Languages::added());
        $this->post('/users', ['first_name' => 'New', 'email' => 'new@example.com', 'password' => 'long-password-1', 'role' => Role::where('name', 'Viewer')->value('id'), 'is_active' => 1])->assertRedirect('/users');
        $this->assertSame('fr', User::where('email', 'new@example.com')->value('locale'));
        $this->get('/languages')->assertOk()->assertSeeInOrder(['Français', 'English', 'العربية', 'Italiano']);
    }

    public function test_only_people_with_the_permission(): void
    {
        $this->actingAs($this->user('Manager'));
        $this->get('/languages')->assertForbidden();
        $this->post('/languages', ['code' => 'fr'])->assertForbidden();
        Role::create(['name' => 'Translator', 'permissions' => ['languages.manage']]);
        $this->actingAs($this->user('Translator'));
        $this->get('/languages')->assertOk();
    }

    public function test_placeholder_rule(): void
    {
        $this->assertTrue(Languages::fits(':n user|:n users', ':n utente|:n utenti'));
        $this->assertFalse(Languages::fits(':n user|:n users', ':n utenti'));
        $this->assertFalse(Languages::fits('Hello :name', 'Ciao'));
        $this->assertTrue(Languages::fits('Hello :name', ':name, ciao'));
        $this->assertFalse(Languages::fits('Hello', '  '));
    }
}
