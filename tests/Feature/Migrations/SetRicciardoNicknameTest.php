<?php

namespace Tests\Feature\Migrations;

use App\Models\Driver;
use App\Models\DriverNickname;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SetRicciardoNicknameTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_15_215800_set_ricciardo_nickname.php');
    }

    public function test_ricciardo_becomes_danny_badger(): void
    {
        $ricciardo = Driver::factory()->create(['jolpica_driver_id' => 'ricciardo']);

        $this->migration()->up();

        $this->assertSame('DannyBadger', $ricciardo->refresh()->currentNickname()?->nickname);
        $this->assertSame('dannybadger', $ricciardo->castSlug());

        $this->migration()->down();

        $this->assertNull($ricciardo->refresh()->currentNickname());
    }

    public function test_an_existing_nickname_is_kept(): void
    {
        $ricciardo = Driver::factory()->create(['jolpica_driver_id' => 'ricciardo']);
        DriverNickname::factory()->create(['driver_id' => $ricciardo->id, 'nickname' => 'HoneyBadger']);

        $this->migration()->up();

        $this->assertSame(['HoneyBadger'], $ricciardo->nicknames()->pluck('nickname')->all());
    }
}
