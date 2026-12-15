<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The supporting cast on the Cast page ("Also starring"): the presenters,
 * the Safety Car, the compound tyres and the extended cast. A bio shows
 * only once approved in the CMS; a character shows only from its first
 * appearance in a post (first_appeared_at, set by the posting pipeline).
 */
return new class extends Migration
{
    /**
     * Key => [name, role, kind, image (art folder/name)].
     */
    private const CHARACTERS = [
        'rufus-oofley' => ['Rufus Oofley', 'Presenter', 'presenter', 'presenters/rufus-oofley--presenting'],
        'nora-stampfield' => ['Nora Stampfield', 'Presenter', 'presenter', 'presenters/nora-stampfield'],
        'safety-car' => ['The Safety Car', 'Safety Car', 'supporting', 'extended-cast/safety-car'],
        'soft-tyre' => ['Soft tyre', 'Compound tyre', 'supporting', 'extended-cast/tyre-soft'],
        'medium-tyre' => ['Medium tyre', 'Compound tyre', 'supporting', 'extended-cast/tyre-medium'],
        'hard-tyre' => ['Hard tyre', 'Compound tyre', 'supporting', 'extended-cast/tyre-hard'],
        'intermediate-tyre' => ['Intermediate tyre', 'Compound tyre', 'supporting', 'extended-cast/tyre-intermediate'],
        'wet-tyre' => ['Wet tyre', 'Compound tyre', 'supporting', 'extended-cast/tyre-wet'],
        'cold-tyres' => ['Cold Tyres', 'Extended cast', 'supporting', 'extended-cast/tyre-cold'],
        'flat-spot' => ['Flat Spot', 'Extended cast', 'supporting', 'extended-cast/tyre-flat-spot'],
        'graining' => ['Graining', 'Extended cast', 'supporting', 'extended-cast/tyre-graining'],
        'blistering' => ['Blistering', 'Extended cast', 'supporting', 'extended-cast/tyre-blistering'],
        'tyre-blanket' => ['Tyre Blanket', 'Extended cast', 'supporting', 'extended-cast/tyre-blanket'],
        'marbles' => ['Marbles', 'Extended cast', 'supporting', 'extended-cast/marbles'],
        'gravel' => ['Gravel', 'Extended cast', 'supporting', 'extended-cast/gravel'],
        'clean-and-dirty-air' => ['Clean Air and Dirty Air', 'Extended cast', 'supporting', 'extended-cast/air'],
        'the-plank' => ['The Plank', 'Extended cast', 'supporting', 'extended-cast/plank'],
        'sandbagging' => ['Sandbagging', 'Extended cast', 'supporting', 'extended-cast/sandbag'],
        'box-box' => ['Box Box', 'Extended cast', 'supporting', 'extended-cast/box-box'],
        'hairpin' => ['Hairpin', 'Extended cast', 'supporting', 'extended-cast/hairpin'],
        'slipstream' => ['Slipstream', 'Extended cast', 'supporting', 'extended-cast/slipstream'],
        'active-aero' => ['Active Aero', 'Extended cast', 'supporting', 'extended-cast/active-aero'],
        'low-battery' => ['Low Battery', 'Extended cast', 'supporting', 'extended-cast/low-battery'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name');
            $table->string('role');
            $table->string('kind', 16);
            $table->string('image', 128)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->text('bio')->nullable();
            $table->boolean('bio_approved')->default(false);
            $table->timestamp('first_appeared_at')->nullable();
            $table->timestamps();
        });

        $sort = 0;

        foreach (self::CHARACTERS as $key => [$name, $role, $kind, $image]) {
            DB::table('characters')->insert([
                'key' => $key,
                'name' => $name,
                'role' => $role,
                'kind' => $kind,
                'image' => $image,
                'sort' => ++$sort,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('characters');
    }
};
