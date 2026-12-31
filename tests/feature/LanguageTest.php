<?php

use App\Models\UserModel;
use Tests\Support\FeatureTestCase;

/**
 * @internal
 */
final class LanguageTest extends FeatureTestCase
{
    public function testPagesFollowTheChosenLanguage(): void
    {
        $user = $this->user('super_admin');

        $this->actingAs($user)->get('/')->assertSee('Welcome to eRisalah');
        $this->actingAs($user, ['locale' => 'ms'])->get('/')->assertSee('Selamat datang ke eRisalah');
        $this->withSession(['locale' => 'ms'])->get('login')->assertSee('Log masuk ke akaun anda');
    }

    public function testSwitchIsSavedToTheAccount(): void
    {
        $user = $this->user('super_admin');

        $this->actingAs($user)->submit('language', ['locale' => 'ms']);
        $this->seeInDatabase('users', ['id' => $user['id'], 'locale' => 'ms']);

        $this->actingAs($user)->submit('language', ['locale' => 'xx']);
        $this->seeInDatabase('users', ['id' => $user['id'], 'locale' => 'ms']);
    }

    public function testLoginRestoresOrSavesTheLanguage(): void
    {
        $user  = $this->user('super_admin', null, ['locale' => 'ms']);
        $login = ['username' => $user['username'], 'password' => self::PASSWORD];

        $this->withSession([])->submit('login', $login);
        $this->assertSame('ms', session('locale'));

        $this->withSession(['locale' => 'en', 'locale_chosen' => true])->submit('login', $login);
        $this->assertSame('en', model(UserModel::class)->find($user['id'])['locale']);
    }

    public function testValidationMessagesAreTranslated(): void
    {
        $this->actingAs($this->user('super_admin'), ['locale' => 'ms'])->submit('admin/departments', ['code' => 'JTM', 'name' => '']);

        $this->assertSame(['name' => 'Medan Nama jabatan wajib diisi.'], session('errors'));
    }
}
